<?php

namespace Controllers;

use System\Core;

class SupplierRequests extends _Base_
{

	public static $tableSettingsKey = 'supplier_requests';

	protected const MODEL_CLASS = \Models\SupplierRequests::class;

	public function __construct()
	{
		\System\Template::$createBtn = true;
	}

	public static function getFilters()
	{

		$filters = array(
			"select-status"		=> array(
				"type" => "select",
				"title" => \System\Lang::getText('choose_status'),
				"custom_data" => array(
					array('id' => 'pending', "name" => 'В обработке'),
					array('id' => 'delivered', "name" => 'Доставлен'),
					array('id' => 'received', "name" => 'Принят')
				),
			),
			"show-only-deleted"	=> array("type"	=> "checkbox", "title"=> 'Только удалённые'),
			"search"			=> array("type" => "search-input")
		);
		return self::getFiltersHtml($filters);
	}

	public static function getTableHead($only_values = false, $show_all = false, $filters = [])
	{

		$table_head = array();

		$table_head['id'] = array(
			'name' => 'application_date',
			'column_td' => 'id'
		);
		$table_head['order_id'] = array(
			'name' => 'order',
			'column_td' => 'order_id'
		);
		$table_head['manager_id'] = array(
			'name' => 'manager_warehouse',
			'column_td' => 'manager_id'
		);
		$table_head['product_ids'] = array(
			'name' => 'products',
			'column_td' => 'product_ids'
		);
		$table_head['total_amount'] = array(
			'name' => 'amount',
			'column_td' => 'total_amount'
		);
		$table_head['supplier_id'] = array(
			'name' => 'supplier',
			'column_td' => 'supplier_id'
		);
		$table_head['status'] = array(
			'name' => 'status',
			'column_td' => 'status'
		);
		$table_head['comment'] = array(
			'name' => 'comment',
			'column_td' => 'comment'
		);

		return self::getTableHeadHtml($table_head, $only_values, $show_all);
	}

	public function list(): void
	{

		$data = self::getDataForTemplate_List();
		$data['is_big_popup'] = true;
		$data['page-id'] = 'supplier-requests-page';


		Core::$template_obj->loadTemplate('_default_', $data);
		Core::$template_obj->showHtml();
	}

