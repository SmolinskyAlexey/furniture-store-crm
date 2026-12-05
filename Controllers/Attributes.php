<?php

namespace Controllers;

use System\Core;
use System\Response;

class Attributes extends _Base_
{
	public static $tableSettingsKey = 'attributes';
	public static $current_object   = 'attribute';
	
    protected const MODEL_CLASS = \Models\Attributes::class;
	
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
		$table_head['group_id'] = array(
			'name' => 'group',
			'column_td' => 'group_id'
		);
		$table_head['tech_name'] = array(
			'name' => 'tech_name',
			'column_td' => 'tech_name'
		);
		$table_head['title'] = array(
			'name' => 'title',
			'column_td' => 'title'
		);
		$table_head['title_ua'] = array(
			'name' => 'title_ua',
			'column_td' => 'title_ua'
		);

		$table_head['title_en'] = array(
			'name' => 'title_en',
			'column_td' => 'title_en'
		);
		$table_head['input_type'] = array(
			'name' => 'input_type',
			'column_td' => 'input_type'
		);
		$table_head['show_in_products_list'] = array(
			'name' => 'show_in_products_list',
			'column_td' => 'show_in_products_list'
		);
		$table_head['in_search'] = array(
			'name' => 'in_search',
			'column_td' => 'in_search'
		);
		$table_head['in_catalog'] = array(
			'name' => 'in_catalog',
			'column_td' => 'in_catalog'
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
		$DataList = self::MODEL_CLASS::getList(0,0);  
		$data["tbody_html"] = '';
		foreach ($DataList as $key => $dataforHTML) {
			$data["tbody_html"].='<tr>';
			foreach ($data["table_head"] as $col_name => $head_data):
				if($col_name != 'actions'):
					$data["tbody_html"].="<td>{$dataforHTML[$col_name]}</td>";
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
		
		
		
		
		if ($_POST['action'] == 'get_list') {
			
			$offset = (isset($_POST['offset']) ? $_POST['offset'] : 0);
			$limit  = (isset($_POST['limit'])  ? $_POST['limit']  : 50);
			
			$resp   = self::MODEL_CLASS::getList($offset, $limit, $_POST);			
			
			\System\Response::okJSON([
				'list'      => $resp, 
				'total_num' => self::MODEL_CLASS::getNumRecords(),
			]);
			

			
		}
		
		
		
		

		//-----------------------
		else if ($_POST['action'] == 'add') {
			
			$insert = [
				'title'	=>	(string)$_POST['title'],
			];

			
			
			self::MODEL_CLASS::insert($insert);
			
			echo json_encode(array('ok'=>true));
			exit;
			
		}
		
		else if ($_POST['action'] == 'edit') {
			
			$id = (int) $_POST['item_id'];
			if ($id > 0) {
				
				$check = self::MODEL_CLASS::getFullInfo($id);
				if (empty($check)) {
					exit('error');
				}
				
				$update = [
					'title'	=>	(string)$_POST['title'],
				];
				
				
				self::MODEL_CLASS::update($id, $update);
				
				echo json_encode(array('ok'=>true));
				exit;
				
			}
		
		}
		
		else if ($_POST['action'] == 'delete') {
			$id = (int) $_POST['item_id'];
			
			if ($id > 0){
				self::MODEL_CLASS::delete( [ 'id' => $id ] );
			}
			else{
				exit('error');
			}
			
			echo json_encode(array('ok'=>true));
			exit;
		}
		
		
		else if($_POST['action'] == 'autocomplete_attribute'){
			$attributeId = (int)$_POST['attribute_id'];
		    $query = trim($_POST['q']);


		    // ... твой запрос к БД ...
		    $results = \Models\AttributesValues::getValuesByAttrAutocomplete($attributeId, 'val', $query);
		    echo json_encode($results);
    		exit;
		}
		
		
		
		//-----------------------
		self::ajaxActionsCommon();
		
		
		
    }

	
}





