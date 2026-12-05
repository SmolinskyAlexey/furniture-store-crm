<?php

declare(strict_types=1);

namespace CoreExt\AiTools\Execution;

/**
 * Immutable, transport-neutral identity and request metadata for one tool call.
 *
 * Construction belongs at an authenticated channel boundary. Handlers receive
 * this value object instead of reading globals, headers, or sessions.
 */
final class ExecutionContext
{
    private const CHANNELS = [
        'text',
        'voice',
        'internal_chat',
        'external_agent',
        'automation',
        'agenttools',
        'mcp',
        'claude_legacy',
        'gpt_actions',
    ];

    public function __construct(
        private readonly string $requestId,
        private readonly int $userId,
        private readonly int $employeeId,
        private readonly string $portalKey,
        private readonly string $portalTechName,
        private readonly string $channel = 'text',
        private readonly string $locale = 'en',
        private readonly string $timezone = 'UTC',
        private readonly array $managerScope = [],
        private readonly array $featureFlags = [],
        private readonly array $metadata = [],
    ) {
        if (!preg_match('/^req_[A-Za-z0-9_-]{16,128}$/', $this->requestId)) {
            throw new \InvalidArgumentException('ExecutionContext request_id is invalid');
        }
        if (!in_array($this->channel, self::CHANNELS, true)) {
            throw new \InvalidArgumentException('ExecutionContext channel is invalid');
        }
        if ($this->portalKey === '') {
            throw new \InvalidArgumentException('ExecutionContext portal_key is required');
        }
    }

    public static function newRequestId(): string
    {
        return 'req_' . rtrim(strtr(base64_encode(random_bytes(18)), '+/', '-_'), '=');
    }

    public function getRequestId(): string { return $this->requestId; }
    public function getUserId(): int { return $this->userId; }
    public function getEmployeeId(): int { return $this->employeeId; }
    public function getPortalKey(): string { return $this->portalKey; }
    public function getPortalTechName(): string { return $this->portalTechName; }
    public function getChannel(): string { return $this->channel; }
    public function getLocale(): string { return $this->locale; }
    public function getTimezone(): string { return $this->timezone; }
    public function getManagerScope(): array { return $this->managerScope; }
    public function getFeatureFlags(): array { return $this->featureFlags; }
    public function getMetadata(): array { return $this->metadata; }
    public function isInternalChat(): bool { return $this->channel === 'internal_chat'; }
    public function isClientPortal(): bool { return (($this->metadata['client_portal_scope']['subject_type'] ?? '') === 'client_portal'); }
    public function isAuthenticated(): bool
    {
        if ($this->userId > 0 && $this->employeeId > 0) {
            return true;
        }
        return (($this->metadata['client_portal_scope']['subject_type'] ?? '') === 'client_portal');
    }
}
