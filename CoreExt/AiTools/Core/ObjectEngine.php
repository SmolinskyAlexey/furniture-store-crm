<?php

declare(strict_types=1);

namespace CoreExt\AiTools\Core;

use CoreExt\AiTools\Execution\MachineError;

/**
 * Common object protocol over project-owned definitions and callables.
 *
 * The engine knows list/count/totals/get/create/update/action semantics, but it
 * never knows concrete object names, models, tables or project ACL classes.
 */
final class ObjectEngine
{
    /** @var array<string,array<string,mixed>> */
    private array $definitions = [];
    private bool $frozen = false;

    /** @param array<string,mixed> $definition */
    public function register(array $definition, bool $replace = false): self
    {
        if ($this->frozen) {
            throw new \LogicException('Object catalog is frozen');
        }
        $definition = $this->normalizeDefinition($definition);
        $name = $definition['name'];
        if (isset($this->definitions[$name]) && !$replace) {
            throw new \LogicException('Duplicate object: ' . $name);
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
    public function catalog(array $context = []): array
    {
        $this->assertFrozen();
        $catalog = [];
        foreach ($this->definitions as $definition) {
            if (!$this->visible($definition, $context)) {
                continue;
            }
            $entry = is_array($definition['catalog'] ?? null)
                ? $definition['catalog']
                : $this->defaultCatalogEntry($definition);
            $entry['name'] = $definition['name'];
            $catalog[] = $entry;
        }
        return $catalog;
    }

    /**
     * @param array<string,mixed> $arguments
     * @param array<string,mixed> $context
     * @return array<string,mixed>
     */
    public function execute(string $object, string $operation, array $arguments, array $context = []): array
    {
        $this->assertFrozen();
        $requestId = $this->requestId($context);
        $definition = $this->definitions[$object] ?? null;
        if (!is_array($definition) || !$this->visible($definition, $context)) {
            return $this->error('CAPABILITY_NOT_AVAILABLE', 'Object capability is not available', $requestId, $object, $operation);
        }
        try {
            $handler = $this->handler($definition, $operation, $arguments);
            $normalizer = $definition['normalize_arguments'] ?? null;
            $normalized = is_callable($normalizer)
                ? $normalizer($operation, $arguments, $context)
                : $this->normalizeArguments($operation, $arguments);
            if (!is_array($normalized)) {
                throw new \UnexpectedValueException('Object argument normalizer must return an array');
            }
            $result = $handler($normalized, $context);
            if (!is_array($result)) {
                throw new \UnexpectedValueException('Object handler must return an array');
            }
            if (($result['ok'] ?? null) === false) {
                $error = is_array($result['error'] ?? null) ? $result['error'] : [];
                return $this->error(
                    (string)($error['code'] ?? 'INTERNAL_ERROR'),
                    (string)($error['message'] ?? 'The object operation could not complete safely'),
                    $requestId,
                    $object,
                    $operation,
                    is_array($error['details'] ?? null) ? $error['details'] : [],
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
                    'object' => $object,
                    'operation' => $operation,
                    'schema_version' => '1.0',
                ] + (is_array($result['meta'] ?? null) ? $result['meta'] : []),
            ];
        } catch (MachineError $error) {
            return $this->error($error->getMachineCode(), $error->getMessage(), $requestId, $object, $operation, $error->getDetails(), $error->isRetryable());
        } catch (\InvalidArgumentException $error) {
            return $this->error('INVALID_INPUT', $error->getMessage(), $requestId, $object, $operation);
        } catch (\Throwable) {
            return $this->error('INTERNAL_ERROR', 'The object operation could not complete safely', $requestId, $object, $operation);
        }
    }

    /** @param array<string,mixed> $definition @return array<string,mixed> */
    private function normalizeDefinition(array $definition): array
    {
        $name = trim((string)($definition['name'] ?? ''));
        if (preg_match('/^[A-Za-z][A-Za-z0-9_.-]{0,127}$/', $name) !== 1) {
            throw new \InvalidArgumentException('Invalid object name');
        }
        $operations = $definition['operations'] ?? null;
        if (!is_array($operations) || $operations === []) {
            throw new \InvalidArgumentException('Object operations must be a non-empty array');
        }
        $allowed = ['list', 'count', 'totals', 'get', 'create', 'update', 'actions'];
        foreach ($operations as $operation => $handler) {
            if (!is_string($operation) || !in_array($operation, $allowed, true)) {
                throw new \InvalidArgumentException('Unknown object operation');
            }
            if ($operation === 'actions') {
                if (!is_array($handler)) {
                    throw new \InvalidArgumentException('Object actions must be a handler map');
                }
                foreach ($handler as $action => $actionHandler) {
                    if (preg_match('/^[A-Za-z][A-Za-z0-9_.-]{0,127}$/', (string)$action) !== 1 || !is_callable($actionHandler)) {
                        throw new \InvalidArgumentException('Invalid object action');
                    }
                }
            } elseif ($handler !== null && !is_callable($handler)) {
                throw new \InvalidArgumentException('Object operation handler must be callable');
            }
        }
        $schema = $definition['schema'] ?? ['type' => 'object'];
        if (!is_array($schema) || ($schema['type'] ?? null) !== 'object') {
            throw new \InvalidArgumentException('Object schema must have type object');
        }
        if (isset($definition['permission']) && !is_callable($definition['permission'])) {
            throw new \InvalidArgumentException('Object permission must be callable');
        }
        if (isset($definition['catalog']) && !is_array($definition['catalog'])) {
            throw new \InvalidArgumentException('Object catalog must be an array');
        }
        if (isset($definition['normalize_arguments']) && !is_callable($definition['normalize_arguments'])) {
            throw new \InvalidArgumentException('Object argument normalizer must be callable');
        }
        $definition['name'] = $name;
        $definition['title'] = $this->text($definition['title'] ?? $name, 'Object title', 200);
        $definition['description'] = $this->text($definition['description'] ?? $definition['title'], 'Object description', 2000);
        $definition['schema'] = $schema;
        $definition['operations'] = $operations;
        return $definition;
    }

    /** @param array<string,mixed> $definition @return array<string,mixed> */
    private function defaultCatalogEntry(array $definition): array
    {
        $operations = [];
        foreach ($definition['operations'] as $operation => $handler) {
            if ($operation === 'actions') {
                $operations['actions'] = array_keys($handler);
            } elseif ($handler !== null) {
                $operations[] = $operation;
            }
        }
        $entry = [
            'title' => $definition['title'],
            'description' => $definition['description'],
            'schema' => $definition['schema'],
            'operations' => $operations,
        ];
        foreach (['filters_schema', 'save_schema', 'aliases', 'annotations'] as $optional) {
            if (array_key_exists($optional, $definition)) {
                $entry[$optional] = $definition[$optional];
            }
        }
        return $entry;
    }

    /**
     * @param array<string,mixed> $definition
     * @param array<string,mixed> $arguments
     */
    private function handler(array $definition, string $operation, array $arguments): callable
    {
        if ($operation === 'action') {
            $action = trim((string)($arguments['action'] ?? ''));
            if ($action === '') {
                throw new \InvalidArgumentException('arguments.action is required');
            }
            $handler = $definition['operations']['actions'][$action] ?? null;
            if (!is_callable($handler)) {
                throw new \InvalidArgumentException('Object action is not available');
            }
            return $handler;
        }
        $handler = $definition['operations'][$operation] ?? null;
        if (!is_callable($handler)) {
            throw new \InvalidArgumentException('Object operation is not available');
        }
        return $handler;
    }

    /** @param array<string,mixed> $arguments @return array<string,mixed> */
    private function normalizeArguments(string $operation, array $arguments): array
    {
        if (in_array($operation, ['list', 'count', 'totals'], true)) {
            $pageSize = $arguments['page_size'] ?? 15;
            $offset = $arguments['page_offset'] ?? 0;
            if (!is_int($pageSize) || $pageSize < 1 || $pageSize > 100) {
                throw new \InvalidArgumentException('arguments.page_size must be an integer from 1 to 100');
            }
            if (!is_int($offset) || $offset < 0) {
                throw new \InvalidArgumentException('arguments.page_offset must be a non-negative integer');
            }
            $arguments['page_size'] = $pageSize;
            $arguments['page_offset'] = $offset;
        }
        if (in_array($operation, ['get', 'update', 'action'], true)) {
            $id = $arguments['id'] ?? null;
            if ((!is_int($id) && !is_string($id)) || (is_int($id) && $id < 1) || trim((string)$id) === '') {
                throw new \InvalidArgumentException('arguments.id is required');
            }
        }
        if (in_array($operation, ['create', 'update'], true) && !is_array($arguments['data'] ?? null)) {
            throw new \InvalidArgumentException('arguments.data must be an object');
        }
        return $arguments;
    }

    /** @param array<string,mixed> $definition @param array<string,mixed> $context */
    private function visible(array $definition, array $context): bool
    {
        $permission = $definition['permission'] ?? null;
        if ($permission === null) {
            return true;
        }
        try {
            return $permission($context) === true;
        } catch (\Throwable) {
            return false;
        }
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
     * @return array<string,mixed>
     */
    private function error(
        string $code,
        string $message,
        string $requestId,
        string $object,
        string $operation,
        array $details = [],
        bool $retryable = false,
    ): array {
        $code = preg_match('/^[A-Z][A-Z0-9_]{0,95}$/', $code) === 1 ? $code : 'INTERNAL_ERROR';
        $message = trim($message);
        if ($message === '' || strlen($message) > 2000) {
            $message = 'The object operation could not complete safely';
        }
        return [
            'ok' => false,
            'error' => [
                'code' => $code,
                'message' => $message,
                'details' => $details === [] ? (object)[] : $details,
                'retryable' => $retryable,
            ],
            'warnings' => [],
            'meta' => [
                'request_id' => $requestId,
                'object' => $object,
                'operation' => $operation,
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

    private function assertFrozen(): void
    {
        if (!$this->frozen) {
            throw new \LogicException('Object catalog must be frozen before discovery or execution');
        }
    }
}
