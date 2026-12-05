<?php

namespace Controllers;

use System\Core;
use System\Response;

class Refunds extends _Base_
{
	public static $tableSettingsKey = 'return_items'; 
	public static $current_object   = 'return_items';
	
    protected const MODEL_CLASS = \Models\Refunds::class;
    private const REFUND_TYPES = [1 => 'money', 2 => 'exchange', 3 => 'warehouse'];

	public static function getFilters(){
		$filters = array(
			"select-warehouse"	=>	array("type"=>"select", "title"=> \System\Lang::getText('choose_warehouse')),
			"date"	=>	array("type"=>"input-date", "title" => \System\Lang::getText('date')),
			"search"	=>	array("type"=>"search-input")
		);
		return self::getFiltersHtml( $filters );
	}

	public static function getTableHead($only_values = false, $show_all = false, $filters = []) {
		
		$table_head = array();
		/**
		 * 
		 *   order_id
			product_ids
			reason
			type
			comment
			warehouse_id
			created_at  */
		$table_head['id'] = array(
			'name' => 'id',
			'column_td' => 'id'
		);
		$table_head['order_id'] = array(
			'name' => 'order_id',
			'column_td' => 'order_id'
		);
		$table_head['product_ids'] = array(
			'name' => 'products',
			'column_td' => 'product_ids'
		);
		$table_head['reason'] = array(
			'name' => 'reason',
			'column_td' => 'reason'
		);
		$table_head['type'] = array(
			'name' => 'type',
			'column_td' => 'type'
		);
		$table_head['comment'] = array(
			'name' => 'comment',
			'column_td' => 'comment'
		);
		$table_head['warehouse_id'] = array(
			'name' => 'warehouse',
			'column_td' => 'warehouse'
		);
		$table_head['total_refund_amount'] = array(
			'name' => 'total_refund_amount',
			'column_td' => 'total_refund_amount'
		);
		$table_head['actions'] = array(
			'name' => 'actions',
			'column_td' => 'actions'
		);
		return self::getTableHeadHtml($table_head, $only_values, $show_all);
		
	}
	
	
	public function list(): void {
		
		$data = self::getDataForTemplate_List();
		
		$data['page-id'] = 'refunds-page';
		
		Core::$template_obj->loadTemplate('_default_', $data);
		Core::$template_obj->showHtml();
		
	}

