<?php

namespace Models;

class Reports {
	
	
	// 📦 Методы для статистики заказов
	public static function getOrdersCount($date_from, $date_to, $warehouse_id = null, $manager_id = null): int {
		
		return rand(0, 355);
		
		
		
		$q = static::query()
			->select("COUNT(*)")
			->where("isMarkedForDeletion = 0")
			->whereBetween("created_at", $date_from, $date_to);

		if ($warehouse_id) {
			$q->where("shift_id IN (SELECT id FROM shifts WHERE warehouse_id = ?)", [$warehouse_id]);
		}

		if ($manager_id) {
			$q->where("manager_id = ?", [$manager_id]);
		}

		return (int) $q->fetchColumn();
	}

	public static function getTotalStockPurchaseValue($date_from, $date_to, $warehouse_id = null, $manager_id = null): float {
		
		return rand(0, 355);
		
		
		$q = static::query()
			->select("SUM(total_amount_income)")
			->where("isMarkedForDeletion = 0")
			->whereBetween("created_at", $date_from, $date_to);

		if ($warehouse_id) {
			$q->where("shift_id IN (SELECT id FROM shifts WHERE warehouse_id = ?)", [$warehouse_id]);
		}

		if ($manager_id) {
			$q->where("manager_id = ?", [$manager_id]);
		}

		return (float) $q->fetchColumn();
	}

	public static function getOrdersProfit($date_from, $date_to, $warehouse_id = null, $manager_id = null): float {
		
		return rand(0, 355);
		
		
		$q = static::query()
			->select("SUM(total_amount_profit)")
			->where("isMarkedForDeletion = 0")
			->whereBetween("created_at", $date_from, $date_to);

		if ($warehouse_id) {
			$q->where("shift_id IN (SELECT id FROM shifts WHERE warehouse_id = ?)", [$warehouse_id]);
		}

		if ($manager_id) {
			$q->where("manager_id = ?", [$manager_id]);
		}

		return (float) $q->fetchColumn();
	}

	public static function getReturnsPercent($date_from, $date_to, $warehouse_id = null, $manager_id = null): float {
		
		return rand(0, 355);
		
		
		$total_orders = self::getCount($date_from, $date_to, $warehouse_id, $manager_id);

		$q = \DB::query()
			->select("COUNT(*)")
			->from("product_returns")
			->whereBetween("created_at", $date_from, $date_to);

		if ($warehouse_id) {
			$q->where("warehouse_id = ?", [$warehouse_id]);
		}

		if ($manager_id) {
			$q->where("manager_id = ?", [$manager_id]);
		}

		$returned = (int) $q->fetchColumn();

		return $total_orders > 0 ? round(($returned / $total_orders) * 100, 1) : 0;
	}
	
	
	
	// 📦 Остатки на складе
	public static function getStockCostValue(): float {
		
		//Закупочная стоимость
		
		return rand(0, 355);
		
		
		
		return \DB::query()
			->select("SUM(p.source_price * r.balance)")
			->from("remaining_goods_in_warehouses r")
			->join("products p ON r.good_id = p.id")
			->fetchColumn();
	}
	public static function getStockRetailValue(): float {
		
		//Потенциальная выручка
		
		return rand(0, 355);
		
		
		
		return \DB::query()
			->select("SUM(p.price * r.balance)")
			->from("remaining_goods_in_warehouses r")
			->join("products p ON r.good_id = p.id")
			->fetchColumn();
	}
	
	
	
	// 📊 Методы для топов
	public static function getTopManagers($date_from, $date_to): array {
		
		return [];
		
		
		return static::query()
			->select("manager_id, COUNT(*) as orders_count, SUM(total_amount_income) as orders_sum")
			->where("isMarkedForDeletion = 0")
			->whereBetween("created_at", $date_from, $date_to)
			->groupBy("manager_id")
			->orderBy("orders_sum", "DESC")
			->limit(5)
			->fetchAll("assoc");
	}

	public static function getTopByRevenue($date_from, $date_to): array {
		
		return [];
		
		
		return static::query()
			->select("shifts.warehouse_id, warehouses.name, SUM(orders.total_amount_income) as Оборот")
			->join("shifts ON orders.shift_id = shifts.id")
			->join("warehouses ON shifts.warehouse_id = warehouses.id")
			->where("orders.isMarkedForDeletion = 0")
			->whereBetween("orders.created_at", $date_from, $date_to)
			->groupBy("shifts.warehouse_id")
			->orderBy("Оборот", "DESC")
			->limit(5)
			->fetchAll("assoc");
	}

	public static function getTopProducts($date_from, $date_to): array {
		
		return [];
		
		
		return \DB::query()
			->select("oi.product_id, p.name as name, SUM(oi.quantity * (oi.price - p.source_price)) as profit")
			->from("order_items oi")
			->join("orders o ON oi.order_id = o.id")
			->join("products p ON oi.product_id = p.id")
			->where("o.isMarkedForDeletion = 0")
			->whereBetween("o.created_at", $date_from, $date_to)
			->groupBy("oi.product_id")
			->orderBy("profit", "DESC")
			->limit(5)
			->fetchAll("assoc"); 
	}


	
	
	
	
}