<?php

namespace Controllers;

use System\Core;
use System\Response;

class OverheadExpenses extends _Base_ {
	
	public static $tableSettingsKey = 'overhead_expenses';
	public static $current_object   = 'overhead_expense';
	
    protected const MODEL_CLASS = \Models\OverheadExpenses::class;
	
	public function __construct()
	{
		\System\Template::$createBtn = true;
	}

    public static function getFilters(){
		//category, warehouse_id, manager_id, date, search
		$filters = array(
			"select-warehouse"	=>	array("type"=>"select", "title"=> \System\Lang::getText('choose_warehouse')),
			"select-service"	=>	array("type"=>"select", "title"=> \System\Lang::getText('service_type')),
			"date"	=>	array("type"=>"input-date"),
			"search"	=>	array("type"=>"search-input")
		);
		return self::getFiltersHtml( $filters );
	}

	public static function getTableHead($only_values = false, $show_all = false, $filters = [])
	{
		
		$table_head = array();
		
		$table_head['id'] = array(
			'name' => 'ID',
			'column_td' => 'id'
		);
		$table_head['warehouse_id'] = array(
			'name' => 'warehouse',
			'column_td' => 'warehouse_id'
		);
		$table_head['actual_expense_date'] = array(
			'name' => 'date',
			'column_td' => 'actual_expense_date'
		);
		$table_head['service_id'] = array(
			'name' => 'service_id',
			'column_td' => 'service_id'
		);
		$table_head['amount'] = array(
			'name' => 'amount',
			'column_td' => 'amount'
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
	
	/**
	 * Сумма из формы: допускает пробелы, запятую как разделитель, хранит копейки (2 знака).
	 */
	public static function parseAmount($value): string {
		$value = str_replace([' ', "\u{00A0}", ','], ['', '', '.'], trim((string)$value));
		return number_format(round((float)$value, 2), 2, '.', '');
	}

	/**
	 * Сумма для списка: целые без копеек, дробные с двумя знаками.
	 */
	public static function formatAmount($value): string {
		$value = (float)$value;
		return number_format($value, fmod($value, 1.0) == 0.0 ? 0 : 2, ',', ' ');
	}

	public function list(): void {
		
        $data = self::getDataForTemplate_List();
        
		$data['is_big_popup'] = true;
        $data['page-id']      = 'overhead_expenses-page';
		
		
        Core::$template_obj->loadTemplate('_default_', $data);
        Core::$template_obj->showHtml();
		
	}
	
    public function ajax(): void { 
		
		if (!isset($_POST['action'])) {
            \System\Core::exit('error _POST action');
		}
		
		//-----------------------
		if (in_array($_POST['action'], ['add', 'edit', 'delete'], true)) {
			global $SQL;
			$action = $_POST['action'];
			$id = $action === 'add' ? 0 : (int)($_POST['item_id'] ?? 0);
			try {
				if ($action !== 'add' && $id < 1) throw new \InvalidArgumentException('Расход не найден.');
				$values = null;
				if ($action !== 'delete') {
					if (($_POST['cash_form_version'] ?? '') !== '1') throw new \InvalidArgumentException('Обновите страницу и откройте расход заново.');
					$rawAmount = str_replace([' ', "\u{00A0}", ','], ['', '', '.'], trim((string)($_POST['amount'] ?? '')));
					if (!preg_match('/^\d{1,8}(?:\.\d{1,2})?$/D', $rawAmount) || (float)$rawAmount <= 0) throw new \InvalidArgumentException('Укажите положительную сумму с точностью до копеек.');
					$actualDate = (string)($_POST['actual_expense_date'] ?? '');
					$parsedActualDate = \DateTimeImmutable::createFromFormat('!Y-m-d', $actualDate);
					if (!$parsedActualDate || $parsedActualDate->format('Y-m-d') !== $actualDate) throw new \InvalidArgumentException('Укажите правильную дату фактического расхода.');
					$date = $action === 'add' ? $actualDate : (string)($_POST['date'] ?? '');
					$parsedDate = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
					if (!$parsedDate || $parsedDate->format('Y-m-d') !== $date) throw new \InvalidArgumentException('Не удалось сохранить исходную дату. Откройте расход заново.');
					$method = (int)($_POST['cash_payment_method_id'] ?? 0);
					if ($method < 0) throw new \InvalidArgumentException('Выберите действующий вид оплаты.');
					$values = [
						'warehouse_id' => (int)($_POST['warehouse_id'] ?? 0),
						'service_id' => (int)($_POST['service_id'] ?? 0),
						'amount' => self::parseAmount($rawAmount),
						'date' => $date,
						'actual_expense_date' => $actualDate,
						'comment' => (string)($_POST['comment'] ?? ''),
						'cash_payment_method_id' => $method,
					];
				}
				if ($action !== 'add' && !isset($_POST['cash_version'])) throw new \InvalidArgumentException('Обновите страницу и откройте расход заново.');
				$id = (new \Helpers\OverheadCash($SQL->SQLi))->save($id, $values, (int)(\System\Auth::getAuthUserId() ?: 0), (int)($_POST['cash_version'] ?? 0));
			} catch (\Helpers\OverheadCashDateMismatch $e) {
				\System\Response::showJSONError('Дата списания должна совпадать с датой текущей открытой смены.', 200, ['code' => 'cash_date_mismatch', 'cash_date' => $e->cashDate]);
				return;
			} catch (\InvalidArgumentException $e) {
				\System\Response::showJSONError($e->getMessage());
				return;
			} catch (\Throwable $e) {
				error_log('[overhead cash] ' . $e->getMessage());
				\System\Response::showJSONError('Расход и движение кассы не сохранены. Обратитесь к администратору.');
				return;
			}
			\System\Response::okJSON(['id' => $id]);
			return;
		}
        if ($_POST['action'] == 'get_list') {

            $offset = (isset($_POST['offset']) ? $_POST['offset'] : 0);
			$limit  = (isset($_POST['limit'])  ? $_POST['limit']  : 5);
			$filters = $_POST;
			if (isset($filters['date'])) { $filters['actual_expense_date'] = $filters['date']; unset($filters['date']); }
			$resp   = self::MODEL_CLASS::getList($offset, $limit, $filters);
            
			
			$list = array();
            foreach ($resp as $key => $value) {
				
				if (empty($value['actual_expense_date']) && !empty($value['created_at'])) $value['actual_expense_date'] = substr($value['created_at'], 0, 10);
				foreach ($value as $colName => $colData) {
					if($colName == "date" || $colName == "actual_expense_date"){
						if(!empty($colData)){
							$colData = date("d.m.Y", strtotime($colData));
						}
					}
					if($colName == "created_at"){
						if(!empty($colData)){
							$colData = date("d.m.Y H:i", strtotime($colData));
						}
					} 
					if($colName == "amount" ){
						if (!empty($colData)){
							$colData = self::formatAmount($colData);
						}
					}
					if($colName == "warehouse_id"){
						$colData = \Models\Warehouses::getNameById((int)$colData);
					}
					if($colName == "service_id"){
						$colData = \Models\Services::getNameById((int)$colData);
					}  
					$list[$key][$colName] = $colData;
				}

                
				
            }
			
			
            \System\Response::okJSON([
                'list'      => $list,
                'total_num' => self::MODEL_CLASS::getNumRecords($filters),
            ]);
			
        }
		
		//-----------------------
		//-----------------------
		self::ajaxActionsCommon();
		
		
		
    }

	
}