    public function ajax(): void {
		
		if (!isset($_POST['action'])) {
            \System\Core::exit('error _POST action');
		}
		
		
		
		
		if ($_POST['action'] == 'get_list') {

			$offset = (isset($_POST['offset']) ? $_POST['offset'] : 0);
			$limit  = (isset($_POST['limit'])  ? $_POST['limit']  : 20);
			$resp   = self::MODEL_CLASS::getList($offset, $limit, $_POST);
			

			$list = array();
			$orderCache = [];
			foreach ($resp as $k=>$value) {
				
				$list[$k] = array();
				
				foreach ($value as $colName => $colData) {
					
					if ($colName == "created_at" || $colName == "updated_at" || $colName == "closed_at"){
						if(!empty($colData)){
							$colData = date("d.m.Y H:i:s", strtotime($colData));
						}
					}
					else if ($colName == "product_ids"){
						$prodData = \Models\RefundItems::getRefundItems( $value["id"] );
						$colData = "";
						foreach ($prodData as $item) {
							$attributes = \Models\Attributes::getAttributesForProduct($item["product_id"]);
							$attributeParts = [];
							foreach ($attributes as $attr_data) {
								if (!empty($attr_data["attribute_value"])) {
									$attributeParts[] = '<span class="attr_name">'.$attr_data["attribute_name"].':&nbsp;</span><span class="attr_value">'.$attr_data["attribute_value"].'</span>';
								}
							}
							$attributesHTML = !empty($attributeParts) ? '<div class="refund-product-attributes">'.implode(' | ', $attributeParts).'</div>' : '';
							$imgHTML = !empty($item["image"]) ? "<img src='{$item["image"]}' height='50px' />" : "";
							$quantityHTML = !empty($item["refund_quantity"]) ? ' ('.(int)$item["refund_quantity"].')' : '';
							$colData .= '<div class="product-in-order"><span class="prod-name">'.$item["name"].$quantityHTML.'</span>'.$imgHTML.$attributesHTML.'</div>';
						}
					}
					else if ($colName == "warehouse_id"){
						$colData = \Models\Warehouses::getWarehouseById((int)$colData);
					}
					
					$list[$k][$colName] = $colData;
					
				}
				$orderId = (int)($value['order_id'] ?? 0);
				if ($orderId > 0) {
					if (!array_key_exists($orderId, $orderCache)) {
						$order = \Models\Orders::getFullInfo($orderId);
						$orderCache[$orderId] = empty($order) ? null : [
							'date' => !empty($order['created_at']) ? date('d.m.Y', strtotime($order['created_at'])) : '',
							'status' => (string)(\Models\OrderStatuses::getStatusText((int)($order['status_id'] ?? 0)) ?? ''),
						];
					}
					$list[$k]['order_created_date'] = $orderCache[$orderId]['date'] ?? '';
					$list[$k]['order_status'] = $orderCache[$orderId]['status'] ?? '';
				}
			}
			
			
			\System\Response::okJSON([
				'list'      => $list,
				'total_num' => self::MODEL_CLASS::getNumRecords($_POST),
			]);
			
		}
		
		
        else if ($_POST['action'] == 'load_card') {

            if ( !isset($_POST['id']) ) {
                \System\Core::exit('not isset id!');
            }
			
			
            $id       = (int)($_POST['id']??0);
			$order_id = (int)($_POST['order_id']??0);
			
            $data = self::getRefundInfo($id, $order_id);
			
            if ( ($id > 0) && empty($data) ) {
                \System\Core::exit('empty data');
            }
			if ( ($order_id > 0) && empty($data['order']) ) {
                \System\Core::exit('empty order');
            }
			
			
            echo \System\Core::$template_obj->loadTemplatePart('cards/refund_card', $data);
            \System\Core::exit();
			
        }
		
		
		//-----------------------
		else if ($_POST['action'] == 'add') { 
			$type = self::REFUND_TYPES[(int)($_POST['refund_type'] ?? 0)] ?? null;
			if ($type === null) {
				Response::showJSONError('Выберите тип возврата.');
			}

			$pIds = array();
			$oId = (int)($_POST['order_id'] ?? 0);
			global $SQL;
			$transaction = new \Helpers\OrderSaveTransaction($SQL->SQLi);
			$order = $transaction->lockOrder($oId);
			if (!$order || !empty($order['deleted_at']) || !empty($order['isMarkedForDeletion'])) {
				Response::showJSONError('Возврат можно оформить только по существующему заказу.');
			}
			$wh_id = (int)$order['warehouse_id'];

			$products = $_POST['products'] ?? array();
			if(is_array($products) && count($products) > 0){
				foreach ($products as $product) {
					if( !empty($product["refund_quantity"]) ){
						$pIds[] = $product["product_id"];
					}
				}
			}

			$shiftId = \Models\Shifts::getCurrentShiftId($wh_id);
			if (!$shiftId) {
				\System\Response::showJSONError(\System\Lang::getText('no_active_shift'));
			}

			$refAmount = (float)$_POST["total_refund_amount"] ?? 0;
			$insert = [
				'order_id'	=> $oId,
				'product_ids'	=> implode(", ", $pIds),
				'reason'	=> isset($_POST["reason"]) ? $_POST["reason"] : '',
				'type'	=> $type,
				'comment'	=> (string)$_POST["refund_comment"] ?? '', 
				'total_refund_amount' => $refAmount,
				'warehouse_id'	=> $wh_id,
				'payment_method_id'	=> (int)$_POST["payment_method_id"] ?? 0,
			];
			
			$new_id = self::MODEL_CLASS::insert($insert);
			if (!$new_id) {
				Response::showJSONError('Возврат не сохранён. Повторите попытку.');
			}
			

			if(is_array($products) && count($products) > 0){

				foreach ($products as $product) {
					if( !empty($product["refund_quantity"]) ){
						$insertToReturns = array(
						 	'return_id'	=>	$new_id,
						 	'product_id'	=>	(int)$product["product_id"],
						 	'quantity'	=>	(int)$product["refund_quantity"],
						);
						\Models\ProductReturnItems::insert($insertToReturns);
						//т.к. возврат это + в кассу - возврващем
						\Helpers\StockRegister::recordMovement('refund', $new_id, $wh_id, (int)$product["product_id"], +abs((int)$product["refund_quantity"]) );
					}
				}
			}

			$entry = [
				'amount'   => $refAmount,
				'comment'  => \System\Lang::getText('refund_from_order').' #' . $oId,
				'order_id' => $oId,
				'time'     => date('Y-m-d H:i:s'),
				'payment_method' => $insert["payment_method_id"],
			];
			if (!\Models\Shifts::appendCashMovement($shiftId, $entry, 'cash_out')) {
				Response::showJSONError('Возврат не сохранён: не удалось записать движение кассы.');
			}

			$transaction->commit();
			\System\Response::okJSON(['id' => $new_id]);
			
			
		}
		
		else if ($_POST['action'] == 'edit') {
			
			$id = (int) $_POST['item_id'];
			if ($id > 0) {
				
				$oId = (int)($_POST['order_id'] ?? 0);
				global $SQL;
				$transaction = new \Helpers\OrderSaveTransaction($SQL->SQLi);
				$order = $transaction->lockOrder($oId);
				if (!$order || !empty($order['deleted_at']) || !empty($order['isMarkedForDeletion'])) {
					Response::showJSONError('Редактирование возврата доступно для действующего заказа.');
				}

				$check = self::MODEL_CLASS::getFullInfo($id);
				if (!$check || (int)$check['order_id'] !== $oId) {
					Response::showJSONError('Возврат не найден для этого заказа.');
				}
				$products = $_POST['products'] ?? array();

				$wh_id = (int)$order['warehouse_id'];
				$refAmount = (float)$_POST["total_refund_amount"] ?? 0;
				$paymentChanged = (float)$check['total_refund_amount'] !== $refAmount
					|| (int)($check['payment_method_id'] ?? 0) !== (int)($_POST['payment_method_id'] ?? 0);
				$shiftId = $paymentChanged ? \Models\Shifts::getCurrentShiftId($wh_id) : 0;
				if ($paymentChanged && !$shiftId) {
					\System\Response::showJSONError(\System\Lang::getText('no_active_shift'));
				}
				//редактирование TODO, товары не меняются пока что 
				$selectedProductIds = [];
				foreach ($products as $product) {
					if (!empty($product['refund_quantity']) && !empty($product['product_id'])) {
						$selectedProductIds[] = (int)$product['product_id'];
					}
				}
				$update = [
					'product_ids' => implode(", ", $selectedProductIds),
					'reason'	=> $_POST['reason'] ?? $check['reason'],
					'type'	=> self::REFUND_TYPES[(int)($_POST['refund_type'] ?? 0)] ?? $check['type'],
					'comment'	=> (string)$_POST["refund_comment"] ?? '', 
					'total_refund_amount' => $refAmount,
					'payment_method_id'	=> (int)$_POST["payment_method_id"] ?? 0,
				];
				
				
				self::MODEL_CLASS::update($id, $update);

				if ($paymentChanged) {
					$entry = [
						'amount'   => $check["total_refund_amount"],
						'comment'  => \System\Lang::getText('edit_refund_from_order').' #' . $oId,
						'order_id' => $oId,
						'time'     => date('Y-m-d H:i:s'),
						'payment_method' => $check['payment_method_id'] ?? 0,
					];
					if (!\Models\Shifts::appendCashMovement($shiftId, $entry, 'cash_in')) {
						Response::showJSONError('Возврат не сохранён: не удалось записать движение кассы.');
					}
					$entry['amount'] = $refAmount;
					$entry['payment_method'] = $update["payment_method_id"];
					if (!\Models\Shifts::appendCashMovement($shiftId, $entry, 'cash_out')) {
						Response::showJSONError('Возврат не сохранён: не удалось записать движение кассы.');
					}
				}

				foreach ($products as $row) {
					$rowId = (int)($row['refund_item_id'] ?? 0);
					$productId = (int)($row['product_id'] ?? 0);
					$newQuantity = max(0, (int)($row['refund_quantity'] ?? 0));
					if ($productId <= 0) continue;

					$item = $rowId > 0 ? \Models\ProductReturnItems::getFullInfo($rowId) : [];
					if (!empty($item) && (int)($item['return_id'] ?? 0) !== $id) $item = [];

					if (!empty($item)) {
						$oldQuantity = (int)($item['quantity'] ?? 0);
						if ($newQuantity === 0) {
							\Models\ProductReturnItems::delete(['id' => $rowId]);
							$quantityDelta = -$oldQuantity;
						} else {
							\Models\ProductReturnItems::update($rowId, [
								'product_id' => $productId,
								'quantity' => $newQuantity,
							]);
							$quantityDelta = $newQuantity - $oldQuantity;
						}
						if ($quantityDelta !== 0) {
							\Helpers\StockRegister::recordMovement('refund', $id, $wh_id, $productId, $quantityDelta);
						}
					} elseif ($newQuantity > 0) {
						\Models\ProductReturnItems::insert([
							'return_id' => $id,
							'product_id' => $productId,
							'quantity' => $newQuantity,
						]);
						\Helpers\StockRegister::recordMovement('refund', $id, $wh_id, $productId, $newQuantity);
					}
				}
				$transaction->commit();
				\System\Response::okJSON();
				
			}
		
		}  
		
		
		
		
		//-----------------------
		self::ajaxActionsCommon();
		
		
    }
	
	
	
	
	
