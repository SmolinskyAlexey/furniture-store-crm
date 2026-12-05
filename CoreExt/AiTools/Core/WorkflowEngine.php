<?php

declare(strict_types=1);

namespace CoreExt\AiTools\Core;

use CoreExt\AiTools\Execution\MachineError;

/**
 * Common workflow lifecycle over project- and portal-owned definitions.
 *
 * The engine owns registration, discovery, validation, visibility and result
 * envelopes. It never imports a concrete workflow, model, ACL class or route.
 */
final class WorkflowEngine
{
    /** @var array<string,array<string,mixed>> */
    private array $definitions = [];
    private bool $frozen = false;

    /** @param array<string,mixed> $definition */
    public function register(array $definition, bool $replace = false): self
    {
        if ($this->frozen) {
            throw new \LogicException('Workflow catalog is frozen');
        }
        $definition = $this->normalizeDefinition($definition);
        $name = $definition['name'];
        if (isset($this->definitions[$name]) && !$replace) {
            throw new \LogicException('Duplicate workflow: ' . $name);
        }
        $this->definitions[$name] = $definition;
        return $this;
    }

    public function freeze(): self
    {
        $this->frozen = true;
        return $this;
    }

    /**
     * @param array<string,mixed> $context
     * @return list<array<string,mixed>>
     */
    public function catalog(array $context = [], ?string $client = null): array
    {
        $this->assertFrozen();
        $catalog = [];
        foreach ($this->definitions as $definition) {
            if ($this->visible($definition, $context, $client)) {
                $catalog[] = $this->serializable($definition);
            }
        }
        return $catalog;
    }

    /**
     * @param array<string,mixed> $arguments
     * @param array<string,mixed> $context
     * @return array<string,mixed>
     */
    public function execute(string $workflow, array $arguments, array $context = []): array
    {
        $this->assertFrozen();
        $requestId = $this->requestId($context);
        $definition = $this->definitions[$workflow] ?? null;
        $client = trim((string)($context['channel'] ?? ''));
        if (!is_array($definition) || !$this->visible($definition, $context, $client)) {
            return $this->error(
                'CAPABILITY_NOT_AVAILABLE',
                'Workflow capability is not available',
                $requestId,
                $workflow,
            );
        }

        try {
            $schema = $definition['input_schema'] ?? null;
            if (is_array($schema)) {
                $this->validateValue($arguments, $schema, 'arguments');
            }
            if (isset($definition['normalizer'])) {
                $arguments = ($definition['normalizer'])($arguments, $context);
                if (!is_array($arguments)) {
                    throw new \UnexpectedValueException('Workflow normalizer must return an array');
                }
            }
            $result = ($definition['handler'])($arguments, $context);
            if (!is_array($result)) {
                throw new \UnexpectedValueException('Workflow handler must return an array');
            }
            if (($result['ok'] ?? null) === false) {
                $error = is_array($result['error'] ?? null) ? $result['error'] : [];
                return $this->error(
                    (string)($error['code'] ?? 'INTERNAL_ERROR'),
                    (string)($error['message'] ?? 'The workflow could not complete safely'),
                    $requestId,
                    $workflow,
                    is_array($error['details'] ?? null) ? $error['details'] : [],
                    is_array($result['warnings'] ?? null) ? $result['warnings'] : [],
                );
            }
            $data = array_key_exists('data', $result) && is_array($result['data'])
                ? $result['data']
                : $result;
            return [
                'ok' => true,
                'data' => $data === [] ? (object)[] : $data,
                'warnings' => $this->warnings($result['warnings'] ?? []),
                'meta' => [
                    'request_id' => $requestId,
                    'workflow' => $workflow,
                    'schema_version' => '1.0',
                ] + (is_array($result['meta'] ?? null) ? $result['meta'] : []),
            ];
        } catch (MachineError $error) {
            return $this->error($error->getMachineCode(), $error->getMessage(), $requestId, $workflow, $error->getDetails(), [], $error->isRetryable());
        } catch (\InvalidArgumentException $error) {
            return $this->error('INVALID_INPUT', $error->getMessage(), $requestId, $workflow);
        } catch (\Throwable) {
            return $this->error(
                'INTERNAL_ERROR',
                'The workflow could not complete safely',
                $requestId,
                $workflow,
            );
        }
    }

