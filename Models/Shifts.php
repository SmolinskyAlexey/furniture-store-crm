<?php

namespace Models;

class Shifts extends _Base_
{
    public static string $table_name  = 'shifts';
    public static string $table_alias = 's';
    public static string $owner_type  = 'shift';
	
    public const INT_KEYS = [
        'manager_id',
        'warehouse_id',
    ];
    public const FLOAT_KEYS = [
        'start_cash',
        'end_cash',
    ];
    public const DATETIME_KEYS = [
        'created_at',
        'updated_at',
        'closed_at',
    ];
    public const JSON_KEYS = [
        'cash_movements_json',
    ];
    public const TEXT_KEYS = [
        'start_comment',
        'end_comment',
    ];

    public const SEARCH_KEYS = ['id', 'warehouse_id', 'start_comment', 'end_comment', 'start_cash', 'end_cash'];
	
    public static function getLastEndCash( $warehouse_id = 1 ){
    	global $SQL;
    	$query = '';
    	if($_ENV['ONE_WH_IN_SHIFT'] == true){
    		$query = "SELECT * FROM `shifts` ORDER BY `closed_at` DESC LIMIT 1";
    	}else{
    		$query = "SELECT * FROM `shifts` WHERE `warehouse_id` = ".((int)$warehouse_id)." ORDER BY `closed_at` DESC LIMIT 1";
    	}
    	$res = $SQL->getFirstResult($query);
    	if(isset($res["end_cash"])){
    		return (float)$res["end_cash"];
    	}
    	return 0.00;
    }

	public static function getWhereSqlParts(array $filters = []): string {
		
		$db_cols = self::getCurrentColumnsNames();
		
		$sql_parts_array = [];
		
		forEach ($filters as $k => $v) {
			
			if ($k == 'search') {
				
				$search = \Helpers\Processing\StringData::safeString($v);

				if (!empty($search)) {
					
					$search = '"%'. $search .'%"';

					//----------------------------
					foreach (static::SEARCH_KEYS as $k) {
						$searchArr[] = '`'.$k.'` LIKE '.$search;
					}
					$sql_parts_array[] = ' ( '. join(' OR ', $searchArr) .' ) ';
					
					unSet($searchArr); 
					unSet($search);
					unSet($filters['search']);
					
				}
				
				
			}
			else if ($k == "created_at"){
				$sql_parts_array[] = " DATE(created_at) = '$v' ";
			}
			else if ($k == "warehouse_id"){
			    $sql_parts_array[] = " warehouse_id = '$v' ";
			}
			else {
				
				if ( in_array($k, $db_cols) ) {
					$sql_parts_array[] = ' `'. $k ."` = '" . $v . "' ";
				}
				
			}
			
		}
		//------------------------
		$sql_where = '';
		if ( !empty($sql_parts_array) ) {
			$sql_where = ' WHERE '. join(' AND ', $sql_parts_array);
		}
		//------------------------
		return $sql_where; 
		
	}
	
	/* CREATE TABLE IF NOT EXISTS `shifts` (
		  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
		  `manager_id` int(5) UNSIGNED NOT NULL COMMENT 'продавец',
		  `warehouse_id` int(5) UNSIGNED NOT NULL COMMENT 'ID торговой точки',
		  `closed_at` datetime DEFAULT NULL COMMENT 'Дата и время закрытия смены',
		  `start_cash` decimal(10,2) NOT NULL DEFAULT 0.00 COMMENT 'Остаток в кассе на начало смены',
		  `end_cash` decimal(10,2) NOT NULL DEFAULT 0.00 COMMENT 'Остаток в кассе на конец смены',
		  `start_comment` text NOT NULL COMMENT 'Комментарий к открытию смены',
		  `end_comment` text NOT NULL COMMENT 'Комментарий к закрытию смены',
		  `created_at` datetime NOT NULL DEFAULT current_timestamp() COMMENT 'Дата и время открытия смены',
		  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
		  PRIMARY KEY (`id`),
		  KEY `idx_store_date` (`warehouse_id`,`created_at`),
		  KEY `idx_seller` (`manager_id`)
		) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='ECommerce-Смены';
		
		
		ALTER TABLE `shifts` 
		  ADD COLUMN `cash_movements_json` JSON DEFAULT NULL COMMENT 'Движения денег в формате JSON';


		
		
		
		ALTER TABLE `orders`
		  ADD COLUMN `shift_id` INT(10) UNSIGNED DEFAULT NULL COMMENT 'Смена, в рамках которой оформлен заказ',
		  ADD KEY `idx_shift_id` (`shift_id`);

		
		
	*/
	
	
	
	
	
