<?php
declare(strict_types=1);

namespace Models { class Shifts { public static $table_name = 'shifts'; } class Orders { public static $table_name = 'orders'; } class Warehouses { public static $table_name = 'warehouses'; } class Refunds { public static $table_name = 'return_items'; } class TeamUsers { public static $table_name = 'cp_users'; } }
namespace {
    require dirname(__DIR__) . '/Helpers/Reports.php';

    class TestSql {
        public array $queries = [];
        public function escape($v) { return addslashes((string)$v); }
        public function getFirstResult($q) { $this->queries[] = $q; return ['total' => '1', 'count' => '1']; }
        public function getAllResults($q) { $this->queries[] = $q; return []; }
    }
    function check(bool $ok, string $message): void { if (!$ok) throw new RuntimeException('FAIL: ' . $message); }

    $SQL = new TestSql();

    // Остатки: «Потенциальная выручка» = цена × остаток, «Потенциальная прибыль» = (цена − закупка) × остаток
    \Helpers\Reports::getStockRetailValue();
    \Helpers\Reports::getStockPotentionalProfit();
    \Helpers\Reports::getStockCostValue();
    check(str_contains($SQL->queries[0], 'SUM(p.price * r.qty)') && !str_contains($SQL->queries[0], 'source_price'), 'retail value is price * qty');
    check(str_contains($SQL->queries[1], '(p.price-p.source_price) * r.qty'), 'potential profit is margin * qty');
    check(str_contains($SQL->queries[2], 'SUM(p.source_price * r.qty)'), 'cost is source_price * qty');

    // «Дата по» без времени включает весь последний день
    check(\Helpers\Reports::endOfDay('2026-10-31') === '2026-10-31 23:59:59', 'date-only end of period covers the whole day');
    check(\Helpers\Reports::endOfDay('2026-10-31 10:00:00') === '2026-10-31 10:00:00', 'explicit time kept');
    $SQL->queries = [];
    \Helpers\Reports::getOrdersCount('2026-10-01', '2026-10-31');
    \Helpers\Reports::getCompanyProfit('2026-10-01', '2026-10-31');
    \Helpers\Reports::getTopProducts('2026-10-01', '2026-10-31');
    foreach ($SQL->queries as $q) {
        check(str_contains($q, "AND '2026-10-31 23:59:59'"), 'period end includes last day: ' . $q);
    }

    // Салон заказа: смена с реальным салоном главнее; общая смена (ONE_WH_IN_SHIFT, shifts.warehouse_id = 0) и отсутствие смены -> orders.warehouse_id
    $expr = 'IF(shifts.warehouse_id > 0, shifts.warehouse_id, orders.warehouse_id)';
    check(\Helpers\Reports::orderWarehouseExpr('orders', 'shifts') === $expr, 'warehouse expression');
    $cond = \Helpers\Reports::orderWarehouseCondition('orders', 3);
    check($cond === "(orders.shift_id IN (SELECT id FROM shifts WHERE warehouse_id = 3) OR (orders.warehouse_id = 3 AND NOT EXISTS (SELECT 1 FROM shifts AS wh_shift WHERE wh_shift.id = orders.shift_id AND wh_shift.warehouse_id > 0)))", 'warehouse condition: ' . $cond);
    // shift_id IS NULL / несуществующая смена не должны терять fallback на orders.warehouse_id (NOT IN давал NULL)
    check(!str_contains($cond, 'NOT IN'), 'warehouse condition must not use NOT IN (NULL shift_id)');
    // Возвраты: менеджер берётся из заказа возврата, а не отбрасывается
    $SQL->queries = [];
    \Helpers\Reports::getReturnsPercent('2026-10-01', '2026-10-31', 3, 7);
    $rq = end($SQL->queries);
    check(str_contains($rq, 'return_items') && str_contains($rq, 'order_id IN (SELECT id FROM orders WHERE manager_id = 7)') && str_contains($rq, 'warehouse_id = \'3\''), 'returns percent filters returns by order manager: ' . $rq);
    $SQL->queries = [];
    \Helpers\Reports::getReturnsPercent('2026-10-01', '2026-10-31');
    check(!str_contains(end($SQL->queries), 'manager_id'), 'returns percent without manager has no manager condition');
    check(str_contains(\Helpers\Reports::orderWarehouseCondition('o', "3' OR '1'='1"), 'warehouse_id = 3)') && !str_contains(\Helpers\Reports::orderWarehouseCondition('o', "3' OR '1'='1"), "'"), 'warehouse id is cast to int');

    // ТОП Салоны: общая смена (0), старая смена с салоном (через IF) и заказ без смены (LEFT JOIN) не теряются
    $SQL->queries = [];
    \Helpers\Reports::getTopByRevenue('2026-10-01', '2026-10-31');
    $q = $SQL->queries[0];
    check(str_contains($q, "SELECT $expr AS warehouse_id") && str_contains($q, "ON $expr = warehouses.id") && str_contains($q, "GROUP BY $expr"), 'top warehouses use order warehouse expression: ' . $q);
    check(str_contains($q, 'LEFT JOIN shifts AS shifts ON orders.shift_id = shifts.id') && !str_contains($q, 'ON shifts.warehouse_id = warehouses.id'), 'shift join does not drop orders');
    check(str_contains($q, "AND '2026-10-31 23:59:59'") && str_contains($q, 'orders.isMarkedForDeletion = 0'), 'top warehouses keep period end and deleted filter');

