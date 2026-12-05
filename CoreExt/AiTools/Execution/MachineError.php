<?php

declare(strict_types=1);

namespace CoreExt\AiTools\Execution;

/**
 * Sanitized machine error and the only domain exception crossing the AI
 * execution pipeline. Raw database/provider exceptions are mapped here.
 */
final class MachineError extends \RuntimeException
{
    public const AUTHENTICATION_REQUIRED = 'AUTHENTICATION_REQUIRED';
    public const ACCESS_DENIED = 'ACCESS_DENIED';
    public const CAPABILITY_NOT_AVAILABLE = 'CAPABILITY_NOT_AVAILABLE';
    public const ENTITY_NOT_FOUND = 'ENTITY_NOT_FOUND';
    public const RECORD_NOT_FOUND = 'RECORD_NOT_FOUND';
    public const ACTION_NOT_FOUND = 'ACTION_NOT_FOUND';
    public const SERVICE_NOT_FOUND = 'SERVICE_NOT_FOUND';
    public const INVALID_INPUT = 'INVALID_INPUT';
    public const FIELD_NOT_ALLOWED = 'FIELD_NOT_ALLOWED';
    public const CONFLICT = 'CONFLICT';
    public const ALREADY_FINISHED = 'ALREADY_FINISHED';
    public const CONFIRMATION_REQUIRED = 'CONFIRMATION_REQUIRED';
    public const CONFIRMATION_INVALID = 'CONFIRMATION_INVALID';
    public const PREVIEW_TOKEN_INVALID = 'PREVIEW_TOKEN_INVALID';
    public const IDEMPOTENCY_IN_PROGRESS = 'IDEMPOTENCY_IN_PROGRESS';
    public const PERSISTENCE_FAILED = 'PERSISTENCE_FAILED';
    public const TAG_CREATE_FAILED = 'TAG_CREATE_FAILED';
    public const AUDIT_FAILED = 'AUDIT_FAILED';
    public const PARTIAL_SUCCESS = 'PARTIAL_SUCCESS';
    public const EXTERNAL_SERVICE_ERROR = 'EXTERNAL_SERVICE_ERROR';
    public const FILE_TRANSPORT_UNSUPPORTED = 'FILE_TRANSPORT_UNSUPPORTED';
    public const OWNER_TYPE_NOT_SUPPORTED = 'OWNER_TYPE_NOT_SUPPORTED';
    public const OWNER_NOT_FOUND = 'OWNER_NOT_FOUND';
    public const FILE_REFERENCE_EXPIRED = 'FILE_REFERENCE_EXPIRED';
    public const FILE_NOT_FOUND = 'FILE_NOT_FOUND';
    public const FILE_DOWNLOAD_FORBIDDEN = 'FILE_DOWNLOAD_FORBIDDEN';
    public const FILE_TOO_LARGE = 'FILE_TOO_LARGE';
    public const FILE_CONTENT_UNAVAILABLE = 'FILE_CONTENT_UNAVAILABLE';
    public const FILE_MIME_NOT_ALLOWED = 'FILE_MIME_NOT_ALLOWED';
    public const CONVERSATION_FILE_UPLOAD_FAILED = 'CONVERSATION_FILE_UPLOAD_FAILED';
    public const PUBLIC_TOKEN_EXPIRED = 'PUBLIC_TOKEN_EXPIRED';
    public const RATE_LIMITED = 'RATE_LIMITED';
    public const INTERNAL_ERROR = 'INTERNAL_ERROR';

    public function __construct(
        private readonly string $machineCode,
        string $message,
        private readonly array $details = [],
        private readonly bool $retryable = false,
    ) {
        if ($this->machineCode === '' || $message === '') {
            throw new \InvalidArgumentException('Machine error code and message are required');
        }
        parent::__construct($message);
    }

    public function getMachineCode(): string { return $this->machineCode; }
    public function getDetails(): array { return $this->details; }
    public function isRetryable(): bool { return $this->retryable; }

    public function toArray(): array
    {
        return [
            'code' => $this->machineCode,
            'message' => $this->getMessage(),
            'details' => $this->details === [] ? (object)[] : $this->details,
            'retryable' => $this->retryable,
        ];
    }

    /** @param list<array<string,mixed>> $errors */
    public static function invalidInput(string $message, array $errors = []): self
    {
        return self::withErrors(self::INVALID_INPUT, $message, $errors);
    }

    /** @param list<array<string,mixed>> $errors */
    public static function withErrors(
        string $code,
        string $message,
        array $errors,
        bool $retryable = false,
    ): self {
        return new self($code, $message, ['errors' => array_values($errors)], $retryable);
    }

    /**
     * @param list<mixed>|null $allowed
     * @param array<string,mixed> $extra
     * @return array<string,mixed>
     */
    public static function field(
        string $path,
        string $rule,
        mixed $actual = null,
        ?array $allowed = null,
        array $extra = [],
    ): array {
        $error = ['path' => $path, 'rule' => $rule];
        if (func_num_args() >= 3) {
            $error['actual'] = self::safeActual($actual);
        }
        if ($allowed !== null) {
            $error['allowed'] = array_values($allowed);
        }
        foreach ($extra as $key => $value) {
            if (is_string($key) && $key !== '') {
                $error[$key] = $value;
            }
        }
        return $error;
    }

    public static function fromThrowable(\Throwable $exception): self
    {
        if ($exception instanceof self) {
            return $exception;
        }
        if ($exception instanceof \InvalidArgumentException) {
            return self::invalidInput('Request validation failed', [
                self::field('request', 'invalid', $exception->getMessage()),
            ]);
        }
        if ($exception instanceof \OutOfBoundsException) {
            return new self(self::CAPABILITY_NOT_AVAILABLE, 'Capability is not available');
        }
        if ($exception instanceof \DomainException) {
            return new self(self::CONFLICT, 'Request conflicts with current state');
        }
        return new self(self::INTERNAL_ERROR, 'Internal execution error');
    }

    private static function safeActual(mixed $actual): mixed
    {
        if (is_string($actual)) {
            if (function_exists('mb_strlen') && function_exists('mb_substr')) {
                return mb_strlen($actual) > 160 ? mb_substr($actual, 0, 157) . '...' : $actual;
            }
            return strlen($actual) > 160 ? substr($actual, 0, 157) . '...' : $actual;
        }
        if (is_int($actual) || is_float($actual) || is_bool($actual) || $actual === null) {
            return $actual;
        }
        if (is_array($actual)) {
            return [
                'type' => array_is_list($actual) ? 'array' : 'object',
                'count' => count($actual),
                'keys' => array_slice(array_map('strval', array_keys($actual)), 0, 20),
            ];
        }
        return get_debug_type($actual);
    }
}
