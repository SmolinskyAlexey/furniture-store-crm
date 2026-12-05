<?php

namespace Controllers;

use System\Core;

class WriteOffs extends _Base_ {

    public static $tableSettingsKey = 'writeoffs';
    public static $current_object   = 'writeoff';
    
    protected const MODEL_CLASS = \Models\ProductWriteOffs::class;
    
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
        
        $table_head['product_id'] = array(
            'name' => 'product',
            'column_td' => 'product_id'
        );  
        $table_head['quantity'] = array(
            'name' => 'quantity',
            'column_td' => 'quantity'
        );
        $table_head['warehouse_id'] = array(
            'name' => 'warehouse',
            'column_td' => 'warehouse_id'
        );
        $table_head['reason'] = array(
            'name' => 'reason',
            'column_td' => 'reason'
        );
        $table_head['comment'] = array(
            'name' => 'comment',
            'column_td' => 'comment'
        );
        $table_head['manager_id'] = array(
            'name' => 'manager',
            'column_td' => 'manager_id'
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
        $data['page-id'] = 'writeoffs-page';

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
            $resp   = \Models\ProductWriteOffs::getList($offset, $limit, $_POST);
            
            $list = array();
            foreach ($resp as $key => $value) {
                foreach ($value as $colName => $colData) {
                    if($colName == "created_at"){
                        if(!empty($colData)){
                            $colData = date("d.m.Y H:i", strtotime($colData));
                        }
                    }
                    $list[$key][$colName] = $colData;
                }
                $list[$key]['warehouse_name'] = \Models\Warehouses::getNameWithLangById($value['warehouse_id']);
                $list[$key]['manager_name']   = \Models\TeamUsers::getNameWithLangById($value['manager_id']);
                $prodInfo = \Models\Products::getFullInfo($value["product_id"]);
                $prodInfo["attributes"] = \Models\Attributes::getAttributesForProduct($value["product_id"]);
                $list[$key]['products']       = array($prodInfo);
            }
            
            \System\Response::okJSON([
                'list'      => $list,
                'total_num' => \Models\ProductWriteOffs::getNumRecords($_POST),
            ]);
        }
        else if ($_POST['action'] == 'add') {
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
