<?php
declare(strict_types=1);
$fallbackRoot = dirname(__DIR__, 3);
define('PATH', getenv('AI_RELEASE_TEST_ROOT') ?: $fallbackRoot);
spl_autoload_register(static function (string $class) use ($fallbackRoot): void {
    foreach ([PATH . '/', PATH . '/vendor/', $fallbackRoot . '/', $fallbackRoot . '/vendor/'] as $base) {
        $file = $base . str_replace('\\', '/', $class) . '.php';
        if (is_file($file)) { require_once $file; return; }
    }
});
use CoreExt\AiTools\Core\AiIntrospection as I;
use CoreExt\AiTools\Core\AiKernel;
use CoreExt\AiTools\Project\ProjectAi as P;
function check(bool $ok, string $message): void { if (!$ok) { throw new RuntimeException($message); } }
$release = P::SERVER_RELEASE;
$names = ['getCapabilities', 'old_read', 'new_preview'];
$manifest = ['tools' => array_map(static fn ($n) => ['name' => $n, 'description' => 'Read fixture', 'input_schema' => ['type' => 'object', 'properties' => []]], $names), 'project_capabilities' => ['server_release' => $release]];
$s = I::capabilities([], $manifest);
check($s['server_release'] === $release, 'Summary release');
check(array_column($s['tools'], 'name') === $names, 'Complete live catalog');
check($s['tool_catalog_status']['comparison_performed'] === false && $s['tool_catalog_status']['refresh_required'] === null && !isset($s['tool_catalog_status']['missing_tools']), 'Unknown client snapshot');
$stale = I::capabilities(['client_tool_names' => ['getCapabilities', 'old_read']], $manifest)['tool_catalog_status'];
check($stale['missing_tools'] === ['new_preview'] && $stale['refresh_required'] && $stale['client_snapshot_source'] === 'client_reported', 'Stale snapshot diagnosis');
check(str_contains($stale['instruction'], 'Refresh') && str_contains($stale['instruction'], 'new chat') && str_contains($stale['instruction'], 'does not make that tool callable'), 'Recovery guidance');
check(I::capabilities(['client_tool_names' => $names], $manifest)['tool_catalog_status']['refresh_required'] === false, 'Full snapshot');
check(I::capabilities(['client_tool_names' => [...$names, 'retired']], $manifest)['tool_catalog_status']['tools_not_on_server'] === ['retired'], 'Retired tool');
check(I::capabilities(['client_tool_names' => []], $manifest)['tool_catalog_status']['missing_tools'] === $names, 'Empty differs from unknown');
foreach ([null, 'getCapabilities', ['bad/name'], array_fill(0, 513, 'x'), ['x' => 'old_read']] as $invalid) {
    $thrown = false;
    try { I::capabilities(['client_tool_names' => $invalid], $manifest); } catch (Throwable) { $thrown = true; }
    check($thrown, 'Invalid client list rejected');
}
check(!isset(I::capabilities([], ['tools' => []])['server_release']), 'No invented release');
check(I::toolDefinitions()[1]['input_schema']['properties']['client_tool_names']['type'] === 'array', 'Client schema');
$kernel = new AiKernel();
$kernel->registerTool(['name' => 'new_preview', 'description' => 'Read fixture', 'input_schema' => ['type' => 'object', 'properties' => []], 'output_schema' => ['type' => 'object', 'additionalProperties' => true], 'risk' => ['class' => 'safe_read', 'confirmation' => 'none'], 'annotations' => ['readOnlyHint' => true, 'destructiveHint' => false, 'idempotentHint' => true, 'openWorldHint' => false], 'handler' => static fn () => ['ok' => true, 'data' => [], 'warnings' => []]]);
$kernel->inject('project', static fn (AiKernel $_kernel): null => null);
$kernel->freeze();
$context = ['request_id' => 'req_release_fixture_20261009', 'channel' => 'mcp', 'project_capabilities' => ['server_release' => $release]];
$e = $kernel->dispatch('getCapabilities', ['client_tool_names' => ['getContext', 'getCapabilities']], $context);
check(($e['ok'] ?? false) === true && $e['data']['server_release'] === $release && $e['data']['tool_catalog_status']['missing_tools'] === ['new_preview'], 'Actual canonical dispatch');
$crm = is_file($fallbackRoot . '/CoreExt/AiTools/Project/CrmAgentToolsRuntime.php');
$class = is_file(PATH . '/CoreExt/AiTools/Controllers/API/Mcp.php') ? 'CoreExt\\AiTools\\Controllers\\API\\Mcp' : 'Controllers\\API\\Mcp';
$r = new ReflectionClass($class);
$c = $r->newInstanceWithoutConstructor();
if ($crm) {
    \System\Config::$domain = 'democrm-demotest.soft-pro.biz';
    \System\Config::$config['techname'] = 'test';
    $response = $r->getMethod('buildJsonRpcResponse')->invoke($c, ['id' => 1, 'method' => 'initialize', 'params' => ['protocolVersion' => '2025-11-25']], '', 'streamable_http');
    $g = new ReflectionClass(\CoreExt\AiTools\Project\AgentToolsGatewayRuntime::class);
    $ec = new \CoreExt\AiTools\Execution\ExecutionContext('req_release_fixture_20261009', 11, 22, 'test', 'test', 'mcp', 'en', 'UTC');
    check(isset(\CoreExt\AiTools\Core\AgentToolsGatewayAdapter::getToolDefinitions()[1]['input_schema']['properties']['client_tool_names']), 'CRM published schema');
    $actual = $g->getMethod('capabilitiesResult')->invoke($g->newInstanceWithoutConstructor(), ['client_tool_names' => ['getCapabilities', 'old_read']], $ec, ['tool_definitions' => $manifest['tools'], 'objects' => [], 'workflows' => [], 'analytics' => []]);
    check($actual['server_release'] === $release && $actual['tool_catalog_status']['missing_tools'] === ['new_preview'], 'Actual CRM gateway');
} else {
    $response = $r->getMethod('initialize')->invoke($c, 1, ['protocolVersion' => '2025-11-25'], $kernel, $context, 'req_release_fixture_20261009');
    if (method_exists(P::class, 'discoveryContext')) {
        $pc = P::discoveryContext('mcp');
        check($pc['project_capabilities']['server_release'] === $release, 'Project context release');
    }
}
check($response['result']['serverInfo']['version'] === $release, 'Actual initialize release');
check(str_contains($response['result']['instructions'], 'Refresh') && str_contains($response['result']['instructions'], 'new chat'), 'Actual initialize recovery');
check(substr_count(file_get_contents(PATH . '/CoreExt/AiTools/Project/ProjectAi.php'), 'const SERVER_RELEASE') === 1, 'One project constant');
check(!str_contains(file_get_contents($r->getFileName()), 'const SERVER_VERSION'), 'No second transport version');
echo 'ReleaseCatalogContractRegression: PASS (' . $release . ")\n";
