<?php

namespace Controllers\API;

use CoreExt\AiTools\Project\ProjectAi;
use Services\Mcp\Principal;
use Services\Mcp\LegacySseSessionStore;

/** Public OAuth MCP plus the principal-bound Claude legacy SSE/messages bridge. */
class Mcp
{
    private const VERSIONS = ['2025-03-26', '2025-06-18', '2025-11-25'];
    private string $requestId = '';
    private int $bufferLevel = 0;
    private bool $sent = false;
    public function __construct(private ?OAuth $oauth = null) {}

    public function endpoint(): void
    {
        ini_set('display_errors', '0');
        $this->requestId = 'req_' . bin2hex(random_bytes(12));
        $this->bufferLevel = ob_get_level();
        ob_start();
        set_error_handler(function (int $severity): bool {
            if (!(error_reporting() & $severity)) return false;
            if (in_array($severity, [E_USER_ERROR, E_RECOVERABLE_ERROR], true)) {
                throw new \RuntimeException('MCP runtime failure');
            }
            // Never log body, keys, SQL, paths or diagnostic text.
            error_log('[furniture/mcp] ' . $this->requestId . ' diagnostic=' . $severity);
            return true;
        });
        // Legacy models may exit through an HTTP error response instead of throwing.
        register_shutdown_function(function (): void {
            if (!$this->sent) $this->send($this->error(null, -32603, 'Internal server error', $this->requestId), 500);
        });
        try {
            $this->handleEndpoint($this->requestId);
        } catch (\Throwable) {
            error_log('[furniture/mcp] ' . $this->requestId . ' runtime_failure');
            $this->send($this->error(null, -32603, 'Internal server error', $this->requestId), 500);
        }
    }

