<?php

declare(strict_types=1);

if (!defined('PATH')) {
    define('PATH', dirname(__DIR__, 3));
}

spl_autoload_register(static function (string $class): void {
    $file = PATH . '/' . str_replace('\\', '/', $class) . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});

use CoreExt\AiTools\Project\ProjectAi;

function furniture_ai_catalog_assert(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

\System\Auth::$auth_api = ['id' => 7, 'tech_name' => 'AgentAI', 'can_get_list' => 1];
$kernel = ProjectAi::kernel();
$context = ProjectAi::context('mcp');
$allowedNames = array_column($kernel->toolDefinitions($context, 'mcp', 'mcp'), 'name');
$agentApiNames = array_column($kernel->toolDefinitions(ProjectAi::context('agent_api'), 'agent_api', 'gateway'), 'name');

furniture_ai_catalog_assert(in_array('getContext', $allowedNames, true), 'getContext must stay available');
furniture_ai_catalog_assert(in_array('getCapabilities', $allowedNames, true), 'getCapabilities must stay available');
furniture_ai_catalog_assert(in_array('catalog_search', $allowedNames, true), 'catalog_search must be visible with can_get_list');
sort($allowedNames);
sort($agentApiNames);
furniture_ai_catalog_assert($allowedNames === $agentApiNames, 'MCP and direct AgentAI API must discover the same business catalog');

$invalid = $kernel->dispatch('catalog_search', ['unknown' => 1], $context);
furniture_ai_catalog_assert(($invalid['error']['code'] ?? '') === 'INVALID_INPUT', 'input schema must run before the handler');

\System\Auth::$auth_api = ['id' => 8, 'tech_name' => 'AgentAI', 'can_get_list' => 0];
$deniedContext = ProjectAi::context('mcp');
$deniedNames = array_column($kernel->toolDefinitions($deniedContext, 'mcp', 'mcp'), 'name');
$denied = $kernel->dispatch('catalog_search', [], $deniedContext);

furniture_ai_catalog_assert(!in_array('catalog_search', $deniedNames, true), 'catalog_search must be hidden without can_get_list');
furniture_ai_catalog_assert(($denied['error']['code'] ?? '') === 'CAPABILITY_NOT_AVAILABLE', 'hidden catalog_search must not dispatch');

echo "Furniture CatalogContractRegression: PASS\n";
