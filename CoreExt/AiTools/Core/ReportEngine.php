<?php

declare(strict_types=1);

namespace CoreExt\AiTools\Core;

use CoreExt\AiTools\Execution\MachineError;

/**
 * Common report lifecycle over project- and portal-owned definitions.
 *
 * The engine owns registration, discovery, generic filter/period/pagination
 * validation, provider-key mapping and safe result envelopes. Concrete report
 * ids, models, SQL, ACL rules and presenters stay in the host project.
 */
final class ReportEngine
{
    /** @var array<string,array<string,mixed>> */
    private array $definitions = [];
    private bool $frozen = false;

    /** @param array<string,mixed> $definition */
    public function register(array $definition, bool $replace = false): self
    {
        if ($this->frozen) {
            throw new \LogicException('Report catalog is frozen');
        }
        $definition = $this->normalizeDefinition($definition);
        $name = $definition['name'];
        if (isset($this->definitions[$name]) && !$replace) {
            throw new \LogicException('Duplicate report: ' . $name);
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
    public function execute(string $report, array $arguments, array $context = []): array
    {
        $this->assertFrozen();
        $requestId = $this->requestId($context);
        $definition = $this->definitions[$report] ?? null;
        $client = trim((string)($context['channel'] ?? ''));
        if (!is_array($definition) || !$this->visible($definition, $context, $client)) {
            return $this->error(
                'CAPABILITY_NOT_AVAILABLE',
                'Report capability is not available',
                $requestId,
                $report,
            );
        }

        try {
            $normalized = $this->normalizeArguments($definition, $arguments);
            if (isset($definition['normalizer'])) {
                $normalized = ($definition['normalizer'])($normalized, $context);
                if (!is_array($normalized)) {
                    throw new \UnexpectedValueException('Report normalizer must return an array');
                }
            }
            $result = ($definition['handler'])($normalized, $context);
            if (!is_array($result)) {
                throw new \UnexpectedValueException('Report handler must return an array');
            }
            if (($result['ok'] ?? null) === false) {
                $error = is_array($result['error'] ?? null) ? $result['error'] : [];
                return $this->error(
                    (string)($error['code'] ?? 'INTERNAL_ERROR'),
                    (string)($error['message'] ?? 'The report could not complete safely'),
                    $requestId,
                    $report,
                    is_array($error['details'] ?? null) ? $error['details'] : [],
                    is_array($result['warnings'] ?? null) ? $result['warnings'] : [],
                );
            }

            $data = array_key_exists('data', $result) && is_array($result['data'])
                ? $result['data']
                : array_diff_key($result, ['warnings' => true, 'meta' => true]);
            $data = $this->normalizeResult($data);
            return [
                'ok' => true,
                'data' => $data === [] ? (object)[] : $data,
                'warnings' => $this->warnings($result['warnings'] ?? []),
                'meta' => [
                    'request_id' => $requestId,
                    'report' => $report,
                    'schema_version' => '1.0',
                ] + (is_array($result['meta'] ?? null) ? $result['meta'] : []),
            ];
        } catch (MachineError $error) {
            return $this->error($error->getMachineCode(), $error->getMessage(), $requestId, $report, $error->getDetails(), [], $error->isRetryable());
        } catch (\InvalidArgumentException $error) {
            return $this->error('INVALID_INPUT', $error->getMessage(), $requestId, $report);
        } catch (\Throwable) {
            return $this->error(
                'INTERNAL_ERROR',
                'The report could not complete safely',
                $requestId,
                $report,
            );
        }
    }

    /** @param array<string,mixed> $definition @return array<string,mixed> */
    private function normalizeDefinition(array $definition): array
    {
        $name = trim((string)($definition['name'] ?? ''));
        if (preg_match('/^[A-Za-z][A-Za-z0-9_.-]{0,127}$/', $name) !== 1) {
            throw new \InvalidArgumentException('Invalid report name');
        }
        if (!is_callable($definition['handler'] ?? null)) {
            throw new \InvalidArgumentException('Report handler must be callable');
        }
        if (isset($definition['normalizer']) && !is_callable($definition['normalizer'])) {
            throw new \InvalidArgumentException('Report normalizer must be callable');
        }
        foreach (['availability', 'permission'] as $policy) {
            if (isset($definition[$policy]) && !is_callable($definition[$policy])) {
                throw new \InvalidArgumentException('Report ' . $policy . ' must be callable');
            }
        }

        $filters = $definition['filter_schema'] ?? [];
        if (!is_array($filters)) {
            throw new \InvalidArgumentException('Report filter schema must be an object');
        }
        foreach ($filters as $filter => $schema) {
            if (!$this->validFieldName($filter) || !is_array($schema)) {
                throw new \InvalidArgumentException('Invalid report filter schema');
            }
            $this->validateSchema($schema, 'Report filter ' . $filter);
        }
        $required = $this->stringList($definition['required_filters'] ?? [], 'report required filters');
        if (array_diff($required, array_keys($filters)) !== []) {
            throw new \InvalidArgumentException('Required report filter is not declared');
        }
        $aliases = $this->mapping($definition['filter_aliases'] ?? [], 'report filter aliases');
        $provider = $this->mapping($definition['provider_aliases'] ?? [], 'report provider aliases');
        foreach ($aliases as $alias => $canonical) {
            if (!isset($filters[$alias], $filters[$canonical])) {
                throw new \InvalidArgumentException('Report filter alias is not declared');
            }
        }
        foreach ($provider as $canonical => $providerKey) {
            if (!isset($filters[$canonical]) || !$this->validFieldName($providerKey)) {
                throw new \InvalidArgumentException('Report provider alias is invalid');
            }
        }

        $period = $definition['period'] ?? [];
        if (!is_array($period)) {
            throw new \InvalidArgumentException('Report period must be an object');
        }
        if ($period !== []) {
            $from = (string)($period['from'] ?? '');
            $to = (string)($period['to'] ?? '');
            if (!isset($filters[$from], $filters[$to])) {
                throw new \InvalidArgumentException('Report period filters are not declared');
            }
            $period = [
                'from' => $from,
                'to' => $to,
                'allow_open' => ($period['allow_open'] ?? true) === true,
            ];
        }

        $pagination = $definition['pagination'] ?? [];
        if (!is_array($pagination)) {
            throw new \InvalidArgumentException('Report pagination must be an object');
        }
        $pagination = [
            'enabled' => ($pagination['enabled'] ?? false) === true,
            'default_limit' => max(1, min(1000, (int)($pagination['default_limit'] ?? 50))),
            'max_limit' => max(1, min(1000, (int)($pagination['max_limit'] ?? 100))),
        ];
        $pagination['default_limit'] = min($pagination['default_limit'], $pagination['max_limit']);

        unset($definition['clients']);
        foreach (['required_scopes', 'dimensions', 'metrics'] as $field) {
            $definition[$field] = $this->stringList($definition[$field] ?? [], 'report ' . $field);
        }
        if (isset($definition['output_schema'])) {
            if (!is_array($definition['output_schema'])) {
                throw new \InvalidArgumentException('Report output schema must be an object');
            }
            $this->validateSchema($definition['output_schema'], 'Report output schema');
        }
        $definition['risk'] = $this->normalizeRisk($definition);

        $definition['name'] = $name;
        $definition['title'] = $this->text($definition['title'] ?? $name, 'Report title', 200);
        $definition['description'] = $this->text(
            $definition['description'] ?? $definition['title'],
            'Report description',
            2000,
        );
        $definition['filter_schema'] = $filters;
        $definition['required_filters'] = $required;
        $definition['filter_aliases'] = $aliases;
        $definition['provider_aliases'] = $provider;
        $definition['period'] = $period;
        $definition['pagination'] = $pagination;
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
                throw new \InvalidArgumentException('Invalid report risk');
            }
            return ['class' => $class, 'confirmation' => $confirmation];
        }

        $sideEffect = strtolower(trim((string)($definition['side_effect'] ?? 'read')));
        return match ($sideEffect) {
            'external_read' => ['class' => 'external_read', 'confirmation' => 'none'],
            'write', 'capability_dependent', 'unknown' => ['class' => 'additive_write', 'confirmation' => 'none'],
            'external_write' => ['class' => 'critical_external', 'confirmation' => 'explicit_once'],
            'delete', 'destructive' => ['class' => 'destructive', 'confirmation' => 'always'],
            default => ['class' => 'safe_read', 'confirmation' => 'none'],
        };
    }