    // Фильтр по конкретному салону во всех метриках одинаков и без интерфейса к shifts.warehouse_id напрямую
    $SQL->queries = [];
    \Helpers\Reports::getOrdersCount('2026-10-01', '2026-10-31', 3);
    \Helpers\Reports::getTotalStockPurchaseValue('2026-10-01', '2026-10-31', 3);
    \Helpers\Reports::getCompanyProfit('2026-10-01', '2026-10-31', 3);
    check(count($SQL->queries) === 3, 'three metric queries');
    foreach (['orders', 'orders', 'o'] as $i => $alias) {
        $q = $SQL->queries[$i];
        check(str_contains($q, \Helpers\Reports::orderWarehouseCondition($alias, 3)), "metric $i filters by order warehouse: " . $q);
        check(!str_contains($q, "warehouse_id = '3'") && str_contains($q, "AND '2026-10-31 23:59:59'"), "metric $i has no plain shift filter and keeps period end");
    }
    // Без выбранного салона условие по салону не добавляется
    $SQL->queries = [];
    \Helpers\Reports::getOrdersCount('2026-10-01', '2026-10-31');
    check(!str_contains($SQL->queries[0], 'shifts'), 'no warehouse condition without a selected warehouse');
    // Менеджер и салон работают вместе
    $SQL->queries = [];
    \Helpers\Reports::getOrdersCount('2026-10-01', '2026-10-31', 3, 7);
    check(str_contains($SQL->queries[0], "manager_id = '7'") && str_contains($SQL->queries[0], 'orders.warehouse_id = 3'), 'warehouse and manager filters combine');

    // Блоки страницы /reports/ учитывают салон (и менеджера) так же, как карточки
    $cond3 = fn(string $alias) => \Helpers\Reports::orderWarehouseCondition($alias, 3);
    $SQL->queries = [];
    \Helpers\Reports::getTopManagers('2026-10-01', '2026-10-31', 3, 7);
    \Helpers\Reports::getTopByRevenue('2026-10-01', '2026-10-31', 3, 7);
    \Helpers\Reports::getTopProducts('2026-10-01', '2026-10-31', 3, 7);
    check(count($SQL->queries) === 3, 'three top queries');
    foreach (['orders', 'orders', 'o'] as $i => $alias) {
        $q = $SQL->queries[$i];
        check(str_contains($q, $cond3($alias)), "top block $i filters by order warehouse: " . $q);
        check(str_contains($q, "$alias.manager_id = 7") && str_contains($q, "AND '2026-10-31 23:59:59'"), "top block $i filters by manager and keeps period end");
    }
    // Без выбранного салона и менеджера топы остаются общими
    $SQL->queries = [];
    \Helpers\Reports::getTopManagers('2026-10-01', '2026-10-31');
    \Helpers\Reports::getTopByRevenue('2026-10-01', '2026-10-31');
    \Helpers\Reports::getTopProducts('2026-10-01', '2026-10-31');
    foreach ($SQL->queries as $i => $q) {
        check(!preg_match('/manager_id = \d/', $q) && !str_contains($q, 'SELECT id FROM shifts'), "top block $i is unfiltered without selection: " . $q);
    }
    // Остатки: салон ограничивает текущие остатки склада, дата не применяется
    $SQL->queries = [];
    \Helpers\Reports::getStockCostValue(3);
    \Helpers\Reports::getStockRetailValue(3);
    \Helpers\Reports::getStockPotentionalProfit(3);
    \Helpers\Reports::getStockCostValue();
    check(count($SQL->queries) === 4, 'four stock queries');
    foreach ([0, 1, 2] as $i) {
        check(str_ends_with($SQL->queries[$i], 'WHERE r.warehouse_id = 3') && !str_contains($SQL->queries[$i], 'created_at'), "stock $i limited to warehouse without date: " . $SQL->queries[$i]);
    }
    check(!str_contains($SQL->queries[3], 'WHERE'), 'stock without warehouse is total');
    check(\Helpers\Reports::stockWarehouseWhere("3 OR 1=1") === ' WHERE r.warehouse_id = 3', 'stock warehouse id cast to int');
    // Контроллер передаёт салон и менеджера во все блоки
    $ctrl = file_get_contents(dirname(__DIR__) . '/Controllers/Reports.php');
    foreach (['getTopManagers', 'getTopByRevenue', 'getTopProducts'] as $fn) {
        check(str_contains($ctrl, "$fn(\$date_from, \$date_to, \$warehouse_id, \$manager_id)"), "controller passes filters to $fn");
    }
    foreach (['getStockCostValue', 'getStockRetailValue', 'getStockPotentionalProfit'] as $fn) {
        check(str_contains($ctrl, "$fn(\$warehouse_id)"), "controller passes warehouse to $fn");
    }

    // Список заказов (Models/Orders) использует то же условие
    $ordersSrc = file_get_contents(dirname(__DIR__) . '/Models/Orders.php');
    check(str_contains($ordersSrc, "\Helpers\Reports::orderWarehouseCondition('orders', \$v)") && !str_contains($ordersSrc, 'shift_id IN (SELECT id FROM shifts WHERE warehouse_id'), 'orders list uses shared warehouse condition');

    // Подписи фильтров дат
    $src = file_get_contents(dirname(__DIR__) . '/Controllers/Reports.php');
    check(str_contains($src, "'Дата с'") && str_contains($src, "'Дата по'") && str_contains($src, '"title" => $titleFrom'), 'date filters have readable titles');

    echo "PASS: stock revenue/profit formulas, inclusive period end, date filter titles\n";
}
