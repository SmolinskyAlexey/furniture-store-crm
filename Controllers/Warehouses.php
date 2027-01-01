<?php

namespace Controllers;

use System\Core;
use System\Response;

class Warehouses extends _Base_ {
	
	public static $tableSettingsKey = 'warehouses';
	
    protected const MODEL_CLASS = \Models\Warehouses::class;
	protected const PAGE_ID = 'warehouses-page';

	protected const COLUMNS = [
		'id'             => 'id',
		'name'           => 'name',
		'phone'          => 'phone',
		'addressFull'    => 'addressFull',
		'team_users_ids' => 'team_users',
		'actions'        => 'actions',
	];
	
	public function __construct()
	{
		\System\Template::$createBtn = true;
	}


	public static function listRow(array $row): array
	{
		$row['team_users_ids'] = implode(', ', array_column(\Models\TeamUsers::getTeamUsersByIds(explode(',', (string)$row['team_users_ids'])), 'name'));
		return $row;
	}

    public function ajax(): void {
		
		if (!isset($_POST['action'])) {
            \System\Core::exit('error _POST action');
		}


		//-----------------------
		if ($_POST['action'] == 'list') {
			
			$result = self::MODEL_CLASS::getList(0,500);
			
			\System\Response::okJSON(['list' => $result]);
			
		}
		if ($_POST['action'] == 'add') {
			
			$insert = [
				'name'	         =>	(string)$_POST['name'],
				'name_ru'   	 => (string)$_POST['name_ru'] ?? '',
				'name_en'   	 => (string)$_POST['name_en'] ?? '',
				'name_ua'   	 => (string)$_POST['name_ua'] ?? '',
				'phone' 		 =>	(string)$_POST['phone'],
				'addressFull'	 =>	(string)$_POST['addressFull'],
				'team_users_ids' =>	(string)$_POST['team_users_ids'], 
			];
			
			
			$new_id = self::MODEL_CLASS::insert($insert);
			
			\System\Response::okJSON(['id' => $new_id]);
			
		}
		
		else if ($_POST['action'] == 'edit') {
			
			$id = (int) $_POST['item_id'];
			if ($id > 0) {
				
				$check = self::MODEL_CLASS::checkItemByID($id);
				if (empty($check)) {
					exit('error');
				}
				
				$update = [
					'name'			 =>	(string)$_POST['name'],
					'name_ru'   	 => (string)$_POST['name_ru'] ?? '',
					'name_en'   	 => (string)$_POST['name_en'] ?? '',
					'name_ua'  	 	 => (string)$_POST['name_ua'] ?? '',
					'phone' 		 =>	(string)$_POST['phone'],
					'addressFull'	 =>	(string)$_POST['addressFull'],
					'team_users_ids' =>	(string)$_POST['team_users_ids'], 
				];
				
				
				self::MODEL_CLASS::update($id, $update);
				
				
				\System\Response::okJSON();
				
				
			}
			\System\Response::showJSONError('Не передан id');
		
		}


		//-----------------------
		self::ajaxActionsCommon();


    }

	
}


