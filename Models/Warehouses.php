<?php

namespace Models;

class Warehouses extends _Base_
{
    public static string $table_name  = 'warehouses';
    public static string $table_alias = 'w';
    public static string $owner_type  = 'warehouse';
	
	
	//------------------------------
    protected static $default_sort_col = 'name';
    protected static $default_sort_dir = 'ASC';
    public static string $default_sorting = 'name ASC';
	
	
	
	//------------------------------
	public const INT_KEYS = [
        'group_id',
        'addressCity',
        'addressCountry',
    ];

    public const CHECKBOX_KEYS = [
        'isMarkedForDeletion',
        'updt_1c'
    ];
 
    public const SEARCH_KEYS = [
        'name',
        'addressFull'
    ];


    public static function getWarehouseById(int $id)
    {
        global $SQL;
        if($id === 0){
            return "Все";
        }
        $d = $SQL->getFirstResult("
            SELECT
            `name`
            FROM ".self::$table_name."
            WHERE `id` = {$id}"
        );
        if(isset($d["name"])){
            return $d["name"];
        }
        return "Неизвестный";
    }





            
			
			
			



		
		

	
	

		
		
	
	
	
	
	
	
	
	
	
	
	
	
	
	
	

}