	public static function getRefundInfo(int $refund_id, int $order_id): array {
		
		
		$data = (array)self::MODEL_CLASS::getFullInfo($refund_id);

		// Из списка возвратов карточка открывается без order_id — берём заказ из самого возврата
		if ($order_id <= 0 && !empty($data['order_id'])) {
			$order_id = (int)$data['order_id'];
		}

		$list = [];
		if (!empty($data)) {
			
			$data['created_at'] = date("d.m.Y H:i", strtotime($data["created_at"]));
			
			
			$list = \Models\RefundItems::getRefundItems($refund_id);
			
			foreach ($list as $key => $listitem) {
				
				$product_id = $listitem['product_id'];
				
				$list[$key]["quantity"] = (int)\Models\OrderItems::getColumnValue('quantity', ['order_id'=>$order_id,'product_id'=>$product_id]);
				$list[$key]["price"]    = (float)\Models\OrderItems::getColumnValue('price',  ['order_id'=>$order_id,'product_id'=>$product_id]);
				
				
				
				$list[$key]["images"] = [];
				for ($i=0; $i < 1; $i++) {    
					$ti = $i;
					if($ti == 0){$ti = "";}
					$img_key = "image{$ti}"; 
					$list[$key]["images"][$i] = [];
					if (isset($list[$key][$img_key]) ) { 
						if(!empty($list[$key][$img_key])){
							if(strpos($list[$key][$img_key], "http") !== 0){//если текст не начинается с http
								$preview_path = "/assets/productImages/{$list[$key]["product_id"]}/preview/".basename($list[$key][$img_key]);
								$list[$key]["images"][$i]["preview"] = $preview_path;
							}
							$list[$key]["images"][$i]["full"] = $list[$key][$img_key];
						}
						unset($list[$key][$img_key]); 
					} 
				}
				
			}
			
		}
		else {
			
			if (!empty($order_id)) {
				
				
				$list = \Models\OrderItems::getOrderItems($order_id);
				
				foreach ($list as $key => $listitem) {
					
					$list[$key]["refund_item_id"]  = 0;
					$list[$key]["refund_quantity"] = 0;
					
					
					$list[$key]["images"] = [];
					for ($i=0; $i < 1; $i++) {    
						$ti = $i;
						if($ti == 0){$ti = "";}
						$img_key = "image{$ti}"; 
						$list[$key]["images"][$i] = [];
						if (isset($list[$key][$img_key]) ) { 
							if(!empty($list[$key][$img_key])){
								if(strpos($list[$key][$img_key], "http") !== 0){//если текст не начинается с http
									$preview_path = "/assets/productImages/{$list[$key]["product_id"]}/preview/".basename($list[$key][$img_key]);
									$list[$key]["images"][$i]["preview"] = $preview_path;
								}
								$list[$key]["images"][$i]["full"] = $list[$key][$img_key];
							}
							unset($list[$key][$img_key]); 
						} 
					}
					
				}
				
				
			}
			
		}
		
		$data['products'] = $list;
		
		
		
		
		$data['order_id'] = $order_id; 
		$data['order']    = (array)\Controllers\Orders::getOrderInfo($order_id);
		
		$data['isEditable'] = (bool)1;
		$data['status']     = ($stTmp['name']??'Неизвестный статус');
		
		
		
		return $data;
		
	}

	
	
	
	
	
	
	
	
}





