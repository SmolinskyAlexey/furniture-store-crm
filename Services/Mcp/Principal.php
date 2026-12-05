<?php
declare(strict_types=1);
namespace Services\Mcp;

final readonly class Principal
{
    public function __construct(
        public int $userId,
        public string $clientId,
        public array $scopes,
        public string $resource,
        public string $connectionId,
        public string $clientKind = 'mcp',
    ) {}
}
