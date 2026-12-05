<?php

namespace Controllers;

class Orders extends _Base_
{
	/** Serialize attempts for one form before writing clients or orders. */
	private static function lockCreateRequest($db, string $token): string
	{
		$lockName = 'order_create_' . $token;
		$stmt = $db->prepare('SELECT GET_LOCK(?, 10)');
		if (!$stmt) throw new \RuntimeException('Unable to prepare request lock');
		$stmt->bind_param('s', $lockName);
		if (!$stmt->execute()) throw new \RuntimeException('Unable to acquire request lock');
		$stmt->bind_result($acquired);
		if (!$stmt->fetch() || (int)$acquired !== 1) throw new \RuntimeException('Request lock unavailable');
		$stmt->close();
		return $lockName;
	}

	private static function findCreateRequest($db, string $token): ?array
	{
		$stmt = $db->prepare('SELECT request_payload_hash, id FROM orders WHERE request_token = ?');
		if (!$stmt) throw new \RuntimeException('Unable to prepare request lookup');
		$stmt->bind_param('s', $token);
		if (!$stmt->execute()) throw new \RuntimeException('Unable to look up request');
		$stmt->bind_result($storedHash, $orderId);
		$found = $stmt->fetch();
		if ($found === false) throw new \RuntimeException('Unable to fetch request');
		$stmt->close();
		return $found ? [(string)$storedHash, (int)$orderId] : null;
	}

