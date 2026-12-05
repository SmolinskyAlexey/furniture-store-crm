<?php

namespace Helpers;

class Reports {
	
	
	// 📦 Методы для статистики заказов
	/**
	 * Конец периода «Дата по»: дата без времени включает весь последний день (раньше заказы за него отбрасывались).
	 */
	public static function endOfDay($date_to)
	{
		return is_string($date_to) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_to) ? $date_to . ' 23:59:59' : $date_to;
	}

	/**
	 * Салон заказа. Смена с реальным салоном (shifts.warehouse_id > 0) главнее; при общей смене
	 * (ONE_WH_IN_SHIFT, с 25.03.2026 shifts.warehouse_id = 0) и при отсутствии смены берётся orders.warehouse_id.
	 * Для JOIN-запросов: смена присоединена как $shifts.
	 */
	public static function orderWarehouseExpr(string $orders = 'orders', string $shifts = 'shifts'): string
	{
		return "IF($shifts.warehouse_id > 0, $shifts.warehouse_id, $orders.warehouse_id)";
	}

	/**
	 * Условие «заказ принадлежит салону» без JOIN (подзапросы к shifts), те же правила, что в orderWarehouseExpr.
	 */
	public static function orderWarehouseCondition(string $orders, $warehouse_id): string
	{
		$id = (int)$warehouse_id;
		// NOT EXISTS, а не NOT IN: при shift_id IS NULL или несуществующей смене NOT IN даёт NULL и fallback теряется
		return "($orders.shift_id IN (SELECT id FROM shifts WHERE warehouse_id = $id)"
			. " OR ($orders.warehouse_id = $id AND NOT EXISTS (SELECT 1 FROM shifts AS wh_shift WHERE wh_shift.id = $orders.shift_id AND wh_shift.warehouse_id > 0)))";
	}

	public static function getOrdersCount($date_from, $date_to, $warehouse_id = null, $manager_id = null): int {
	    global $SQL;
	    
	    // Формируем массив условий
	    $where = [];
	    
	    // Условие для исключения удаленных записей
	    $where[] = "isMarkedForDeletion = 0";
	    
	    // Проверяем, что даты не пустые и валидные
	    if (!empty($date_from) && !empty($date_to)) {
	        // Предполагаем, что даты в формате, пригодном для SQL (например, YYYY-MM-DD HH:MM:SS)
	        $date_from = $SQL->escape($date_from);
	        $date_to = self::endOfDay($SQL->escape($date_to));
	        $where[] = "created_at BETWEEN '$date_from' AND '$date_to'";
	    }
	    // Условие для warehouse_id, если передан
	    if ($warehouse_id) {
	        $where[] = self::orderWarehouseCondition('orders', $warehouse_id);
	    }
	    
	    // Условие для manager_id, если передан
	    if ($manager_id) {
	        $where[] = "manager_id = '" . $SQL->escape($manager_id) . "'";
	    }
	    
	    // Формируем SQL-запрос
	    $query = "SELECT COUNT(*) as count FROM orders";
	    
	    // Добавляем условия, если они есть
	    if (!empty($where)) {
	        $query .= " WHERE " . implode(" AND ", $where);
	    }
	    // Выполняем запрос и возвращаем результат
	    $result = $SQL->getFirstResult($query);
	    
	    return (int) ($result["count"] ?? 0);
	}

	public static function getTotalStockPurchaseValue($date_from, $date_to, $warehouse_id = null, $manager_id = null): float {
	    global $SQL;
	    
	    // Формируем массив условий
	    $where = [];
	    
	    // Условие для исключения удаленных записей
	    $where[] = "isMarkedForDeletion = 0";
	    
	    // Проверяем, что даты не пустые и валидные
	    if (!empty($date_from) && !empty($date_to)) {
	        $date_from = $SQL->escape($date_from);
	        $date_to = self::endOfDay($SQL->escape($date_to));
	        $where[] = "created_at BETWEEN '$date_from' AND '$date_to'";
	    }
	    
	    // Условие для warehouse_id, если передан
	    if ($warehouse_id) {
	        $where[] = self::orderWarehouseCondition('orders', $warehouse_id);
	    }
	    
	    // Условие для manager_id, если передан
	    if ($manager_id) {
	        $where[] = "manager_id = '" . $SQL->escape($manager_id) . "'";
	    }
	    
	    // Формируем SQL-запрос
	    $query = "SELECT SUM(total_amount_income) as total FROM orders";
	    
	    // Добавляем условия, если они есть
	    if (!empty($where)) {
	        $query .= " WHERE " . implode(" AND ", $where);
	    }
	    
	    // Выполняем запрос и возвращаем результат
	    $result = $SQL->getFirstResult($query);
	    
	    return (float) ($result["total"] ?? 0.0);
	}

	public static function getOverheadsValue($date_from, $date_to, $warehouse_id = null, $manager_id = null): float {
	    global $SQL;
	    
	    // Отчёт относится к дате фактического расхода, а не к дате документа.
	    $where = [];
	    
	    if (!empty($date_from)) {
	        $where[] = "COALESCE(`actual_expense_date`, DATE(`created_at`)) >= '" . $SQL->escape($date_from) . "'";
	    }
	    if (!empty($date_to)) {
	        $where[] = "COALESCE(`actual_expense_date`, DATE(`created_at`)) <= '" . $SQL->escape($date_to) . "'";
	    }
	    
	    // Склад хранится прямо в записи расхода
	    if ($warehouse_id) {
	        $where[] = "`warehouse_id` = " . (int)$warehouse_id;
	    }
	    
	    // Менеджер, создавший запись (заполняется с момента исправления; старые записи без менеджера)
	    if ($manager_id) {
	        $where[] = "`manager_id` = " . (int)$manager_id;
	    }
	    
	    $query = "SELECT SUM(amount) as total FROM overhead_expenses";
	    
	    if (!empty($where)) {
	        $query .= " WHERE " . implode(" AND ", $where);
	    }
	    
	    $result = $SQL->getFirstResult($query);
	    
	    return (float) ($result["total"] ?? 0.0);
	}

	public static function getCompanyProfit($date_from, $date_to, $warehouse_id = null, $manager_id = null): float {
	    global $SQL;
	    
	    // Формируем массив условий
	    $where = [];
	    
	    // Условие для исключения удаленных записей
	    $where[] = "o.isMarkedForDeletion = 0";
	    
	    // Проверяем, что даты не пустые и валидные
	    if (!empty($date_from) && !empty($date_to)) {
	        $date_from = $SQL->escape($date_from);
	        $date_to = self::endOfDay($SQL->escape($date_to));
	        $where[] = "o.created_at BETWEEN '$date_from' AND '$date_to'";
	    }
	    
	    // Условие для warehouse_id, если передан
	    if ($warehouse_id) {
	        $where[] = self::orderWarehouseCondition('o', $warehouse_id);
	    }
	    
	    // Условие для manager_id, если передан
	    if ($manager_id) {
	        $where[] = "o.manager_id = '" . $SQL->escape($manager_id) . "'";
	    }
	    
	    // Формируем SQL-запрос
	    $query = "SELECT SUM(oi.quantity * (oi.price - p.source_price)) as total 
	              FROM order_items oi 
	              JOIN orders o ON oi.order_id = o.id 
	              JOIN products p ON oi.product_id = p.id";
	    
	    // Добавляем условия, если они есть
	    if (!empty($where)) {
	        $query .= " WHERE " . implode(" AND ", $where);
	    }
	    
	    // Выполняем запрос и получаем результат
	    $result = $SQL->getFirstResult($query);
	    
	    return (float) ($result['total'] ?? 0.0);
	}
		
		
		




	public static function getReturnsPercent($date_from, $date_to, $warehouse_id = null, $manager_id = null): float {
	    global $SQL;
	    
	    // Получаем общее количество заказов
	    $total_orders = self::getOrdersCount($date_from, $date_to, $warehouse_id, $manager_id);
	    
	    // Формируем массив условий для возвратов
	    $where = [];
	    
	    // Проверяем, что даты не пустые и валидные
	    if (!empty($date_from) && !empty($date_to)) {
	        $date_from = $SQL->escape($date_from);
	        $date_to = self::endOfDay($SQL->escape($date_to));
	        $where[] = "created_at BETWEEN '$date_from' AND '$date_to'";
	    }
	    
	    // Условие для warehouse_id, если передан
	    if ($warehouse_id) {
	        $where[] = "warehouse_id = '" . $SQL->escape($warehouse_id) . "'";
	    }
	    
	    // Менеджер возврата — менеджер заказа, к которому относится возврат (return_items.order_id)
	    if ($manager_id) {
	        $where[] = "order_id IN (SELECT id FROM orders WHERE manager_id = " . (int)$manager_id . ")";
	    }
	    
	    // Формируем SQL-запрос для подсчета возвратов
	    $query = "SELECT COUNT(*) as count FROM " . \Models\Refunds::$table_name;
	    
	    // Добавляем условия, если они есть
	    if (!empty($where)) {
	        $query .= " WHERE " . implode(" AND ", $where);
	    }
	    
	    // Выполняем запрос и получаем количество возвратов
	    $result = $SQL->getFirstResult($query);
	    $returned = (int) ($result["count"] ?? 0);
	    
	    // Вычисляем процент возвратов
	    return $total_orders > 0 ? round(($returned / $total_orders) * 100, 1) : 0.0;
	}
	
	
	
	// 📦 Остатки на складе: текущие остатки, дата отчёта не применяется; салон ограничивает stock_balances.warehouse_id
	public static function stockWarehouseWhere($warehouse_id): string
	{
		return $warehouse_id ? " WHERE r.warehouse_id = " . (int)$warehouse_id : "";
	}

	public static function getStockCostValue($warehouse_id = null): float {
	    global $SQL;
	    
	    // Формируем SQL-запрос
	    $query = "SELECT SUM(p.source_price * r.qty) as total 
	              FROM stock_balances r 
	              JOIN products p ON r.product_id = p.id" . self::stockWarehouseWhere($warehouse_id);
	    
	    // Выполняем запрос и получаем результат
	    $result = $SQL->getFirstResult($query);
	    
	    return (float) ($result['total'] ?? 0.0);
	}

	public static function getStockRetailValue($warehouse_id = null): float {
	    global $SQL;
	    
	    // Формируем SQL-запрос
	    $query = "SELECT SUM(p.price * r.qty) as total 
	              FROM stock_balances r 
	              JOIN products p ON r.product_id = p.id" . self::stockWarehouseWhere($warehouse_id);
	    
	    // Выполняем запрос и получаем результат
	    $result = $SQL->getFirstResult($query);
	    
	    return (float) ($result['total'] ?? 0.0);
	}
	
	public static function getStockPotentionalProfit($warehouse_id = null): float {
	    global $SQL;
	    
	    // Формируем SQL-запрос
	    $query = "SELECT SUM((p.price-p.source_price) * r.qty) as total 
	              FROM stock_balances r 
	              JOIN products p ON r.product_id = p.id" . self::stockWarehouseWhere($warehouse_id);
	    
	    // Выполняем запрос и получаем результат
	    $result = $SQL->getFirstResult($query);
	    
	    return (float) ($result['total'] ?? 0.0);
	}
	
	
	// 📊 Методы для топов
	public static function getTopManagers($date_from, $date_to, $warehouse_id = null, $manager_id = null): array {
	    global $SQL;
	    
	    // Формируем массив условий
	    $where = [];
	    
	    // Условие для исключения удаленных записей
	    $where[] = "".\Models\Orders::$table_name.".isMarkedForDeletion = 0";
	    
	    // Проверяем, что даты не пустые и валидные
	    if (!empty($date_from) && !empty($date_to)) {
	        $date_from = $SQL->escape($date_from);
	        $date_to = self::endOfDay($SQL->escape($date_to));
	        $where[] = "".\Models\Orders::$table_name.".created_at BETWEEN '$date_from' AND '$date_to'";
	    }
	    
	    // Салон и менеджер: те же условия, что в карточках
	    if ($warehouse_id) {
	        $where[] = self::orderWarehouseCondition(\Models\Orders::$table_name, $warehouse_id);
	    }
	    if ($manager_id) {
	        $where[] = \Models\Orders::$table_name . ".manager_id = " . (int)$manager_id;
	    }
	    
	    // Формируем SQL-запрос
	    $query = "SELECT ".\Models\Orders::$table_name.".manager_id, COUNT(*) as orders_count, SUM(orders.total_amount_income) as orders_sum, ".\Models\TeamUsers::$table_name.".name 
	              FROM ".\Models\Orders::$table_name." 
	              LEFT JOIN ".\Models\TeamUsers::$table_name." ON orders.manager_id = ".\Models\TeamUsers::$table_name.".id";
	    // Добавляем условия, если они есть
	    if (!empty($where)) {
	        $query .= " WHERE " . implode(" AND ", $where);
	    }
	    
	    // Добавляем группировку, сортировку и ограничение
	    $query .= " GROUP BY ".\Models\Orders::$table_name.".manager_id 
	                ORDER BY orders_sum DESC 
	                LIMIT 5";
	    
	    // Выполняем запрос и возвращаем результат
	    $result = $SQL->getAllResults($query);
	    
	    return $result ?: [];
	}

	public static function getTopByRevenue($date_from, $date_to, $warehouse_id = null, $manager_id = null): array {
	    global $SQL;
	    
	    // Формируем массив условий
	    $where = [];
	    
	    // Условие для исключения удаленных записей
	    $where[] = "" . \Models\Orders::$table_name . ".isMarkedForDeletion = 0";
	    
	    // Проверяем, что даты не пустые и валидные
	    if (!empty($date_from) && !empty($date_to)) {
	        $date_from = $SQL->escape($date_from);
	        $date_to = self::endOfDay($SQL->escape($date_to));
	        $where[] = "" . \Models\Orders::$table_name . ".created_at BETWEEN '$date_from' AND '$date_to'";
	    }
	    
	    // При выбранном салоне остаётся только он (как в карточках), менеджер ограничивает заказы
	    if ($warehouse_id) {
	        $where[] = self::orderWarehouseCondition(\Models\Orders::$table_name, $warehouse_id);
	    }
	    if ($manager_id) {
	        $where[] = \Models\Orders::$table_name . ".manager_id = " . (int)$manager_id;
	    }
	    
	    // Салон заказа: см. orderWarehouseExpr (общая смена с warehouse_id = 0 -> orders.warehouse_id)
	    $order_wh = self::orderWarehouseExpr(\Models\Orders::$table_name, \Models\Shifts::$table_name);

	    // Формируем SQL-запрос
	    $query = "SELECT $order_wh AS warehouse_id, warehouses.name, SUM(" . \Models\Orders::$table_name . ".total_amount_income) as Оборот
	              FROM " . \Models\Orders::$table_name . "
	              LEFT JOIN " . \Models\Shifts::$table_name . " AS " . \Models\Shifts::$table_name . " ON " . \Models\Orders::$table_name . ".shift_id = " . \Models\Shifts::$table_name . ".id
	              JOIN " . \Models\Warehouses::$table_name . " AS warehouses ON $order_wh = warehouses.id";

	    // Добавляем условия, если они есть
	    if (!empty($where)) {
	        $query .= " WHERE " . implode(" AND ", $where);
	    }

	    // Добавляем группировку, сортировку и ограничение
	    $query .= " GROUP BY $order_wh
	                ORDER BY Оборот DESC 
	                LIMIT 5";
	    
	    // Выполняем запрос и возвращаем результат
	    $result = $SQL->getAllResults($query);
	    
	    return $result ?: [];
	}

	public static function getTopProducts($date_from, $date_to, $warehouse_id = null, $manager_id = null): array {
	    global $SQL;
	    
	    // Формируем массив условий
	    $where = [];
	    
	    // Условие для исключения удаленных записей
	    $where[] = "o.isMarkedForDeletion = 0";
	    
	    // Проверяем, что даты не пустые и валидные
	    if (!empty($date_from) && !empty($date_to)) {
	        $date_from = $SQL->escape($date_from);
	        $date_to = self::endOfDay($SQL->escape($date_to));
	        $where[] = "o.created_at BETWEEN '$date_from' AND '$date_to'";
	    }
	    
	    // Салон и менеджер: те же условия, что в карточках
	    if ($warehouse_id) {
	        $where[] = self::orderWarehouseCondition('o', $warehouse_id);
	    }
	    if ($manager_id) {
	        $where[] = "o.manager_id = " . (int)$manager_id;
	    }
	    
	    // Формируем SQL-запрос
	    $query = "SELECT oi.product_id as product_id, p.name as name, SUM(oi.quantity * (oi.price - p.source_price)) as profit 
	              FROM order_items oi 
	              JOIN orders o ON oi.order_id = o.id 
	              JOIN products p ON oi.product_id = p.id";
	    
	    // Добавляем условия, если они есть
	    if (!empty($where)) {
	        $query .= " WHERE " . implode(" AND ", $where);
	    }
	    
	    // Добавляем группировку, сортировку и ограничение
	    $query .= " GROUP BY oi.product_id 
	                ORDER BY profit DESC 
	                LIMIT 5";
	    
	    // Выполняем запрос и возвращаем результат
	    $result = $SQL->getAllResults($query);
	    
	    return $result ?: [];
	}


	
	
	
	
}