    private function handleEndpoint(string $requestId): void
    {
        $origin = (string)($_SERVER['HTTP_ORIGIN'] ?? '');
        if ($origin !== '' && !in_array($origin, [OAuth::origin(), 'https://claude.ai', 'https://app.claude.ai', 'https://chatgpt.com', 'https://chat.openai.com'], true)) {
            $this->send($this->error(null, -32001, 'Origin is not allowed', $requestId), 403);
        }
        $principal = $this->authenticate();
        if ($principal === null) {
            header('WWW-Authenticate: Bearer resource_metadata="' . OAuth::origin() . '/.well-known/oauth-protected-resource/api/mcp", scope="mcp"');
            $this->send($this->error(null, -32001, 'AgentAI authentication is required', $requestId), 401);
        }
        $method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? ''));
        if ((isset($_GET['sessionId']) && $this->querySession() === '')
            || (isset($_SERVER['HTTP_MCP_SESSION_ID']) && $this->headerSession() === '')) {
            $this->send($this->error(null, -32001, 'Invalid MCP session', $requestId), 404);
        }
        if ($method === 'GET') {
            $accept = strtolower((string)($_SERVER['HTTP_ACCEPT'] ?? ''));
            $sessionId = $this->headerSession();
            if ($this->path() === '/api/mcp/' && $sessionId !== '' && str_contains($accept, 'application/json') && str_contains($accept, 'text/event-stream')) {
                $this->legacyBootstrap($sessionId, $principal);
            }
            if ($this->path() === '/api/mcp/sse/' || ($this->path() === '/api/mcp/' && str_contains($accept, 'text/event-stream') && !str_contains($accept, 'application/json'))) {
                $this->legacyStream($this->querySession() ?: $sessionId, $principal);
            }
            header('Allow: GET, POST');
            $this->send($this->error(null, -32600, 'GET requires the legacy SSE transport', $requestId), 405);
        }
        if ($method !== 'POST') {
            header('Allow: GET, POST');
            $this->send($this->error(null, -32600, 'Only JSON-RPC POST is supported', $requestId), 405);
        }

        $payload = $this->payload($requestId);
        $headerVersion = $_SERVER['HTTP_MCP_PROTOCOL_VERSION'] ?? null;
        $versions = self::VERSIONS;
        if ($this->path() === '/api/mcp/messages/') { $versions[] = '2024-11-05'; }
        // Same supported-version fallback used by the working CRM/Converter transport.
        if ($payload['method'] === 'server/discover'
            || ($headerVersion !== null && !in_array($headerVersion, $versions, true))) {
            $this->send($this->error($payload['id'] ?? null, -32602, 'Unsupported protocol version; use initialize', $requestId), 400);
        }

        $context = ProjectAi::context('mcp') + ['request_id' => $requestId];
        $kernel = ProjectAi::kernel();
        $id = $payload['id'] ?? null;
        $params = is_array($payload['params'] ?? null) ? $payload['params'] : [];
        $sessionId = $this->path() === '/api/mcp/messages/' ? $this->querySession() : $this->headerSession();
        $store = new LegacySseSessionStore();
        if (($this->path() === '/api/mcp/messages/' || isset($_SERVER['HTTP_MCP_SESSION_ID']))
            && ($sessionId === '' || !$store->acceptsOrRecovers($sessionId, $principal))) {
            $this->send($this->error($id, -32001, 'Invalid or expired MCP session', $requestId), 404);
        }
        $result = match ($payload['method']) {
            'initialize' => $this->initialize($id, $params, $kernel, $context, $requestId),
            'ping' => $this->result($id, new \stdClass()),
            'notifications/initialized' => null,
            'tools/list' => $this->result($id, ['tools' => $kernel->toolDefinitions($context, 'mcp', 'mcp'), '_meta' => ['tool_catalog_hash' => $kernel->toolCatalogHash($context, 'mcp', 'mcp')]]),
            'tools/call' => $this->toolCall($id, $params, $kernel, $context, $requestId),
            'resources/list' => $this->result($id, ['resources' => $kernel->resources($context, 'mcp')]),
            default => $this->error($id, -32601, 'Method not found', $requestId),
        };
        if ($sessionId !== '' && isset($result['result'])) {
            if ($payload['method'] === 'initialize') { $store->markLegacyInitialized($sessionId, $principal); }
            if ($payload['method'] === 'tools/list') { $store->markLegacyToolsListSeen($sessionId, $principal); }
        }
        if ($this->path() === '/api/mcp/messages/') {
            if ($this->cleanOutput() !== 0) { $result = $this->error($id, -32603, 'Internal server error', $requestId); }
            if ($result !== null && array_key_exists('id', $payload) && !$store->enqueue($sessionId, $principal, $result)) {
                $this->send($this->error($id, -32603, 'MCP response queue unavailable', $requestId), 503);
            }
            header('Mcp-Session-Id: ' . $sessionId);
            $this->accepted();
        }
        if ($result === null || !array_key_exists('id', $payload)) {
            if ($this->cleanOutput() !== 0) $this->send($this->error(null, -32603, 'Internal server error', $requestId), 500);
            $this->accepted();
        }
        $this->send($result);
    }

    /** @return array<string,mixed> */
    private function payload(string $requestId): array
    {
        $contentType = strtolower(trim(explode(';', (string) ($_SERVER['CONTENT_TYPE'] ?? ''), 2)[0]));
        if ($contentType !== 'application/json') {
            $this->send($this->error(null, -32600, 'Content-Type must be application/json', $requestId), 415);
        }
        $raw = file_get_contents('php://input', false, null, 0, 65537);
        if (!is_string($raw) || strlen($raw) > 65536) {
            $this->send($this->error(null, -32600, 'Request too large', $requestId), 413);
        }
        try {
            $object = json_decode($raw, false, 32, JSON_THROW_ON_ERROR);
            $payload = json_decode(is_string($raw) ? $raw : '', true, 32, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            $this->send($this->error(null, -32700, 'Invalid JSON', $requestId), 400);
        }
        if (!$object instanceof \stdClass || ($payload['jsonrpc'] ?? '') !== '2.0'
            || !is_string($payload['method'] ?? null) || $payload['method'] === ''
            || (property_exists($object, 'params') && !$object->params instanceof \stdClass)
            || (array_key_exists('id', $payload) && !is_int($payload['id']) && !is_string($payload['id']) && $payload['id'] !== null)) {
            $this->send($this->error(is_array($payload) ? ($payload['id'] ?? null) : null, -32600, 'Invalid JSON-RPC request', $requestId), 400);
        }
        if ($payload['method'] === 'tools/call' && isset($object->params)
            && property_exists($object->params, 'arguments') && !$object->params->arguments instanceof \stdClass) {
            $this->send($this->error($payload['id'] ?? null, -32602, 'Tool arguments must be an object', $requestId), 400);
        }
        return $payload;
    }

    /** @param array<string,mixed> $params @param array<string,mixed> $context */
    private function initialize(mixed $id, array $params, $kernel, array $context, string $requestId): array
    {
        $version = $params['protocolVersion'] ?? null;
        if (!is_string($version) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $version)) {
            return $this->error($id, -32602, 'protocolVersion must be a version date', $requestId);
        }
        if (!in_array($version, self::VERSIONS, true) && !($version === '2024-11-05' && $this->path() === '/api/mcp/messages/')) $version = '2025-11-25';
        return $this->result($id, [
            'protocolVersion' => $version,
            'capabilities' => ['tools' => ['listChanged' => false]],
            'serverInfo' => ['name' => 'furniture-mcp', 'version' => ProjectAi::SERVER_RELEASE],
            'instructions' => 'Read-only Furniture catalog. Call getContext and getCapabilities. Compare the live summary tool names with the tools callable in this session. Report missing tools and ask the user to Refresh the existing connection and start a new chat. A schema lookup does not enable tools. Do not promise automatic catalog refresh.',
            '_meta' => ['tool_catalog_hash' => $kernel->toolCatalogHash($context, 'mcp', 'mcp')],
        ]);
    }

    /** @param array<string,mixed> $params @param array<string,mixed> $context */
    private function toolCall(mixed $id, array $params, $kernel, array $context, string $requestId): array
    {
        $name = $params['name'] ?? null;
        $arguments = $params['arguments'] ?? [];
        if (!is_string($name) || !is_array($arguments)) {
            return $this->error($id, -32602, 'tools/call requires name and object arguments', $requestId);
        }
        $execution = $kernel->dispatch($name, $arguments, $context);
        return $this->result($id, [
            'content' => [['type' => 'text', 'text' => (string) json_encode($execution, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)]],
            'structuredContent' => $execution,
            'isError' => ($execution['ok'] ?? false) !== true,
        ]);
    }

    private function authenticate(): ?Principal
    {
        $header = (string)($_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
        if ($header !== '') {
            try { $binding = ($this->oauth ??= new OAuth())->principal($header); } catch (\Throwable) { return null; }
            if (!is_array($binding) || !\System\Auth::activateAiAgentOAuthContext($binding['api'], $binding['user'])) { return null; }
            return new Principal((int)$binding['user']['id'], $binding['client_id'], $binding['scopes'] ?? ['mcp'], OAuth::resource(), $binding['connection_id']);
        }
        if (!\System\Auth::authenticateApiKey($this->authKey()) || !\System\Auth::isAuthApi_AgentAI()) { return null; }
        $auth = \System\Auth::getAuthContext();
        return new Principal((int)($auth['user_id'] ?? 0), 'legacy-api', ['mcp'], OAuth::resource(),
            'api-' . hash('sha256', json_encode([$auth['api_key_id'] ?? 0, $auth['grants'] ?? []])));
    }
    private function path(): string
    { return rtrim((string)(parse_url($_SERVER['REQUEST_URI'] ?? '/api/mcp/', PHP_URL_PATH) ?? ''), '/') . '/'; }
    private function headerSession(): string
    { $id = (string)($_SERVER['HTTP_MCP_SESSION_ID'] ?? ''); return preg_match('/^[A-Za-z0-9_-]{32,128}$/D', $id) === 1 ? $id : ''; }
    private function querySession(): string
    { $id = $_GET['sessionId'] ?? ''; return is_string($id) && preg_match('/^[A-Za-z0-9_-]{32,128}$/D', $id) === 1 ? $id : ''; }
    private function accepted(): never
    {
        $this->sent = true; restore_error_handler();
        http_response_code(202); header('Cache-Control: no-store'); exit;
    }
    private function prepareStream(string $sessionId): void
    {
        if ($this->cleanOutput() !== 0) { $this->send($this->error(null, -32603, 'Internal server error', $this->requestId), 500); }
        $this->sent = true; restore_error_handler();
        if (session_status() === PHP_SESSION_ACTIVE) { session_write_close(); }
        ini_set('zlib.output_compression', '0'); ini_set('output_buffering', '0');
        while (ob_get_level() > 0) { if (!@ob_end_clean()) { break; } }
        if (function_exists('apache_setenv')) { @apache_setenv('no-gzip', '1'); }
        set_time_limit(60);
        header('Content-Type: text/event-stream; charset=utf-8');
        header('Cache-Control: no-cache, no-store, no-transform, must-revalidate');
        header('X-Accel-Buffering: no'); header('Mcp-Session-Id: ' . $sessionId);
    }
    private function emit(string $event, string $data): void
    { echo 'event: ' . $event . "\ndata: " . $data . "\n\n"; @ob_flush(); flush(); }
    private function legacyBootstrap(string $sessionId, Principal $principal): never
    {
        $store = new LegacySseSessionStore();
        if (!$store->acceptsOrRecovers($sessionId, $principal)) { $this->send($this->error(null, -32001, 'Invalid or expired MCP session', $this->requestId), 404); }
        // Working CRM/Globy hybrid install: short, non-owning catalog response, id=1. Never drain the live queue here.
        if ($store->shouldEmitLegacyBootstrap($sessionId, $principal)) {
            $kernel = ProjectAi::kernel(); $context = ProjectAi::context('mcp') + ['request_id'=>$this->requestId];
            $this->prepareStream($sessionId);
            $this->emit('message', (string)json_encode($this->result(1, ['tools'=>$kernel->toolDefinitions($context, 'mcp', 'mcp')]), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            echo str_repeat(": padding\n", 8192) . "\n"; flush(); exit;
        }
        $this->legacyStream($sessionId, $principal, $store->shouldEmitLegacyResumeEndpoint($sessionId, $principal));
    }
    protected function streamLifetimeSeconds(): float { return 55.0; }
    private function legacyStream(string $sessionId, Principal $principal, bool $emitEndpoint = true): never
    {
        $store = new LegacySseSessionStore();
        if ($sessionId === '') { $sessionId = $store->create($principal) ?? ''; }
        if ($sessionId === '' || !$store->acceptsOrRecovers($sessionId, $principal)) { $this->send($this->error(null, -32001, 'Invalid or expired MCP session', $this->requestId), 404); }
        $lease = $store->claimStream($sessionId, $principal);
        $this->prepareStream($sessionId);
        if ($lease === false) { echo ": stream already connected\n\n"; flush(); exit; }
        try {
            if ($emitEndpoint) { $this->emit('endpoint', OAuth::origin() . '/api/mcp/messages/?sessionId=' . rawurlencode($sessionId)); }
            echo str_repeat(": padding\n", 8192) . "\n"; flush();
            $started = microtime(true); $lastHeartbeat = 0.0;
            while (!connection_aborted() && microtime(true) - $started < $this->streamLifetimeSeconds()) {
                if (microtime(true) - $lastHeartbeat >= 5) {
                    $current = $this->authenticate();
                    if ($current === null || $current != $principal) { break; }
                    echo ": keepalive\n\n"; flush(); $lastHeartbeat = microtime(true);
                }
                $messages = $store->drain($sessionId, $principal);
                if ($messages === null) { break; }
                foreach ($messages as $message) {
                    $this->emit('message', $message);
                    // Match the working Globy bridge: flush each reply past FastCGI's buffer,
                    // otherwise small replies stay invisible until the entire stream closes.
                    echo str_repeat(": padding\n", 8192) . "\n"; flush();
                }
                usleep(200000);
            }
        } finally { $store->releaseStream($lease); }
        exit;
    }

    private function authKey(): string
    {
        $headers = is_array(\System\Core::$headers) ? \System\Core::$headers : [];
        foreach ($headers as $name => $value) {
            if (strtolower((string) $name) === 'auth-key') {
                return (string) $value;
            }
        }
        return (string) ($_SERVER['HTTP_AUTH_KEY'] ?? '');
    }

    /** @return array<string,mixed> */
    private function result(mixed $id, array|object $result): array
    {
        return ['jsonrpc' => '2.0', 'id' => $id, 'result' => $result];
    }

    /** @return array<string,mixed> */
    private function error(mixed $id, int $code, string $message, string $requestId): array
    {
        return ['jsonrpc' => '2.0', 'id' => $id, 'error' => ['code' => $code, 'message' => $message, 'data' => ['request_id' => $requestId]]];
    }

    private function cleanOutput(): int
    {
        $bytes = 0;
        while (ob_get_level() > $this->bufferLevel) $bytes += strlen((string)ob_get_clean());
        return $bytes;
    }

    /** @param array<string,mixed> $payload */
    private function send(array $payload, int $status = 200): never
    {
        if ($this->cleanOutput() !== 0 && $status < 400) {
            $payload = $this->error($payload['id'] ?? null, -32603, 'Internal server error', $this->requestId);
            $status = 500;
        }
        $json = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if (!is_string($json)) {
            $json = json_encode($this->error(null, -32603, 'Internal server error', $this->requestId));
            $status = 500;
        }
        $this->sent = true;
        restore_error_handler();
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo $json;
        exit;
    }
}
