<?php

namespace Controllers;

use System\Core;

class StockTransfers extends _Base_ {

    public static $tableSettingsKey = 'stock_transfers'; 
    public static $current_object   = 'stock_transfer'; 
    
    protected const MODEL_CLASS = \Models\StockTransfers::class;
    protected const CHILD_MODEL_CLASS = \Models\StockTransferItems::class;

    public function __construct()
    {
        \System\Template::$createBtn = true;
    }
    
    public static function getTableHead($only_values = false, $show_all = false, $filters = [])
    {
        $table_head = array();

        $table_head['id'] = array(
            'name' => '№',
            'column_td' => 'id'
        );
        $table_head['products'] = array(
            'name' => 'products',
            'column_td' => 'products'
        );
        $table_head['from_warehouse_id'] = array(
            'name' => 'from_warehouse',
            'column_td' => 'from_warehouse'
        );
        $table_head['to_warehouse_id'] = array(
            'name' => 'to_warehouse',
            'column_td' => 'to_warehouse'
        );
        $table_head['manager_id'] = array(
            'name' => 'manager',
            'column_td' => 'manager'
        );
        $table_head['carrier_id'] = array(
            'name' => 'carrier',
            'column_td' => 'carrier'
        );
        $table_head['status'] = array(
            'name' => 'status',
            'column_td' => 'status'
        ); 
        $table_head['comment'] = array(
            'name' => 'comment',
            'column_td' => 'comment'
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
        $data['page-id'] = 'stocktransfers-page';

        $data["filters"] = '
            <div class="search-bar">
                <input type="text" class="search-input-with-clear search-input" placeholder="Поиск...">
                <button class="clear-btn" type="button">
                    <svg width="20" height="20" viewBox="0 0 20 20" fill="currentColor">
                        <path d="M15 5L5 15M5 5l10 10" stroke="currentColor" stroke-width="2" stroke-linecap="round"></path>
                    </svg>
                </button>
                <button class="search-btn" type="submit">🔍</button>
            </div>';

        
        Core::$template_obj->loadTemplate('_default_', $data);
        Core::$template_obj->showHtml();
    }
    
    public function ajax(): void {
        if (!isset($_POST['action'])) {
            \System\Core::exit('error _POST action');
        }
        
        if ($_POST['action'] == 'get_list') {
            $offset = (isset($_POST['offset']) ? $_POST['offset'] : 0);
            $limit  = (isset($_POST['limit'])  ? $_POST['limit']  : 5);
            $resp   = self::MODEL_CLASS::getList($offset, $limit, $_POST);
            
            $list = array();
            foreach ($resp as $key => $value) {
                foreach ($value as $colName => $colData) {
                    if($colName == "created_at"){
                        if(!empty($colData)){
                            $colData = date("d.m.Y H:i", strtotime($colData));
                        }
                    }
                    if($colName == "from_warehouse_id" || $colName == "to_warehouse_id"){
                        $colData = \Models\Warehouses::getNameById((int)$colData);
                    }
                    if($colName == "carrier_id"){
                        $colData = \Models\Contractors::getNameById((int)$colData);
                    }
                    if($colName == "manager_id"){
                        $colData = \Models\TeamUsers::getNameById((int)$colData);
                    }
                    if($colName == "status"){
                        switch ($colData) {
                            case 0: $colData = 'В работе'; break;
                            case 1: $colData = 'Завершено'; break;
                            default: $colData = $colData;
                        }
                    }
                    $list[$key][$colName] = $colData;
                }
                $list[$key]['products'] = self::CHILD_MODEL_CLASS::getReceiptItems($list[$key]["id"]);

            }
            
            \System\Response::okJSON([
                'list'      => $list,
                'total_num' => self::MODEL_CLASS::getNumRecords($_POST),
            ]);
        }
        else if ($_POST['action'] == 'add') {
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
        else if ($_POST['action'] == 'get') {
            $id = (int)($_POST['id'] ?? 0);
            if ($id) {
                $data = self::getTransferInfo($id);
                \System\Response::okJSON([
                    'data' => (object)$data,
                ]);
            }
            \System\Response::showJSONError('Не передан id перемещения');
        }
        else if ($_POST['action'] == 'load_card') {
            if (!isset($_POST['id'])) {
                \System\Core::exit('not isset id!');
            }
            
            $id = (int) $_POST['id'];
            $data = self::getTransferInfo($id);
            
            if (!empty($id) && empty($data)) {
                \System\Core::exit('empty data!');
            }
            
            echo \System\Core::$template_obj->loadTemplatePart('cards/'.static::$tableSettingsKey.'_card', $data);
            \System\Core::exit();
        }
        self::ajaxActionsCommon();
    }

    public static function getTransferInfo(int $transferId): array {
        if ($transferId <= 0) {
            return [];
        }
        
        $data = self::MODEL_CLASS::getFullInfo($transferId);
        $data['products'] = self::CHILD_MODEL_CLASS::getReceiptItems($data["id"]);
        return $data;
    }
}