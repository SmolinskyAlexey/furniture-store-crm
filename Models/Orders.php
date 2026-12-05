<?php

namespace Models;

class Orders extends _Base_ {

    public static string $table_name = 'orders';
    public static string $owner_type = 'orders';
	
	
    public const INT_KEYS = [
		'shift_id',
		'warehouse_id',
	];
	
    public const CHECKBOX_KEYS = [
		'isMarkedForDeletion',
	];
	
    public const SEARCH_KEYS = [
		'id', 
		'order_number', 
		'client_info', 
		'comment', 
		'comment_for_client',
	];
	
	
	
	public static function getWarehouseIdByOrderId(int $order_id){
		global $SQL;
		$query = "SELECT shifts.warehouse_id 
					FROM orders 
					LEFT JOIN shifts ON shifts.id = orders.shift_id 
					WHERE orders.id = $order_id";
		return $SQL->getFirstResult($query)["warehouse_id"] ?? null;
	}
	
	public static function getWhereSqlParts(array $filters = []): string {
		
		$db_cols = self::getCurrentColumnsNames();
		
		$sql_parts_array = [];
        if( in_array("only_deleted", array_keys($filters)) ){
            $sql_parts_array[] = "`deleted_at` IS NOT NULL";
        }else{
            $sql_parts_array[] = "`deleted_at` IS NULL";
        }
		
		forEach ($filters as $k => $v) {
			
			if ($k == 'search') {
				
				$search = \Helpers\Processing\StringData::safeString($v);

				if (!empty($search)) {
					
					$search = '"%'. $search .'%"';
				    
					
					//----------------------------
					$attributes_list = \Models\Attributes::getList(0, 100, array("in_search"=>1));
					$attributes_ids = array();
					foreach ($attributes_list as $key => $value) {
						$attributes_ids[] = $value["id"];
					}
				    
					
					//----------------------------
					$tSqlPart = "";
					
					if (count($attributes_ids) > 0) {
					    $attr_id_filter = [];
					    foreach ($attributes_ids as $attr_id) {
					        if ($attr_id) {
					            $attr_id_filter[] = "av.attr_id = ".(int)$attr_id;
					        }
					    }

					    $attr_filter_sql = implode(" OR ", $attr_id_filter);

					    $tSqlPart = "EXISTS (
					        SELECT 1 FROM `order_items` oi
					        LEFT JOIN `products` p ON oi.product_id = p.id
					        LEFT JOIN `". \Models\AttributesValues::$table_name ."` av ON p.id = av.product_id
					        WHERE oi.order_id = orders.id
					        AND (
					            (
					                ($attr_filter_sql)
					                AND (
					                    av.val     LIKE $search
					                    OR av.val_ua LIKE $search
					                    OR av.val_en LIKE $search
					                )
					            )
					            OR p.name LIKE $search
					            OR p.id LIKE $search
					        )
					    )";
					}
					else {
					    $tSqlPart = "EXISTS (
					        SELECT 1 FROM `order_items` oi
					        LEFT JOIN `products` p ON oi.product_id = p.id
					        WHERE oi.order_id = orders.id
					        AND (
					            p.name LIKE $search
					            OR p.id LIKE $search
					        )
					    )";
					}
					
					
					
					
					//----------------------------
				    $searchArr = [$tSqlPart];
					foreach (static::SEARCH_KEYS as $k) {
						$searchArr[] = '`'.$k.'` LIKE '.$search;
					}
					$sql_parts_array[] = ' ( '. join(' OR ', $searchArr) .' ) ';
					
					unSet($searchArr);
					unSet($search);
					unSet($filters['search']);
					
					
					
					// TODO - поиск по полям клиента
					//----------------------------
					
					
					// TODO - поиск назв/артик товаров
					//----------------------------
					
				}
				
				
			}
			else if (in_array($k, ["created_from", "created_to", "delivery_date"], true)) {
				// Даты фильтра — только ГГГГ-ММ-ДД, иначе условие не добавляется
				if (is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/D', $v)) {
					if ($k == "created_from") $sql_parts_array[] = "orders.created_at >= '$v 00:00:00'";
					elseif ($k == "created_to") $sql_parts_array[] = "orders.created_at < '$v 00:00:00' + INTERVAL 1 DAY";
					else $sql_parts_array[] = "DATE(orders.date_of_delivery) <= '$v' AND DATE(COALESCE(orders.date_of_delivery_by, orders.date_of_delivery)) >= '$v'";
				}
			}
			else if ($k == "only_debt") {
				if (!empty($v) && $v !== "false") $sql_parts_array[] = "orders.total_amount_debt > 0";
			}
			else if ($k == "created_at"){
				$sql_parts_array[] = "DATE(orders.created_at) = '$v'";
			}
			else if ($k == "warehouse_id"){
			    $sql_parts_array[] = \Helpers\Reports::orderWarehouseCondition('orders', $v);
			}
			else {
				
				if ( in_array($k, $db_cols) ) {
					foreach ($filters as $field => $value) {

						if (is_array($value) && isset($value['operator'], $value['value'])) {
							
							$operator = strtoupper($value['operator']);
							$val = $value['value'];

							switch ($operator) {
								case 'IN':
									$val = is_array($val) ? '(' . implode(',', array_map(fn($v) => "'$v'", $val)) . ')' : $val;
									$sql_parts_array[] = "`$field` $operator $val";
									break;

								case 'LIKE':
								case '=':
									$sql_parts_array[] = "`$field` $operator '$val'";
									break;

								default:
									throw new \Exception("Unsupported operator: $operator");
							}
						}
						else {
							
							if (in_array($field, $db_cols)) {
								$sql_parts_array[] = "`$field` = '$value'";
							}
							
						}
						
					}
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
	
	
	
	
	
	
	
}