	public static function getAllShiftsToday(): array {
		global $SQL;

        $result = $SQL->getAllResults("
            SELECT `". self::$table_name ."`.*, `warehouses`.name as warehouse_name
            FROM `". self::$table_name ."` 
            LEFT JOIN `warehouses` ON `". self::$table_name ."`.warehouse_id = `warehouses`.id 
            WHERE  closed_at IS NULL 
            ORDER BY `id` DESC 
        "); 
		
        $list = array();
        foreach ($result as $key => $value) {
        	$list[$key] = $value;
        	$list[$key]["currentTimeCash"] = self::getCurrentTimeCash($value["id"]);
        }
        return $list;
	}
	


		
	
	public static function getCurrentShiftId(?int $warehouse_id = null): int {
        
		global $SQL;

		if($_ENV['ONE_WH_IN_SHIFT'] == true){
			/*Все смены относятся к одному залу/складу*/
			$result = $SQL->getFirstResult("
	            SELECT `id` 
	            FROM `". self::$table_name ."` 
	            WHERE 
	            	closed_at IS NULL 
	            ORDER BY `id` DESC 
	            LIMIT 1
	        ");
			
	        return (int)($result['id'] ?? 0);
		}else{

	        if ($warehouse_id < 1) {
	            return 0;
	        } 


	        $result = $SQL->getFirstResult("
	            SELECT `id` 
	            FROM `". self::$table_name ."` 
	            WHERE 
					    warehouse_id = ". $warehouse_id ." 
					AND closed_at IS NULL 
	            ORDER BY `id` DESC 
	            LIMIT 1
	        ");
			
	        return (int)($result['id'] ?? 0);
	    }
    }
	
	
	public static function appendCashMovement(int $shift_id, array $entry, string $direction, string $mov_type = "other"): bool {
		$warehouse_id = \System\Auth::$auth_user['warehouse_id'];
		
		$insert = array(
			'shift_id'	=>	$shift_id, 	
			'order_id'	=>	$entry["order_id"] ?? 0, 	
			'direction'	=>	$direction, 	
			'mov_type'	=>	$mov_type,
			'amount'	=>	$entry["amount"], 	
			'comment'	=>	$entry["comment"],
			'warehouse_id'	=>	$warehouse_id,
			'payment_method'	=> $entry["payment_method"] ?? NULL, 
		);
		
        if (array_key_exists('created_at', $entry)) {
            $insert['created_at'] = $entry['created_at'];
        }
        $insert = \Helpers\OrderPayments::cashValues($insert);
		self::assertOpenPeriod(null, $insert);
		return \Models\CashMovements::insert($insert) > 0;
	}

	/** Stop the request (the caller's transaction rolls back) when a change touches the closed cash period. */
	private static function assertOpenPeriod(?array $before, ?array $after): void {
		if ($after !== null && empty($after['created_at'])) {
			$after['created_at'] = date('Y-m-d H:i:s');
		}
		try {
			\Helpers\ClosedCashPeriod::check($before, $after);
		} catch (\DomainException $e) {
			\System\Response::showJSONError(\Helpers\ClosedCashPeriod::ERROR);
		} catch (\InvalidArgumentException $e) {
			error_log('[cash/closed-period] ' . $e->getMessage() . ' ' . json_encode([$before, $after], JSON_UNESCAPED_UNICODE));
			\System\Response::showJSONError('Не удалось проверить оплату по закрытому кассовому периоду. Проверьте сумму и дату оплаты.');
		}
	}

	public static function updateOrderCashMovement(
	    int $order_id,
	    string $mov_type = "other",
	    array $update = []
	): bool {
        $update = \Helpers\OrderPayments::cashValues($update);
	    $warehouse_id = \System\Auth::$auth_user['warehouse_id'] ?? null;

	    // Old orders may hold an extra zero row of the same payment type. The payment
	    // lives in one row: the non-zero one, else the newest. Never copy it into all rows.
	    $existingRows = \Models\CashMovements::getOrderMovements($order_id, $mov_type);
	    if ($existingRows === null) {
	        return false;
	    }
	    $paid = array_values(array_filter($existingRows, fn($row) => (float)$row['amount'] != 0));
	    if (count($paid) > 1) {
	        \System\Response::showJSONError('У заказа несколько движений кассы одного вида оплаты. Исправьте их вручную, прежде чем менять оплату.');
	    }

	    if (!empty($existingRows)) {
	        $existing = $paid[0] ?? array_reduce($existingRows, fn($last, $row) => $last === null || (int)$row['id'] > (int)$last['id'] ? $row : $last);
	        self::assertOpenPeriod($existing, array_replace($existing, $update));
	        $saved = \Models\CashMovements::customUpdate($update, ['id' => (int)$existing['id']]);
            // An unchanged row is a successful update, not a reason to insert again.
            return $saved !== false && $saved !== null;
	    } 
	    else {
	        // Записи нет — добавляем новую (как append)
	        $insert = [
	            'shift_id'       => $update['shift_id'] ?? 0,
	            'order_id'       => $order_id,
	            'direction'      => $update['direction'] ?? 'cash_in', 
	            'mov_type'       => $mov_type,
	            'amount'         => $update['amount'] ?? 0,
	            'comment'        => $update['comment'] ?? '',
	            'warehouse_id'   => $warehouse_id,
	            'payment_method' => $update['payment_method'] ?? null,
	        ];

	        // Добавляем остальные поля из $update, если они есть
	        foreach ($update as $key => $value) {
	            if (!isset($insert[$key])) {
	                $insert[$key] = $value;
	            }
	        }

	        self::assertOpenPeriod(null, $insert);
	        return \Models\CashMovements::insert($insert) > 0;
	    }
	}
	
	public static function getCashMovements(int $shift_id): array {
		return \Models\CashMovements::getMovementsForShift($shift_id); 
	}

	public static function getCurrentTimeCash(int $shift_id):float {
		$shiftInfo = self::getFullInfo($shift_id);
		$movementsTotal = \Models\CashMovements::getCurrentTimeTotalCash($shift_id);
		return (float)$shiftInfo["start_cash"]+(float)($movementsTotal["cash_in_total"] ?? 0)-(float)($movementsTotal["cash_out_total"] ?? 0);
	}
	public static function getCashMovementsByPaymentMethod(int $shift_id): array
	{
	    global $SQL;

	    if ($shift_id < 1) return [];

        $rows = $SQL->getAllResults("
	        SELECT 
	            cm.payment_method as pay_method,
	            SUM(CASE WHEN cm.direction = 'cash_in' THEN cm.amount ELSE 0 END) AS cash_in_total,
	            SUM(CASE WHEN cm.direction = 'cash_out' THEN cm.amount ELSE 0 END) AS cash_out_total
	        FROM " . \Models\CashMovements::$table_name . " cm
	        LEFT JOIN " . \Models\PaymentMethods::$table_name . " pm ON pm.id = cm.payment_method
	        WHERE cm.shift_id = {$shift_id}
	        GROUP BY cm.payment_method
	        ORDER BY 
	            pm.order_by IS NULL ASC,   -- методы без order_by в конец
	            pm.order_by ASC,           -- сортировка по полю order_by
	            pm.name ASC                -- дополнительно по имени
	    ");

	    $result = [];

	    foreach ($rows as $row) {
	        $result[$row['pay_method']] = [
	            'cash_in'  => (float)$row['cash_in_total'],
	            'cash_out' => (float)$row['cash_out_total']
	        ];
	    }

	    return $result;
	}

	
	
	
	
	
	
	
	
	
	
	
	
	
	
	
	
	
	
	
}