    /** @param array<string,mixed> $definition @return array<string,mixed> */
    private function normalizeDefinition(array $definition): array
    {
        $name = trim((string)($definition['name'] ?? ''));
        if (preg_match('/^[A-Za-z][A-Za-z0-9_.-]{0,127}$/', $name) !== 1) {
            throw new \InvalidArgumentException('Invalid workflow name');
        }
        if (!is_callable($definition['handler'] ?? null)) {
            throw new \InvalidArgumentException('Workflow handler must be callable');
        }
        if (isset($definition['normalizer']) && !is_callable($definition['normalizer'])) {
            throw new \InvalidArgumentException('Workflow normalizer must be callable');
        }
        foreach (['availability', 'permission'] as $policy) {
            if (isset($definition[$policy]) && !is_callable($definition[$policy])) {
                throw new \InvalidArgumentException('Workflow ' . $policy . ' must be callable');
            }
        }
        if (isset($definition['input_schema'])) {
            $schema = $definition['input_schema'];
            if (!is_array($schema) || ($schema['type'] ?? null) !== 'object') {
                throw new \InvalidArgumentException('Workflow input schema must have type object');
            }
        }
        unset($definition['clients']);
        if (isset($definition['required_scopes'])) {
            $definition['required_scopes'] = $this->stringList($definition['required_scopes'], 'workflow required_scopes');
        }
        if (isset($definition['confirmation_level'])) {
            $confirmation = (string)$definition['confirmation_level'];
            if (!in_array($confirmation, ['none', 'soft', 'explicit', 'capability', 'write'], true)) {
                throw new \InvalidArgumentException('Invalid workflow confirmation level');
            }
        }
        $definition['risk'] = $this->normalizeRisk($definition);
        $definition['name'] = $name;
        $definition['title'] = $this->text($definition['title'] ?? $name, 'Workflow title', 200);
        $definition['description'] = $this->text(
            $definition['description'] ?? $definition['title'],
            'Workflow description',
            2000,
        );
        return $definition;
    }

    /** @param array<string,mixed> $definition @return array{class:string,confirmation:string} */
    private function normalizeRisk(array $definition): array
    {
        if (is_array($definition['risk'] ?? null)) {
            $class = (string)($definition['risk']['class'] ?? '');
            $confirmation = (string)($definition['risk']['confirmation'] ?? '');
            if (!in_array($class, ['safe_read', 'external_read', 'additive_write', 'critical_external', 'destructive'], true)
                || !in_array($confirmation, ['none', 'explicit_once', 'always'], true)) {
                throw new \InvalidArgumentException('Invalid workflow risk');
            }
            return ['class' => $class, 'confirmation' => $confirmation];
        }

        $sideEffect = strtolower(trim((string)($definition['side_effect'] ?? 'unknown')));
        $level = strtolower(trim((string)($definition['confirmation_level'] ?? 'none')));
        $confirmation = in_array($level, ['soft', 'explicit', 'capability', 'write'], true)
            ? 'explicit_once'
            : 'none';
        return match ($sideEffect) {
            'read', 'read_only' => ['class' => 'safe_read', 'confirmation' => 'none'],
            'external_read' => ['class' => 'external_read', 'confirmation' => 'none'],
            'delete', 'destructive' => ['class' => 'destructive', 'confirmation' => 'always'],
            'external_write' => ['class' => 'critical_external', 'confirmation' => 'explicit_once'],
            default => ['class' => 'additive_write', 'confirmation' => $confirmation],
        };
    }

    /** @param array<string,mixed> $definition @param array<string,mixed> $context */
    private function visible(array $definition, array $context, ?string $client): bool
    {
        unset($client);
        $required = is_array($definition['required_scopes'] ?? null) ? $definition['required_scopes'] : [];
        $actual = is_array($context['auth']['scopes'] ?? null) ? $context['auth']['scopes'] : [];
        if (array_diff($required, $actual) !== []) {
            return false;
        }
        foreach (['availability', 'permission'] as $policy) {
            $callback = $definition[$policy] ?? null;
            if ($callback === null) {
                continue;
            }
            try {
                if ($callback($context) !== true) {
                    return false;
                }
            } catch (\Throwable) {
                return false;
            }
        }
        return true;
    }

    /** @param array<string,mixed> $definition @return array<string,mixed> */
    private function serializable(array $definition): array
    {
        $clean = [];
        foreach ($definition as $key => $value) {
            if (in_array($key, ['handler', 'normalizer', 'availability', 'permission', 'clients'], true)
                || $this->isRuntimeCallable($value)) {
                continue;
            }
            $clean[$key] = is_array($value) ? $this->serializableArray($value) : $value;
        }
        return $clean;
    }

    private function serializableArray(array $value): array
    {
        $clean = [];
        foreach ($value as $key => $item) {
            if ($this->isRuntimeCallable($item)) {
                $clean[$key] = true;
            } elseif (is_array($item)) {
                $clean[$key] = $this->serializableArray($item);
            } else {
                $clean[$key] = $item;
            }
        }
        return $clean;
    }

