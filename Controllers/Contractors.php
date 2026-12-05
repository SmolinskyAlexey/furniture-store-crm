<?php

namespace Controllers;

use System\Core;

class Contractors extends _Base_ {

	public static $tableSettingsKey = 'contractors';
	public static $current_object   = 'contractor';
	
    protected const MODEL_CLASS = \Models\Contractors::class;
	
	public function __construct()
	{
		\System\Template::$createBtn = true;
	}
	
	public static function getTableHead($only_values = false, $show_all = false, $filters = [])
	{
		
		$table_head = array();
		/**
		 * 
		 *   name
			phone
			email
			comment
			created_at    */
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
		$table_head['email'] = array(
			'name' => 'email',
			'column_td' => 'email'
		);
		$table_head['comment'] = array(
			'name' => 'comment',
			'column_td' => 'comment'
		);
		$table_head['group_id'] = array(
			'name' => 'group',
			'column_td' => 'group_id'
		);
		$table_head['total_debt'] = array(
			'name' => 'debt',
			'column_td' => 'total_debt'
		);
		$table_head['created_at'] = array(
			'name' => 'created_at',
			'column_td' => 'created_at'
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
		$data['page-id'] = 'contractors-page';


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
			$limit  = (isset($_POST['limit'])  ? $_POST['limit']  : 5);
			$resp   = self::MODEL_CLASS::getList($offset, $limit, $_POST);
			
			$list = array();
            foreach ($resp as $key => $value) {
				
				$list[$key]["total_debt"] = self::MODEL_CLASS::getContractorDebt($value["id"]);
				foreach ($value as $colName => $colData) {
					if($colName == "created_at" || $colName == "updated_at" || $colName == "closed_at" || $colName == 'last_order'){
						if(!empty($colData)){
							$colData = date("d.m.Y H:i", strtotime($colData));
						}
					}
					else if($colName == "group_id"){
						$colData = \Models\ContractorsGroups::getNameById((int)$colData);
					}  
					$list[$key][$colName] = $colData;
				}
                
				
            }
			
			
            \System\Response::okJSON([
                'list'      => $list,
                'total_num' => self::MODEL_CLASS::getNumRecords($_POST),
            ]);
			
        }
		
		
		//-----------------------
		else if ($_POST['action'] == 'add') {
			
			global $AUTH_USER;
			global $SQL;
			
			$supplierName = $_POST['name'] ?? '';
			$supplierPhone = $_POST['phone'] ?? '';
			$supplierEmail = $_POST['email'] ?? '';
			if (empty($supplierName) || empty($supplierPhone)) {
				\System\Response::showJSONError('Не заполнено одно из обязательных полей (Имя, Номер Телефона)');
			}
			$supplId = null;
			
			$searchArray = [ "phone"	=>	$supplierPhone];
      		$supplierSearch =  self::MODEL_CLASS::getFullInfoCustom( $searchArray ); 
      		
			if ( isset($supplierSearch["id"]) ) {
	      		$supplId = $supplierSearch["id"];
	      		\System\Response::showJSONError('Дубликат по полю phone');
	      	}
			else if(!empty($supplierEmail)) { 
      			$searchArray = array("email" => $supplierEmail); 
      			$supplierSearch =  self::MODEL_CLASS::getFullInfoCustom( $searchArray );
		      	if ( isset($supplierSearch["id"]) ) {
		      		$supplId = $supplierSearch["id"];
		      		\System\Response::showJSONError('Дубликат по полю E-Mail');
		      	}
	     	}
			
	     	if (empty($supplId)) {
				
				$id = self::MODEL_CLASS::insert([
					'name'     => $supplierName,
					'phone'    => $supplierPhone,
					'email'    => $supplierEmail,
					'comment'  => $_POST['comment'] ?? '',
					'group_id' => isset($_POST['group_id']) && !empty($_POST['group_id']) ? (int)$_POST['group_id'] : 1,
				]);
				
				\System\Response::okJSON(['id'=>$id]);
				
			}

			\System\Response::showJSONError('Ошибка при создании клиента.');
		}
		else if ($_POST['action'] == 'edit') {
			
			global $AUTH_USER;

			$id = (int) $_POST['item_id'];
			if ($id > 0) {
				
				$check = self::MODEL_CLASS::checkItemByID($id);
				if (empty($check)) {
					exit('error');
				}
				
				self::MODEL_CLASS::update($id, [
					'name'     => $_POST['name'] ?? '',
					'phone'    => $_POST['phone'] ?? '',
					'email'    => $_POST['email'] ?? '',
					'comment'  => $_POST['comment'] ?? '',
					'group_id' => isset($_POST['group_id']) && !empty($_POST['group_id']) ? (int)$_POST['group_id'] : 1,
				]);
				
				\System\Response::okJSON();
				
			}
			\System\Response::showJSONError('Не передан id');
			
		}
		
		
		
		//-----------------------
		self::ajaxActionsCommon();
		
    }


}