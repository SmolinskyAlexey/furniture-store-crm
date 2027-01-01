<?php

namespace Controllers;

use System\Core;

class Users extends _Base_ {

	public static $tableSettingsKey = 'users';
	
    protected const MODEL_CLASS = \Models\Users::class;
	protected const PAGE_ID = 'users-page';
	protected const HIDDEN_KEYS = ['user_pass', 'auth_token', 'mcp_oauth_state'];

	protected const COLUMNS = [
		'id'            => 'id',
		'user_login'    => 'user_login',
		'display_name'  => 'display_name',
		'warehouse_id'  => 'warehouse',
		'admin_comment' => 'admin_comment',
		'created_at'    => 'created_at',
		'updated_at'    => 'updated_at',
		'actions'       => 'actions',
	];
	
	public function __construct()
	{
		\System\Template::$createBtn = true;
	}


	public function list(): void
	{
		//только для рут
		if ( empty(\System\Auth::$auth_user["isRootAdmin"]) ) {
			\System\Response::showJSONError(\System\Lang::getText('error_parametrs'));
		}
		parent::list();
	}

	public static function listRow(array $row): array
	{
		$row = parent::listRow($row);
		$row['warehouse_id'] = \Models\Warehouses::getWarehouseById((int)$row['warehouse_id']);
		return $row;
	}

	public function ajax(): void {
    	
		//только для рут
		if( empty(\System\Auth::$auth_user["isRootAdmin"])){
			\System\Response::showJSONError(\System\Lang::getText('error_parametrs'));
		}

		if (!isset($_POST['action'])) {
            \System\Core::exit('error _POST action');
		}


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