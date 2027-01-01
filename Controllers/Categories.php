<?php
	
namespace Controllers;

use System\Core;

class Categories extends _Base_ {

	public static $tableSettingsKey = 'categories';
	
    protected const MODEL_CLASS = \Models\Categories::class;
	protected const PAGE_ID = 'categories-page';

	protected const COLUMNS = [
		'id'             => 'id',
		'name'           => 'name',
		'parent_id'      => 'parent_category',
		'prefix'         => 'prefix',
		'attributes_ids' => 'attributes_ids',
		'actions'        => 'actions',
	];
	
	public function __construct()
	{
		\System\Template::$createBtn = true;
	}


    public function ajax(): void {
		
		if (!isset($_POST['action'])) {
            \System\Core::exit('error _POST action');
		}


		if ($_POST['action'] == 'get_list') {
			
            $offset = (isset($_POST['offset']) ? $_POST['offset'] : 0);
			$limit  = (isset($_POST['limit'])  ? $_POST['limit']  : 5);
			$resp = \Models\Categories::getList($offset, $limit, $_POST);
			
			$list = array();
			foreach ($resp as $key => $value) {

				foreach ($value as $col_name => $cell_value) {

	                if($col_name == "parent_id"){
	                	$cell_value = self::MODEL_CLASS::getNameById((int)$cell_value);
	                }
					if ($col_name === 'name') {
						if(!empty($value["img"])){

							$previewPath =$value["img"]; 
			        		if(strpos($value["img"], "http") !== 0){//если текст не начинается с http
				        		$preview_path = "/assets/categoriesImages/{$value["id"]}/preview/".basename($value["img"]);
				        	}
				        	

							$cell_value = "<img src='{$previewPath}' height='50px'> ".$cell_value;
						}
					}
					$value[$col_name] = $cell_value;
				}

				$list[] = $value;
			}
			
			
			\System\Response::okJSON([
				'list'      => $list,
				'total_num' => \Models\Categories::getNumRecords($_POST),
			]);


		}


		//-----------------------
		if ($_POST['action'] == 'add') {
			
			$insert = [
				'parent_id'         => (int)$_POST['parent_id'],
				'name'	=> (string)$_POST['name'],
				'attributes_ids'	=> (string)$_POST['attributes_ids'],
				'in_export'         => (!empty($_POST['in_export']) ? 1 : 0), 
			];
			
			$id = self::MODEL_CLASS::insert($insert);
				
			$update = ['img' => \Helpers\ImageUpload::receive('img', 'categoriesImages', (int)$id) ?? ''];
			self::MODEL_CLASS::update($id, $update);

			\System\Response::okJSON(['id' => $id]);
			
		}
		
		else if ($_POST['action'] == 'edit') {
			
			$id = (int) $_POST['item_id'];
			if ($id > 0) {
				
				$check = self::MODEL_CLASS::getFullInfo($id);
				if (empty($check)) {
					\System\Core::exit('error');
				}
				
				$update = [
					'parent_id'         => (int)$_POST['parent_id'],
					'name'	=> (string)$_POST['name'],
					'attributes_ids'	=> (string)$_POST['attributes_ids'],
					'in_export'         => (!empty($_POST['in_export']) ? 1 : 0), 
				];
				
				$url = \Helpers\ImageUpload::replace('img', 'categoriesImages', $id, $check['img'] ?? null);
				if ($url !== null) {
					$update['img'] = $url;
				}

				self::MODEL_CLASS::update($id, $update);
				
				
				\System\Response::okJSON();
				
				
			}
			\System\Response::showJSONError('Не передан id');
		
		}


		//TODO отвязать товары/категории перед удалением
		
		//-----------------------
		self::ajaxActionsCommon();


    }


}