    /**
     * @param array<string,mixed> $definition
     * @param array<string,mixed> $arguments
     * @return array<string,mixed>
     */
    private function normalizeArguments(array $definition, array $arguments): array
    {
        $filters = $arguments['filters'] ?? [];
        if (!is_array($filters)) {
            throw new \InvalidArgumentException('arguments.filters must be object');
        }
        $options = $arguments['options'] ?? [];
        if (!is_array($options)) {
            throw new \InvalidArgumentException('arguments.options must be object');
        }
        $unknownArguments = array_diff(array_keys($arguments), ['filters', 'options', 'limit', 'offset']);
        if ($unknownArguments !== []) {
            throw new \InvalidArgumentException('arguments.' . (string)reset($unknownArguments) . ' is not allowed');
        }

        $schema = $definition['filter_schema'];
        $aliases = $definition['filter_aliases'];
        $normalized = [];
        foreach ($filters as $key => $value) {
            if (!is_string($key) || !isset($schema[$key])) {
                throw new \InvalidArgumentException(
                    'arguments.filters.' . (is_string($key) ? $key : '*') . ' is not allowed',
                );
            }
            $this->validateValue($value, $schema[$key], 'arguments.filters.' . $key);
            $canonical = $aliases[$key] ?? $key;
            if (array_key_exists($canonical, $normalized) && $normalized[$canonical] !== $value) {
                throw new \InvalidArgumentException('arguments.filters.' . $key . ' conflicts with ' . $canonical);
            }
            if ($value !== '' && $value !== null) {
                $normalized[$canonical] = $value;
            }
        }
        foreach ($definition['required_filters'] as $required) {
            if (!array_key_exists($required, $normalized)) {
                throw new \InvalidArgumentException('arguments.filters.' . $required . ' is required');
            }
        }
        $this->validatePeriod($definition['period'], $normalized);

        $provider = [];
        foreach ($normalized as $key => $value) {
            $providerKey = $definition['provider_aliases'][$key] ?? $key;
            if (array_key_exists($providerKey, $provider) && $provider[$providerKey] !== $value) {
                throw new \InvalidArgumentException('arguments.filters.' . $key . ' has provider conflict');
            }
            $provider[$providerKey] = $value;
        }

        $pagination = ['limit' => null, 'offset' => 0];
        if ($definition['pagination']['enabled']) {
            $limit = $arguments['limit'] ?? $definition['pagination']['default_limit'];
            $offset = $arguments['offset'] ?? 0;
            if (!is_int($limit) || $limit < 1 || $limit > $definition['pagination']['max_limit']) {
                throw new \InvalidArgumentException('arguments.limit is outside the allowed range');
            }
            if (!is_int($offset) || $offset < 0) {
                throw new \InvalidArgumentException('arguments.offset must be a non-negative integer');
            }
            $pagination = ['limit' => $limit, 'offset' => $offset];
        } elseif (array_key_exists('limit', $arguments) || array_key_exists('offset', $arguments)) {
            throw new \InvalidArgumentException('Report does not support pagination');
        }

        return [
            'filters' => $normalized,
            'provider_filters' => $provider,
            'options' => $options,
            'pagination' => $pagination,
        ];
    }

