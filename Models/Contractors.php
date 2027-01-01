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
    public const SEARCH_KEYS = ['id'];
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

}
