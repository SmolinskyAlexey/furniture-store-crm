<?php

namespace Controllers;

use System\Core;
use System\Response;

class Attributes extends _Base_
{
	public static $tableSettingsKey = 'attributes';
	
    protected const MODEL_CLASS = \Models\Attributes::class;
	protected const PAGE_ID = 'attributes-page';

	protected const COLUMNS = [
		'id'                    => 'id',
		'group_id'              => 'group',
		'tech_name'             => 'tech_name',
		'title'                 => 'title',
		'title_ua'              => 'title_ua',
		'title_en'              => 'title_en',
		'input_type'            => 'input_type',
		'show_in_products_list' => 'show_in_products_list',
		'in_search'             => 'in_search',
		'in_catalog'            => 'in_catalog',
		'actions'               => 'actions',
	];
	
	public function __construct()
	{
		\System\Template::$createBtn = true;
	}


    public function ajax(): void {
		
		if (!isset($_POST['action'])) {
            \System\Core::exit('error _POST action');
		}


		if ($_POST['action'] == 'add') {
			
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
		
		else if($_POST['action'] == 'autocomplete_attribute'){
			$attributeId = (int)$_POST['attribute_id'];
		    $query = trim($_POST['q']);


		    $results = \Models\AttributesValues::getValuesByAttrAutocomplete($attributeId, 'val', $query);
		    echo json_encode($results);
    		exit;
		}


		//-----------------------
		self::ajaxActionsCommon();


    }

	
}


