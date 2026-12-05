<?php

namespace Models;

class Contractors extends _Base_ {
    
	public static string $table_name  = 'contractors';
    public static string $table_alias = 'sup';
	
	
	//------------------------------
    protected static $default_sort_col = 'name';
    protected static $default_sort_dir = 'ASC';
    public static string $default_sorting = 'name ASC';
	
	
	//------------------------------
    public const STRING_KEYS = ['name', 'phone', 'email', 'comment'];
	
	
	
	
	/* Функция для получения информации о долге поставщику */
	//------------------------------
	public static function getContractorDebt($contractorId = 0) {
	    global $SQL; 
	    
	    $query = "SELECT SUM(total_amount_debt) as total_debt 
	              FROM (
	                  SELECT total_amount_debt 
	                  FROM supplier_requests 
	                  WHERE carrier_id = $contractorId
	                  UNION ALL
	                  SELECT total_amount_debt 
	                  FROM stock_transfers 
	                  WHERE carrier_id = $contractorId
	              ) as combined";
	    
	    return $SQL->getFirstResult($query)["total_debt"] ?? 0;
	}

	public static function getWhereSqlParts(array $filters = []): string {
        
        $db_cols = self::getCurrentColumnsNames();
        
        $sql_parts = [];

        forEach ($filters as $k => $v) {
            
            if ($k == 'search') {
                
                $search = ($v);
                
                if ( !empty($search) ) {
                    
                    $search = '"%'. $search .'%"';
                    
                    $searchArr = [];
                    $searchArr[] = '`id`    LIKE '.$search;
                    $searchArr[] = '`name`  LIKE '.$search;
                    $searchArr[] = '`phone`  LIKE '.$search;
                    $searchArr[] = '`email`  LIKE '.$search;
                    $searchArr[] = '`comment`  LIKE '.$search;
                    
                    $sql_parts[] = ' ( '. join(' OR ', $searchArr) .' ) ';
                    
                }
                
            }
            else if ($k == 'ids'){
                
                $v = join(', ', getArrayWithIDs($v));
                
                if ( !empty($v) ) {
                    $sql_parts[] = ' id IN ('. $v .') ';
                }
                
            }
            else {
                
                if ( in_array($k, $db_cols) ) {
                    $sql_parts[] = ' `'. $k ."` = '" . $v . "' ";
                }
                
            }
            
        }
        
        
        
        //------------------------
        $sql_where = '';
        if ( !empty($sql_parts) ) {
            $sql_where = ' WHERE '. join(' AND ', $sql_parts);
        }

        return $sql_where;
        
    }
}
