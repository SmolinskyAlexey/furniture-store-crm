<?php

namespace Controllers;

use System\Core;

class WriteOffs extends _Base_ {

    public static $tableSettingsKey = 'writeoffs';
    
    protected const MODEL_CLASS = \Models\ProductWriteOffs::class;
	protected const PAGE_ID = 'writeoffs-page';

	protected const COLUMNS = [
		'id'           => '№',
		'product_id'   => 'product',
		'quantity'     => 'quantity',
		'warehouse_id' => 'warehouse',
		'reason'       => 'reason',
		'comment'      => 'comment',
		'manager_id'   => 'manager',
		'created_at'   => 'created_at',
		'actions'      => 'actions',
	];
    
    public function __construct()
    {
        \System\Template::$createBtn = true;
    }


	public static function listRow(array $row): array
	{
		$product = \Models\Products::getFullInfo($row['product_id']);
		$product['attributes'] = \Models\Attributes::getAttributesForProduct($row['product_id']);

		$row = parent::listRow($row);
		$row['warehouse_name'] = \Models\Warehouses::getNameWithLangById($row['warehouse_id']);
		$row['manager_name']   = \Models\TeamUsers::getNameWithLangById($row['manager_id']);
		$row['products']       = [$product];
		return $row;
	}

    public function ajax(): void {
        if (!isset($_POST['action'])) {
            \System\Core::exit('error _POST action');
        }
        
        if ($_POST['action'] == 'add') {
            global $AUTH_USER;

            $wh_id = $_POST['warehouse_id'] ?? '';
            $id = array();
            if( empty($_POST['products']) ){ 
                \System\Response::showJSONError(\System\Lang::getText('error_parametrs'));
            }
            $manager_id = $_POST['manager_id'] ?? '';
            if (empty($manager_id)) {
                \System\Response::showJSONError(\System\Lang::getText('manager_not_specified'));
            }
            foreach ($_POST['products'] as $row) {
                $productId = $row['product_id'] ?? '';
                $quantity = $row['quantity'] ?? '';

                $insert = [
                    'product_id'   => $productId,
                    'quantity'     => $quantity,
                    'warehouse_id' => $wh_id,
                    'reason'       => $_POST['reason'] ?? '',
                    'comment'      => $_POST['comment'] ?? '',
                    'manager_id'   => $manager_id,
                    'created_at'   => date("Y-m-d H:i:s"),
                ];
                

                $t_id = self::MODEL_CLASS::insert($insert);
                $id[] = $t_id;
                //Добавим товары в таблицу регистра товаров (в данном случае не добавляем, а убавляем ((Списываем)))
                \Helpers\StockRegister::recordMovement('writeoff', $t_id, $wh_id, $productId, -abs($quantity) );
            }

            \System\Response::okJSON(['id'=>$id]);
        }
        else if ($_POST['action'] == 'edit') {
            global $AUTH_USER;
            
            $id = (int) $_POST['item_id'];
            if ($id > 0) {
                $check = self::MODEL_CLASS::checkItemByID($id);
                if (empty($check)) {
                    exit('error');
                }
                $prodRow = $_POST['products'] ?? array();
                if(!empty($prodRow)){
                    $prodRow = end($prodRow);
                }
                $productId = $prodRow['product_id'] ?? '';
                $quantity = $prodRow['quantity'] ?? ''; 
                $wh_id = $_POST['warehouse_id'] ?? '';
                if (empty($wh_id)) {
                    \System\Response::showJSONError(\System\Lang::getText('salon_not_selected'));
                }
                $manager_id = $_POST['manager_id'] ?? '';
                if (empty($manager_id)) {
                    \System\Response::showJSONError(\System\Lang::getText('manager_not_specified'));
                }
                $update = [
                    'product_id'   => $productId,
                    'quantity'     => $quantity,
                    'warehouse_id' => $wh_id,
                    'reason'       => $_POST['reason'] ?? '',
                    'comment'      => $_POST['comment'] ?? '',
                    'manager_id'   => $manager_id,
                    'created_at'   => date("Y-m-d H:i:s"),
                ];
                \Helpers\StockRegister::deleteMovementWithSource('writeoff', $id);
                \Helpers\StockRegister::recordMovement('writeoff', $id, $wh_id, $productId, -abs($quantity) ); 
                
                self::MODEL_CLASS::update($id, $update);
                
                \System\Response::okJSON();
            }
            \System\Response::showJSONError('Не передан id');
        }
        else if ($_POST['action'] == 'delete') {
            
            // TODO проверить права юзера
            
            $id = (int)$_POST['item_id'];
            if ($id > 0){
                
                // TODO отвязать связки перед удалением
                \Helpers\StockRegister::deleteMovementWithSource('writeoff', $id);
                static::MODEL_CLASS::delete( ['id' => $id] );
                \System\Response::okJSON();
                
            }
            
            \System\Core::exit('error');
        }
        
        self::ajaxActionsCommon();
    }
}
