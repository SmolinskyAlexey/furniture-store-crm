<?php

namespace Controllers;

use System\Core;

class StockTransfers extends _Base_ {

    public static $tableSettingsKey = 'stock_transfers'; 
    
    protected const MODEL_CLASS = \Models\StockTransfers::class;
	protected const PAGE_ID = 'stocktransfers-page';

	protected const COLUMNS = [
		'id'                => '№',
		'products'          => 'products',
		'from_warehouse_id' => 'from_warehouse',
		'to_warehouse_id'   => 'to_warehouse',
		'manager_id'        => 'manager',
		'carrier_id'        => 'carrier',
		'status'            => 'status',
		'comment'           => 'comment',
		'created_at'        => 'created_at',
		'actions'           => 'actions',
	];
    protected const CHILD_MODEL_CLASS = \Models\StockTransferItems::class;

    public function __construct()
    {
        \System\Template::$createBtn = true;
    }


	public static function listRow(array $row): array
	{
		$row = parent::listRow($row);
		$row['from_warehouse_id'] = \Models\Warehouses::getNameById((int)$row['from_warehouse_id']);
		$row['to_warehouse_id']   = \Models\Warehouses::getNameById((int)$row['to_warehouse_id']);
		$row['carrier_id']        = \Models\Contractors::getNameById((int)$row['carrier_id']);
		$row['manager_id']        = \Models\TeamUsers::getNameById((int)$row['manager_id']);
		$row['status']            = [0 => 'В работе', 1 => 'Завершено'][$row['status']] ?? $row['status'];
		$row['products']          = self::CHILD_MODEL_CLASS::getReceiptItems($row['id']);
		return $row;
	}

