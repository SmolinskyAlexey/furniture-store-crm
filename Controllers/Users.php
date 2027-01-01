<?php

namespace Controllers;

use System\Core;

class Users extends _Base_ {

	public static $tableSettingsKey = 'users';
	
    protected const MODEL_CLASS = \Models\Users::class;
	
	public function __construct()
	{
		\System\Template::$createBtn = true;
	}
	
	public static function getTableHead($only_values = false, $show_all = false, $filters = [])
	{
		
		$table_head = array();
		/**
		 * 
		 *  user_login Индекс
			user_pass
			display_name
			isRootAdmin
			admin_comment
			created_at
			updated_at
			auth_token Индекс
			warehouse_id   */
		$table_head['id'] = array(
			'name' => 'id',
			'column_td' => 'id'
		);
		$table_head['user_login'] = array(
			'name' => 'user_login',
			'column_td' => 'user_login'
		);
		$table_head['display_name'] = array(
			'name' => 'display_name',
			'column_td' => 'display_name'
		);
		$table_head['warehouse_id'] = array(
			'name' => 'warehouse',
			'column_td' => 'warehouse'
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
		
		//только для рут
		if ( empty(\System\Auth::$auth_user["isRootAdmin"]) ) {
			\System\Response::showJSONError(\System\Lang::getText('error_parametrs'));
		}
		
		
		$data = self::getDataForTemplate_List();
		$data['is_big_popup'] = true;
		$data['page-id'] = 'users-page';
		/**/$DataList = self::MODEL_CLASS::getList(0,0);
		foreach ($DataList as $index => $dataforHTML) {
			
			$data["tbody_html"].='<tr>';
			
			foreach ($data["table_head"] as $key => $head_data):
				
				
				if ($key == "actions") {
					
					$data["tbody_html"] .= '
						<td class="actions-cell">
							<div class="actions-wrapper">
							   
							<button class="btn btn-icon btn-secondary" onclick="window.showUniversalModal(\''.self::$tableSettingsKey.'\','.$dataforHTML["id"].')" title="'.\System\Lang::getText('edit').'">✏️</button> 
							   
							</div>
						</td>
					';
					
					continue;
					
				}
				
				
				
				$value = $dataforHTML[$key];
				
				if ($key == "created_at" || $key == "updated_at") {
					if(!empty($value)){
						$value = date("d.m.Y H:i", strtotime($value));
					}
				}
				else if ($key == "warehouse_id") {
					$value = \Models\Warehouses::getWarehouseById((int)$value);
				}
				else if ($key == "user_login") {
					
					if (!empty($dataforHTML['isRootAdmin']) || !empty($dataforHTML['isWarehouseAdmin'])) {
						
						$value .= '<br> ';
						
						if (!empty($dataforHTML['isRootAdmin'])) {
							$value .= ' <b>ROOT</b>';
						}
						if (!empty($dataforHTML['isWarehouseAdmin'])) {
							$value .= ' <b>Warehouse admin</b>';
						}
						if (!empty($dataforHTML['isDeveloper'])) {
							$value .= ' <b>Developer</b>';
						}
					}
					
				}
				
				$data["tbody_html"] .= "<td>{$value}</td>";
				
			endforeach;
			
            $data["tbody_html"].='</tr>';
		}
		
		Core::$template_obj->loadTemplate('_default_', $data);
		Core::$template_obj->showHtml();
		
	}	
	
	/** Журнал входов: последние 500 записей, только просмотр. Доступ только у root (Router). */
	public function loginLog(): void {
		
		\System\Template::$createBtn = false;
		
		$names  = array_column(self::MODEL_CLASS::getList(), 'display_name', 'id');
		$events = ['login' => 'вход', 'failed' => 'отказ', 'logout' => 'выход'];
		$e = fn($value) => htmlspecialchars((string)$value, ENT_QUOTES);
		
		$html = '<div class="users-login-log" style="padding:15px"><table class="table"><thead><tr><th>Когда</th><th>Событие</th><th>Учётка</th><th>Адрес</th><th>Браузер</th></tr></thead><tbody>';
		foreach (\Models\UsersLoginLog::getList(0, 500) as $row) {
			$user = $row['user_id'] ? '№ '.$row['user_id'].' '.($names[$row['user_id']] ?? '') : 'неизвестный логин';
			$html .= '<tr'.($row['event'] === 'failed' ? ' style="color:#c82333"' : '').'><td>'.date('d.m.Y H:i:s', strtotime($row['created_at'])).'</td><td>'.$events[$row['event']].'</td><td>'.$e($user).'</td><td>'.$e($row['IP']).'</td><td>'.$e($row['device_info']).'</td></tr>';
		}
		
		Core::$template_obj->content = $html . '</tbody></table></div>';
		Core::$template_obj->showHtml();
		
	}
	
    public function ajax(): void {
    	
		//только для рут
		if( empty(\System\Auth::$auth_user["isRootAdmin"])){
			\System\Response::showJSONError(\System\Lang::getText('error_parametrs'));
		}

		if (!isset($_POST['action'])) {
            \System\Core::exit('error _POST action');
		}



		//-----------------------
        if ($_POST['action'] == 'get_list') {
			
            $offset = (isset($_POST['offset']) ? $_POST['offset'] : 0);
			$limit  = (isset($_POST['limit'])  ? $_POST['limit']  : 50);
			$resp   = self::MODEL_CLASS::getList($offset, $limit, $_POST);
            
			
			$list = array();
            foreach ($resp as $index => $row) {
				
				$row['created_at'] = date("d.m.Y H:i", strtotime(''.$row["created_at"]));
				$row['updated_at'] = date("d.m.Y H:i", strtotime(''.$row["updated_at"]));
				
				$row['warehouse_name'] = \Models\Warehouses::getWarehouseById((int)$row['warehouse_id']);
				
				
				if (!empty($row['isRootAdmin']) || !empty($row['isWarehouseAdmin'])) {
					
					$row['user_login'] .= '<br> ';
					
					if (!empty($row['isRootAdmin'])) {
						$row['user_login'] .= ' <b>ROOT</b>';
					}
					if (!empty($row['isWarehouseAdmin'])) {
						$row['user_login'] .= ' <b>Warehouse admin</b>';
					}
					if (!empty($row['isDeveloper'])) {
						$row['user_login'] .= ' <b>Developer</b>';
					}
				}
				
				
				
				
                
				$list[$index] = (object)$row;
				
            }
			
			
            \System\Response::okJSON([
                'list'      => $list,
                'total_num' => \Models\Users::getNumRecords($_POST),
            ]);
			
        }
		
		
		
		
		//-----------------------
		self::ajaxActionsCommon();


		if ($_POST['action'] == 'add') {
		    
			$insert = [
		        'user_login' => $_POST['user_login'] ?? '',
		        'user_pass' => !empty($_POST['user_pass']) ? password_hash($_POST['user_pass'], PASSWORD_BCRYPT) : '',
		        'display_name' => $_POST['display_name'] ?? '',
		        'isRootAdmin' => (int)($_POST['isRootAdmin'] ?? 0),
		        'isWarehouseAdmin' => (int)($_POST['isWarehouseAdmin'] ?? 0),
		        'admin_comment' => $_POST['admin_comment'] ?? '',
		        'warehouse_id' => isset($_POST['warehouse_id']) ? str_replace("all", 0, $_POST['warehouse_id']) : 0,
		        'settings_lang' => $_POST['settings_lang'] ?? 'ru',
		    ];
		    
			$id = self::MODEL_CLASS::insert($insert);
		    
			\System\Response::okJSON(['id' => $id]);
			
		}
		else if ($_POST['action'] == 'edit') {
		    
		    $id = (int)$_POST['item_id'];
		    if ($id > 0) {
		        
				$check = self::MODEL_CLASS::checkItemByID($id);
		        if (empty($check)) {
		            exit('error');
		        }
				
		        $update = [
		            'user_login' => $_POST['user_login'] ?? '',
		            'display_name' => $_POST['display_name'] ?? '',
		            'isRootAdmin' => (int)($_POST['isRootAdmin'] ?? 0),
		            'isWarehouseAdmin' => (int)($_POST['isWarehouseAdmin'] ?? 0),
		            'admin_comment' => $_POST['admin_comment'] ?? '',
		            'warehouse_id' => isset($_POST['warehouse_id']) ? str_replace("all", 0, $_POST['warehouse_id']) : 0,
		            'settings_lang' => $_POST['settings_lang'] ?? 'ru',
		        ];
				
		        if (!empty($_POST['user_pass'])) {
		            $update['user_pass'] = password_hash($_POST['user_pass'], PASSWORD_BCRYPT);
		        }
				
		        self::MODEL_CLASS::update($id, $update);
		        
				
				\System\Response::okJSON();
				
		    }
		}







		
    }

	

}