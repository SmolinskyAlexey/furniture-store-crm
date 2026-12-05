<?php

namespace Models;

class Refunds extends _BASE_
{
    public static string $table_name  = 'return_items';
    public static string $table_alias = 'ri';
    public static string $owner_type  = 'return_items';
	
	public const SEARCH_KEYS = ['id', 'reason', 'comment'];
    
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
                    $searchArr[] = "EXISTS (
                        SELECT 1 FROM `product_return_items` pri
                        LEFT JOIN `products` p ON pri.product_id = p.id
                        WHERE pri.return_id = `ri`.id
                        AND (
                            p.name LIKE $search
                            OR p.id LIKE $search
                        )
                    )";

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
	
	
	
	
	
}