    /** @param array<string,mixed> $period @param array<string,mixed> $filters */
    private function validatePeriod(array $period, array $filters): void
    {
        if ($period === []) {
            return;
        }
        $from = $filters[$period['from']] ?? null;
        $to = $filters[$period['to']] ?? null;
        if (!$period['allow_open'] && ($from === null || $to === null)) {
            throw new \InvalidArgumentException('Report period requires both boundaries');
        }
        if ($from === null || $to === null) {
            return;
        }
        $fromDate = $this->date((string)$from);
        $toDate = $this->date((string)$to);
        if ($fromDate > $toDate) {
            throw new \InvalidArgumentException('Report period start must not be after end');
        }
    }

    /** @param array<string,mixed> $definition @param array<string,mixed> $context */
    private function visible(array $definition, array $context, ?string $client): bool
    {
        unset($client);
        $required = $definition['required_scopes'];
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
            if (in_array($key, ['handler', 'normalizer', 'availability', 'permission', 'provider_aliases', 'clients'], true)
                || $this->isRuntimeCallable($value)) {
                continue;
            }
            $clean[$key] = is_array($value) ? $this->serializableArray($value) : $value;
        }
        return $clean;
    }

    /** @param array<string|int,mixed> $value @return array<string|int,mixed> */
    private function serializableArray(array $value): array
    {
        $clean = [];
        foreach ($value as $key => $item) {
            if ($this->isRuntimeCallable($item)) {
                continue;
            }
            $clean[$key] = is_array($item) ? $this->serializableArray($item) : $item;
        }
        return $clean;
    }

    /** @param array<string,mixed> $data @return array<string,mixed> */
    private function normalizeResult(array $data): array
    {
        foreach (['rows', 'series'] as $collection) {
            if (isset($data[$collection]) && (!is_array($data[$collection]) || !array_is_list($data[$collection]))) {
                throw new \UnexpectedValueException('Report ' . $collection . ' must be a list');
            }
        }
        if (isset($data['totals']) && !is_array($data['totals'])) {
            throw new \UnexpectedValueException('Report totals must be an object');
        }
        if (isset($data['table'])) {
            if (!is_array($data['table'])) {
                throw new \UnexpectedValueException('Report table must be an object');
            }
            if (isset($data['table']['columns'])
                && (!is_array($data['table']['columns']) || !array_is_list($data['table']['columns']))) {
                throw new \UnexpectedValueException('Report table columns must be a list');
            }
            if (isset($data['table']['rows'])
                && (!is_array($data['table']['rows']) || !array_is_list($data['table']['rows']))) {
                throw new \UnexpectedValueException('Report table rows must be a list');
            }
        }
        return $this->normalizeCounters($data);
    }

    /** @param array<string|int,mixed> $value @return array<string|int,mixed> */
    private function normalizeCounters(array $value): array
    {
        foreach ($value as $key => $item) {
            if (is_array($item)) {
                $value[$key] = $this->normalizeCounters($item);
                continue;
            }
            if (!is_string($item) || !is_numeric($item) || !$this->isCounterKey((string)$key)) {
                continue;
            }
            $value[$key] = str_contains($item, '.') ? (float)$item : (int)$item;
        }
        return $value;
    }

    private function isCounterKey(string $key): bool
    {
        return in_array($key, ['num', 'total', 'count', 'percent'], true)
            || str_starts_with($key, 'num_')
            || str_ends_with($key, '_num')
            || str_ends_with($key, '_count');
    }

    /** @param array<string,mixed> $schema */
    private function validateSchema(array $schema, string $label): void
    {
        $type = (string)($schema['type'] ?? '');
        if ($type !== '' && !in_array($type, ['object', 'array', 'string', 'integer', 'number', 'boolean', 'null'], true)) {
            throw new \InvalidArgumentException($label . ' has unsupported type');
        }
    }

    /** @param array<string,mixed> $schema */
    private function validateValue(mixed $value, array $schema, string $path): void
    {
        $type = (string)($schema['type'] ?? '');
        $valid = match ($type) {
            'object' => is_array($value) && !array_is_list($value),
            'array' => is_array($value) && array_is_list($value),
            'string' => is_string($value),
            'integer' => is_int($value),
            'number' => is_int($value) || is_float($value),
            'boolean' => is_bool($value),
            'null' => $value === null,
            '' => true,
            default => false,
        };
        if (!$valid) {
            throw new \InvalidArgumentException($path . ' must be ' . $type);
        }
        if (isset($schema['enum']) && is_array($schema['enum']) && !in_array($value, $schema['enum'], true)) {
            throw new \InvalidArgumentException($path . ' is not an allowed value');
        }
        if (($schema['format'] ?? '') === 'date') {
            $this->date((string)$value);
        }
        if (is_string($value)) {
            if (isset($schema['minLength']) && strlen($value) < (int)$schema['minLength']) {
                throw new \InvalidArgumentException($path . ' is too short');
            }
            if (isset($schema['maxLength']) && strlen($value) > (int)$schema['maxLength']) {
                throw new \InvalidArgumentException($path . ' is too long');
            }
        }
        if ((is_int($value) || is_float($value)) && isset($schema['minimum']) && $value < $schema['minimum']) {
            throw new \InvalidArgumentException($path . ' is below minimum');
        }
        if ((is_int($value) || is_float($value)) && isset($schema['maximum']) && $value > $schema['maximum']) {
            throw new \InvalidArgumentException($path . ' is above maximum');
        }
    }

    private function date(string $value): \DateTimeImmutable
    {
        foreach (['Y-m-d', 'Y-m-d H:i:s'] as $format) {
            $parsed = \DateTimeImmutable::createFromFormat('!' . $format, $value);
            $errors = \DateTimeImmutable::getLastErrors();
            if ($parsed !== false
                && ($errors === false || (($errors['warning_count'] ?? 0) === 0 && ($errors['error_count'] ?? 0) === 0))
                && $parsed->format($format) === $value) {
                return $parsed;
            }
        }
        throw new \InvalidArgumentException('Report date must use Y-m-d or Y-m-d H:i:s');
    }

    /** @return array<string,string> */
    private function mapping(mixed $value, string $label): array
    {
        if (!is_array($value)) {
            throw new \InvalidArgumentException('Invalid ' . $label);
        }
        $result = [];
        foreach ($value as $key => $item) {
            if (!$this->validFieldName($key) || !$this->validFieldName($item)) {
                throw new \InvalidArgumentException('Invalid ' . $label);
            }
            $result[(string)$key] = (string)$item;
        }
        return $result;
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

    private function validFieldName(mixed $value): bool
    {
        return is_string($value) && preg_match('/^[A-Za-z][A-Za-z0-9_.-]{0,127}$/', $value) === 1;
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
        string $report,
        array $details = [],
        array $warnings = [],
        bool $retryable = false,
    ): array {
        $code = preg_match('/^[A-Z][A-Z0-9_]{0,95}$/', $code) === 1 ? $code : 'INTERNAL_ERROR';
        $message = trim($message);
        if ($message === '' || strlen($message) > 2000) {
            $message = 'The report could not complete safely';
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
                'report' => $report,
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
            throw new \LogicException('Report catalog must be frozen before discovery or execution');
        }
    }
}
