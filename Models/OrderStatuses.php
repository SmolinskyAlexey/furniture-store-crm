<?php

namespace Models;

class OrderStatuses extends _Base_ {
	
	public static string $table_name = 'order_statuses';
	protected static $default_sort_col = 'sorting_order';
    protected static $default_sort_dir = 'ASC';
    public static string $default_sorting = 'os.sorting_order ASC';
	public static string $table_alias = '`os`';
    
	
	public static function getStatusText($status_id = 0){
		return self::getNameWithLangById($status_id);
	}
}