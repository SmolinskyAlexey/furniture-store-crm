<?php
declare(strict_types=1);
namespace System {
    class Core { public static $headers = []; }
    class Auth {
        public static array $auth_api = [];
        public static array $auth_user = [];
        public static string $key = '';
        public static function authenticateApiKey($key) { self::$key = $key; return in_array($key, ['read', 'denied', 'other'], true); }
        public static function isAuthApi_AgentAI() { return self::$key !== 'other'; }
        public static function getAuthContext() { return ['is_api' => true, 'is_agent_ai' => true, 'api_key_id' => 1, 'grants' => ['can_get_list' => self::$key === 'read']]; }
    }
}
namespace Services\Api {
    class CatalogService {
        public static function search($args) {
            if (($args['search'] ?? '') === 'emit') echo 'sensitive fixture diagnostic';
            if (($args['search'] ?? '') === 'throw') throw new \RuntimeException('sensitive fixture exception');
            if (($args['search'] ?? '') === 'exit') { echo 'sensitive legacy exit'; exit; }
            return ['list' => [['id' => 1, 'sku' => '00123']], 'total_num' => 1, 'page_size' => 1, 'page_offset' => 0, 'has_more' => false];
        }
    }
}
namespace {
    define('PATH', dirname(__DIR__, 3));
    $_ENV['MCP_PUBLIC_ORIGIN'] = 'https://furniture.fixture.example';
    spl_autoload_register(static function ($class): void {
        $path = PATH . '/' . str_replace('\\', '/', $class) . '.php';
        if (is_file($path)) require_once $path;
    });
    if (PHP_SAPI === 'cli-server') { (new \Controllers\API\Mcp())->endpoint(); exit; }
    function check(bool $condition, string $message): void { if (!$condition) throw new RuntimeException($message); }
    $port = 18764;
    $pipes = [];
    $process = proc_open([PHP_BINARY, '-S', '127.0.0.1:' . $port, __FILE__], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    try {
        $ready = false;
        for ($attempt = 0; $attempt < 40; $attempt++) {
            $socket = @fsockopen('127.0.0.1', $port);
            if ($socket) { fclose($socket); $ready = true; break; }
            usleep(50000);
        }
        check($ready, 'Fixture HTTP server started');
        $count = 0;
        $request = static function ($payload, $key = 'read', $method = 'POST', $headers = []) use ($port, &$count): array {
            $raw = is_string($payload) ? $payload : json_encode($payload);
            $context = stream_context_create(['http' => ['method' => $method, 'header' => implode("\r\n", array_merge(['Content-Type: application/json', 'Auth-Key: ' . $key], $headers)), 'content' => $raw, 'ignore_errors' => true, 'timeout' => 5]]);
            $body = file_get_contents('http://127.0.0.1:' . $port . '/api/mcp/', false, $context);
            $responseHeaders = http_get_last_response_headers();
            preg_match('/\s(\d{3})\s/', $responseHeaders[0], $match);
            $count++;
            return [(int)$match[1], json_decode($body, true), $body];
        };
        $rpc = static fn ($method, $params = null) => ['jsonrpc' => '2.0', 'id' => 1, 'method' => $method, 'params' => $params ?? new \stdClass()];
        foreach (['', 'bad', 'other'] as $key) check($request($rpc('tools/list'), $key)[0] === 401, 'Unauthorized/non-AgentAI rejected');
        check($request($rpc('ping'), 'read', 'GET')[0] === 405, 'GET rejected');
        check($request('{broken')[0] === 400, 'Malformed JSON rejected');
        check($request(str_repeat('x', 65537))[0] === 413, 'Oversized body rejected');
        check($request($rpc('ping', []))[0] === 400, 'Array params rejected');
        check($request($rpc('tools/call', ['name' => 'catalog_search', 'arguments' => []]))[0] === 400, 'Array tool arguments rejected');
        check($request($rpc('tools/call', ['name' => 'catalog_search', 'arguments' => null]))[0] === 400, 'NULL tool arguments rejected');
        check($request($rpc('server/discover'))[0] === 400, 'Legacy probe fallback');
        check($request($rpc('ping'), 'read', 'POST', ['MCP-Protocol-Version: 2026-01-01'])[0] === 400, 'Unsupported protocol header rejected');
        $init = $request($rpc('initialize', ['protocolVersion' => '2026-01-01']))[1]['result'];
        check($init['protocolVersion'] === '2025-11-25', 'New offer negotiates supported version');
        $tools = $request($rpc('tools/list'))[1]['result'];
        $names = array_column($tools['tools'], 'name');
        check($names === ['getContext', 'getCapabilities', 'catalog_search'], 'Exact read-only catalog');
        check($tools['_meta']['tool_catalog_hash'] === $init['_meta']['tool_catalog_hash'], 'Initialize/list catalog hash matches');
        $call = static fn ($name, $args) => $rpc('tools/call', ['name' => $name, 'arguments' => $args]);
        $summary = $request($call('getCapabilities', ['client_tool_names' => ['getContext', 'getCapabilities']]))[1]['result']['structuredContent']['data'];
        check($summary['server_release'] === $init['serverInfo']['version'], 'Single release constant on wire');
        check($summary['tool_catalog_status']['missing_tools'] === ['catalog_search'] && $summary['tool_catalog_status']['refresh_required'], 'Stale client catalog diagnosed');
        check(str_contains($summary['tool_catalog_status']['instruction'], 'Refresh'), 'Refresh guidance retained');
        $found = $request($call('catalog_search', ['page_size' => 1]))[1]['result'];
        check(!$found['isError'] && $found['structuredContent']['data']['list'][0]['sku'] === '00123', 'Catalog dispatch preserves string SKU');
        $invalid = $request($call('catalog_search', ['unsupported_probe'=>true]))[1]['result'];
        check($invalid['isError'] && $invalid['structuredContent']['error']['code']==='INVALID_INPUT', 'Canonical validation code retained');
        check(json_decode($invalid['content'][0]['text'],true)===$invalid['structuredContent'] && !isset($invalid['structuredContent']['error_code']), 'Raw HTTP text and structured error envelopes are identical before connector adaptation');
        check(count($request($rpc('tools/list'), 'denied')[1]['result']['tools']) === 2, 'Catalog hidden without permission');
        check($request($call('catalog_search', new \stdClass()), 'denied')[1]['result']['isError'], 'Direct call cannot bypass permission');
        foreach (['emit', 'exit'] as $fault) {
            [$status, $data, $body] = $request($call('catalog_search', ['search' => $fault]));
            check($status === 500 && $data['error']['code'] === -32603 && !str_contains($body, 'sensitive'), 'Output/exit boundary ' . $fault);
        }
        check($request(['jsonrpc' => '2.0', 'method' => 'notifications/initialized'])[0] === 202, 'Notification acknowledged without JSON body');
        echo "PASS: $count HTTP transport cases; auth, permission, JSON boundaries, release/catalog consistency\n";
    } finally {
        proc_terminate($process);
        foreach ($pipes as $pipe) fclose($pipe);
        proc_close($process);
    }
}