    /** @param array<string,mixed> $schema */
    private function validateValue(mixed $value, array $schema, string $path): void
    {
        $type = (string)($schema['type'] ?? '');
        $valid = match ($type) {
            'object' => is_array($value),
            'array' => is_array($value) && array_is_list($value),
            'string' => is_string($value),
            'integer' => is_int($value),
            'number' => is_int($value) || is_float($value),
            'boolean' => is_bool($value),
            'null' => $value === null,
            '' => true,
            default => throw new \InvalidArgumentException($path . ' has unsupported schema type'),
        };
        if (!$valid) {
            throw new \InvalidArgumentException($path . ' must be ' . $type);
        }
        if (isset($schema['enum']) && is_array($schema['enum']) && !in_array($value, $schema['enum'], true)) {
            throw new \InvalidArgumentException($path . ' is not an allowed value');
        }
        if ($type === 'object') {
            foreach (is_array($schema['required'] ?? null) ? $schema['required'] : [] as $required) {
                if (!is_string($required) || !array_key_exists($required, $value)) {
                    throw new \InvalidArgumentException($path . '.' . (string)$required . ' is required');
                }
            }
            $properties = is_array($schema['properties'] ?? null) ? $schema['properties'] : [];
            if (($schema['additionalProperties'] ?? true) === false) {
                $unknown = array_diff(array_keys($value), array_keys($properties));
                if ($unknown !== []) {
                    throw new \InvalidArgumentException($path . '.' . (string)reset($unknown) . ' is not allowed');
                }
            }
            foreach ($properties as $name => $propertySchema) {
                if (array_key_exists($name, $value) && is_array($propertySchema)) {
                    $this->validateValue($value[$name], $propertySchema, $path . '.' . $name);
                }
            }
        }
        if ($type === 'array' && is_array($schema['items'] ?? null)) {
            foreach ($value as $index => $item) {
                $this->validateValue($item, $schema['items'], $path . '[' . $index . ']');
            }
        }
        if (is_string($value)) {
            if (isset($schema['minLength']) && strlen($value) < (int)$schema['minLength']) {
                throw new \InvalidArgumentException($path . ' is too short');
            }
            if (isset($schema['maxLength']) && strlen($value) > (int)$schema['maxLength']) {
                throw new \InvalidArgumentException($path . ' is too long');
            }
            if (isset($schema['pattern']) && @preg_match('/' . str_replace('/', '\\/', (string)$schema['pattern']) . '/', $value) !== 1) {
                throw new \InvalidArgumentException($path . ' has invalid format');
            }
        }
        if ((is_int($value) || is_float($value)) && isset($schema['minimum']) && $value < $schema['minimum']) {
            throw new \InvalidArgumentException($path . ' is below minimum');
        }
        if ((is_int($value) || is_float($value)) && isset($schema['maximum']) && $value > $schema['maximum']) {
            throw new \InvalidArgumentException($path . ' is above maximum');
        }
    }

    /** @return list<string> */
    private function stringList(mixed $value, string $label): array
    {
        if (!is_array($value)) {
            throw new \InvalidArgumentException('Invalid ' . $label);
        }
        $result = [];
        foreach ($value as $item) {
            $item = trim((string)$item);
            if ($item === '' || strlen($item) > 256 || preg_match('/[\x00-\x1F\x7F]/', $item) === 1) {
                throw new \InvalidArgumentException('Invalid ' . $label);
            }
            $result[$item] = true;
        }
        return array_keys($result);
    }

    /** @return list<array<string,mixed>|string> */
    private function warnings(mixed $warnings): array
    {
        if (!is_array($warnings)) {
            return [];
        }
        return array_slice(array_values(array_filter(
            $warnings,
            static fn (mixed $warning): bool => is_string($warning) || is_array($warning),
        )), 0, 64);
    }

    /**
     * @param array<string,mixed> $details
     * @param array<mixed> $warnings
     * @return array<string,mixed>
     */
    private function error(
        string $code,
        string $message,
        string $requestId,
        string $workflow,
        array $details = [],
        array $warnings = [],
        bool $retryable = false,
    ): array {
        $code = preg_match('/^[A-Z][A-Z0-9_]{0,95}$/', $code) === 1 ? $code : 'INTERNAL_ERROR';
        $message = trim($message);
        if ($message === '' || strlen($message) > 2000) {
            $message = 'The workflow could not complete safely';
        }
        return [
            'ok' => false,
            'error' => [
                'code' => $code,
                'message' => $message,
                'details' => $details === [] ? (object)[] : $details,
                'retryable' => $retryable,
            ],
            'warnings' => $this->warnings($warnings),
            'meta' => [
                'request_id' => $requestId,
                'workflow' => $workflow,
                'schema_version' => '1.0',
            ],
        ];
    }

    /** @param array<string,mixed> $context */
    private function requestId(array $context): string
    {
        $requestId = trim((string)($context['request_id'] ?? ''));
        return $requestId !== '' && strlen($requestId) <= 128
            ? $requestId
            : 'req_' . bin2hex(random_bytes(12));
    }

    private function text(mixed $value, string $label, int $limit): string
    {
        $value = trim((string)$value);
        if ($value === '' || strlen($value) > $limit || preg_match('/[\x00-\x1F\x7F]/', $value) === 1) {
            throw new \InvalidArgumentException('Invalid ' . $label);
        }
        return $value;
    }

    private function isRuntimeCallable(mixed $value): bool
    {
        if ($value instanceof \Closure || (is_object($value) && is_callable($value))) {
            return true;
        }
        if (!is_array($value) || count($value) !== 2 || !is_string($value[1] ?? null)) {
            return false;
        }
        $owner = $value[0] ?? null;
        return is_object($owner)
            ? method_exists($owner, $value[1])
            : (is_string($owner) && class_exists($owner, false) && method_exists($owner, $value[1]));
    }

    private function assertFrozen(): void
    {
        if (!$this->frozen) {
            throw new \LogicException('Workflow catalog must be frozen before discovery or execution');
        }
    }
}
