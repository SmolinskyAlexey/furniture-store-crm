<?php

declare(strict_types=1);

namespace CoreExt\AiTools\Execution;

/** Immutable result envelope for record, workflow, and report execution. */
final class ExecutionResult
{
    private function __construct(
        private readonly bool $ok,
        private readonly array $operation,
        private readonly array $data = [],
        private readonly string $summary = '',
        private readonly array $warnings = [],
        private readonly array $verification = [],
        private readonly array $meta = [],
        private readonly ?MachineError $error = null,
    ) {
    }

    /** @return array{type:string,name:string,mode?:string} */
    public static function operation(string $type, string $name, ?string $mode = null): array
    {
        if ($type === '' || $name === '') {
            throw new \InvalidArgumentException('Operation type and name are required');
        }
        $operation = ['type' => $type, 'name' => $name];
        if ($mode !== null) {
            $operation['mode'] = $mode;
        }
        return $operation;
    }

    public static function success(
        array $operation,
        array $data = [],
        string $summary = '',
        array $warnings = [],
        array $verification = [],
        array $meta = [],
    ): self {
        return new self(true, self::normalizeOperation($operation), $data, $summary, $warnings, $verification, $meta);
    }

    public static function failure(array $operation, MachineError $error): self
    {
        return new self(false, self::normalizeOperation($operation), error: $error);
    }

    public function isOk(): bool { return $this->ok; }
    public function getOperation(): array { return $this->operation; }
    public function getData(): array { return $this->data; }
    public function getSummary(): string { return $this->summary; }
    public function getWarnings(): array { return $this->warnings; }
    public function getVerification(): array { return $this->verification; }
    public function getMeta(): array { return $this->meta; }
    public function getError(): ?MachineError { return $this->error; }

    public function withData(array $data): self
    {
        return new self($this->ok, $this->operation, $data, $this->summary, $this->warnings, $this->verification, $this->meta, $this->error);
    }

    public function withVerification(array $verification): self
    {
        return new self($this->ok, $this->operation, $this->data, $this->summary, $this->warnings, $verification, $this->meta, $this->error);
    }

    public function withMeta(array $meta): self
    {
        return new self($this->ok, $this->operation, $this->data, $this->summary, $this->warnings, $this->verification, array_merge($this->meta, $meta), $this->error);
    }

    public function toEnvelope(ExecutionContext $context): array
    {
        if (!$this->ok) {
            return [
                'ok' => false,
                'request_id' => $context->getRequestId(),
                'error' => $this->error?->toArray() ?? (new MachineError(
                    MachineError::INTERNAL_ERROR,
                    'Internal execution error'
                ))->toArray(),
            ];
        }
        return [
            'ok' => true,
            'request_id' => $context->getRequestId(),
            'operation' => $this->operation,
            'data' => $this->data === [] ? (object)[] : $this->data,
            'summary' => $this->summary,
            'warnings' => array_values($this->warnings),
            'verification' => $this->verification === [] ? (object)[] : $this->verification,
            'meta' => array_merge([
                'channel' => $context->getChannel(),
                'portal' => $context->getPortalKey(),
            ], $this->meta),
        ];
    }

    /** @return array{type:string,name:string,mode?:string} */
    private static function normalizeOperation(array $operation): array
    {
        return self::operation(
            trim((string)($operation['type'] ?? '')),
            trim((string)($operation['name'] ?? '')),
            array_key_exists('mode', $operation) ? (string)$operation['mode'] : null,
        );
    }
}
