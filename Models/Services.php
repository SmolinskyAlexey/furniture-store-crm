<?php

namespace Models;

class Services extends _Base_ {
	
    public static string $table_name  = 'services';
    public static string $table_alias = 'serv';
    public static string $owner_type  = 'services';
	
	
	//------------------------------
    protected static $default_sort_col = 'name';
    protected static $default_sort_dir = 'ASC';
    public static string $default_sorting = 'name ASC';
	
	
	//------------------------------
    public const INT_KEYS      = ['service_type'];
    public const FLOAT_KEYS    = [];
    public const DATETIME_KEYS = ['created_at','updated_at'];
    public const DATE_KEYS     = [];
	
    public const TEXT_KEYS   = ['name'];
    public const STRING_KEYS = ['name', 'tech_name'];
	
	
	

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
