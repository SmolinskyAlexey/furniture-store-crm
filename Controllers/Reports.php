<?php

namespace Controllers;

class Reports extends _Base_ {

	public static $tableSettingsKey = 'reports';
	
	
	public function list(): void {
		
		$data = array_merge(
			self::getDataForTemplate_List(), 
			self::getStats( self::getFiltersFromGetPost() )
		);
		
		\System\Core::$template_obj->loadTemplate('reports', $data);
		\System\Core::$template_obj->showHtml();
		
	}

	public static function getFilters() {

		global $curr_lang;
		$dateTitles = [
			'ru' => ['Дата с', 'Дата по'],
			'ua' => ['Дата з', 'Дата по'],
			'en' => ['Date from', 'Date to'],
		];
		[$titleFrom, $titleTo] = $dateTitles[strtolower((string)$curr_lang)] ?? $dateTitles['ru'];

		$filters = array(
			"date_from"	=>	array("type" => "input-date", "title" => $titleFrom, "group" => "date-range"),
			"date_to"	=>	array("type" => "input-date", "title" => $titleTo, "group" => "date-range"),
			"select-warehouse"	=> array("type" => "select", "title" => \System\Lang::getText('warehouse'), 'value' => \System\Auth::$auth_user['warehouse_id']),
			"select-manager"	=>	array("type" => "select", "title" => \System\Lang::getText('manager')),
		);
		return self::getFiltersHtml( $filters );
		
	}
	
    public function ajax(): void {
    
	    // Защита от прямого доступа
	    if (!isset($_POST['action'])) {
	        \System\Core::exit('error: no action');
	    }

	    $action = $_POST['action'];

	    // === НОВЫЙ AJAX-ЭНДПОИНТ ДЛЯ ReportsWizard ===
	    if ($action === 'get_reports_stats') {
	        
	        // Получаем фильтры из POST
	        $filters = $this->getFiltersFromGetPost();

	        // Получаем все данные статистики
	        $stats = self::getStats($filters);

	        // Формируем ответ в нужном формате для фронтенда
	        $response = [
	            'metrics' => [
	                'orders_count'     => $stats['orders_count'] ?? 0,
	                'stock_value'      => number_format( (float)$stats['stock_value'], 0, ',', ' ')."&nbsp;<small>₴</small>" ?? 0,
	                'overheads_value'  => \Controllers\OverheadExpenses::formatAmount($stats['overheads_value'])."&nbsp;<small>₴</small>" ?? 0,
	                'profit'           => number_format( (float)$stats['profit'], 0, ',', ' ')."&nbsp;<small>₴</small>" ?? 0,
	                'returns_percent'  => round($stats['returns_percent'] ?? 0, 2),
	            ],
	            'top_managers'   => $stats['top_managers'] ?? [],
	            'top_warehouses' => $stats['top_warehouses'] ?? [],
	            'top_products'   => $stats['top_products'] ?? [],
	            'stock' => [
	                'cost'    =>  $stats['stock_cost'] ?? 0,
	                'revenue' =>  $stats['stock_revenue'] ?? 0,
	                'profit'  =>  $stats['stock_profit'] ?? 0,
	            ]
	        ];

	        // Важно: чистый JSON
	        header('Content-Type: application/json; charset=utf-8');
	        echo json_encode($response);
	        \System\Core::exit();
	    }

	    // === СТАРЫЙ обработчик (оставляем для совместимости с кнопкой "Обновить") ===
	    if ($action === 'refresh') {
	        $filters = $this->getFiltersFromGetPost();
	        $data = self::getStats($filters);

	        // Возвращаем HTML — как было раньше
	        echo \System\Core::$template_obj->loadTemplatePart('reports_stats_cont', $data);
	        \System\Core::exit();
	    }

	    // Если action не найден
	    \System\Core::exit('error: unknown action');
	}
	
	
    private function getFiltersFromGetPost(): array {
		
		$filters = [
			'date_from'    => $_POST['date_from'] ?? null,
			'date_to'      => $_POST['date_to']   ?? null,
			'warehouse_id' => $_POST['warehouse_id'] ?? null,
			'manager_id'   => $_POST['manager_id']   ?? null,
		];
		
		
		return $filters;
		
	}
	
	
	public static function getStats(array $filters = []): array {
		
		// фильтры
		$date_from    = $filters['date_from'];
		$date_to      = $filters['date_to'];
		$warehouse_id = $filters['warehouse_id'];
		$manager_id   = $filters['manager_id'];
		
		
		// Собираем метрики
		$stats = [];
		
		// metric
		$stats['orders_count']     = \Helpers\Reports::getOrdersCount($date_from, $date_to, $warehouse_id, $manager_id);
		$stats['stock_value']      = (float)\Helpers\Reports::getTotalStockPurchaseValue($date_from, $date_to, $warehouse_id, $manager_id);
		$stats['overheads_value']  = (float)\Helpers\Reports::getOverheadsValue($date_from, $date_to, $warehouse_id, $manager_id);
		$stats['profit']           = (float)\Helpers\Reports::getCompanyProfit($date_from, $date_to, $warehouse_id, $manager_id);
		$stats['returns_percent']  = \Helpers\Reports::getReturnsPercent($date_from, $date_to, $warehouse_id, $manager_id);
		
		// Остатки на складе
		$stats['stock_cost']       = number_format( (float)\Helpers\Reports::getStockCostValue($warehouse_id), 0, ',', ' ')."&nbsp;<small>₴</small>";     // Закупочная стоимость
		$stats['stock_revenue']    = number_format( (float)\Helpers\Reports::getStockRetailValue($warehouse_id), 0, ',', ' ')."&nbsp;<small>₴</small>";  // Потенциальная выручка
		$stats['stock_profit'] 	   = number_format( (float)\Helpers\Reports::getStockPotentionalProfit($warehouse_id), 0, ',', ' ')."&nbsp;<small>₴</small>"; // профит

		// ТОП-5
		$stats['top_managers']     = \Helpers\Reports::getTopManagers($date_from, $date_to, $warehouse_id, $manager_id);
		$stats['top_warehouses']   = \Helpers\Reports::getTopByRevenue($date_from, $date_to, $warehouse_id, $manager_id);
		$stats['top_products']     = \Helpers\Reports::getTopProducts($date_from, $date_to, $warehouse_id, $manager_id);
		

		// Форматируем суммы для топ менеджеров
		foreach ($stats['top_managers'] as &$manager) {
		    if (isset($manager['orders_sum'])) {
		        $manager['orders_sum'] = number_format((float)$manager['orders_sum'], 0, ',', ' ')."&nbsp;<small>₴</small>";
		    }
		    if (isset($manager['orders_count'])) {
		        $manager['orders_count'] = (int)$manager['orders_count']; // преобразуем в число если нужно
		    }
		}

		// Форматируем оборот для топ складов
		foreach ($stats['top_warehouses'] as &$warehouse) {
		    if (isset($warehouse['Оборот'])) {
		        $warehouse['Оборот'] = number_format((float)$warehouse['Оборот'], 0, ',', ' ')."&nbsp;<small>₴</small>";
		    }
		}

		// Форматируем прибыль для топ продуктов
		foreach ($stats['top_products'] as &$product) {
		    if (isset($product['profit'])) {
		        $product['profit'] = number_format((float)$product['profit'], 0, ',', ' ')."&nbsp;<small>₴</small>";
		    }
		}
		unset($manager, $warehouse, $product);

		return $stats;
		
	}

	
	
	
	
	
	
	
	
	
	
	
	
	
	
	

	
	
}
