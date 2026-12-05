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

use CoreExt\AiTools\Core\AiIntrospection;
use CoreExt\AiTools\Core\AiKernel;
use CoreExt\AiTools\Core\WritePolicy;
use CoreExt\AiTools\Execution\MachineError;

function core_conformance_assert(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$kernel = new AiKernel();
$kernel->registerTool([
    'name' => 'core_conformance_probe',
    'title' => 'Core conformance probe',
    'description' => 'Regression-only transport-neutral error probe.',
    'input_schema' => ['type' => 'object', 'additionalProperties' => false],
    'output_schema' => ['type' => 'object', 'additionalProperties' => true],
    'risk' => ['class' => 'safe_read', 'confirmation' => 'none'],
    'annotations' => ['readOnlyHint' => true, 'destructiveHint' => false, 'idempotentHint' => true, 'openWorldHint' => false],
    'handler' => static function (): array {
        throw new MachineError(MachineError::EXTERNAL_SERVICE_ERROR, 'Provider is temporarily unavailable', ['provider' => 'fixture'], true);
    },
]);
$kernel->inject('project', static fn (AiKernel $_kernel): null => null);
$kernel->freeze();

$capabilities = $kernel->toolDefinition(AiIntrospection::CAPABILITIES_TOOL);
core_conformance_assert(($capabilities['publication']['kind'] ?? '') === 'business_data', 'Introspection publication must remain transport-neutral business data');
core_conformance_assert(($capabilities['publication']['http_action']['path'] ?? '') === '/api/gpt-actions/capabilities/', 'Capabilities publication path must remain stable');

$result = $kernel->dispatch('core_conformance_probe', [], ['request_id' => 'req_core_conformance']);
core_conformance_assert(($result['ok'] ?? true) === false, 'Machine error must produce an execution failure');
core_conformance_assert(($result['error']['code'] ?? '') === MachineError::EXTERNAL_SERVICE_ERROR, 'Machine code must survive the kernel boundary');
core_conformance_assert(($result['error']['retryable'] ?? false) === true, 'Machine retryability must survive the kernel boundary');
core_conformance_assert(($result['error']['details']['provider'] ?? '') === 'fixture', 'Machine details must survive the kernel boundary');

$blocked = WritePolicy::deniedInputFields(['id' => 1, 'name' => 'Allowed'], WritePolicy::systemDenyFields());
core_conformance_assert($blocked === ['id'], 'WritePolicy must block system-owned fields without blocking domain fields');

echo "CoreConformanceRegression: PASS\n";
