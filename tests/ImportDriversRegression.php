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

check(class_exists(\Services\ImportDriverService::class), 'ImportDriverService missing');

$drivers = \Services\ImportDriverService::getDrivers();
foreach (['crm_excel_stock', 'yml', 'avito_xml', 'import_shopify'] as $driver) {
    check(isset($drivers[$driver]), $driver . ' driver missing');
}

check(\Services\ImportDriverService::isPreviewDriver('yml'), 'YML must be a preview driver');
check(!\Services\ImportDriverService::isPreviewDriver(\Services\ImportDriverService::DEFAULT_DRIVER), 'Default CRM import must stay mutating');

$options = \Services\ImportDriverService::getDriverOptionsHtml('avito_xml');
check(strpos($options, 'value="avito_xml" selected') !== false, 'Selected import driver option missing');
check(strpos($options, 'Shopify CSV') !== false, 'Shopify driver option missing');

$controller = file_get_contents(PATH . '/Controllers/Import.php');
check(strpos((string)$controller, 'ImportDriverService::handleUploadedPreview') !== false, 'Import controller must delegate preview drivers');

$template = file_get_contents(PATH . '/Tpl/import.php');
check(strpos((string)$template, 'name="import_driver"') !== false, 'Import template must expose driver selector');

function previewUploadedFile(string $driver, string $filename, string $content): array
{
    $temporaryPath = tempnam(sys_get_temp_dir(), 'crm_import_driver_');
    if ($temporaryPath === false) {
        throw new RuntimeException('Unable to create import fixture');
    }

    file_put_contents($temporaryPath, $content);
    try {
        return \Services\ImportDriverService::handleUploadedPreview(
            ['import_driver' => $driver],
            ['import_file' => ['name' => $filename, 'tmp_name' => $temporaryPath, 'error' => UPLOAD_ERR_OK]]
        );
    } finally {
        unlink($temporaryPath);
    }
}

$yml = previewUploadedFile('yml', 'feed.xml', '<?xml version="1.0"?><yml_catalog><shop><categories><category id="10">Chairs</category></categories><offers><offer id="p1"><name>Chair</name><vendorCode>SKU-1</vendorCode><price>12.5</price><categoryId>10</categoryId><quantity>3</quantity><vendor>Brand</vendor><picture>https://example.test/a.jpg</picture></offer></offers></shop></yml_catalog>');
check(($yml['ok'] ?? false) === true, 'YML preview failed');
check(($yml['rows_all'] ?? 0) === 1, 'YML row count mismatch');
check(($yml['rows_preview'][0]['source_sku'] ?? '') === 'SKU-1', 'YML SKU mismatch');

$avito = previewUploadedFile('avito_xml', 'avito.xml', '<?xml version="1.0"?><Ads><Ad><Id>A-1</Id><Title>Chair Avito</Title><Price>20</Price><Category>Furniture</Category><Images><Image url="https://example.test/a.jpg"/></Images></Ad></Ads>');
check(($avito['ok'] ?? false) === true, 'Avito preview failed');
check(($avito['rows_preview'][0]['source_name'] ?? '') === 'Chair Avito', 'Avito title mismatch');

$shopify = previewUploadedFile('import_shopify', 'shopify.csv', "Handle,Title,Variant SKU,Variant Price,Status,Image Src\nid-7,Chair Shopify,SKU-7,33,active,https://example.test/s.jpg\n");
check(($shopify['ok'] ?? false) === true, 'Shopify preview failed');
check(($shopify['rows_preview'][0]['publication_status'] ?? '') === 'active', 'Shopify status mismatch');

echo "PASS: import driver regression\n";
