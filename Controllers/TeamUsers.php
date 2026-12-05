<?php

namespace Controllers;

use System\Core;

class TeamUsers extends _Base_ {

	public static $tableSettingsKey = 'team_users';
	public static $current_object   = 'team_user';
	
    protected const MODEL_CLASS = \Models\TeamUsers::class;
	
	public function __construct()
	{
		\System\Template::$createBtn = true;
	}
	
	public static function getTableHead($only_values = false, $show_all = false, $filters = [])
	{
		
		$table_head = array();
		
		$table_head['id'] = array( 
			'name' => 'id',
			'column_td' => 'id'
		);
		$table_head['name'] = array(
			'name' => 'fullname_field',
			'column_td' => 'name'
		);
		$table_head['phone'] = array(
			'name' => 'phone',
			'column_td' => 'phone'
		);
		$table_head['admin_comment'] = array(
			'name' => 'admin_comment',
			'column_td' => 'admin_comment'
		);

		$table_head['created_at'] = array(
			'name' => 'created_at',
			'column_td' => 'created_at'
		);
		$table_head['updated_at'] = array(
			'name' => 'updated_at',
			'column_td' => 'updated_at'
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
		$data['page-id'] = 'team-users-page';

		$DataList = self::MODEL_CLASS::getList(0,0);
		foreach ($DataList as $key => $dataforHTML) {
			$data["tbody_html"].='<tr>';
			foreach ($data["table_head"] as $col_name => $head_data):
				if($col_name != 'actions'):
					$colName = $col_name;
					$colData = $dataforHTML[$colName];
					if($colName == "created_at" || $colName == "updated_at" || $colName == "closed_at"){
						if(!empty($colData)){
							$colData = date("d.m.Y H:i:s", strtotime($colData));
						}
					}
					if($colName == "warehouse_id"){
						$colData = \Models\Warehouses::getWarehouseById((int)$colData);
					}
					$data["tbody_html"].="<td>{$colData}</td>";
				endif;
			endforeach;
			$data["tbody_html"].='                <td class="actions-cell">
                <div class="actions-wrapper">
                   
                <button class="btn btn-icon btn-secondary" onclick="window.showUniversalModal(\''.self::$tableSettingsKey.'\','.$dataforHTML["id"].')" title="'.\System\Lang::getText('edit').'">✏️</button> 
                   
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
        if ($_POST['action'] == 'get_list') {
			
            $offset = (isset($_POST['offset']) ? $_POST['offset'] : 0);
			$limit  = (isset($_POST['limit'])  ? $_POST['limit']  : 50);
			$resp   = self::MODEL_CLASS::getList($offset, $limit, $_POST);
            
			
			$list = array();
            foreach ($resp as $key => $value) {
				
				$value['last_order'] = date("d.m.Y", strtotime(''.$value["last_order"]));
				
                $list[$key] = (object)$value;
				
            }
			
			
            \System\Response::okJSON([
                'list'      => $list,
                'total_num' => self::MODEL_CLASS::getNumRecords($_POST),
            ]);
			
        }
		
		
		
		
		//-----------------------
		self::ajaxActionsCommon();
		
		
		
		
		
		
		
		
		
		if ($_POST['action'] == 'add') {
			$insert = [
				'name'   =>  $_POST['name'] ?? '',
				'name_ru'   =>  $_POST['name_ru'] ?? '',
				'name_en'   =>  $_POST['name_en'] ?? '',
				'name_ua'   =>  $_POST['name_ua'] ?? '',
				'phone'  =>  $_POST['phone'] ?? '',
				'telegram_id' =>  $_POST['telegram_id'] ?? '',
				'admin_comment'   =>  $_POST['admin_comment'] ?? '',
			];
			$id = self::MODEL_CLASS::insert($insert);
			echo json_encode(array('ok' => true,'id'=>$id));
			exit;
		}
		else if ($_POST['action'] == 'edit') {
			global $AUTH_USER;
			$id = (int) $_POST['item_id'];
			if ($id > 0) {
				$check = self::MODEL_CLASS::checkItemByID($id);
				if (empty($check)) {
					exit('error');
				}
				$update = [
					'name'   =>  $_POST['name'] ?? '',
					'name_ru'   =>  $_POST['name_ru'] ?? '',
					'name_en'   =>  $_POST['name_en'] ?? '',
					'name_ua'   =>  $_POST['name_ua'] ?? '',
					'phone'  =>  $_POST['phone'] ?? '',
					'telegram_id' =>  $_POST['telegram_id'] ?? '',
					'admin_comment'   =>  $_POST['admin_comment'] ?? '',
				];
				self::MODEL_CLASS::update($id, $update);
				echo json_encode(array('ok' => true));
				exit;
			}
		}
		
		
		
		
		
		

    }

	

	

	

	

	

	

	

	

	

	

	

	

}