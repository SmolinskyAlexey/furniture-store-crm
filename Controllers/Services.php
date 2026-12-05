<?php

namespace Controllers;

use System\Core;
use System\Response;

class Services extends _Base_ {
	
	public static $tableSettingsKey = 'services';
	public static $current_object   = 'services';
	
    protected const MODEL_CLASS = \Models\Services::class;
	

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
		$table_head['service_type'] = array(
			'name' => 'service_type',
			'column_td' => 'service_type'
		);
		$table_head['name'] = array(
			'name' => 'name',
			'column_td' => 'name'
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
        $data['page-id']      = 'services-page';
		
		
        Core::$template_obj->loadTemplate('_default_', $data);
        Core::$template_obj->showHtml();
		
	}
	
    public function ajax(): void {
		
		if (!isset($_POST['action'])) {
            \System\Core::exit(\System\Lang::getText('error_parametrs'));
		}
		
		
		
		//-----------------------
		if ($_POST['action'] == 'add') {
			
			$insert = [
				'service_type' 	=> (int)$_POST['service_type'],
				'name' 	=> (string)$_POST['name'],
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
					'service_type' 	=> (int)$_POST['service_type'],
					'name' 	=> (string)$_POST['name'],
				];
				
				
				self::MODEL_CLASS::update($id, $update);
				
				
				\System\Response::okJSON();
				
				
			}
			\System\Response::showJSONError(\System\Lang::getText('error_parametrs'));
		
		}
		
		
		
		//-----------------------
		self::ajaxActionsCommon();
		
		
		
    }

	
}