	public function ajax(): void
	{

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
				$prodsdata   = \Models\SupplierRequestItems::getRequestItems($value["id"]);
				foreach ($value as $colName => $colData1) {
					$colData = $colData1;
					if ($colName == "created_at" || $colName == "updated_at" || $colName == "planned_delivery_date" || $colName == "closed_at") {
						if (!empty($colData)) {
							$colData = date("d.m.Y H:i", strtotime($colData));
						}
					}
					if ($colName == "product_ids") {
						$colData = '';
						foreach ($prodsdata as $prod) {
							$colData .= $prod["name"] . " (" . $prod["quantity"] . ")<br>";
						}
					} else if ($colName == "manager_id") {
						$manager = \Models\TeamUsers::getFullInfo((int)$colData);
						$colData = isset($manager["name"]) ? $manager["name"] : \System\Lang::getText("unknown"); 
					} else if ($colName == "supplier_id") {
						$supplier = \Models\Contractors::getFullInfo((int)$colData);
						$colData = isset($supplier["name"]) ? $supplier["name"] : \System\Lang::getText("unknown");
					} else if ($colName == "warehouse_dest_id") {
						$colData = \Models\Warehouses::getWarehouseById((int)$colData);
					} else if ($colName == "created_at" || $colName == "updated_at" || $colName == "delivered_date" || $colName == "closed_at") {
						if (!empty($colData)) {
							$colData = date("d.m.Y", strtotime($colData));
						}
					} else if($colName == "received_date"){
						if(!empty($value["received_date"])){
							$colData = \System\Lang::getText("accepted")." - ".date("d.m.Y", strtotime($value["received_date"]) );
						}
					} else if($colName == "comment"){
						if(empty($colData)){
							$colData = '';
						}
					}
					$list[$key][$colName] = $colData;
				}
			 	if (isset( $list[$key]["order_id"] ) ){
					if (empty($list[$key]["order_id"])) {
						$list[$key]["order_html_info"] = '-';  
					}else{
						$orderInfo = \Models\Orders::getFullInfo((int)$list[$key]["order_id"]);
						/*
							№ {идЗаказа} от {датаСоздЗаказа} / {статус}
							доставка - {хх.хх.хххх}
						*/
						$list[$key]["order_html_info"] = "№ {$orderInfo["id"]} от ".date("d.m.Y", strtotime($orderInfo["created_at"]) )." / ".(\Models\OrderStatuses::getStatusText((int)$orderInfo["status_id"]) ?? \System\Lang::getText("unknown"));
						if(!empty($value["delivered_date"])){
							$list[$key]["order_html_info"] .= "<br>\n".\System\Lang::getText("delivery")." - ".date("d.m.Y", strtotime($value["delivered_date"]) ); 
						}
					}
				}
				$list[$key]["products"] = $prodsdata;
				$list[$key]["total_amount"] = array_reduce($prodsdata, static function ($total, $product) {
					return $total + ((float)($product["price"] ?? 0) * (int)($product["quantity"] ?? 0));
				}, 0.0);
				foreach ($list[$key]["products"] as $prKey => $productInRow) {
					$attributes = \Models\Attributes::getAttributesForProduct($productInRow["product_id"]);
					$list[$key]["products"][$prKey]["attributes"] = $attributes; 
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

			$wh_id = isset($_POST['warehouse_dest_id']) && !empty($_POST['warehouse_dest_id']) ? (int)$_POST['warehouse_dest_id'] : 0;
			$auth_user = \System\Auth::$auth_user;
			$manager_id = (!isset($_POST['manager_id']) || (isset($_POST['manager_id']) && empty($_POST['manager_id'])) || $_POST['manager_id'] == 'all') ? $auth_user['id'] : (int)$_POST['manager_id'];

			$shiftId = \Models\Shifts::getCurrentShiftId($wh_id);
			if (empty($wh_id)) {
				\System\Response::showJSONError('Не выбран салон');
			}
			if (!$shiftId) {
				\System\Response::showJSONError('Нет активной смены');
			}
			if (empty($manager_id)) {
				\System\Response::showJSONError('Не выбран менеджер');
			}
			if ( !isset($_POST['supplier_id']) || empty($_POST['supplier_id']) ) {
				\System\Response::showJSONError('Не выбран поставщик');
			}
			

			// totalServicesPrice
			$serv_assembly    = (float)$_POST['serv_assembly'] ?? 0;
			$serv_packaging   = (float)$_POST['serv_packaging'] ?? 0;
			$serv_lifting     = (float)$_POST['serv_lifting'] ?? 0;
			$serv_delivery    = (float)$_POST['serv_delivery'] ?? 0;

			$totalProductsPrice = 0;
			if (isset($_POST['products']) && !empty($_POST['products'])) {
				$productsList = (array)$_POST['products'];
				foreach ($productsList as $key => $value) {
					$totalProductsPrice += (float)$value["price"] * (int)$value["quantity"];
				}
			}

			$totalServicesPrice =  $serv_assembly + $serv_packaging + $serv_lifting + $serv_delivery;

			// incomePrice
			$prepay  = (float)$_POST['prepay']  ?? 0;
			$postPay = (float)$_POST['postpay'] ?? 0;

			$incomePrice = $totalProductsPrice + $totalServicesPrice;
			$debt        = $incomePrice - $prepay - $postPay;

			$_POST['received'] = isset($_POST['received']) && !empty($_POST['received']) ? 1 : 0;
			$_POST['delivered'] = isset($_POST['delivered']) && !empty($_POST['delivered']) ? 1 : 0;
			$status = (int)$_POST['received'] == 1 ? 'received' : ((int)$_POST['delivered'] == 1 ? 'delivered' : 'pending');

			$insert = [ 
				'order_id'	=> $_POST['order_id'] ?? 0,
				'manager_id'	=> $manager_id,
				'warehouse_dest_id'	=> $wh_id,
				'supplier_id'	=> isset($_POST['supplier_id']) && !empty($_POST['supplier_id']) ? $_POST['supplier_id'] : 0,
				'received_date'		=>	isset($_POST['received_date']) && !empty($_POST['received_date']) ? $_POST['received_date'] : date("Y-m-d"),
				'delivered_date'	=>	isset($_POST['delivered_date']) && !empty($_POST['delivered_date']) ? $_POST['delivered_date'] : date("Y-m-d"),
				'status'	=> $status,
				'received'	=> isset($_POST['received']) && !empty($_POST['received']) ? 1 : 0,
				'delivered'	=> isset($_POST['delivered']) && !empty($_POST['delivered']) ? 1 : 0,
				'serv_packaging'    => $serv_packaging,
				'serv_assembly'     => $serv_assembly,
				'serv_lifting'      => $serv_lifting,
				'serv_delivery'     => $serv_delivery,
				'payment_method_id' => isset($_POST['payment_method_id']) && !empty($_POST['payment_method_id']) ? $_POST['payment_method_id'] : 0,
				'comment'           => $_POST['comment'] ?? '',

				'total_amount_income' => $incomePrice,       // (сумма всех товаров + доп услуги)
				'prepay'              => $prepay,
				'postpay'             => $postPay,
				'total_amount_debt'   => $debt,              //Долг клиента
			];

			try {
				$id = self::MODEL_CLASS::insert($insert);

				// Создаем директорию для продукта
			    $basePath = $_SERVER['DOCUMENT_ROOT'] . "/assets/supplierRequestFiles/{$id}/";
			    $previewPath = $basePath . "preview/";
			    
			    if (!file_exists($basePath)) {
		        mkdir($basePath, 0755, true);
		        mkdir($previewPath, 0755, true);
			    }
			    
			    // Массив для обновления путей к изображениям
			    $update = [];
			    
			    // Обрабатываем каждое изображение
			    for ($i = 1; $i <= 5; $i++) {
			        $fileKey = "file{$i}";
			        if (isset($_FILES[$fileKey]) && $_FILES[$fileKey]['error'] === UPLOAD_ERR_OK) {
			            try {
			                $filename = \Helpers\AttachmentUpload::store($_FILES[$fileKey], $basePath, "file{$i}_");
			                $update[$fileKey] = "/assets/supplierRequestFiles/{$id}/{$filename}";
			            } catch (\RuntimeException $exception) {
			                error_log('Supplier request attachment rejected: ' . $exception->getMessage());
			                $update[$fileKey] = '';
			            }
			        } else {
			            $update[$fileKey] = '';
			        }
			    }
			    
			    // Обновляем запись с путями к изображениям
			    if (!empty($update)) {
			        self::MODEL_CLASS::update($id, $update);
			    }

				$suplReqId = $id;
				if (isset($_POST["products"]) && is_array($_POST["products"])) {
					foreach ($_POST["products"] as $ofs) {
						if (isset($ofs["product_id"])) {

							$qnt = $ofs["quantity"]; //получаем к-во из товара
							if (!empty($suplReqId)) {
								$insertSupplierRequestItems = array(
									'supplier_request_id'	=> $suplReqId,
									'product_id'	=> (int)$ofs["product_id"],
									'quantity'	=> $qnt,
									'price'		=> (float)$ofs["price"],
									'note'		=> $ofs["note"] ?? '', //подпись из поля для ввода
								);
								\Models\SupplierRequestItems::insert($insertSupplierRequestItems);

								if ((int)$insert["received"] == 1) {
									//при переходе из 0 в 1 заносим товар на склад
									\Helpers\StockRegister::recordMovement('suppl_receipt', $id, $wh_id, (int)$ofs["product_id"], +abs($qnt));
								}
								if ((int)$insert['received'] == 1 && (int)$insert["delivered"] == 1) {
									//при переходе из 0 в 1 убираем товар со склада, т.к. отправлен покупателю  
									// \Helpers\StockRegister::recordMovement('suppl_receipt', $id, $wh_id, (int)$ofs["product_id"], -abs($qnt) );
								}
							}
						}
					}
				}


				if(!empty($prepay)){
					$entry = [
						'amount'   => $prepay,
						'payment_method' => isset($_POST['payment_method_id']) && !empty($_POST['payment_method_id']) ? $_POST['payment_method_id'] : 0,
						'comment'  => \System\Lang::getText('prepay_by_supplier_request') . ' #' . $id,
						'order_id' => 0,
						'time'     => date('Y-m-d H:i:s'),
						'payment_method' => $insert["payment_method_id"],
					];

					$success = \Models\Shifts::appendCashMovement($shiftId, $entry, "cash_out");
				}
				if ((int)$insert["received"] == 1) {
					$entry = [
						'amount'   => $postPay,
						'payment_method' => isset($_POST['payment_method_id']) && !empty($_POST['payment_method_id']) ? $_POST['payment_method_id'] : 0,
						'comment'  => \System\Lang::getText('postpay_by_supplier_request') . ' #' . $id,
						'order_id' => 0,
						'time'     => date('Y-m-d H:i:s'),
						'payment_method' => $insert["payment_method_id"],
					];
					$success = \Models\Shifts::appendCashMovement($shiftId, $entry, "cash_out");
				}
			}catch (\Exception $e) {
			    \System\Response::showJSONError(\System\Lang::getText('error_insert_row_in_table')." SupplierRequests: " . $e->getMessage());
			}
			\System\Response::okJSON(['id' => $id]);
		} else if ($_POST['action'] == 'edit') {

			global $AUTH_USER;

			$id = (int) $_POST['item_id'];
			if ($id > 0) {

				$check = self::MODEL_CLASS::getFullInfo($id);
				if (empty($check)) {
					\System\Response::showJSONError();
				}

				$wh_id = isset($_POST['warehouse_dest_id']) && !empty($_POST['warehouse_dest_id']) ? (int)$_POST['warehouse_dest_id'] : 0;
				$auth_user = \System\Auth::$auth_user;
				$manager_id = (!isset($_POST['manager_id']) || (isset($_POST['manager_id']) && empty($_POST['manager_id'])) || $_POST['manager_id'] == 'all') ? $auth_user['id'] : (int)$_POST['manager_id'];
				$shiftId = \Models\Shifts::getCurrentShiftId($wh_id);

				$totalProductsPrice = 0;
				if (isset($_POST['products']) && !empty($_POST['products'])) {
					$productsList = (array)$_POST['products'];
					foreach ($productsList as $key => $value) {
						$totalProductsPrice += (float)$value["price"] * (int)$value["quantity"];
					}
				}

				// totalServicesPrice
				$serv_assembly    = (float)$_POST['serv_assembly'] ?? 0;
				$serv_packaging   = (float)$_POST['serv_packaging'] ?? 0;
				$serv_lifting     = (float)$_POST['serv_lifting'] ?? 0;
				$serv_delivery    = (float)$_POST['serv_delivery'] ?? 0;

				$totalServicesPrice = $serv_assembly + $serv_packaging + $serv_lifting + $serv_delivery;

				// incomePrice
				$prepay  = (float)$_POST['prepay']  ?? 0;
				$postPay = (float)$_POST['postpay'] ?? 0;

				$incomePrice = $totalProductsPrice + $totalServicesPrice;
				$debt        = $incomePrice - $prepay - $postPay;

				$update = [
					'order_id'	=> $_POST['order_id'] ?? 0,
					'manager_id'	=> $manager_id,
					'warehouse_dest_id'	=> $wh_id,
					'supplier_id'	=> isset($_POST['supplier_id']) && !empty($_POST['supplier_id']) ? $_POST['supplier_id'] : 0,
					'received_date'		=>	isset($_POST['received_date']) && !empty($_POST['received_date']) ? $_POST['received_date'] : date("Y-m-d"),
					'delivered_date'	=>	isset($_POST['delivered_date']) && !empty($_POST['delivered_date']) ? $_POST['delivered_date'] : date("Y-m-d"),
					'status'	=> '',
					'received'	=> isset($_POST['received']) && !empty($_POST['received']) ? 1 : 0,
					'delivered'	=> isset($_POST['delivered']) && !empty($_POST['delivered']) ? 1 : 0,
					'serv_packaging'    => $serv_packaging,
					'serv_assembly'     => $serv_assembly,
					'serv_lifting'      => $serv_lifting,
					'serv_delivery'     => $serv_delivery,
					'payment_method_id' => isset($_POST['payment_method_id']) && !empty($_POST['payment_method_id']) ? $_POST['payment_method_id'] : 0,
					'comment'           => $_POST['comment'] ?? '',

					'total_amount_income' => $incomePrice,       // (сумма всех товаров + доп услуги)
					'prepay'              => $prepay,
					'postpay'             => $postPay,
					'total_amount_debt'   => $debt,              //Долг клиента
				];


				if ((int)$check["received"] == 1) {
					$update["received"] = $check["received"]; //не меняем если товар уже принят
				}
				if ((int)$check["delivered"] == 1) {
					$update["delivered"] = $check["delivered"]; //не меняем, если товар отправлен покупателю
				}
				$status = (int)$update["received"] == 1 ? 'received' : ((int)$update["delivered"] == 1 ? 'delivered' : 'pending');
				$update["status"] = $status;
				$entry = [
					'amount'   => $check["prepay"],
					'payment_method' => isset($_POST['payment_method_id']) && !empty($_POST['payment_method_id']) ? $_POST['payment_method_id'] : 0,
					'comment'  => \System\Lang::getText('cancel_prepay_by_supplier_request_edit') . ' #' . $id,
					'order_id' => 0,
					'time'     => date('Y-m-d H:i:s'),
				];
				$success = \Models\Shifts::appendCashMovement($shiftId, $entry, "cash_in");

				$entry = [
					'amount'   => $prepay,
					'payment_method' => isset($_POST['payment_method_id']) && !empty($_POST['payment_method_id']) ? $_POST['payment_method_id'] : 0,
					'comment'  => \System\Lang::getText('prepay_by_supplier_request_edit') . ' #' . $id,
					'order_id' => 0,
					'time'     => date('Y-m-d H:i:s'),
				];
				$success = \Models\Shifts::appendCashMovement($shiftId, $entry, "cash_out");

				if ((int)$check['received'] == 0 && (int)$update["received"] == 1) {
					//при переходе из 0 в 1 заносим товар на склад
					$entry = [
						'amount'   => $postPay,
						'payment_method' => isset($_POST['payment_method_id']) && !empty($_POST['payment_method_id']) ? $_POST['payment_method_id'] : 0,
						'comment'  => \System\Lang::getText('postpay_by_supplier_request') . ' #' . $id,
						'order_id' => 0,
						'time'     => date('Y-m-d H:i:s'),
					];
					$success = \Models\Shifts::appendCashMovement($shiftId, $entry, "cash_out");
				}


				if (isset($_POST["products"]) && is_array($_POST["products"])) {
					$suplReqId = $id;

					foreach ($_POST["products"] as $ofs) {
						if (isset($ofs["product_id"])) {
							$qnt = (int)$ofs["quantity"]; //получаем к-во из товара

							if (!empty($suplReqId)) {
								if ((int)$check["received"] == 0) {
									//если товар ещё не принят разрешаем манипуляции с товаром
									// Проверяем, существует ли запись в SupplierRequestItems
									$existingItem = \Models\SupplierRequestItems::getFullInfoCustom([
										'supplier_request_id' => $suplReqId,
										'product_id' => (int)$ofs["product_id"]
									]);

									if (!empty($existingItem)) {
										// Если количество равно 0, удаляем запись
										if ($qnt == 0) {
											\Models\SupplierRequestItems::delete(['id' => $existingItem['id']]);
										} else {
											// Обновляем существующую запись
											\Models\SupplierRequestItems::update($existingItem['id'], [
												'product_id' => (int)$ofs["product_id"],
												'quantity' 	=> $qnt,
												'price'		=> (float)$ofs["price"],
												'note' 		=> $ofs["note"] ?? '',
											]);
										}
									} else if ($qnt > 0) {
										// Добавляем новую запись
										$insertSupplierRequestItems = [
											'supplier_request_id' => $suplReqId,
											'product_id' => (int)$ofs["product_id"],
											'quantity' => $qnt,
											'price'		=> (float)$ofs["price"],
											'note' => $ofs["note"] ?? '',
										];
										\Models\SupplierRequestItems::insert($insertSupplierRequestItems);
									}
								}

								if ((int)$check['received'] == 0 && (int)$update["received"] == 1) {
									//при переходе из 0 в 1 заносим товар на склад
									\Helpers\StockRegister::recordMovement('suppl_receipt', $id, $wh_id, (int)$ofs["product_id"], +abs($qnt));
								}
								if (
									((int)$check['received'] == 1 || ((int)$check['received'] == 0 && (int)$update["received"] == 1))
									&& (int)$check['delivered'] == 0 && (int)$update["delivered"] == 1
								) {
									//при переходе из 0 в 1 убираем товар со склада, т.к. отправлен покупателю  
									// \Helpers\StockRegister::recordMovement('suppl_receipt', $id, $wh_id, (int)$ofs["product_id"], -abs($qnt) );
								}
							}
						}
					}
				}
				// Обрабатываем изображения для обновления
			    $basePath = $_SERVER['DOCUMENT_ROOT'] . "/assets/supplierRequestFiles/{$id}/";
			    $previewPath = $basePath . "preview/";
			    
			    if (!file_exists($basePath)) {
		        mkdir($basePath, 0755, true);
		        mkdir($previewPath, 0755, true);
			    }
			    function delImage($check, $fileKey){
			    	if( isset($check[$fileKey]) && !empty($check[$fileKey]) ){
	        			$bn = basename($check[$fileKey]);
	        			if(file_exists($_SERVER['DOCUMENT_ROOT']."/assets/supplierRequestFiles/{$check["id"]}/$bn")){
	        				unlink( ($_SERVER['DOCUMENT_ROOT'])."/assets/supplierRequestFiles/{$check["id"]}/$bn" );
	        			} 
	        			if(file_exists($_SERVER['DOCUMENT_ROOT']."/assets/supplierRequestFiles/{$check["id"]}/preview/$bn")){
	        				unlink( ($_SERVER['DOCUMENT_ROOT'])."/assets/supplierRequestFiles/{$check["id"]}/preview/$bn" );
	        			}
	        			return true;
	        		}
	        		return false;
			    }
			    for ($i = 1; $i <= 5; $i++) {
			        $fileKey = "file{$i}";
			        if (isset($_FILES[$fileKey]) && $_FILES[$fileKey]['error'] === UPLOAD_ERR_OK) {
		            try {
		                $filename = \Helpers\AttachmentUpload::store($_FILES[$fileKey], $basePath, "file{$i}_");
		                delImage($check, $fileKey);
		                $update[$fileKey] = "/assets/supplierRequestFiles/{$id}/{$filename}";
		            } catch (\RuntimeException $exception) {
		                error_log('Supplier request attachment rejected: ' . $exception->getMessage());
		            }
			        } else {
			            // Если file не передано, сохраняем текущее значение
			        	if(isset($_POST[$fileKey.'_delete']) && !empty($_POST[$fileKey.'_delete'])){ // если попросили удалить
			        		$res_del = delImage($check, $fileKey);
			        		if($res_del){
			                	$update[$fileKey] = '';
			                }
			        	}
			        }
			    }
			    try {
			        self::MODEL_CLASS::update($id, $update);
			    } catch (\Exception $e) {
			        \System\Response::showJSONError(\System\Lang::getText('error_update_in_table')." SupplierRequests: " . $e->getMessage());
			    }
				\System\Response::okJSON();
			}
			\System\Response::showJSONError(\System\Lang::getText('error_parametrs'));
		} else if ($_POST['action'] == 'get') {

			// ответ в json
			$id = (int)($_POST['id'] ?? 0);
			if ($id) {

				$data = self::getSupplierRequestInfo($id);

				\System\Response::okJSON([
					'data' => (object)$data,
				]);
			}
			\System\Response::showJSONError(\System\Lang::getText('error_parametrs'));
		} else if ($_POST['action'] == 'load_card') {

			if (!isset($_POST['id'])) {
				\System\Response::showJSONError(\System\Lang::getText('error_parametrs'));
			}


			$id   = (int) $_POST['id'];
			$data = self::getSupplierRequestInfo($id);


			if (!empty($id) && empty($data)) {
				\System\Response::showJSONError(\System\Lang::getText('error_parametrs'));
			}


			echo \System\Core::$template_obj->loadTemplatePart('cards/'.static::$tableSettingsKey . '_card', $data);
			\System\Core::exit();
		}
		else if ($_POST['action'] == 'delete') {
			
			// TODO проверить права юзера
			
			$id = (int)$_POST['item_id'];
			if ($id > 0){
				$supplierRequest = static::MODEL_CLASS::getFullInfo($id);
				if($supplierRequest){//проверяем существование запроса по id
					// TODO отвязать связки перед удалением
					//Отвязать кассу не могу, т.к. нет конкретной привязки
					\Helpers\StockRegister::removeBySource('suppl_receipt', $id);//отвязываем движения товаров
					if(isset($supplierRequest["order_id"]) && !empty($supplierRequest["order_id"])){
						\Models\Orders::update( (int)$supplierRequest["order_id"], ['supplier_req_id'=> NULL] );
					}
					static::MODEL_CLASS::update( $id, ['deleted_at' => date("Y-m-d H:i:s")] );
					\System\Response::okJSON();
				}
				
			}
			
			\System\Core::exit('error');
		}


		//-----------------------
		self::ajaxActionsCommon();
	}
	public static function getSupplierRequestInfo(int $supplierRequestId): array
	{

		if ($supplierRequestId <= 0) {
			return [];
		}

		$data = self::MODEL_CLASS::getFullInfo($supplierRequestId);


		$data['products']   = \Models\SupplierRequestItems::getRequestItems($data["id"]);

		return $data;
	}
}