	private static function unlockCreateRequest($db, string $lockName): void
	{
		$stmt = $db->prepare('SELECT RELEASE_LOCK(?)');
		if (!$stmt) throw new \RuntimeException('Unable to prepare request unlock');
		$stmt->bind_param('s', $lockName);
		if (!$stmt->execute()) throw new \RuntimeException('Unable to release request lock');
		$stmt->close();
	}
	private static function parseCreatedAt(string $value): ?string
	{
		$value = trim($value);
		if ($value === '') return date('Y-m-d H:i:s');
		foreach (['Y-m-d\\TH:i', 'd.m.Y H:i'] as $format) {
			$date = \DateTime::createFromFormat('!' . $format, $value);
			$errors = \DateTime::getLastErrors();
			if ($date && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0)) && $date->format($format) === $value) {
				return $date->format('Y-m-d H:i:s');
			}
		}
		return null;
	}

	public static $tableSettingsKey = 'orders';
	public static $tableTitle       = 'Orders';

	public function __construct()
	{
		\System\Template::$createBtn = true;
	}
	public static function getTableHead($only_values = false, $show_all = false, $filters = [])
	{
	    $table_head = array();

	    $table_head['order_time'] = array(
	        'name' => 'order_time',
	        'column_td' => 'order_time',
	    );

	    $table_head['client'] = array(
	        'name' => ('client'),
	        'column_td' => 'client',
	    );

	    $table_head['products'] = array(
	        'name' => ('products'),
	        'column_td' => 'products',
	    );

	    $table_head['prepay'] = array(
	        'name' => ('payments'),
	        'column_td' => 'prepay',
	    );

	    $table_head['status_and_sum'] = array(
	        'name' => ('status_and_sum'),
	        'column_td' => 'status_and_sum',
	    );

	    $table_head['manager'] = array(
	        'name' => ('warehouse_manager'),
	        'column_td' => 'manager',
	    );

	    $table_head['services'] = array(
	        'name' => ('services'),
	        'column_td' => 'services',
	    );

	    $table_head['comment'] = array(
	        'name' => ('comment'),
	        'column_td' => 'comment',
	    );

	    return self::getTableHeadHtml($table_head, $only_values, $show_all);
	} 

	public static function getFilters()
	{
		//category, warehouse_id, manager_id, date, search
		$filters = array(
			"statuses"	=>	array("type" => "select", "title" => \System\Lang::getText('status')),
			"select-warehouse"	=>	array("type" => "select", "title" => \System\Lang::getText('warehouse')),
			"select-manager"	=>	array("type" => "select", "title" => \System\Lang::getText('manager')),
			"select-pay_method"	=>	array("type" => "select", "title" => \System\Lang::getText('payment_method')),
			"select-pay_method_postpay"	=>	array("type" => "select", "title" => \System\Lang::getText('payment_method_postpay')),
			"date"	=>	array("type" => "input-date", "title" => \System\Lang::getText('created_from'), "group" => "date-range"),
			"date_to"	=>	array("type" => "input-date", "title" => \System\Lang::getText('created_to'), "group" => "date-range"),
			"delivery_date"	=>	array("type" => "input-date", "title" => \System\Lang::getText('delivery_for_date')),
			"only-debt"	=> array("type"	=> "checkbox", "title"=> \System\Lang::getText('only_with_debt')),
			"show-only-deleted"	=> array("type"	=> "checkbox", "title"=> \System\Lang::getText('only_deleted')),
			"search"	=>	array("type" => "search-input")
		);
		return self::getFiltersHtml($filters);
	}

	public function list(): void
	{
		$data = self::getDataForTemplate_List();
		$data['page-id'] = 'ordersPage';
		$data['table-id'] = 'orders-table'; 
		\System\Core::$template_obj->loadTemplate('_default_', $data);
		\System\Core::$template_obj->showHtml();
	}


	public function ajax(): void
	{

		if (!isset($_POST['action'])) {
			\System\Core::exit('error _POST action');
		}




		// Validate all five dates before any client/order/cash write.
        $orderTransaction = null;
        $createdAt = null;
		$requestToken = null;
		$payloadHash = null;
		$releaseOrderLock = null;
        if (in_array($_POST['action'], ['add', 'edit'], true)) {
            $createdAt = self::parseCreatedAt((string)($_POST['created_at'] ?? ''));
            if ($createdAt === null) {
                \System\Response::showJSONError('Укажите корректную дату и время создания заказа');
            }
            \Helpers\OrderPayments::validate($_POST);
            global $SQL;
            $orderTransaction = new \Helpers\OrderSaveTransaction($SQL->SQLi);
			if ($_POST['action'] === 'add') {
				$requestToken = (string)($_POST['order_request_token'] ?? '');
				if (!preg_match('/\A[0-9a-f]{32}\z/', $requestToken)) {
					\System\Response::showJSONError('Обновите страницу и заново откройте форму заказа.');
				}
				$payloadHash = hash('sha256', serialize($_POST));
				try {
					$lockName = self::lockCreateRequest($SQL->SQLi, $requestToken);
					$lockHeld = true;
					$releaseOrderLock = static function () use ($SQL, $lockName, &$lockHeld): void {
						if (!$lockHeld) return;
						$lockHeld = false;
						try { self::unlockCreateRequest($SQL->SQLi, $lockName); }
						catch (\Throwable $error) { error_log('[orders/request unlock] ' . $error->getMessage()); }
					};
					register_shutdown_function($releaseOrderLock);
					$existing = self::findCreateRequest($SQL->SQLi, $requestToken);
				} catch (\Throwable $error) {
					error_log('[orders/request] ' . $error->getMessage());
					\System\Response::showJSONError('Не удалось проверить сохранение заказа. Попробуйте ещё раз.');
				}
				if ($existing !== null && !hash_equals($existing[0], $payloadHash)) {
					\System\Response::showJSONError('Данные изменены после отправки. Проверьте, не создан ли уже заказ, и откройте новую форму.');
				}
				if ($existing !== null) {
					$orderTransaction->commit();
					$releaseOrderLock();
					\System\Response::okJSON(['id' => $existing[1]]);
				}
			}
        }

		//=========================================================
		if ($_POST['action'] == 'get_list') {

			$offset = (isset($_POST['offset']) ? $_POST['offset'] : 0);
			$limit  = (isset($_POST['limit'])  ? $_POST['limit']  : 20);
			$resp   = \Models\Orders::getList($offset, $limit, $_POST);


			$list = array();

			foreach ($resp as $key => $value) {

				$value['client']      = (\Models\Clients::getFullInfo($value["client_id"]) ?? []);

				$value['products']    = \Models\OrderItems::getOrderItems($value["id"]);

				$value['total']       = $value["total_amount_to_client"];
				$value['created_at']  = date("d.m.Y H:i", strtotime($value["created_at"]));

				$stTmp = \Models\OrderStatuses::getShortInfo((int)$value["status_id"]);
				$value['isEditable'] = (bool)($stTmp['isEditable'] ?? 0);
				$value['status']     = ($stTmp['name'] ?? 'Неизвестный статус');
				$value['status_tech_name']     = ($stTmp['tech_name'] ?? '_');

				$value['warehouse_name'] = \Models\Warehouses::getNameWithLangById($value['warehouse_id']);
				$value['manager_name']   = \Models\TeamUsers::getNameWithLangById($value['manager_id']);


				$value['refund_id'] = (int)0; // TODO - refund


				$value["pay_method_name"] = \Models\PaymentMethods::getNameById((int)$value["payment_method_id"]);
				$value["pay_method_name_2"] = \Models\PaymentMethods::getNameById((int)$value["payment_method_2_id"]);
				$value["pay_method_postpay_name"] = \Models\PaymentMethods::getNameById((int)$value["payment_method_postpay_id"]);
				$value["pay_method_postpay2_name"] = \Models\PaymentMethods::getNameById((int)$value["payment_method_postpay2_id"]);

				$value["payment_method_services_name"] = \Models\PaymentMethods::getNameById((int)$value["payment_method_services_id"]);

                $paymentDateErrors = \Helpers\OrderPayments::errors($value);
				$value["prepay"] = round((float)$value["prepay"]);
				$value["prepay_2"] = round((float)$value["prepay_2"]);
				$value["postpay"] = round((float)$value["postpay"]);
				$value["postpay2"] = round((float)$value["postpay2"]);
				$value["total"] = round((float)$value["total"]);

				$serv_assembly	  = (float)$value['serv_assembly'] ?? 0;
				$serv_packaging	  = (float)$value['serv_packaging'] ?? 0;
				$serv_lifting	  = (float)$value['serv_lifting'] ?? 0;
				$serv_delivery	  = (float)$value['serv_delivery'] ?? 0;

				$totalServicesPrice =  $serv_assembly + $serv_packaging + $serv_lifting + $serv_delivery;

				// incomePrice
				$prepay  = (float)$value['prepay']  ?? 0;
				$prepay_2  = (float)$value['prepay_2']  ?? 0;
				$postPay = (float)$value['postpay'] ?? 0;
				$postPay2 = (float)$value['postpay2'] ?? 0;
				$discount = (float)$value['discount'] ?? 0;
				$services_pay = (float)$value["services_pay"] ?? 0;
				
				$total_amount_to_client = $value["total_amount_income"];
				$debt        = $total_amount_to_client - $prepay - $prepay_2 - $postPay - $postPay2;

				$value["residual"] = $debt;//долг 
				$value["services"] = $totalServicesPrice;//услуги

				$payments = [];

				// Предоплата
				$methodName = !empty($value["pay_method_name"]) ? " ({$value["pay_method_name"]})" : "";
				$payments[] = "Предоплата - " . (!empty($prepay) ? "{$prepay} {$methodName}" : "");

				$methodName = !empty($value["pay_method_name_2"]) ? " ({$value["pay_method_name_2"]})" : "";
				$payments[] = "Предоплата 2 - " . (!empty($prepay_2) ? "{$prepay_2} {$methodName}" : "");

				// Доплата
				$methodName = !empty($value["pay_method_postpay_name"]) ? " ({$value["pay_method_postpay_name"]})" : "";
				$payments[] = "Доплата - " . (!empty($postPay) ? "{$postPay} {$methodName}" : "");

				$methodName = !empty($value["pay_method_postpay2_name"]) ? " ({$value["pay_method_postpay2_name"]})" : "";
				$payments[] = "Доплата 2 - " . (!empty($postPay2) ? "{$postPay2} {$methodName}" : "");

				$methodName = !empty($value["payment_method_services_name"]) ? " ({$value["payment_method_services_name"]})" : "";
				$payments[] = "Оплата услуг доставки - ".(!empty($services_pay) ? "{$services_pay} {$methodName}" : "");

				// Остаток
				$payments[] = "Остаток - " . (!empty($debt) ? "{$debt}" : "");

				// Собираем всё в HTML с <br> между строками
				$value["payments"] = implode("<br>", $payments);
				$value["payment_errors"] = array_values($paymentDateErrors);
                foreach ($paymentDateErrors as $message) {
                    $value["payments"] .= '<div role="alert" style="color:#b91c1c;background:#fef2f2;font-weight:700;padding:4px">'
                        . htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) . '</div>';
                }


				$list[$key] = (object)$value;
			}

			\System\Response::okJSON([
				'list'      => $list,
				'total_num' => \Models\Orders::getNumRecords($_POST),
			]);
		}



		//=========================================================
		else if ($_POST['action'] == 'load_card') {

			// ответ в html
			$id = (int)($_POST['id'] ?? 0);
			$data = [];

			if ($id > 0) {

				$data = self::getOrderInfo($id);
			} else {
				// Пустая форма для нового заказа
				$wh_id = \System\Auth::$auth_user['warehouse_id'];
				$data = [
					'id' => 0,
					'client' => [],
					'client_id' => 0,
					'products' => [],
					'total' => 0,
					'warehouse_id' => $wh_id,
					'created_at' => date("d.m.Y H:i"),
					'isEditable' => true,
					'status_id' => 1,
					'status' => 'Черновик',
					'status_tech_name' => 'draft',
					'warehouse_name' => \Models\Warehouses::getNameWithLangById($wh_id),
				];
			}

			echo \System\Core::$template_obj->loadTemplatePart('cards/order_card', $data);
			\System\Core::exit();
		} else if ($_POST['action'] == 'generate_pdf') {

			$id = (int)($_POST['id'] ?? 0);
			self::generateInvoicePDF($id);
		} else if ($_POST['action'] == 'get') {

			// ответ в json
			$id = (int)($_POST['id'] ?? 0);
			if ($id) {

				$data = self::getOrderInfo($id);

				\System\Response::okJSON([
					'data' => (object)$data,
				]);
			}
			\System\Response::showJSONError('Не передан id заказа');
		}




		//=========================================================
		else if ($_POST['action'] == 'add') {

			//--------
			$wh_id = $_POST["warehouse_id"] ?? \System\Auth::$auth_user['warehouse_id'];
			if (empty($wh_id)) {
				\System\Response::showJSONError(\System\Lang::getText('salon_not_selected'));
			}
			$shiftId = \Models\Shifts::getCurrentShiftId($wh_id);
			if (!$shiftId) {
				\System\Response::showJSONError('Нет активной смены');
			}

			$auth_user = \System\Auth::$auth_user;
			$manager_id = !isset($_POST['manager_id']) || (isset($_POST['manager_id']) && (empty($_POST['manager_id']) || $_POST['manager_id'] == 'all')) ? $auth_user["id"] : (int)$_POST['manager_id'];

			//--------
			$productsList = array();
			$totalProductsPrice = 0;

			if (isset($_POST['products']) && !empty($_POST['products'])) {
				$productsList = (array)$_POST['products'];
				foreach ($productsList as $key => $value) {
					//по-пути добавим ко всем элементам корзины price для просчёта стоимости товаров в дальнейшем
					$price = (float)\Models\Products::getColumnValue('price_last', ['id' => $value['product_id']]);
					$source_price = (float)\Models\Products::getColumnValue('source_price_last', ['id' => $value['product_id']]);
					if(empty($price)){
						$price = (float)\Models\Products::getColumnValue('price', ['id' => $value['product_id']]);
					}
					if(empty($source_price)){
						$source_price = (float)\Models\Products::getColumnValue('source_price', ['id' => $value['product_id']]);	
					}
					if( !isset($productsList[$key]["price"]) || empty($productsList[$key]["price"]) ){
						$productsList[$key]["price"] = $price;
					}
					if( !isset($productsList[$key]["source_price"]) || empty($productsList[$key]["source_price"]) ){
						$productsList[$key]["source_price"] = $source_price;
					}
					$totalProductsPrice += $productsList[$key]["price"] * (int)$value["quantity"]; 
				}
			}


			//--------
			$clientId    = ( (isset($_POST['client_id']) && !empty($_POST['client_id']) && $_POST['client_id'] != 'null') ? $_POST['client_id'] : 0 );
			$clientName  = $_POST['client_name'] ?? '';
			$clientEmail = $_POST['client_email'] ?? NULL;
			$clientInfo = $_POST['client_info'] ?? NULL;
			// The order form has one "Телефон / контакт" field (client_info); client_phone is for API callers.
			$clientPhone = \Helpers\Processing\ClientPhone::extract($_POST['client_phone'] ?? null);
			if ($clientPhone === '') {
				$clientPhone = \Helpers\Processing\ClientPhone::extract($clientInfo);
			}
			$orderSourceId = \Models\ClientSources::validId($_POST['client_source_id'] ?? null);

			if (empty($clientId)) {
				// A card with this phone (or email) is taken only when it is clearly the same client. One phone can be
				// a family's: with another name the manager picks a card or a new one, nothing is saved before that.
				$clientName = is_string($clientName) ? $clientName : '';
				$candidates = \Models\Clients::orderCandidates($clientPhone, is_string($clientEmail) ? $clientEmail : '');
				$choice = $_POST['client_choice'] ?? '';
				$resolved = \Models\Clients::resolveOrderClient($candidates, $clientName, is_string($choice) ? $choice : '');
				if ($resolved['ask']) {
					$canCreate = trim($clientName) !== '';
					\System\Response::showJSONError(
						$canCreate
							? 'Этот телефон уже есть в карточке клиента с другим именем. Выберите карточку или создайте новую.'
							: 'Этот телефон есть в нескольких карточках клиентов. Выберите карточку или впишите имя клиента, чтобы создать новую.',
						200,
						['code' => 'client_choice', 'can_create' => $canCreate, 'clients' => array_map(static fn(array $card): array => [
							'id' => (int)$card['id'],
							'name' => (string)($card['name'] ?? ''),
							'phone' => (string)($card['phone'] ?? ''),
							'orders_count' => (int)($card['orders_count'] ?? 0),
							'last_order_at' => empty($card['last_order_at']) ? '' : date('d.m.Y', strtotime((string)$card['last_order_at'])),
						], $candidates)]
					);
				}
				$clientId = $resolved['id'];
			}
			if (empty($clientId) && !empty($clientName)) {
				$insertClient = array(
					"name"	  => $clientName,
					"phone"	  => empty($clientPhone) ? NULL : $clientPhone,
					"email"	  => empty($clientEmail) ? NULL : $clientEmail,
					"comment" => '',
				);
				try {
					$clientId = \Models\Clients::insert($insertClient);
				} catch (Exception $e) {
					\System\Response::showJSONError('Не удалось создать клиента ' . $e->getMessage());
				}
			}
			if (!empty($clientId)) {
				$update = array(
					"last_order" => date("Y-m-d H:i:s")
				);
				if ($clientPhone !== '' && trim((string)\Models\Clients::getColumnValue('phone', ['id' => (int)$clientId])) === '') {
					$update['phone'] = $clientPhone;
				}
				\Models\Clients::update($clientId, $update);
				// A new client, or one without a source, gets the source chosen in the order
				\Models\Clients::fillEmptySource((int)$clientId, $orderSourceId);
			}



			// totalServicesPrice
			$serv_assembly	  = (float)$_POST['serv_assembly'] ?? 0;
			$serv_packaging	  = (float)$_POST['serv_packaging'] ?? 0;
			$serv_lifting	  = (float)$_POST['serv_lifting'] ?? 0;
			$serv_delivery	  = (float)$_POST['serv_delivery'] ?? 0;

			$totalServicesPrice =  $serv_assembly + $serv_packaging + $serv_lifting + $serv_delivery;

			// incomePrice
			$prepay  = (float)$_POST['prepay']  ?? 0;
			$prepay_2  = (float)$_POST['prepay_2']  ?? 0;
			$postPay = (float)$_POST['postpay'] ?? 0;
			$postPay2 = (float)$_POST['postpay2'] ?? 0;
			$services_pay = (float)$_POST['services_pay'] ?? 0;
			$discount = (float)$_POST['discount'] ?? 0;

			$total_amount_to_client = $totalProductsPrice - $discount;
			$debt        = $total_amount_to_client - $prepay - $prepay_2 - $postPay - $postPay2;


			//-------------------------
			$insert = [
				'request_token' => $requestToken,
				'request_payload_hash' => $payloadHash,
				'shift_id'       => $shiftId,
				'warehouse_id'   => $wh_id,
				'status_id'      => ($_POST['status_id'] ?? 1), /*стандартный статус черновик*/

				'client_id'     =>  $clientId,
				'client_info'	=> ($clientName . ", " . $clientInfo),
				'client_source_id' => $orderSourceId,

				'created_at'	=> $createdAt,

				'total_amount_to_client' => $total_amount_to_client,       // (сумма всех товаров + доп услуги)
				'total_amount_income' => $totalProductsPrice - $discount,       // (без доп услуг,  это доход компании)
				'total_amount_serv' => $totalServicesPrice,  // (сумма всех доп услуг)
				'serv_assembly'		  => $serv_assembly,     // Сборка
				'serv_packaging'	  => $serv_packaging,    // упаковка
				'serv_lifting'		  => $serv_lifting,      // Подъём
				'serv_delivery'		  => $serv_delivery,     // доставка 
				'prepay'			  => $prepay,
				'prepay_2'			  => $prepay_2,
				'postpay'			  => $postPay,
				'postpay2'			  => $postPay2,
				'services_pay'		  => $services_pay,
				'total_amount_debt'	  => $debt,              //Долг клиента
				'discount'			  => $discount,

				'date_of_delivery'	=> isset($_POST['date_of_delivery']) && !empty($_POST['date_of_delivery']) ? date("Y-m-d H:i:s", strtotime($_POST['date_of_delivery'] . " " . ($_POST['time_of_delivery'] ?? "12:00"))) : date("Y-m-d H:i:s"),
				'date_of_delivery_by'	=> isset($_POST['date_of_delivery_by']) && !empty($_POST['date_of_delivery_by']) ? date("Y-m-d H:i:s", strtotime($_POST['date_of_delivery_by'] . " " . ($_POST['time_of_delivery'] ?? "12:00"))) : date("Y-m-d H:i:s"),

				'prepay_date' => isset($_POST['prepay_date']) && !empty($_POST['prepay_date']) 
				    ? date("Y-m-d", strtotime($_POST['prepay_date'])) 
				    : NULL,

				'prepay_2_date' => isset($_POST['prepay_2_date']) && !empty($_POST['prepay_2_date']) 
				    ? date("Y-m-d", strtotime($_POST['prepay_2_date'])) 
				    : NULL,
				    
				'postpay_date' => isset($_POST['postpay_date']) && !empty($_POST['postpay_date']) 
				    ? date("Y-m-d", strtotime($_POST['postpay_date'])) 
				    : NULL,

				'postpay2_date' => isset($_POST['postpay2_date']) && !empty($_POST['postpay2_date']) 
				    ? date("Y-m-d", strtotime($_POST['postpay2_date'])) 
				    : NULL,

				'services_pay_date' => isset($_POST['services_pay_date']) && !empty($_POST['services_pay_date']) 
				    ? date("Y-m-d", strtotime($_POST['services_pay_date'])) 
				    : NULL,

				'comment_for_client' => $_POST['comment_for_client'] ?? '',
				'delivery_adress'	=> $_POST['delivery_adress'] ?? '',
				'delivery_comment'	=> $_POST['delivery_comment'] ?? '',
				'payment_comment'	=> $_POST['payment_comment'] ?? '',
				'payment_method_id'	=> isset($_POST['payment_method_id']) && !empty($_POST['payment_method_id']) ? $_POST['payment_method_id'] : 0,
				'payment_method_2_id'	=> isset($_POST['payment_method_2_id']) && !empty($_POST['payment_method_2_id']) ? $_POST['payment_method_2_id'] : 0,
				'payment_method_postpay_id' => isset($_POST['payment_method_postpay_id']) && !empty($_POST['payment_method_postpay_id']) ? $_POST['payment_method_postpay_id'] : 0,
				'payment_method_postpay2_id' => isset($_POST['payment_method_postpay2_id']) && !empty($_POST['payment_method_postpay2_id']) ? $_POST['payment_method_postpay2_id'] : 0,
				'payment_method_services_id' => isset($_POST['payment_method_services_id']) && !empty($_POST['payment_method_services_id']) ? $_POST['payment_method_services_id'] : 0,

				'manager_id'		=> $manager_id,

				'comment'             => (($_POST['comment'] ?? '') . ' ' . ($_POST['client_email'] ?? '')),

			];
			$id = \Models\Orders::insert($insert);
			if (empty($id)) {
				\System\Response::showJSONError(' Orders insert error! ');
			}



			//  товары из заказа
			//-------------------------
			foreach ($productsList as $row) {

				$product_id = (int)$row['product_id'];
				$price      = $row["price"];
				$source_price = $row["source_price"];

				if (empty($product_id) || empty($price) || empty($row["quantity"])) {
					continue;
				}

				$wh_realization_id = (int)$row["warehouse_id"];
				if(empty($wh_realization_id)){
					$wh_realization_id = $wh_id;
				}

				\Models\OrderItems::insert([
					'order_id'	=>	$id,
					'product_id' =>	$product_id,
					'quantity'	 =>	(int)$row["quantity"],
					'source_price' => $source_price,
					'price'	     =>	$price,
					'sum'	     =>	$price * (int)$row["quantity"],
					'warehouse_id'=>$wh_realization_id,
				]);

				//Добавим товары в таблицу регистра товаров (в данном случае не добавляем, а убавляем)
				\Helpers\StockRegister::recordMovement('order', $id, $wh_realization_id, $product_id, -abs((int)$row["quantity"]));
			}

			$suplReqId = 0;
			//Заказы поставщикам
			if (isset($_POST["orders_from_supplier"]) && is_array($_POST["orders_from_supplier"])) {
				$ofsCnt = 0;

				foreach ($_POST["orders_from_supplier"] as $order_item_id => $ofs) {
					if(!isset($ofs["is_orders_from_supplier"])){
						continue;//пропускаем товар, если он не в "заказе поставщику"
					}
					if (isset($ofs["product_id"])) {
						$ofsCnt++;

						$qnt = (int)$productsList[$order_item_id]["quantity"]; //получаем к-во из товара

						if ($ofsCnt == 1) { //если есть хотя бы один товар для передачи в запрос поставщику, к первому создаём suplReqId
							$auth_user = \System\Auth::$auth_user;

							$insertSupplierRequest = array(
								'order_id'	=> $id,
								'manager_id'	=> $manager_id,
								'supplier_id'	=> isset($ofs['supplier_id']) ? $ofs['supplier_id'] : NULL, 
								'warehouse_dest_id'	=> $wh_id,
								'received_date'	=> date("Y-m-d H:i:s"),
							);
							$suplReqId = \Models\SupplierRequests::insert($insertSupplierRequest);
						}
						if (!empty($suplReqId)) {
							$insertSupplierRequestItems = array(
								'supplier_request_id'	=> $suplReqId,
								'product_id'	=> (int)$ofs["product_id"],
								'price'			=> \Models\Products::getFullInfo($ofs["product_id"])["source_price"], // получем цену поставщика
								'quantity'	=> $qnt,
								'note'		=> $ofs["note"] ?? '', //подпись из поля для ввода
							);
							\Models\SupplierRequestItems::insert($insertSupplierRequestItems);
						}
					}
				}
			}
			if (!empty($suplReqId)) {
				//обновляем order, если создано комерческое предложение
				$update = array(
					"supplier_req_id"	=> $suplReqId
				);
				\Models\Orders::update($id, $update);
			}
			// после создания заказа и привязки товаров добавляем движение средств в кассу
			$comment = "";
			$entry = [
				'amount'   => (float)$prepay,
				'payment_method' => $insert["payment_method_id"],
				'comment'  => 'Предоплата по заказу #' . $id . ($comment ? ' — ' . $comment : ''),
				'order_id' => $id,
				'created_at'     => $insert["prepay_date"]
			];

			$success = \Models\Shifts::appendCashMovement($shiftId, $entry, "cash_in", "prepay");
                if (!$success) {
                    \System\Response::showJSONError('Заказ и оплаты не сохранены: не удалось записать движение кассы.');
                }

			$entry = [
				'amount'   => (float)$prepay_2,
				'payment_method' => $insert["payment_method_2_id"],
				'comment'  => 'Предоплата 2 по заказу #' . $id . ($comment ? ' — ' . $comment : ''),
				'order_id' => $id,
				'created_at'     => $insert["prepay_2_date"]
			];

			$success = \Models\Shifts::appendCashMovement($shiftId, $entry, "cash_in", "prepay_2");
                if (!$success) {
                    \System\Response::showJSONError('Заказ и оплаты не сохранены: не удалось записать движение кассы.');
                }


				$entry = [
					'amount'   => (float)$postPay,
					'payment_method' => $insert["payment_method_postpay_id"],
					'comment'  => 'Постоплата по заказу #' . $id,
					'order_id' => $id,
					'created_at'     => $insert["postpay_date"]
				];

				$success = \Models\Shifts::appendCashMovement($shiftId, $entry, "cash_in", "postpay");
                if (!$success) {
                    \System\Response::showJSONError('Заказ и оплаты не сохранены: не удалось записать движение кассы.');
                }

			$entry = [
				'amount'   => (float)$postPay2,
				'payment_method' => $insert["payment_method_postpay2_id"],
				'comment'  => 'Постоплата 2 по заказу #' . $id,
				'order_id' => $id,
				'created_at'     => $insert["postpay2_date"]
			];

			$success = \Models\Shifts::appendCashMovement($shiftId, $entry, "cash_in", "postpay2");
                if (!$success) {
                    \System\Response::showJSONError('Заказ и оплаты не сохранены: не удалось записать движение кассы.');
                }

			$entry = [
				'amount'   => (float)$services_pay,
				'payment_method' => $insert["payment_method_services_id"],
				'comment'  => 'Оплата услуг доставки по заказу #' . $id,
				'order_id' => $id,
				'created_at'     => $insert["services_pay_date"]
			];

			$success = \Models\Shifts::appendCashMovement($shiftId, $entry, "cash_in", "services_pay");
                if (!$success) {
                    \System\Response::showJSONError('Заказ и оплаты не сохранены: не удалось записать движение кассы.');
                }
			//-------------------------
			$orderTransaction->commit();
			$releaseOrderLock();
			//-------------------------
			\System\Response::okJSON(['id' => $id]);



		} else if ($_POST['action'] == 'edit') {

			$id = (int)($_POST['item_id'] ?? 0);
			if ($id <= 0) {
				\System\Response::showJSONError('Не указан id заказа');
			}
			$orderInfo = $orderTransaction->lockOrder($id);
			if (!$orderInfo || !empty($orderInfo['deleted_at']) || !empty($orderInfo['isMarkedForDeletion'])) {
				\System\Response::showJSONError('Заказ удалён или не найден.');
			}

			$auth_user = \System\Auth::$auth_user;
			$wh_id = $_POST["warehouse_id"] ?? 0;
			if (empty($wh_id)) {
				\System\Response::showJSONError('Не выбран салон');
			}
			$manager_id = !isset($_POST['manager_id']) || (isset($_POST['manager_id']) && (empty($_POST['manager_id']) || $_POST['manager_id'] == 'all')) ? $auth_user["id"] : (int)$_POST['manager_id'];

			//--------------
			$productsList = array();
			$totalProductsPrice = (float)0;

			if (!empty($_POST['products'])) {
				$productsList = (array)$_POST['products'];
				foreach ($productsList as $key => $value) {

					$price = 0;
					$source_price = 0;
					if(isset($value["price"]) && !empty($value["price"])){
						$price = (float)str_replace(" ", "", $value["price"]);
					}else{
						$price = (float)\Models\Products::getColumnValue('price_last', ['id' => $value['product_id']]);
						if(empty($price)){
							$price = (float)\Models\Products::getColumnValue('price', ['id' => $value['product_id']]);
						}
					}

					if(isset($value["source_price"]) && !empty($value["source_price"])){
						$source_price = (float)str_replace(" ", "", $value["source_price"]);
					}else{
						$source_price = (float)\Models\Products::getColumnValue('source_price_last', ['id' => $value['product_id']]);
						if(empty($source_price)){
							$source_price = (float)\Models\Products::getColumnValue('source_price', ['id' => $value['product_id']]);
						}
					}
					
					
					
					$productsList[$key]["price"] = $price;
					$productsList[$key]["source_price"] = $source_price;

					$productsList[$key]["order_item_id"] = (int)($value["order_item_id"] ?? 0);
					$totalProductsPrice += $price * (int)$value["quantity"];
				}
			}



			//--------------
			$serv_assembly	  = (float)($_POST['serv_assembly'] ?? 0);
			$serv_packaging	  = (float)($_POST['serv_packaging'] ?? 0);
			$serv_lifting	  = (float)($_POST['serv_lifting'] ?? 0);
			$serv_delivery	  = (float)($_POST['serv_delivery'] ?? 0);

			$totalServicesPrice =  $serv_assembly + $serv_packaging + $serv_lifting + $serv_delivery;

			$prepay      = (float)($_POST['prepay'] ?? 0);
			$prepay_2 	 = (float)($_POST['prepay_2'] ?? 0);
			$postPay     = (float)($_POST['postpay'] ?? 0);
			$postPay2     = (float)($_POST['postpay2'] ?? 0);
			$services_pay = (float)$_POST['services_pay'] ?? 0;


			$discount = (float)$_POST['discount'] ?? 0;

			$total_amount_to_client = $totalProductsPrice - $discount; //total_amount_income = (сумма всех товаров + доп услуги)
			$debt        = $total_amount_to_client - $prepay - $prepay_2 - $postPay - $postPay2; //считаем тут сумму postpay

			$clientInfo = $_POST['client_info'] ?? NULL;
			// A phone typed while editing fills an empty client phone; an existing one is kept.
			$editPhone = \Helpers\Processing\ClientPhone::extract($clientInfo);
			$editClientId = (int)($orderInfo['client_id'] ?? 0);
			if ($editPhone !== '' && $editClientId > 0 && trim((string)\Models\Clients::getColumnValue('phone', ['id' => $editClientId])) === '') {
				\Models\Clients::update($editClientId, ['phone' => $editPhone]);
			}
			// The source field is in the form only while the order can be edited
			$editSourceGiven = array_key_exists('client_source_id', $_POST);
			$editSourceId = $editSourceGiven ? \Models\ClientSources::validId($_POST['client_source_id']) : null;
			if ($editSourceGiven) {
				\Models\Clients::fillEmptySource($editClientId, $editSourceId);
			}
			//--------------
			$update = [
				'status_id'           => ($_POST['status_id'] ?? 1), /*стандартный статус черновик*/

				'client_info'	=> $clientInfo,

				'created_at'	=> $createdAt,

				'total_amount_to_client' => $total_amount_to_client,       // (сумма всех товаров + доп услуги)
				'total_amount_income' => $totalProductsPrice - $discount,       // (без доп услуг,  это доход компании)
				'total_amount_serv' => $totalServicesPrice,  // (сумма всех доп услуг)
				'serv_assembly'		  => $serv_assembly,    //Сборка
				'serv_packaging'	  => $serv_packaging,   //упаковка
				'serv_lifting'		  => $serv_lifting,     //Подъём
				'serv_delivery'		  => $serv_delivery,    //доставка 
				'prepay'			  => $prepay,
				'prepay_2'			  => $prepay_2,
				'postpay'			  => $postPay,
				'postpay2'			  => $postPay2,
				'total_amount_debt'	  => $debt,             //Долг клиента
				'discount'			  => $discount,

				'date_of_delivery'	=> isset($_POST['date_of_delivery']) && !empty($_POST['date_of_delivery']) ? date("Y-m-d H:i:s", strtotime($_POST['date_of_delivery'] . " " . ($_POST['time_of_delivery'] ?? "12:00"))) : date("Y-m-d H:i:s"),
				'date_of_delivery_by'	=> isset($_POST['date_of_delivery_by']) && !empty($_POST['date_of_delivery_by']) ? date("Y-m-d H:i:s", strtotime($_POST['date_of_delivery_by'] . " " . ($_POST['time_of_delivery'] ?? "12:00"))) : date("Y-m-d H:i:s"),

				'prepay_date' => isset($_POST['prepay_date']) && !empty($_POST['prepay_date']) 
				    ? date("Y-m-d", strtotime($_POST['prepay_date'])) 
				    : NULL,
				    
				'postpay_date' => isset($_POST['postpay_date']) && !empty($_POST['postpay_date']) 
				    ? date("Y-m-d", strtotime($_POST['postpay_date'])) 
				    : NULL,

				'postpay2_date' => isset($_POST['postpay2_date']) && !empty($_POST['postpay2_date']) 
				    ? date("Y-m-d", strtotime($_POST['postpay2_date'])) 
				    : NULL,

				'prepay_2_date' => isset($_POST['prepay_2_date']) && !empty($_POST['prepay_2_date']) 
				    ? date("Y-m-d", strtotime($_POST['prepay_2_date'])) 
				    : NULL,

				'comment_for_client' => $_POST['comment_for_client'] ?? '',
				'delivery_adress'	=> $_POST['delivery_adress'] ?? '',
				'delivery_comment'	=> $_POST['delivery_comment'] ?? '',
				'payment_comment'	=> $_POST['payment_comment'] ?? '',
				'payment_method_id'	=> isset($_POST['payment_method_id']) && !empty($_POST['payment_method_id']) ? $_POST['payment_method_id'] : 0,
				'payment_method_2_id'	=> isset($_POST['payment_method_2_id']) && !empty($_POST['payment_method_2_id']) ? $_POST['payment_method_2_id'] : 0,
				'payment_method_postpay_id' => isset($_POST['payment_method_postpay_id']) && !empty($_POST['payment_method_postpay_id']) ? $_POST['payment_method_postpay_id'] : 0,
				'payment_method_postpay2_id' => isset($_POST['payment_method_postpay2_id']) && !empty($_POST['payment_method_postpay2_id']) ? $_POST['payment_method_postpay2_id'] : 0,

				'services_pay'		  => $services_pay,
				'services_pay_date' => isset($_POST['services_pay_date']) && !empty($_POST['services_pay_date']) 
				    ? date("Y-m-d", strtotime($_POST['services_pay_date'])) 
				    : NULL,
				'payment_method_services_id' => isset($_POST['payment_method_services_id']) && !empty($_POST['payment_method_services_id']) ? $_POST['payment_method_services_id'] : 0,

				'warehouse_id'		=> $wh_id,
				'manager_id'		=> $manager_id,

				'comment'             => (($_POST['comment'] ?? '') . ' ' . ($_POST['client_email'] ?? '')),



			];
			if ($editSourceGiven) {
				$update['client_source_id'] = $editSourceId;
			}
			\Models\Orders::update($id, $update);

			//Добавляем сумму в постоплату, если статус завершён 
			$shiftId = \Models\Shifts::getCurrentShiftId($wh_id);
			// A non-zero postpay already booked in the closed cash period stays with its old shift and store.
			$postpayClosed = (float)$orderInfo["postpay"] != 0 && (float)$orderInfo["postpay"] == (float)$postPay
				&& \Helpers\ClosedCashPeriod::isClosedDate($orderInfo["postpay_date"] ?? null)
				&& ($orderInfo["postpay_date"] ?? null) == $update["postpay_date"]
				&& (int)$orderInfo["payment_method_postpay_id"] == (int)$update["payment_method_postpay_id"];
			if( isset($orderInfo["status_id"]) && (int)$orderInfo["status_id"] != 3 && (int)$update["status_id"] == 3){//если статус стал завершён, а был другой
				if ($shiftId && !$postpayClosed) {

					$updateCashMovement = [
						'amount'   		=> 	(float)$postPay,
						'created_at'    => 	$update["postpay_date"],
						'shift_id'		=>	$shiftId,
						'created_by'	=>	$manager_id,
						'warehouse_id'	=> 	$wh_id,
						'payment_method'=> 	$update["payment_method_postpay_id"],
					];

					$success = \Models\Shifts::updateOrderCashMovement($id, "postpay", $updateCashMovement );
                if (!$success) {
                    \System\Response::showJSONError('Заказ и оплаты не сохранены: не удалось записать движение кассы.');
                }
				}
			}else if( (isset($update["postpay"]) && (float)$orderInfo["postpay"] != (float)$update["postpay"]) || 
			          (isset($update["payment_method_postpay_id"]) && (int)$orderInfo["payment_method_postpay_id"] != (int)$update["payment_method_postpay_id"] ) ||
			          (isset($update["postpay_date"]) && $orderInfo["postpay_date"] != $update["postpay_date"])
			     	)
				{
			    
			    $updateCashMovement = [
			        'payment_method'=> 	$update["payment_method_postpay_id"],
			        'amount'   		=> 	(float)$postPay,
			        'created_at'    => 	$update["postpay_date"],
			    ];
			    $success = \Models\Shifts::updateOrderCashMovement($id, "postpay", $updateCashMovement );
                if (!$success) {
                    \System\Response::showJSONError('Заказ и оплаты не сохранены: не удалось записать движение кассы.');
                }
			}

			if(
				(isset($update["prepay"]) && $orderInfo["prepay"] != $update["prepay"] ) || 
			    (isset($update["payment_method_id"]) && $orderInfo["payment_method_id"] != $update["payment_method_id"] ) ||
			    (isset($update["prepay_date"]) && $orderInfo["prepay_date"] != $update["prepay_date"])
			){
			    
			    $updateCashMovement = [
			    	'created_at'    => 	$update["prepay_date"],
			        'payment_method'=> 	$update["payment_method_id"],
			        'amount'   		=> 	(float)$prepay,
			    ];
			    $success = \Models\Shifts::updateOrderCashMovement($id, "prepay", $updateCashMovement );
                if (!$success) {
                    \System\Response::showJSONError('Заказ и оплаты не сохранены: не удалось записать движение кассы.');
                }
			}

			if( (isset($update["prepay_2"]) && (float)$orderInfo["prepay_2"] != (float)$update["prepay_2"] ) || 
			    (isset($update["payment_method_2_id"]) && (int)$orderInfo["payment_method_2_id"] != (int)$update["payment_method_2_id"]) || 
			   	(isset($update["prepay_2_date"]) && $orderInfo["prepay_2_date"] != $update["prepay_2_date"]) 
			   ){
			    
			    $updateCashMovement = [
			        'payment_method'=> 	$update["payment_method_2_id"],
			        'amount'   		=> 	(float)$prepay_2,
			        'created_at'    => 	$update["prepay_2_date"],
			    ];
			    $success = \Models\Shifts::updateOrderCashMovement($id, "prepay_2", $updateCashMovement );
                if (!$success) {
                    \System\Response::showJSONError('Заказ и оплаты не сохранены: не удалось записать движение кассы.');
                }
			}

			if( (isset($update["postpay2"]) &&  (float)$orderInfo["postpay2"] != (float)$update["postpay2"]) || 
			    (isset($update["payment_method_postpay2_id"]) && (int)$orderInfo["payment_method_postpay2_id"] != (int)$update["payment_method_postpay2_id"]) || 
			   	(isset($update["postpay2_date"]) && $orderInfo["postpay2_date"] != $update["postpay2_date"]) ){
			    
			    $updateCashMovement = [
			        'payment_method'=> 	$update["payment_method_postpay2_id"],
			        'amount'   		=> 	(float)$postPay2,
			        'created_at'    => 	$update["postpay2_date"],
			    ];
			    $success = \Models\Shifts::updateOrderCashMovement($id, "postpay2", $updateCashMovement );
                if (!$success) {
                    \System\Response::showJSONError('Заказ и оплаты не сохранены: не удалось записать движение кассы.');
                }
			}

			if(  (isset($update["services_pay"]) && (float)$orderInfo["services_pay"] != (float)$update["services_pay"] ) || 
			    (isset($update["payment_method_services_id"]) &&  (int)$orderInfo["payment_method_services_id"] != (int)$update["payment_method_services_id"]) || 
			   (isset($update["services_pay_date"])  && $orderInfo["services_pay_date"] != $update["services_pay_date"]) ){
			    

			    $updateCashMovement = [
			        'payment_method'=> 	$update["payment_method_services_id"],
			        'amount'   		=> 	(float)$services_pay,
			        'created_at'    => 	$update["services_pay_date"],
					'comment'  => 'Оплата услуг доставки по заказу #' . $id,
			    ];
			    if( empty($updateCashMovement["created_at"]) ){
			    	unset( $updateCashMovement["created_at"] );
			    }
			    $success = \Models\Shifts::updateOrderCashMovement($id, "services_pay", $updateCashMovement );
                if (!$success) {
                    \System\Response::showJSONError('Заказ и оплаты не сохранены: не удалось записать движение кассы.');
                }
			}
			

			//  товары из заказа
			//-------------------------
			$wh_garage_id = 10;
			\Helpers\StockRegister::deleteMovementWithSource('order', $id);
			foreach ($productsList as $key => $row) {

				$row_id     = (int)($row['order_item_id'] ?? 0);
				$product_id = (int)$row['product_id'] ?? 0;
				$through_warehouse = isset($row['through_warehouse']) && !empty($row['through_warehouse']) && $row['through_warehouse'] == "on" ? 1 : 0;

				if (empty($product_id)) {
					continue;
				}

				$orderItemObj = \Models\OrderItems::getFullInfo($row_id);
				$wh_realization_id = (int)$row["warehouse_id"];
				if(empty($wh_realization_id)){
					$wh_realization_id = $wh_id;
				}
						
				if (!empty($orderItemObj)) {

					if (empty($row["quantity"])) {
						\Models\OrderItems::delete(['id' => $row_id]);
						//Добавим товары в таблицу регистра товаров (в данном случае не добавляем, а убавляем)
						\Helpers\StockRegister::recordMovement('order', $id, $wh_realization_id, $product_id, +abs((int)$row["quantity"]));
					} else {

						$price = (float)$row["price"];
						$source_price = (float)$row["source_price"];


						\Models\OrderItems::update($row_id, [
							'product_id' =>	$product_id,
							'quantity'	 =>	(int)$row["quantity"],
							'price'	     =>	$price,
							'source_price' => $source_price,
							'sum'	     => $price * (int)$row["quantity"],
							'warehouse_id' => $wh_realization_id,
							'through_warehouse' => (int)$through_warehouse,
						]);

						//Добавим товары в таблицу регистра товаров (в данном случае не добавляем, а убавляем)
						\Helpers\StockRegister::recordMovement('order', $id, $wh_realization_id, $product_id, -abs((int)$row["quantity"]));

						if( (int)$update["status_id"] == 6 && $through_warehouse == 1){
							if ($shiftId) {
								//добавляем товар в гараж
								\Helpers\StockRegister::recordMovement('order', $id, $wh_garage_id, $product_id, +abs((int)$row["quantity"]));
							}
						}
					}
				} else {
					if (!empty($row["price"])) {
						$insertItem = [
							'order_id'	 => $id,
							'product_id' =>	$product_id,
							'quantity'	 =>	(int)$row["quantity"],
							'price'	     =>	$row["price"],
							'sum'	     => $row["price"] * (int)$row["quantity"],
							'warehouse_id' => $wh_realization_id,
							'through_warehouse' => (int)$through_warehouse,
						];
						\Models\OrderItems::insert($insertItem);
						//Добавим товары в таблицу регистра товаров (в данном случае не добавляем, а убавляем)
						\Helpers\StockRegister::recordMovement('order', $id, $wh_realization_id, $product_id, -abs((int)$row["quantity"]));

						if( (int)$update["status_id"] == 6 && $through_warehouse == 1){
							if ($shiftId) {
								//добавляем товар в гараж
								\Helpers\StockRegister::recordMovement('order', $id, $wh_garage_id, $product_id, +abs((int)$row["quantity"]));
							}
						}
					}
				}
			}

			//ЗАказы поставщикам
			if (isset($_POST["orders_from_supplier"]) && is_array($_POST["orders_from_supplier"])) {
				$ofsCnt = 0;
				$suplReqId = 0;
				$auth_user = \System\Auth::$auth_user;
				$wh_id = $auth_user['warehouse_id'];

				// Проверяем, существует ли уже запрос поставщику для данного receipt_id
				$existingRequest = \Models\SupplierRequests::getFullInfoCustom(['order_id' => $id]);
				if (!empty($existingRequest)) {
					$suplReqId = $existingRequest['id'];
					if (!empty($suplReqId)) {
						//обновляем order, если создано комерческое предложение
						$update = array(
							"supplier_req_id"	=> $suplReqId
						);
						\Models\Orders::update($id, $update);
					}
				}

				foreach ($_POST["orders_from_supplier"] as $order_item_id => $ofs) {

					if(isset($ofs['is_orders_from_supplier']) && !empty($ofs['is_orders_from_supplier']) && $ofs['is_orders_from_supplier'] == 'on'){

						if (isset($ofs["product_id"])) {
							$ofsCnt++;
							$qnt = (int)($productsList[$order_item_id]["quantity"] ?? 0);

							// Если это первый товар и запрос еще не создан, создаем новый
							if ($ofsCnt == 1 && empty($suplReqId)) {
								$insertSupplierRequest = [
									'order_id' => $id,
									'manager_id' => $manager_id,
									'warehouse_dest_id' => $wh_id,
									'received_date' => date("Y-m-d H:i:s"),
								];
								$suplReqId = \Models\SupplierRequests::insert($insertSupplierRequest);
								if (!empty($suplReqId)) {
									//обновляем order, если создано комерческое предложение
									$update = array(
										"supplier_req_id"	=> $suplReqId
									);
									\Models\Orders::update($id, $update);
								}
							}

							if (!empty($suplReqId)) {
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
											'quantity' => $qnt,
											'note' => $ofs["note"] ?? '',
										]);
									}
								} else if ($qnt > 0) {
									// Добавляем новую запись
									$insertSupplierRequestItems = [
										'supplier_request_id' => $suplReqId,
										'product_id' => (int)$ofs["product_id"],
										'quantity' => $qnt,
										'note' => $ofs["note"] ?? '',
									];
									\Models\SupplierRequestItems::insert($insertSupplierRequestItems);
								}
							}
						}
					}
				}
			}


			$orderTransaction->commit();
			\System\Response::okJSON();
		} else if ($_POST['action'] == 'delete') {
			$id = (int)($_POST['item_id'] ?? 0);
			if ($id <= 0) {
				\System\Response::showJSONError('Не указан id заказа');
			}

			global $SQL;
			$transaction = new \Helpers\OrderSaveTransaction($SQL->SQLi);
			$order = $transaction->lockOrder($id);
			if (!$order) {
				\System\Response::showJSONError('Заказ не найден.');
			}
			if (!empty($order['deleted_at']) || !empty($order['isMarkedForDeletion'])) {
				$transaction->commit();
				\System\Response::okJSON();
				return;
			}

			if (\Models\Refunds::getFullInfoCustom(['order_id' => $id])) {
				\System\Response::showJSONError('Нельзя удалить заказ с оформленным возвратом. Сохраните заказ и возврат для истории кассы и склада.');
			}

			$paymentFields = array_keys(\Helpers\OrderPayments::FIELDS);
			foreach ($paymentFields as $field) {
				if ((float)($order[$field] ?? 0) !== 0.0) {
					\System\Response::showJSONError('Нельзя удалить заказ с оплатой. Если оплату внесли по ошибке, исправьте её в карточке заказа.');
				}
			}

			$cashTable = \Models\CashMovements::$table_name;
			$paymentTypes = implode("', '", $paymentFields);
			$emptyOrderPayment = "direction = 'cash_in' AND amount = 0 AND mov_type IN ('{$paymentTypes}')";
			if ($SQL->getFirstResult("SELECT id FROM {$cashTable} WHERE order_id = {$id} AND NOT ({$emptyOrderPayment}) LIMIT 1")) {
				\System\Response::showJSONError('Нельзя удалить заказ: к нему привязаны движения кассы.');
			}

			\Helpers\StockRegister::deleteMovementWithSource('order', $id);
			if ($SQL->myQuery("DELETE FROM {$cashTable} WHERE order_id = {$id} AND {$emptyOrderPayment}") === null
				|| !\Models\Orders::update($id, ['deleted_at' => date('Y-m-d H:i:s'), 'isMarkedForDeletion' => 1])) {
				\System\Response::showJSONError('Заказ не удалён. Повторите попытку.');
			}
			$transaction->commit();
			\System\Response::okJSON();
		}
	}








	public static function generateInvoicePDF(int $order_id): void
	{

		//------------------
		if (empty($order_id)) {
			\System\Response::showJSONError('Не указан id заказа');
		}


		//------------------
		$template_id = 123;
		$local_path  = PATH . '/Tpl/print/order_receipt.html';
		if (!file_exists($local_path)) {
			\System\Response::showJSONError(' !file_exists  local_path print\order ');
		}


		//------------------
		$data_origin = \Models\Orders::getFullInfo($order_id);
		if (empty($data_origin)) {
			\System\Core::exit('empty data_origin / id - ' . $order_id);
		}

		$data = array_merge(
			self::getOrderInfo($order_id),
			\Helpers\Models::getCommonDataForTemplateReplacement('order', $order_id, [], $template_id)
		);

		$data['legal_entity_okpo'] = $data['okpo'] ?? '____';

		$data['created_at_1'] = \Helpers\Processing\Dates::formatDateFromDb($data_origin['created_at'], 'd.m.Y');



		// Заполнение маркеров в шаблоне
		//------------------
		$html = '' . file_get_contents($local_path);

		///////////////////Форматирование данных////////////////////////////////
		$data["created_at"] = date("d.m.Y H:i", strtotime($data["created_at"]));

		$data["manager"] = \Models\TeamUsers::getFullInfo((int)$data["manager_id"]);
		$data["manager_name"] = \Models\TeamUsers::getNameWithLangById((int)$data["manager_id"]) ?? '-';
		$data["manager_phone"] = $data["manager"]["phone"] ?? '-';

		$data["warehouse_name"] = \Models\Warehouses::getNameWithLangById( (int)$data["warehouse_id"] );

		// The order's own contact comes first: it may differ from the client card (another buyer, a relative).
		$data["client_phone"] = \Helpers\Processing\ClientPhone::extract($data["client_info"] ?? '')
			?: (trim((string)($data["client"]["phone"] ?? '')) ?: '-');
		$data["client_adress"] = $data["client"]["addressFull"] ?? '-';

		$data["orderItemsHtml"] = '';

		if (!empty($data["products"]) && is_array($data["products"])) {
			foreach ($data["products"] as $k => $prodItem) {
				$kincr = $k + 1;
				$itemTotal = (int)$prodItem["quantity"] * round($prodItem["price"]);
				$roundPrice = round($prodItem["price"]);
				$nameWithAtts = $prodItem["name"];
		 		$attributesHTML = '';
                $attributes = \Models\Attributes::getAttributesForProduct($prodItem["product_id"]);
                foreach ($attributes as $key_attr => $attr_data) {
            	 	if(!empty($attr_data["attribute_value"])){
                    	$attributesHTML.= '<div class="attr_row"><span class="attr_name">'.$attr_data["attribute_name"].':&nbsp;</span><span class="attr_value">'.$attr_data["attribute_value"].'</span></div>';
                	}
                }
                $nameWithAtts.= $attributesHTML;

				$data["orderItemsHtml"] .=
					"<tr>
		            <td>{$kincr}</td>
		            <td>{$nameWithAtts}</td>
		            <td>{$prodItem["quantity"]}</td>
		            <td>{$roundPrice}</td>
		            <td>{$itemTotal}</td>
		        </tr>";
			}
		}

		$data["pay_method_name"] = \Models\PaymentMethods::getNameById((int)$data["payment_method_id"]);
		$data["pay_method_name_2"] = \Models\PaymentMethods::getNameById((int)$data["payment_method_2_id"]);
		$data["pay_method_postpay_name"] = \Models\PaymentMethods::getNameById((int)$data["payment_method_postpay_id"]);
		$data["pay_method_postpay2_name"] = \Models\PaymentMethods::getNameById((int)$data["payment_method_postpay2_id"]);

		$data["total_services_cost"]	= (float)$data["total_amount_serv"];
		$data["total_sum"]	= (float)$data["total_amount_to_client"];

		if (!empty($data["date_of_delivery"])) {
			$data["date_of_delivery"] = date("d.m.Y", strtotime($data["date_of_delivery"]));
		} else {
			$data["date_of_delivery"] = '-';
		}

		if (!empty($data["date_of_delivery_by"])) {
			$data["date_of_delivery_by"] = date("d.m.Y", strtotime($data["date_of_delivery_by"]));
		} else {
			$data["date_of_delivery_by"] = '-';
		}

		$total_amount_income = round($data["total_amount_income"]);
		$data["total_amount_income"] = !empty($data["total_amount_income"]) ?  round($data["total_amount_income"])." грн." : "-";
		$data["discount"] = !empty($data["discount"]) ? round($data["discount"])." грн." : "-";
		$data["prepay"] = !empty($data["prepay"]) ? round($data["prepay"])." грн. ".(!empty($data["pay_method_name"]) ? "(".$data["pay_method_name"].")" : "") : "-";
		$data["prepay_2"] = !empty($data["prepay_2"]) ? round($data["prepay_2"])." грн. ".(!empty($data["pay_method_name_2"]) ? "(".$data["pay_method_name_2"].")" : "") : "-";
		$data["postpay"] = !empty($data["postpay"]) ? round($data["postpay"])." грн. ".(!empty($data["pay_method_postpay_name"]) ? "(".$data["pay_method_postpay_name"].")" : "") : "-";
		$data["postpay2"] = !empty($data["postpay2"]) ? round($data["postpay2"])." грн. ".(!empty($data["pay_method_postpay2_name"]) ? "(".$data["pay_method_postpay2_name"].")" : "") : "-";

		$data["total_amount_to_client"] = round($data["total_amount_to_client"]);
		$total_amonut_debt = round($data["total_amount_debt"]);
		$data["total_amount_debt"] = !empty($data["total_amount_debt"]) ? round($data["total_amount_debt"])." грн." : "-";

		$data["serv_delivery"] = !empty($data["serv_delivery"]) ? round($data["serv_delivery"], 0)." грн." : "-";
		$data["serv_packaging"] = !empty($data["serv_packaging"]) ? round($data["serv_packaging"], 0)." грн." : "-";
		$data["serv_lifting"] = !empty($data["serv_lifting"]) ? round($data["serv_lifting"], 0)." грн." : "-";
		$data["serv_assembly"] = !empty($data["serv_assembly"]) ? round($data["serv_assembly"], 0)." грн." : "-";

		$services_and_debt = $total_amonut_debt+$data["total_services_cost"];
		$services_and_total = $total_amount_income+$data["total_services_cost"];

		$data["full_text_services_pay"] = !empty($data["total_services_cost"]) ? "До сплати за послуги: <strong>{$data["total_services_cost"]}</strong> грн. " : "";
			
		$total_amount_income_and_serv_text = !empty($services_and_total) ? $services_and_total." грн." : "-";
		$data["full_text_services_and_total"] = "Разом за товари та послуги: {$total_amount_income_and_serv_text}";

		$data["full_text_services_and_debt"] = !empty($data["total_services_cost"]) ? "До сплати за послуги та товари: <strong>{$services_and_debt}</strong> грн. " : ""; 
		

		////////////////////////////////////////////////////////////////////////
		$html = \Helpers\Models::replacementTemplate($html, $data, []);



		// output PDF document
		//------------------
		$file_name = 'ord_' . $data['order_number'] . '__' . \Helpers\Processing\Dates::formatDateFromDb($data_origin['created_at'], 'd-m-Y') . '.pdf';

		\Helpers\Html2Pdf::createAndForceDownload($html, [
			'doc_title' => 'Ord #' . $data['order_number'] . ', date ' . $data['created_at'],
			'file_type' => 0,
			'file_name'        => $file_name,
			'file_actual_name' => $file_name,
		]);



		// если что-то пошло не так..
		//------------------------------
		\System\Core::exit('error..');
	}









	public static function getOrderInfo(int $order_id): array
	{

		if ($order_id <= 0) {
			return [];
		}

		$data = \Models\Orders::getFullInfo($order_id);


		$data['client']         = (\Models\Clients::getFullInfo($data["client_id"]) ?? []);
		$data['client_name']    = ($data['client']['name'] ?? '');
		$data['client_comment'] = ($data['client']['comment'] ?? '');

		$data['products']   = \Models\OrderItems::getOrderItems($data["id"]);

		$data['total']      = $data["total_amount_income"];
		$data['created_at'] = date("d.m.Y H:i", strtotime($data["created_at"]));

		$stTmp = \Models\OrderStatuses::getShortInfo((int)$data["status_id"]);
		$data['isEditable'] = (bool)($stTmp['isEditable'] ?? 0);
		$data['status']     = ($stTmp['name'] ?? 'Неизвестный статус');
		$data['status_tech_name'] = ($stTmp['tech_name'] ?? '_');

		$data['warehouse_name'] = \Models\Warehouses::getNameWithLangById($data['warehouse_id']);

		$data['manager_name'] = \Models\TeamUsers::getNameWithLangById($data['manager_id']);

		$data['refund_id'] = \Models\Refunds::getItemId(['order_id' => $order_id]);
		$data['refund']    = \Models\Refunds::getShortInfo((int)$data['refund_id']);

		return $data;
	}
}
