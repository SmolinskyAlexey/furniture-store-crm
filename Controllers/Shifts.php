<?php

namespace Controllers;
use System\Core;
class Shifts extends _Base_ {

	public static $tableSettingsKey = 'shifts';
	public static $tableTitle       = 'Shifts';

    protected const MODEL_CLASS = \Models\Shifts::class;

	public static function getFilters(){
		//category, warehouse_id, search
		$filters = array(
			"select-warehouse"	=>	array("type"=>"select", "title"=> "Выбор салона"),
			"created_at"	=>	array("type"=>"input-date"),
			"search"	=>	array("type"=>"search-input")
		);
		return self::getFiltersHtml( $filters );
	}

    public static function getTableHead($only_values = false, $show_all = false, $filters = [])
	{
		
		$table_head = array();

		$table_head['id'] = array(
			'name' => 'id',
			'column_td' => 'id'
		);
		$table_head['warehouse_id'] = array(
			'name' => 'warehouse',
			'column_td' => 'warehouse_id'
		);
		$table_head['closed_at'] = array(
			'name' => 'closed_at',
			'column_td' => 'closed_at'
		);
		$table_head['start_cash'] = array(
			'name' => 'start_cash',
			'column_td' => 'start_cash'
		);
		$table_head['end_cash'] = array(
			'name' => 'end_cash',
			'column_td' => 'end_cash'
		);

		$table_head['start_comment'] = array(
			'name' => 'start_comment',
			'column_td' => 'start_comment'
		);
		$table_head['end_comment'] = array(
			'name' => 'end_comment',
			'column_td' => 'end_comment'
		);
		$table_head['created_at'] = array(
			'name' => 'created_at',
			'column_td' => 'created_at'
		);
		$table_head['updated_at'] = array(
			'name' => 'updated_at',
			'column_td' => 'updated_at'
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
		$data['page-id'] = 'shifts-page';


		Core::$template_obj->loadTemplate('_default_', $data);
		Core::$template_obj->showHtml();

	}
    public function ajax(): void {

		
		if (!isset($_POST['action'])) {
			\System\Core::exit('error _POST action');
		}

		if ($_POST['action'] == 'get_list') {

			$offset = (int)($_POST['offset'] ?? 0);
			$limit  = (int)($_POST['limit'] ?? 50);

			$resp = \Models\Shifts::getList($offset, $limit, $_POST);


			$list = array();
			foreach ($resp as $k=>$value) {
				$list[$k] = array();
				foreach ($value as $colName => $colData) {
					if ($colName == "created_at" || $colName == "updated_at" || $colName == "closed_at"){
						if (!empty($colData)){
							$colData = date("d.m.Y H:i", strtotime($colData));
						}
					}
					if($colName == "start_cash" || $colName == "end_cash"){
						if (!empty($colData)){
							$colData = number_format($colData, 0, ',', ' ');
						}
					}
					if ($colName == "warehouse_id"){
						$colData = \Models\Warehouses::getWarehouseById((int)$colData);
					}
					if($colName == "pay_method"){
						$colData = \Models\PaymentMethods::getNameById((int)$colData); 
					}
					$list[$k][$colName] = $colData;
				}
			} 




			\System\Response::okJSON([
				'list'      => $list,
				'total_num' => \Models\Shifts::getNumRecords($_POST),
			]);

		}
		if ($_POST['action'] == 'get'){
			// Получаем ID текущей смены
			$warehouse_id       = \System\Auth::$auth_user['warehouse_id'];
			$current_shift_id = \Models\Shifts::getCurrentShiftId($warehouse_id);
			$info = array();
			if (!$current_shift_id) {
				$info = array(
					"status"=>"closed"
				);
			}else{
				$info = \Models\Shifts::getFullInfo( $current_shift_id );
				if(empty($info["closed_at"])){
					$info["status"] = "open";
					$info["openedAt"] = $info["created_at"];
					$info["cash"] = \Models\Shifts::getCurrentTimeCash( $current_shift_id );

					$info["cash_movements"] = \Models\Shifts::getCashMovements($current_shift_id);
				}else{
					$info["status"] = "closed";
				}
			}
			\System\Response::okJSON( ['shift' => $info] );

		}
		else if ($_POST['action'] == 'add') {



			$data = $_POST;

			$insert = [
				'warehouse_id' => (($_ENV['ONE_WH_IN_SHIFT'] == true) ? 0 : (int)(\System\Auth::$auth_user['warehouse_id'])),
				'start_cash'   => (float)($data['start_cash'] ?? 0),
				'start_comment'=> trim($data['start_comment'] ?? ''),
				'created_at'   => date('Y-m-d H:i:s')
			];

			$id = \Models\Shifts::insert($insert) ?? 0;
			if ($id > 0) {
				\System\Response::okJSON(['id' => $id]);
			}

			\System\Response::showJSONError(\System\Lang::getText('error_open_shift'));

		}
		else if ($_POST['action'] === 'load_period_report') {
		    $dateFrom = trim($_POST['date_from'] ?? '');
		    $dateTo   = trim($_POST['date_to']   ?? '');
		    // Число подставляется в SQL напрямую, поэтому только (int): "all" и пустое значение = все склады
		    $warehouse_id = (int)($_POST['warehouse_id'] ?? 0);

		    if (!$dateFrom || !$dateTo) {
		        \System\Core::exit('Даты не переданы');
		    }

		    // Защита от некорректного формата (можно усилить валидацию)
		    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom) ||
		        !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
		        \System\Core::exit('Некорректный формат даты');
		    }

		    global $SQL;
		    // 1. Все смены за период
		    $shifts = $SQL->getAllResults("
		        SELECT 
		            id,
		            warehouse_id,
		            start_cash,
		            end_cash,
		            created_at,
		            closed_at,
		            start_comment,
		            end_comment
		        FROM shifts
		        WHERE created_at >= '{$dateFrom}' 
		          AND created_at < '{$dateTo}' + INTERVAL '1' DAY
		          ".(!empty($warehouse_id) ? "AND warehouse_id = {$warehouse_id}" : "")."
		        ORDER BY created_at ASC
		    ");

		    if (empty($shifts)) {
		        echo '<div class="alert alert-info text-center py-5">За выбранный период смен на этом складе не найдено</div>';
		        \System\Core::exit();
		    }

		    // 2. Начальный и конечный остаток периода
		    $first_shift = $shifts[0];                               // самая старая смена
		    $last_shift  = end($shifts);                             // самая новая смена

		    $period_start_cash = (float)$first_shift['start_cash'];

		    // Конечный остаток: если последняя смена закрыта → берём end_cash
		    // если открыта → нужно взять текущее значение кассы (рекомендую функцию)
		    if ($last_shift['closed_at'] !== null) {
		        $period_end_cash = (float)$last_shift['end_cash'];
		    } else {
		        // Последняя смена открыта → считаем текущее значение
		        $period_end_cash = \Models\Shifts::getCurrentTimeCash($last_shift['id']);
		    }

		    // 3. Получаем все shift_id
		    $shift_ids = array_column($shifts, 'id');
		    if (empty($shift_ids)) {
		        $ids_placeholder = '0';
		    } else {
		        $ids_placeholder = implode(',', $shift_ids);
		    }

		    // 4. Движения средств за период (только по выбранным сменам)
		    $totals = $SQL->getFirstResult("
		        SELECT 
		            SUM(CASE WHEN direction = 'cash_in'  THEN amount ELSE 0 END) AS total_cash_in,
		            SUM(CASE WHEN direction = 'cash_out' THEN amount ELSE 0 END) AS total_cash_out
		        FROM cash_movements
		        WHERE shift_id IN ($ids_placeholder)
		    ");

		    $total_cash_in  = (float)($totals['total_cash_in']  ?? 0);
		    $total_cash_out = (float)($totals['total_cash_out'] ?? 0);

		    // 5. Расчёты
		    $expected_delta   = $period_end_cash - $period_start_cash;
		    $actual_delta     = $total_cash_in - $total_cash_out;
		    $discrepancy      = $actual_delta - $expected_delta;   // недостача / излишек

		    // 6. Детализация по методам оплаты (если нужна)
		    $methods_raw = $SQL->getAllResults("
		        SELECT 
		            payment_method,
		            SUM(CASE WHEN direction = 'cash_in'  THEN amount ELSE 0 END) AS cash_in,
		            SUM(CASE WHEN direction = 'cash_out' THEN amount ELSE 0 END) AS cash_out
		        FROM cash_movements
		        WHERE shift_id IN ($ids_placeholder)
		        GROUP BY payment_method
		        HAVING cash_in > 0 OR cash_out > 0
		        ORDER BY payment_method
		    ");

		    $methods = [];
		    foreach ($methods_raw as $row) {
		        $pm_id = (int)$row['payment_method'];
		        $name = \Models\PaymentMethods::getNameById($pm_id) ?: "ID $pm_id";
		        $in   = (float)$row['cash_in'];
		        $out  = (float)$row['cash_out'];
		        $methods[$pm_id] = [
		            'name'     => $name,
		            'cash_in'  => $in,
		            'cash_out' => $out,
		            'delta'    => $in - $out,
		        ];
		    }

		    // 7. Данные для шаблона
		    $data = [
		        'date_from'         => $dateFrom,
		        'date_to'           => $dateTo,
		        'warehouse_id'      => $warehouse_id,
		        'warehouse_name'    => !empty($warehouse_id) ? \Models\Warehouses::getNameById($warehouse_id) : "",
		        'shifts'            => $shifts,
		        'period_start_cash' => $period_start_cash,
		        'period_end_cash'   => $period_end_cash,
		        'total_cash_in'     => $total_cash_in,
		        'total_cash_out'    => $total_cash_out,
		        'expected_delta'    => $expected_delta,
		        'actual_delta'      => $actual_delta,
		        'discrepancy'       => $discrepancy,
		        'payment_methods'   => $methods,
		        'shift_count'       => count($shifts),
		    ];

		    echo \System\Core::$template_obj->loadTemplatePart("/cards/shifts_period_report", $data);
		    \System\Core::exit();
		}
		else if ($_POST['action'] === 'load_today_cash_movements') {
		    global $SQL;


		    $dateFrom = trim($_POST['date_from'] ?? date('Y-m-d'));
		    $dateTo   = trim($_POST['date_to']   ?? date('Y-m-d'));
		    // Число подставляется в SQL напрямую, поэтому только (int): "all" и пустое значение = все склады
		    $warehouse_id = (int)($_POST['warehouse_id'] ?? 0);
		    if (empty($dateTo)) {
    			$dateTo = $dateFrom;
			}

		    $dateFromSql = date('Y-m-d 00:00:00', strtotime($dateFrom));
			$dateToSql   = date('Y-m-d 23:59:59', strtotime($dateTo));


		    // 1. Все движения за сегодня (по складу, если указан). Технический перенос остатка 25.03.2026 —
		    // не приход и не расход: в истории и оборотах его нет, как до перехода на полный журнал
		    $movements = $SQL->getAllResults("
		        SELECT *
		        FROM cash_movements
		        WHERE created_at >= '{$dateFromSql}'
		          AND created_at <= '{$dateToSql}'
		          AND NOT " . \Models\CashMovements::openingTransferSql() . "
		          AND amount != 0 
		          " . (!empty($warehouse_id) ? "AND warehouse_id = {$warehouse_id}" : "") . "
		        ORDER BY created_at DESC
		    ");

		    // 2. Итоги за сегодня
		    $totals = $SQL->getFirstResult("
		        SELECT
		            SUM(CASE WHEN direction = 'cash_in' THEN amount ELSE 0 END) AS total_cash_in,
		            SUM(CASE WHEN direction = 'cash_out' THEN amount ELSE 0 END) AS total_cash_out
		        FROM cash_movements
		        WHERE created_at >= '{$dateFromSql}'
		          AND created_at <= '{$dateToSql}'
		          AND NOT " . \Models\CashMovements::openingTransferSql() . "
		          " . (!empty($warehouse_id) ? "AND warehouse_id = {$warehouse_id}" : "") . "
		    ");

		    $total_cash_in  = (float)($totals['total_cash_in'] ?? 0);
		    $total_cash_out = (float)($totals['total_cash_out'] ?? 0);
		    $net_delta      = $total_cash_in - $total_cash_out;

		    // 3. Детализация по способам оплаты за сегодня
		    $methods_raw = $SQL->getAllResults("
		        SELECT
		            payment_method,
		            SUM(CASE WHEN direction = 'cash_in' THEN amount ELSE 0 END) AS cash_in,
		            SUM(CASE WHEN direction = 'cash_out' THEN amount ELSE 0 END) AS cash_out
		        FROM cash_movements
		        WHERE created_at >= '{$dateFromSql}'
		          AND created_at <= '{$dateToSql}'
		          AND NOT " . \Models\CashMovements::openingTransferSql() . "
		          " . (!empty($warehouse_id) ? "AND warehouse_id = {$warehouse_id}" : "") . "
		        GROUP BY payment_method
		        HAVING cash_in > 0 OR cash_out > 0
		        ORDER BY payment_method
		    ");

		    $methods = [];
		    foreach ($methods_raw as $row) {
		        $pm_id = (int)$row['payment_method'];
		        $name  = \Models\PaymentMethods::getNameById($pm_id) ?: "ID $pm_id";
		        $in    = (float)$row['cash_in'];
		        $out   = (float)$row['cash_out'];
		        $methods[$pm_id] = [
		            'name'     => $name,
		            'cash_in'  => $in,
		            'cash_out' => $out,
		            'delta'    => $in - $out,
		        ];
		    }

		    // 4. Данные для шаблона
		    $data = [
		        'date'              => $dateFromSql,
		        'date_to'           => $dateToSql,
		        'warehouse_id'      => $warehouse_id,
		        'warehouse_name'    => !empty($warehouse_id) ? \Models\Warehouses::getNameById($warehouse_id) : 'Все склады',
		        'total_cash_in'     => $total_cash_in,
		        'total_cash_out'    => $total_cash_out,
		        'net_delta'         => $net_delta,
		        'payment_methods'   => $methods,
		        'movements'         => $movements,
		        'movement_count'    => count($movements),
		    ];

		    echo \System\Core::$template_obj->loadTemplatePart("/cards/today_cash_movements", $data);
		    \System\Core::exit();
		}
		else if ($_POST['action'] == 'load_card') {
	        
			if ( !isset($_POST['id']) ) {
				\System\Core::exit('not isset id!');
	        }
			
			
			$id   = (int) $_POST['id'];
			$data = (array)static::MODEL_CLASS::getFullInfo($id); 
			
			if ( empty($id) || empty($data) ) {
			   \System\Core::exit('empty data!');
			}
			$data["cash"] = \Models\Shifts::getCurrentTimeCash( $data["id"] );
			$data["cash_movements"] = \Models\Shifts::getCashMovements( $data["id"] );
			$data["cash_movements_pay_method"] = \Models\Shifts::getCashMovementsByPaymentMethod( $data["id"] );
			
			
			
			echo \System\Core::$template_obj->loadTemplatePart("/cards/".static::$tableSettingsKey.'_card', $data);  
			\System\Core::exit();
			
	    }
		else if ($_POST['action'] == 'close') {



			$data = $_POST;

			$warehouse_id       = \System\Auth::$auth_user['warehouse_id'];
			$current_shift_id = \Models\Shifts::getCurrentShiftId($warehouse_id);
			if (!$current_shift_id) {
				\System\Response::showJSONError(\System\Lang::getText('no_active_shift'));
			}

			$update = [
				'end_cash'     => (float)($data['end_cash'] ?? 0),
				'end_comment'  => trim($data['end_comment'] ?? ''),
				'closed_at'    => date('Y-m-d H:i:s')
			];

			\Models\Shifts::update($current_shift_id, $update);

			\System\Response::okJSON();

		}


		else if ($_POST['action'] == 'get_orders_for_current_shift') {

			// Получаем ID текущей смены
			$current_shift_id = 0;
			$warehouse_id = 0;
				$warehouse_id       = 0;
				$current_shift_id = \Models\Shifts::getCurrentShiftId($warehouse_id);
				
				$current_shift_id = array();
				$todayShifts = \Models\Shifts::getAllShiftsToday();
				foreach ($todayShifts as $shift) {
					$current_shift_id[] = $shift["id"];
				}
				if(isset($_POST["warehouse_id"]) && !empty($_POST["warehouse_id"]) && $_POST["warehouse_id"] != "all"){
					$warehouse_id = (int)$_POST["warehouse_id"];
				}
			if (empty($current_shift_id)) {
				\System\Response::showJSONError(\System\Lang::getText('no_active_shift'));
			}

			$filter = array();
			if(is_array($current_shift_id)){
				$filter = ["shift_id"=>["operator"=>'in', "value" => $current_shift_id]];
				if(!empty($warehouse_id)){
					$filter["warehouse_id"] = $warehouse_id;
				}
			}else{
				$filter = ["shift_id"=>$current_shift_id];
			}
			$resp = \Models\Orders::getList(0, 0, $filter);

			$list = array();
			foreach ($resp as $key => $value) {


				$value['client']     = (\Models\Clients::getFullInfo($value["client_id"]) ?? array());
				$value['products']   = \Models\OrderItems::getOrderItems($value["id"]);
				$value['total']      = round($value["total_amount_income"],0);

				$value['prepay']      = round($value["prepay"],0);
				$value['postpay']     = round($value["postpay"],0);

				$value['created_at'] = date("H:i", strtotime($value["created_at"]));

				$stTmp = \Models\OrderStatuses::getShortInfo((int)$value["status_id"]);
				$value['isEditable'] = (bool)($stTmp['isEditable']??0);
				$value['status']     = ($stTmp['name']??'Неизвестный статус');

				$value["warehouse_name"] = \Models\Warehouses::getWarehouseById($value["warehouse_id"] ?? 0);

					$value["shift"] = \Models\Shifts::getFullInfo($value["shift_id"]);
					$value["shift"]["warehouse_name"] = \Models\Warehouses::getWarehouseById($value["shift"]["warehouse_id"]); 

				$list[$key] = (object)$value;


			}

			\System\Response::okJSON([
				'list'      => $list,
				'total_num' => sizeof($list)
			]);

		}


		else if ($_POST['action'] == 'add_cash_movement') {  //add_cash_from_order

			//=============================================
			$order_id  = (int)($_POST['order_id'] ?? 0);
			$amount    = (float)($_POST['amount'] ?? 0);
			$direction = ($_POST['direction'] ?? '');
			$comment   = trim($_POST['comment'] ?? '');
			$payment_method = (int)($_POST['payment_method'] ?? 0);

			if ($amount <= 0) {
				\System\Response::showJSONError(\System\Lang::getText('error_parametrs')); 
			}
			if (!in_array($direction, ['cash_in', 'cash_out'])) {
				\System\Response::showJSONError(\System\Lang::getText('error_parametrs'));
			}



			// Получаем ID текущей смены
			//=============================================
			$warehouse_id       = \System\Auth::$auth_user['warehouse_id'];
			$current_shift_id = \Models\Shifts::getCurrentShiftId($warehouse_id);
			if (!$current_shift_id) {
				\System\Response::showJSONError(\System\Lang::getText('no_active_shift'));
			}


			// addCashMovement
			//=============================================
			$entry = [
				'amount'  => $amount,
				'comment' => ($comment ? ' — ' . $comment : ''),
				'order_id'=>$order_id,
				'payment_method'=> $payment_method,
				'time'    => date('Y-m-d H:i:s'),
			];

			$success = \Models\Shifts::appendCashMovement($current_shift_id, $entry, $direction);
			if ($success) {
				\System\Response::okJSON();
			}

			\System\Response::showJSONError(\System\Lang::getText('error_save_item'));

	    }

		else if ($_POST['action'] == 'get_cash_movements') {

			// getCashMovements


			$shift_id = (int)($_GET['id'] ?? 0);

			if ($shift_id < 1) {
				\System\Response::showJSONError(\System\Lang::getText('error_parametrs'));
			}

			$data = \Models\Shifts::getCashMovements($shift_id);

			\System\Response::okJSON(['movements' => $data]);

		}
		
		else if ($_POST['action'] == 'get-payment-methods-list') {
			
			$result = \Models\PaymentMethods::getList(0,500);
			
			\System\Response::okJSON(['list' => $result]);
			
		}


	}








		
		
		
		
		
		
	
	
}