    public function ajax(): void {
        if (!isset($_POST['action'])) {
            \System\Core::exit('error _POST action');
        }
        
        if ($_POST['action'] == 'add') {
            $fromWarehouseId = $_POST['from_warehouse_id'] ?? '';
            $toWarehouseId = $_POST['to_warehouse_id'] ?? '';
            if(empty($fromWarehouseId) || empty($toWarehouseId)){
                \System\Response::showJSONError('Не заполнено одно из обязательных полей (Склад отправитель, Склад получатель)');
            }
            
            $productsList = array();

            if ( isset($_POST['products']) && !empty($_POST['products']) ) {
                $productsList = (array)$_POST['products'];
            }  

            // totalServicesPrice
            $serv_dismantling = (float)$_POST['serv_dismantling'] ?? 0;
            $serv_assembly    = (float)$_POST['serv_assembly'] ?? 0;
            $serv_packaging   = (float)$_POST['serv_packaging'] ?? 0;
            $serv_lifting     = (float)$_POST['serv_lifting'] ?? 0;
            $serv_delivery    = (float)$_POST['serv_delivery'] ?? 0;
            
            $totalServicesPrice = $serv_dismantling+$serv_assembly+$serv_packaging+$serv_lifting+$serv_delivery;
            
            // incomePrice
            $prepay  = (float)$_POST['prepay']  ?? 0;
            $postPay = (float)$_POST['postpay'] ?? 0;
            
            $incomePrice = $totalServicesPrice;
            $debt        = $incomePrice-$prepay-$postPay;


            $insert = [
                'from_warehouse_id'  => $fromWarehouseId,
                'to_warehouse_id'   => $toWarehouseId,
                'manager_id'        => isset($_POST['manager_id']) && !empty($_POST['manager_id']) ? $_POST['manager_id'] : 0,
                'carrier_id'        => isset($_POST['carrier_id']) && !empty($_POST['carrier_id']) ? $_POST['carrier_id'] : 0,
                'status'            => isset($_POST['status']) && !empty($_POST['status']) ? $_POST['status'] : 0, /*0 - в работе, 1 - завершено*/
                'serv_packaging'    => $serv_packaging,
                'serv_dismantling'  => $serv_dismantling,
                'serv_assembly'     => $serv_dismantling,
                'serv_lifting'      => $serv_lifting,
                'serv_delivery'     => $serv_delivery,
                'payment_method_id' => isset($_POST['payment_method_id']) && !empty($_POST['payment_method_id']) ? $_POST['payment_method_id'] : 0,
                'comment'           => $_POST['comment'] ?? '',

                'total_amount_income' => $incomePrice,       // (сумма всех товаров + доп услуги)
                'prepay'              => $prepay,
                'postpay'             => $postPay,
                'total_amount_debt'   => $debt,              //Долг клиента
            ];
            
            $id = self::MODEL_CLASS::insert($insert);
            
            $itemIds = array();
            if (!empty($productsList)) {          
                foreach ($productsList as $key => $item) {
                    $product_id = (int)($item['product_id'] ?? 0);
                    $quantity = (int)($item['quantity'] ?? 0);
                    if (empty($product_id) || empty($quantity)) {
                        continue;
                    }
                    $itemInsert = array(
                        'transfer_id' => $id,
                        'product_id'  => $product_id,
                        'quantity'    => $quantity,
                    );
                    $itemId = self::CHILD_MODEL_CLASS::insert($itemInsert);
                    $itemIds[] = $itemId;
                    
                    if((int)$_POST['status'] == 1){
                        // Списываем товары со склада "откуда"
                        \Helpers\StockRegister::recordMovement('transfer', $id, $fromWarehouseId, $product_id, -abs($quantity));
                        // Добавляем товары на склад "куда"
                        \Helpers\StockRegister::recordMovement('transfer', $id, $toWarehouseId, $product_id, +abs($quantity));
                    }
                }
            }

            \System\Response::okJSON(['id' => $id, 'item_ids' => $itemIds]);
        }
        else if ($_POST['action'] == 'edit') {
            $id = (int) $_POST['item_id'];
            if ($id > 0) {
                $check = self::MODEL_CLASS::getFullInfo($id);
                if (empty($check)) {
                    exit('error');
                }

                if((int)$check["status"] == 1){
                    \System\Response::showJSONError('Для выполненных заказов перемешения невозможно редактирование');
                }
                $productsList = array();

                if ( isset($_POST['products']) && !empty($_POST['products']) ) {
                    $productsList = (array)$_POST['products'];
                }

                // totalServicesPrice
                $serv_dismantling = (float)$_POST['serv_dismantling'] ?? 0;
                $serv_assembly    = (float)$_POST['serv_assembly'] ?? 0;
                $serv_packaging   = (float)$_POST['serv_packaging'] ?? 0;
                $serv_lifting     = (float)$_POST['serv_lifting'] ?? 0;
                $serv_delivery    = (float)$_POST['serv_delivery'] ?? 0;
                
                $totalServicesPrice = $serv_dismantling+$serv_assembly+$serv_packaging+$serv_lifting+$serv_delivery;
                
                // incomePrice
                $prepay  = (float)$_POST['prepay']  ?? 0;
                $postPay = (float)$_POST['postpay'] ?? 0;
                
                $incomePrice = $totalServicesPrice;
                $debt        = $incomePrice-$prepay-$postPay;


                $update = [
                    'from_warehouse_id'  => isset($_POST['from_warehouse_id']) && !empty($_POST['from_warehouse_id']) ? $_POST['from_warehouse_id'] : 0,
                    'to_warehouse_id'   => isset($_POST['to_warehouse_id']) && !empty($_POST['to_warehouse_id']) ? $_POST['to_warehouse_id'] : 0,
                    'manager_id'        => isset($_POST['manager_id']) && !empty($_POST['manager_id']) ? $_POST['manager_id'] : 0,
                    'carrier_id'        => isset($_POST['carrier_id']) && !empty($_POST['carrier_id']) ? $_POST['carrier_id'] : 0,
                    'status'            => isset($_POST['status']) && !empty($_POST['status']) ? $_POST['status'] : 0,/*0 - в работе, 1 - завершено*/
                    'serv_packaging'    => $serv_packaging,
                    'serv_dismantling'  => $serv_dismantling,
                    'serv_assembly'     => $serv_dismantling,
                    'serv_lifting'      => $serv_lifting,
                    'serv_delivery'     => $serv_delivery,
                    'payment_method_id' => isset($_POST['payment_method_id']) && !empty($_POST['payment_method_id']) ? $_POST['payment_method_id'] : 0,
                    'comment'           => $_POST['comment'] ?? '',
                    
                    'total_amount_income' => $incomePrice,       // (сумма всех товаров + доп услуги)
                    'prepay'              => $prepay,
                    'postpay'             => $postPay,
                    'total_amount_debt'   => $debt,              //Долг клиента
                ];
                
                self::MODEL_CLASS::update($id, $update);
                
                // Обработка товаров
                $itemIds = [];

                \Helpers\StockRegister::deleteMovementWithSource('transfer', $id);
                if (!empty($productsList)) {                    
                    foreach ($productsList as $key => $item) {
                        $product_id = (int)($item['product_id'] ?? 0);
                        $quantity = (int)($item['quantity'] ?? 0);
                        $item_id = (int)($item['order_item_id'] ?? 0); // ID позиции из stock_transfer_items
                        
                        if (empty($product_id) || (empty($quantity) && $quantity !== 0)) {
                            continue;
                        }
                        
                        // Проверка существующей записи
                        $existingItem = [];
                        if (!empty($item_id)) {
                            $existingItem = self::CHILD_MODEL_CLASS::getFullInfo($item_id);
                        }
                        
                        if (!empty($existingItem)) {
                            // Если количество равно 0, удаляем запись
                            if ($quantity == 0) {
                                self::CHILD_MODEL_CLASS::delete(['id' => $item_id]);
                            } else {
                                // Обновляем существующую запись
                                self::CHILD_MODEL_CLASS::update($item_id, [
                                    'product_id' => $product_id,
                                    'quantity'   => $quantity,
                                ]);
                                $itemIds[] = $item_id;
                                // Корректируем движение в регистре
                                \Helpers\StockRegister::recordMovement('transfer', $id, $update['from_warehouse_id'], $product_id, -abs($quantity));
                                \Helpers\StockRegister::recordMovement('transfer', $id, $update['to_warehouse_id'], $product_id, +abs($quantity));
                            }
                        } else {  
                            // Добавляем новую запись
                            $itemInsert = [
                                'transfer_id' => $id,
                                'product_id'  => $product_id,
                                'quantity'    => $quantity,
                            ];
                            $itemId = self::CHILD_MODEL_CLASS::insert($itemInsert);
                            $itemIds[] = $itemId;
                            // Регистрируем движение
                            \Helpers\StockRegister::recordMovement('transfer', $id, $update['from_warehouse_id'], $product_id, -abs($quantity));
                            \Helpers\StockRegister::recordMovement('transfer', $id, $update['to_warehouse_id'], $product_id, +abs($quantity));
                        }
                    }
                }
                \System\Response::okJSON(['id' => $id, 'item_ids' => $itemIds]);
            }
            \System\Response::showJSONError('Не передан id');
        }

        self::ajaxActionsCommon();
    }

	protected static function cardData(int $id): array
	{
		$data = parent::cardData($id);
		if ($data) {
			$data['products'] = self::CHILD_MODEL_CLASS::getReceiptItems($id);
		}
		return $data;
	}
}