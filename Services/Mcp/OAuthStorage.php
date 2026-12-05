<?php
declare(strict_types=1);
namespace Services\Mcp;

/** Host-owned atomic persistence; no API secrets are returned to the OAuth service. */
interface OAuthStorage
{
    public function user(int $id, bool $lock = false): array;
    public function grant(): array;
    public function begin(): void;
    public function save(int $id, string $state): void;
    public function commit(): void;
    public function rollback(): void;
}
