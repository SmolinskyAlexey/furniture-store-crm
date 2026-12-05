<?php
declare(strict_types=1);

$configPath = $argv[1] ?? __DIR__ . '/api-smoke.json';
if (!is_file($configPath)) {
    fwrite(STDERR, "Configuration not found: {$configPath}\n");
    exit(1);
}

$config = json_decode((string)file_get_contents($configPath), true);
if (!is_array($config)) {
    fwrite(STDERR, "Configuration must contain a JSON object\n");
    exit(1);
}

$baseUrl = rtrim((string)($config['base_url'] ?? ''), '/');
$authKey = (string)($config['auth_key_agent'] ?? '');
$verifySsl = (bool)($config['verify_ssl'] ?? true);
if ($baseUrl === '') {
    fwrite(STDERR, "base_url is required\n");
    exit(1);
}

function apiRequest(string $baseUrl, string $path, array $payload = [], string $authKey = ''): array
{
    global $verifySsl;

    $headers = ['Content-Type: application/json'];
    if ($authKey !== '') {
        $headers[] = 'Auth-Key: ' . $authKey;
    }

    $handle = curl_init($baseUrl . $path);
    curl_setopt_array($handle, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
        CURLOPT_SSL_VERIFYPEER => $verifySsl,
        CURLOPT_SSL_VERIFYHOST => $verifySsl ? 2 : 0,
        CURLOPT_TIMEOUT => 30,
    ]);

    $body = curl_exec($handle);
    $result = [
        'code' => (int)curl_getinfo($handle, CURLINFO_RESPONSE_CODE),
        'body' => (string)$body,
        'json' => json_decode((string)$body, true),
        'error' => curl_error($handle),
    ];
    curl_close($handle);

    return $result;
}

function checkApiCase(string $name, bool $passed, array $response): bool
{
    echo ($passed ? '[OK] ' : '[FAIL] ') . $name . PHP_EOL;
    if ($passed) {
        return true;
    }

    if (($response['error'] ?? '') !== '') {
        echo '  curl: ' . $response['error'] . PHP_EOL;
    }
    echo '  HTTP: ' . ($response['code'] ?? '-') . PHP_EOL;
    echo '  body: ' . substr((string)($response['body'] ?? ''), 0, 500) . PHP_EOL;
    return false;
}

$failures = 0;
$search = (string)($config['sample_search'] ?? 'test');

$response = apiRequest($baseUrl, '/api/catalog/search/', ['search' => $search]);
$failures += checkApiCase('catalog search without authentication is rejected', ($response['json']['status'] ?? '') === 'error', $response) ? 0 : 1;

$response = apiRequest($baseUrl, '/api/catalog/search/', ['search' => $search], (string)($config['bad_auth_key'] ?? 'bad-key'));
$failures += checkApiCase('catalog search with invalid key is rejected', ($response['json']['status'] ?? '') === 'error', $response) ? 0 : 1;

if ($authKey === '' || str_starts_with($authKey, 'PUT_')) {
    echo "[SKIP] Authorized read checks require auth_key_agent\n";
    exit($failures > 0 ? 1 : 0);
}

$warehouseId = (int)($config['sample_warehouse_id'] ?? 0);
$response = apiRequest($baseUrl, '/api/catalog/search/', [
    'search' => $search,
    'warehouse_id' => $warehouseId,
    'page_size' => 3,
], $authKey);
$failures += checkApiCase('authorized catalog search', ($response['json']['status'] ?? '') === 'ok' && isset($response['json']['list']), $response) ? 0 : 1;

$productId = (int)($config['sample_product_id'] ?? 0);
if ($productId > 0) {
    $response = apiRequest($baseUrl, "/api/catalog/get/{$productId}/", [], $authKey);
    $failures += checkApiCase('authorized catalog get', ($response['json']['status'] ?? '') === 'ok' && isset($response['json']['product']), $response) ? 0 : 1;
}

$stockPayload = ['product_id' => $productId, 'warehouse_id' => $warehouseId];
foreach (['sample_sku' => 'sku', 'sample_barcode' => 'barcode'] as $configField => $payloadField) {
    if (($config[$configField] ?? '') !== '') {
        $stockPayload[$payloadField] = (string)$config[$configField];
    }
}
$response = apiRequest($baseUrl, '/api/catalog/stock-check/', $stockPayload, $authKey);
$failures += checkApiCase('authorized stock check', ($response['json']['status'] ?? '') === 'ok' && isset($response['json']['matches']), $response) ? 0 : 1;

exit($failures > 0 ? 1 : 0);
