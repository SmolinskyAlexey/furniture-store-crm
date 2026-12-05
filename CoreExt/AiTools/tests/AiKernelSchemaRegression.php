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

use CoreExt\AiTools\Core\AiKernel;

function ai_kernel_schema_assert(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$kernel = new AiKernel(['register_capabilities' => false]);
$kernel->registerTool([
    'name' => 'schema_probe',
    'title' => 'Schema probe',
    'description' => 'Regression-only schema validation probe.',
    'input_schema' => [
        'type' => 'object',
        'required' => ['value'],
        'additionalProperties' => false,
        'properties' => [
            'value' => ['oneOf' => [['type' => 'string'], ['type' => 'integer']]],
            'optional_note' => ['type' => 'string'],
        ],
    ],
    'output_schema' => ['type' => 'object', 'additionalProperties' => true],
    'risk' => ['class' => 'safe_read', 'confirmation' => 'none'],
    'annotations' => ['readOnlyHint' => true, 'destructiveHint' => false, 'idempotentHint' => true, 'openWorldHint' => false],
    'handler' => static fn (array $arguments): array => ['data' => $arguments],
]);
$kernel->inject('project', static fn (AiKernel $_kernel): null => null);
$kernel->freeze();

$success = $kernel->dispatch('schema_probe', ['value' => 42, 'optional_note' => null], ['request_id' => 'schema-probe']);
ai_kernel_schema_assert(($success['ok'] ?? false) === true, 'Integer oneOf branch and optional null must validate');
$failure = $kernel->dispatch('schema_probe', ['value' => []], ['request_id' => 'schema-probe']);
ai_kernel_schema_assert(($failure['ok'] ?? true) === false, 'Invalid oneOf value must fail validation');

echo "AiKernelSchemaRegression: PASS\n";
