<?php

namespace Controllers;

use System\Core;

class TeamUsers extends _Base_ {

	public static $tableSettingsKey = 'team_users';
	
    protected const MODEL_CLASS = \Models\TeamUsers::class;
	protected const PAGE_ID = 'team-users-page';

	protected const COLUMNS = [
		'id'            => 'id',
		'name'          => 'fullname_field',
		'phone'         => 'phone',
		'admin_comment' => 'admin_comment',
		'created_at'    => 'created_at',
		'updated_at'    => 'updated_at',
		'actions'       => 'actions',
	];
	
	public function __construct()
	{
		\System\Template::$createBtn = true;
	}


    public function ajax(): void {
		
		if (!isset($_POST['action'])) {
            \System\Core::exit('error _POST action');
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