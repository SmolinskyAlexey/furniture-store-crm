<?php
declare(strict_types=1);
namespace Services\Mcp;

/** Adapted from the reviewed Globy bridge; no raw bearer tokens are persisted. */
final class LegacySseSessionStore
{
    private const TTL_SECONDS = 3600;
    private const MAX_QUEUE_ITEMS = 64;

    /** @return string */
    private function directory(): string
    {
        $origin = \Controllers\API\OAuth::origin();
        return rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR)
            . DIRECTORY_SEPARATOR
            . 'furniture_ai_mcp_' . substr(hash('sha256', $origin === '' ? 'unconfigured' : $origin), 0, 24);
    }

    /** At most one queue-draining listener; the short Claude bootstrap never takes it. */
    public function claimStream(string $sessionId, Principal $principal): mixed
    {
        if (!$this->accepts($sessionId, $principal)) { return false; }
        $handle = @fopen($this->statePath($sessionId) . '.listener', 'c+b');
        if (!is_resource($handle) || !@flock($handle, LOCK_EX | LOCK_NB)) {
            if (is_resource($handle)) { fclose($handle); } return false;
        }
        return $handle;
    }
    public function releaseStream(mixed $handle): void
    { if (is_resource($handle)) { flock($handle, LOCK_UN); fclose($handle); } }

    private function canCreate(Principal $principal): bool
    {
        $count = 0;
        foreach (glob($this->directory() . DIRECTORY_SEPARATOR . '*.json') ?: [] as $path) {
            $state = $this->decodeState(@file_get_contents($path));
            if ($state !== null && !$this->expired($state) && (int)($state['user_id'] ?? -1) === $principal->userId) { ++$count; }
            if ($state !== null && $this->expired($state)) { @unlink($path); }
        }
        return $count < 12;
    }

    public function create(Principal $principal): ?string
    {
        if (!$this->ensureDirectory() || !$this->canCreate($principal)) {
            return null;
        }
        for ($attempt = 0; $attempt < 3; $attempt++) {
            $sessionId = rtrim(strtr(base64_encode(random_bytes(24)), '+/', '-_'), '=');
            if (is_file($this->statePath($sessionId))) {
                continue;
            }
            if ($this->writeState($sessionId, $this->baseState($principal))) {
                return $sessionId;
            }
        }
        return null;
    }

    public function accepts(string $sessionId, Principal $principal): bool
    {
        $state = $this->readState($sessionId);
        if (!is_array($state) || !$this->matchesPrincipal($state, $principal)) {
            return false;
        }
        $this->update($sessionId, static function (array $current): array {
            $current['last_seen'] = time();
            return $current;
        });
        return true;
    }

    /**
     * Rebuilds a clean legacy bridge record when the host has purged its
     * temporary state or the idle TTL has elapsed. A surviving record owned
     * by another principal is never replaced.
     */
    public function acceptsOrRecovers(string $sessionId, Principal $principal): bool
    {
        if (!preg_match('/^[A-Za-z0-9_-]{32,128}$/', $sessionId) || !$this->ensureDirectory()) {
            return false;
        }
        $lock = @fopen($this->lockPath($sessionId), 'c+b');
        if (!is_resource($lock) || !@flock($lock, LOCK_EX)) {
            if (is_resource($lock)) {
                @fclose($lock);
            }
            return false;
        }
        try {
            $state = $this->decodeState(@file_get_contents($this->statePath($sessionId)));
            if ($state !== null && !$this->expired($state)) {
                if (!$this->matchesPrincipal($state, $principal)) {
                    return false;
                }
                $state['last_seen'] = time();
                return $this->writeStateLocked($sessionId, $state);
            }
            if ($state !== null && !$this->matchesPrincipal($state, $principal)) {
                return false;
            }
            if (!$this->canCreate($principal)) { return false; }
            return $this->writeStateLocked($sessionId, $this->baseState($principal));
        } finally {
            @flock($lock, LOCK_UN);
            @fclose($lock);
        }
    }

    public function markLegacyInitialized(string $sessionId, Principal $principal): bool
    {
        return $this->updateForPrincipal($sessionId, $principal, static function (array $state): array {
            $state['initialized'] = true;
            $state['last_seen'] = time();
            return $state;
        });
    }

    public function markLegacyToolsListSeen(string $sessionId, Principal $principal): bool
    {
        return $this->updateForPrincipal($sessionId, $principal, static function (array $state): array {
            $state['tools_list_seen'] = true;
            $state['last_seen'] = time();
            return $state;
        });
    }

    public function shouldEmitLegacyBootstrap(string $sessionId, Principal $principal): bool
    {
        $emit = false;
        $this->updateForPrincipal($sessionId, $principal, static function (array $state) use (&$emit): array {
            if (empty($state['bootstrap_emitted']) && empty($state['tools_list_seen'])) {
                $state['bootstrap_emitted'] = true;
                $emit = true;
            }
            $state['last_seen'] = time();
            return $state;
        });
        return $emit;
    }

    public function shouldEmitLegacyResumeEndpoint(string $sessionId, Principal $principal): bool
    {
        $state = $this->readState($sessionId);
        return is_array($state)
            && $this->matchesPrincipal($state, $principal)
            && empty($state['tools_list_seen']);
    }

    /** @param array<string,mixed> $response */
    public function enqueue(string $sessionId, Principal $principal, array $response): bool
    {
        try {
            $message = json_encode($response, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        } catch (\JsonException) {
            return false;
        }
        return $this->updateForPrincipal($sessionId, $principal, static function (array $state) use ($message): array {
            $queue = is_array($state['queue'] ?? null) ? array_values($state['queue']) : [];
            if (count($queue) >= self::MAX_QUEUE_ITEMS || strlen($message) > 2097152 || array_sum(array_map('strlen', $queue)) + strlen($message) > 4194304) {
                throw new \RuntimeException('MCP response queue full');
            }
            $queue[] = $message;
            $state['queue'] = $queue;
            $state['last_seen'] = time();
            return $state;
        });
    }

    /** @return list<string>|null */
    public function drain(string $sessionId, Principal $principal): ?array
    {
        $messages = null;
        $updated = $this->updateForPrincipal($sessionId, $principal, static function (array $state) use (&$messages): array {
            $messages = [];
            foreach (is_array($state['queue'] ?? null) ? $state['queue'] : [] as $message) {
                if (is_string($message) && $message !== '') {
                    $messages[] = $message;
                }
            }
            $state['queue'] = [];
            $state['last_seen'] = time();
            return $state;
        });
        return $updated ? $messages : null;
    }

    /** @param array<string,mixed> $state */
    private function matchesPrincipal(array $state, Principal $principal): bool
    {
        return (int)($state['user_id'] ?? 0) === $principal->userId
            && $this->sameSecret((string)($state['client_id'] ?? ''), $principal->clientId)
            && $this->sameSecret((string)($state['resource'] ?? ''), $principal->resource)
            && (string)($state['client_kind'] ?? '') === $principal->clientKind
            && $this->sameSecret((string)($state['connection_id'] ?? ''), $principal->connectionId);
    }

    private function sameSecret(string $left, string $right): bool
    {
        return $left !== '' && $right !== '' && hash_equals($left, $right);
    }

    /** @param callable(array<string,mixed>):array<string,mixed> $mutator */
    private function updateForPrincipal(string $sessionId, Principal $principal, callable $mutator): bool
    {
        return $this->update($sessionId, function (array $state) use ($principal, $mutator): array {
            if (!$this->matchesPrincipal($state, $principal)) {
                throw new \InvalidArgumentException('MCP session principal mismatch');
            }
            return $mutator($state);
        });
    }

    /** @param callable(array<string,mixed>):array<string,mixed> $mutator */
    private function update(string $sessionId, callable $mutator): bool
    {
        if (!preg_match('/^[A-Za-z0-9_-]{32,128}$/', $sessionId) || !$this->ensureDirectory()) {
            return false;
        }
        $lock = @fopen($this->lockPath($sessionId), 'c+b');
        if (!is_resource($lock) || !@flock($lock, LOCK_EX)) {
            if (is_resource($lock)) {
                @fclose($lock);
            }
            return false;
        }
        try {
            $state = $this->decodeState(@file_get_contents($this->statePath($sessionId)));
            if ($state === null || $this->expired($state)) {
                return false;
            }
            try {
                $next = $mutator($state);
            } catch (\Throwable) {
                return false;
            }
            if (!is_array($next)) {
                return false;
            }
            return $this->writeStateLocked($sessionId, $next);
        } finally {
            @flock($lock, LOCK_UN);
            @fclose($lock);
        }
    }

    /** @return array<string,mixed>|null */
    private function readState(string $sessionId): ?array
    {
        if (!preg_match('/^[A-Za-z0-9_-]{32,128}$/', $sessionId) || !$this->ensureDirectory()) {
            return null;
        }
        $lock = @fopen($this->lockPath($sessionId), 'c+b');
        if (!is_resource($lock) || !@flock($lock, LOCK_SH)) {
            if (is_resource($lock)) {
                @fclose($lock);
            }
            return null;
        }
        try {
            $state = $this->decodeState(@file_get_contents($this->statePath($sessionId)));
            return $state === null || $this->expired($state) ? null : $state;
        } finally {
            @flock($lock, LOCK_UN);
            @fclose($lock);
        }
    }

    /** @param array<string,mixed> $state */
    private function expired(array $state): bool
    {
        return (int)($state['last_seen'] ?? 0) + self::TTL_SECONDS < time();
    }

    /** @return array<string,mixed>|null */
    private function decodeState(mixed $raw): ?array
    {
        if (!is_string($raw) || $raw === '' || strlen($raw) > 5000000) {
            return null;
        }
        try {
            $state = json_decode($raw, true, 16, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return null;
        }
        return is_array($state) ? $state : null;
    }

    /** @return array<string,mixed> */
    private function baseState(Principal $principal): array
    {
        return [
            'user_id' => $principal->userId,
            'client_id' => $principal->clientId,
            'connection_id' => $principal->connectionId,
            'client_kind' => $principal->clientKind,
            'resource' => $principal->resource,
            'scopes' => array_values(array_map('strval', $principal->scopes)),
            'created_at' => time(),
            'last_seen' => time(),
            'initialized' => false,
            'bootstrap_emitted' => false,
            'tools_list_seen' => false,
            'queue' => [],
        ];
    }

    private function ensureDirectory(): bool
    {
        $directory = $this->directory();
        return is_dir($directory) || @mkdir($directory, 0700, true) || is_dir($directory);
    }

    private function statePath(string $sessionId): string
    {
        return $this->directory() . DIRECTORY_SEPARATOR . $sessionId . '.json';
    }

    private function lockPath(string $sessionId): string
    {
        return $this->statePath($sessionId) . '.lock';
    }

    /** @param array<string,mixed> $state */
    private function writeState(string $sessionId, array $state): bool
    {
        if (!$this->ensureDirectory()) {
            return false;
        }
        $lock = @fopen($this->lockPath($sessionId), 'c+b');
        if (!is_resource($lock) || !@flock($lock, LOCK_EX)) {
            if (is_resource($lock)) {
                @fclose($lock);
            }
            return false;
        }
        try {
            return $this->writeStateLocked($sessionId, $state);
        } finally {
            @flock($lock, LOCK_UN);
            @fclose($lock);
        }
    }

    /** @param array<string,mixed> $state */
    private function writeStateLocked(string $sessionId, array $state): bool
    {
        try {
            $encoded = json_encode($state, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        } catch (\JsonException) {
            return false;
        }
        $tmp = $this->statePath($sessionId) . '.' . bin2hex(random_bytes(6)) . '.tmp';
        if (@file_put_contents($tmp, $encoded, LOCK_EX) === false) {
            @unlink($tmp);
            return false;
        }
        @chmod($tmp, 0600);
        if (!@rename($tmp, $this->statePath($sessionId))) {
            @unlink($tmp);
            return false;
        }
        @chmod($this->statePath($sessionId), 0600);
        return true;
    }
}
