<?php

namespace Controllers;

use System\Core;
use System\Response;

class Warehouses extends _Base_ {
	
	public static $tableSettingsKey = 'warehouses';
	public static $current_object   = 'warehouse';
	
    protected const MODEL_CLASS = \Models\Warehouses::class;
	
	public function __construct()
	{
		\System\Template::$createBtn = true;
	}
	
	public static function getTableHead($only_values = false, $show_all = false, $filters = [])
	{
		
		$table_head = array();
		/**
		 * 
		 *  name
			phone
			addressFull
			team_users_ids */
		$table_head['id'] = array(
			'name' => 'id',
			'column_td' => 'id'
		);
		$table_head['name'] = array(
			'name' => 'name',
			'column_td' => 'name'
		);
		$table_head['phone'] = array(
			'name' => 'phone',
			'column_td' => 'phone'
		);
		$table_head['addressFull'] = array(
			'name' => 'addressFull',
			'column_td' => 'addressFull'
		);
		$table_head['team_users_ids'] = array(
			'name' => 'team_users',
			'column_td' => 'team_users_ids'
		);
		$table_head['actions'] = array(
			'name' => 'actions',
			'column_td' => 'actions'
		);
		return self::getTableHeadHtml($table_head, $only_values, $show_all);
		
	}
	
	public function list(): void {

        $data = self::getDataForTemplate_List();
        $data['is_big_popup'] = true;
        $data['page-id'] = 'warehouses-page';
        $DataList = self::MODEL_CLASS::getList(0, 0);

        $data["tbody_html"] = '';
		
        foreach ($DataList as $key => $dataforHTML) {
			$data["tbody_html"].='<tr>';
			foreach ($data["table_head"] as $col_name => $head_data):
				if(isset($dataforHTML[$col_name])):
					$colName = $col_name;
					$colData = $dataforHTML[$colName];
					if ($colName === "team_users_ids") {
	                    $teamUsersList = \Models\TeamUsers::getTeamUsersByIds(explode(",", $colData));
	                    $colData = '';
	                    foreach ($teamUsersList as $teamUser) {
	                        $teamUserName = $teamUser["name"] ?? "Неизвестно";
	                        $colData .= "$teamUserName<br>";
	                    }
	                }
					$data["tbody_html"].="<td>{$colData}</td>";
				endif;
			endforeach;
			$data["tbody_html"].='                <td class="actions-cell">
                <div class="actions-wrapper">
                   
                <button class="btn btn-icon btn-secondary" onclick="window.showUniversalModal(\''.self::$tableSettingsKey.'\','.$dataforHTML["id"].')" title="Редактировать">✏️</button> 
                   
                </div>
            </td>';
            $data["tbody_html"].='</tr>';
		}

        Core::$template_obj->loadTemplate('_default_', $data);
        Core::$template_obj->showHtml();



		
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





