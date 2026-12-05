<?php
declare(strict_types=1);

// Карточки: время заказа не подменяется текущим, возврат находит свой заказ, итог заявки без сохранённой суммы считается.
require dirname(__DIR__) . '/Helpers/Processing/Dates.php';

function check(bool $ok, string $message): void { if (!$ok) throw new RuntimeException('FAIL: ' . $message); }

$root = dirname(__DIR__);

// Заказ: в поле уходит полная дата, форматирование сохраняет время
$card = file_get_contents($root . '/Tpl/cards/order_card.php');
check(!str_contains($card, 'date("d-m-Y",strtotime($data["created_at"]'), 'order card no longer drops the time');
$value = date("Y-m-d H:i:s", strtotime('15.11.2026 14:40') ?: time());
check(\Helpers\Processing\Dates::formatDateFromDb($value, 'd.m.Y H:i') === '15.11.2026 14:40', 'order time kept: ' . $value);

// Возврат: order_id из самого возврата, если не пришёл в запросе
$refunds = file_get_contents($root . '/Controllers/Refunds.php');
check(str_contains($refunds, "if (\$order_id <= 0 && !empty(\$data['order_id']))"), 'refund card falls back to its own order');

// Заявка поставщику: итог считается из позиций и услуг, если сумма не сохранена
$sr = file_get_contents($root . '/Tpl/cards/supplier_requests_card.php');
check(str_contains($sr, '$srTotal') && !str_contains($sr, '&nbsp;uah'), 'supplier request total computed, shown in ₴');
$data = ['total_amount_income' => null, 'products' => [['price' => '11675', 'quantity' => '1'], ['price' => '9705', 'quantity' => '2']], 'serv_delivery' => '300'];
preg_match('/<\?php\s*\/\/ Заявки, созданные из заказа.*?\?>/su', $sr, $m);
check(!empty($m[0]), 'total block found');
eval('?>' . $m[0]);
check((float)$srTotal === 11675 + 2 * 9705 + 300.0, 'total = items + services: ' . $srTotal);

echo "OK CardDisplayRegression\n";
