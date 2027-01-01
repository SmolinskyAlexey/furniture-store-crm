<?php

namespace Models;

class TeamUsers extends _Base_
{
    public static string $table_name = 'team_users';
    public static string $owner_type = 'team_user';
	
	
	//------------------------------
    protected static $default_sort_col = 'name';
    protected static $default_sort_dir = 'ASC';
    public static string $default_sorting = 'name ASC';
	
	
	//------------------------------
    public const SEARCH_KEYS = ['id'];
    public const STRING_KEYS = [
		'name', 
		'name_ru', 
		'name_en', 
		'name_ua', 
		'phone', 
		'admin_comment', 
	];


	//------------------------------
    public static function getTeamUsersByIds(array $item_ids): array
    {
        global $SQL;

        $item_ids = array_filter(array_map('intval', $item_ids));
        if (empty($item_ids)) {
            return [];
        }

        return $SQL->getAllResults('SELECT `id`, `name` FROM `'. self::$table_name .'` WHERE `id` IN ('. implode(',', $item_ids) .')');
    }
    public static function getListWithWh(){
        $list = \Models\Warehouses::getList();
        $tmpList = array();
        foreach ($list as $key => $value) {
            $tmpList[$value["name"]]["name"] = $value["name"];
            $tmpList[$value["name"]]["items"] = array();

            $list_arr = self::getTeamUsersByIds(explode(",", $value["team_users_ids"]));
            foreach ($list_arr as $key1 => $value1) {
                $tmpList[$value["name"]]["items"][] = $value1;
            }
        }
        return $tmpList;
    }
}