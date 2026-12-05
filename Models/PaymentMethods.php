<?php

namespace Models;

class PaymentMethods extends _BASE_ {

    public static string $table_name = 'payment_methods';
	
	
	//------------------------------
    protected static $default_sort_col = 'order_by';
    protected static $default_sort_dir = 'ASC';
    public static string $default_sorting = 'order_by ASC';
	
	public static function getList(int $start = 0, int $num = 0, array $filters = []): array {
        global $SQL;

        $limit = '';

        if ($num > 0) {
            $limit = " LIMIT $start, $num";
        }
        return $SQL->getAllResults("
			SELECT * 
			FROM `". static::$table_name ."` ". static::$table_alias ."
			". static::getWhereSqlParts($filters) ." 
			ORDER BY `". static::$default_sort_col ."` ". static::$default_sort_dir ."   
			$limit
		");
    }
}