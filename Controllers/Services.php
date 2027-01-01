<?php

namespace Controllers;

use System\Core;
use System\Response;

class Services extends _Base_ {
	
	public static $tableSettingsKey = 'services';
	
    protected const MODEL_CLASS = \Models\Services::class;
	protected const PAGE_ID = 'services-page';

	protected const COLUMNS = [
		'id'           => 'id',
		'service_type' => 'service_type',
		'name'         => 'name',
		'created_at'   => 'created_at',
		'updated_at'   => 'updated_at',
		'actions'      => 'actions',
	];
	

    public function __construct()
	{
		\System\Template::$createBtn = true;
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