<?php
declare(strict_types=1);

define('PATH', dirname(__DIR__));

spl_autoload_register(function (string $className): void {
    $classPath = str_replace('\\', '/', $className);
    foreach ([PATH . '/', PATH . '/vendor/', PATH . '/php_libs/'] as $base) {
        if (file_exists($base . $classPath . '.php')) {
            require_once $base . $classPath . '.php';
            return;
        }
    }
});

function check(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

check(class_exists(\Services\ExportDriverService::class), 'ExportDriverService missing');
check(class_exists(\Controllers\Export::class), 'Export controller missing');

$drivers = \Services\ExportDriverService::getDrivers();
foreach (['avito', 'yml', 'yml_light', 'shopify_csv', 'shopify_inventory_csv', 'shopify_export_prices'] as $driver) {
    check(isset($drivers[$driver]), $driver . ' driver missing');
}

$options = \Services\ExportDriverService::getDriverOptionsHtml('shopify_csv');
check(strpos($options, 'value="shopify_csv" selected') !== false, 'Selected export driver option missing');
check(strpos($options, 'Avito XML') !== false, 'Avito driver option missing');

$filters = \Services\ExportDriverService::buildProductFilters('yml', ['category_id' => 12, 'ids' => [1, 2]]);
check(($filters['only_with_price'] ?? null) === 1, 'YML filter must require priced products');
check(($filters['category_id'] ?? null) === 12, 'Category filter missing');
check(($filters['ids'] ?? null) === [1, 2], 'Product ID filter missing');

check(\Services\ExportDriverService::normalizeChunkSize(-1) === \Services\ExportDriverService::DEFAULT_CHUNK_SIZE, 'Default chunk size mismatch');
check(\Services\ExportDriverService::normalizeChunkSize(999999) === \Services\ExportDriverService::MAX_CHUNK_SIZE, 'Maximum chunk size mismatch');
check(\Services\ExportDriverService::countChunks(1001, 500) === 3, 'Chunk count mismatch');

$avitoRow = \Services\ExportDriverService::normalizeProductRow('avito', [
    'id' => 7,
    'source_sku' => 'SKU-7',
    'source_name' => 'Chair',
    'price' => 42,
    'source_qnt' => 3,
]);
check(($avitoRow['title'] ?? '') === 'Chair | SKU-7', 'Avito normalized title mismatch');
check(($avitoRow['availability'] ?? '') === 'В наличии', 'Avito availability mismatch');

$shopifyRow = \Services\ExportDriverService::normalizeProductRow('shopify_csv', [
    'id' => 9,
    'source_sku' => 'SKU-9',
    'source_name' => 'Table',
    'source_price' => 81,
]);
check(($shopifyRow['handle'] ?? '') === 'id-9', 'Shopify handle mismatch');
check(($shopifyRow['status'] ?? '') === 'active', 'Shopify status mismatch');

$runResult = \Services\ExportDriverService::handleAjax(['action' => 'export_driver_run', 'export_driver' => 'yml']);
check(($runResult['ok'] ?? true) === false, 'Export execution must remain disabled');

$routes = \System\Router::getMainRules();
check(($routes['/export/']['controller'] ?? null) === \Controllers\Export::class, 'Export route missing');
check(($routes['/ajax/export/']['method'] ?? null) === 'ajax', 'Export AJAX route mismatch');

$template = file_get_contents(PATH . '/Tpl/export.php');
check(strpos((string)$template, 'name="export_driver"') !== false, 'Export template must expose driver selector');

echo "PASS: export driver regression\n";
