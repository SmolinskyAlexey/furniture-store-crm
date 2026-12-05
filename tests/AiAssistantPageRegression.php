<?php
declare(strict_types=1);

// "ИИ-помощник" page: access per role mirrors the OAuth grants; the page escapes data and revokes through /mcp/connections/.
define('PATH', dirname(__DIR__));
require PATH . '/Controllers/_Base_.php';
require PATH . '/Controllers/AiAssistant.php';

function check(bool $ok, string $message): void { if (!$ok) throw new RuntimeException('FAIL: ' . $message); }

$access = [\Controllers\AiAssistant::class, 'access'];
check($access(['isRootAdmin' => '1', 'warehouse_id' => 0], '') === ['role' => 'root', 'store' => '', 'orders' => true, 'cash' => true], 'root reads every store with cash');
check($access(['isWarehouseAdmin' => '1', 'warehouse_id' => 4], 'Салон') === ['role' => 'store_admin', 'store' => 'Салон', 'orders' => true, 'cash' => true], 'store admin reads own store with cash');
check($access(['isWarehouseAdmin' => '0', 'warehouse_id' => 4], 'Салон') === ['role' => 'seller', 'store' => 'Салон', 'orders' => true, 'cash' => false], 'seller reads own orders without cash');
check($access(['isWarehouseAdmin' => '1', 'warehouse_id' => 0], '') === ['role' => 'catalog', 'store' => '', 'orders' => false, 'cash' => false], 'no store means catalog only');

function render(array $data): string
{
	ob_start();
	require PATH . '/Tpl/ai_assistant.php';
	return (string)ob_get_clean();
}

$hostile = '"><script>alert(1)</script>';
$html = render([
	'endpoint' => 'https://crm.example/api/mcp/',
	'access' => ['role' => 'seller', 'store' => $hostile, 'orders' => true, 'cash' => false],
	'connections' => [['id' => str_repeat('a', 43), 'client' => 'Claude', 'created_at' => 1764950400, 'expires_at' => 1767542400]],
	'connections_error' => false,
	'nonce' => 'nonce"x',
]);
check(!str_contains($html, '<script>alert(1)'), 'store name is escaped');
check(str_contains($html, 'data-copy="https://crm.example/api/mcp/"'), 'endpoint is offered for copying');
check(str_contains($html, 'action="/mcp/connections/"') && str_contains($html, 'name="nonce" value="nonce&quot;x"'), 'revoke posts to the OAuth endpoint with the escaped nonce');
check(str_contains($html, '05.12.2025 18:00'), 'connection time is shown in Kyiv time');
check(str_contains($html, 'Касса доступна администраторам салонов') && str_contains($html, 'class="is-off"><b>Касса'), 'seller sees cash as unavailable');

$html = render(['endpoint' => '', 'access' => ['role' => 'catalog', 'store' => '', 'orders' => false, 'cash' => false],
	'connections' => [], 'connections_error' => false, 'nonce' => 'n']);
check(str_contains($html, 'Адрес подключения не настроен') && str_contains($html, 'Подключений пока нет'), 'empty states are explained');
check(str_contains($html, 'доступен только каталог') && !str_contains($html, 'Покажи заказ'), 'catalog-only account gets no order examples');

echo "PASS: AI assistant page access per role, escaping, revoke form and empty states\n";
