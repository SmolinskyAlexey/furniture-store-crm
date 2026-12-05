<?php

namespace Models;

class SupplierRequests extends _Base_ {
    
    public static string $table_name  = 'supplier_requests';
    public static string $table_alias = 'sr';
    public static string $owner_type  = 'supplier_request';
	
	
	
	//------------------------------
    public const INT_KEYS = [
        'id',
        'order_id',
        'manager_id',
        'product_id',
        'warehouse_dest_id',
        'supplier_id'
    ];
    public const DATE_KEYS = [
        'planned_delivery_date'
    ];
    public const DATETIME_KEYS = [
        'created_at'
    ];
    public const TEXT_KEYS = [
        'comment'
    ];
    public const ENUM_KEYS = [
        'status' // 'pending', 'finished'
    ];
	
    public const SEARCH_KEYS = [
        'id', 
        'comment', 
    ];
	
	
	public static function getWhereSqlParts(array $filters = []): string {
        
        /*
            $filters = [
                'status' => 'active',
                'name' => ['operator' => 'LIKE', 'value' => '%test%'],
                'id' => ['operator' => 'IN', 'value' => [1, 2, 3]],
            ];
            модель::getWhereSqlParts($filters)
        */
        
        $db_cols = static::getCurrentColumnsNames();
        
        $sql_parts_array = [];
        
        if (in_array('isMarkedForDeletion', $db_cols)) {
            $sql_parts_array[] = ' `isMarkedForDeletion` = 0 ';
        }
        
        // поиск
        if ( ( !empty(static::SEARCH_KEYS) || !empty(static::STRING_KEYS) ) && !empty($filters['search']) ) {
            $search = \Helpers\Processing\StringData::safeString($filters['search']);
            
            if ( !empty($search) ) {
                
                $search = '"%'. $search .'%"';
                $searchArr = [];
                
                if(!empty(static::SEARCH_KEYS)){
                    foreach (static::SEARCH_KEYS as $k) {
                        $searchArr[] = '`'.$k.'` LIKE '.$search;
                    }
                }

                if(!empty(static::STRING_KEYS)){
                    foreach (static::STRING_KEYS as $k) {
                        $searchArr[] = '`'.$k.'` LIKE '.$search;
                    }
                }

                $searchArr[] = "EXISTS (
                    SELECT 1 FROM `supplier_request_items` si
                    LEFT JOIN `products` p ON si.product_id = p.id
                    WHERE si.supplier_request_id = `sr`.id
                    AND (
                        p.name LIKE $search
                        OR p.id LIKE $search
                    )
                )";

                
                $sql_parts_array[] = ' ( '. join(' OR ', $searchArr) .' ) ';
                
                unSet($searchArr);
                unSet($search);
                
            }
            unSet($filters['search']);
        }

        if( in_array("only_deleted", array_keys($filters)) ){
            $sql_parts_array[] = "`deleted_at` IS NOT NULL";
        }else{
            $sql_parts_array[] = "`deleted_at` IS NULL";
        }
            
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
        return (!empty($sql_parts_array) ? ' WHERE '. join(' AND ', $sql_parts_array) : '');
    }
}
