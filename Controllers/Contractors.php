<?php

namespace Controllers;

use System\Core;

class Contractors extends _Base_ {

	public static $tableSettingsKey = 'contractors';
	
    protected const MODEL_CLASS = \Models\Contractors::class;
	protected const PAGE_ID = 'contractors-page';

	protected const COLUMNS = [
		'id'         => 'id',
		'name'       => 'name',
		'phone'      => 'phone',
		'email'      => 'email',
		'comment'    => 'comment',
		'group_id'   => 'group',
		'total_debt' => 'debt',
		'created_at' => 'created_at',
		'actions'    => 'actions',
	];
	
	public function __construct()
	{
		\System\Template::$createBtn = true;
	}


	public static function listRow(array $row): array
	{
		$row = parent::listRow($row);
		$row['total_debt'] = self::MODEL_CLASS::getContractorDebt($row['id']);
		$row['group_id']   = \Models\ContractorsGroups::getNameById((int)$row['group_id']);
		return $row;
	}

    public function ajax(): void {
		
		if (!isset($_POST['action'])) {
            \System\Core::exit('error _POST action');
		}


		//-----------------------
		if ($_POST['action'] == 'add') {
			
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