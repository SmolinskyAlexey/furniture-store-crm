<?php

namespace Controllers;

class _Base_ {
	
	public static $tableSettingsKey = '';




	//===========================================
	public static function shortClassName()
	{
		return basename(static::fullClassName());
	}
	public static function fullClassName()
	{
		return strtr(get_called_class(), "\\", "/");
	}
	
	
	
	
	
	//===========================================
	public function ajax()
	{
		
		if (!isset($_POST['action'])) {
			\System\Core::exit('error _POST action');
		}
		
		
		
		
	}
	
	
	
	
	//===========================================
	public static function ajaxActionsCommon(): void {
		
		
		
		
		
		//-------------------------------------------------
		if ($_POST['action'] == 'get_list') {
			
			$offset = (int)($_POST['offset'] ?? 0);
			$limit  = (int)($_POST['limit'] ?? 20);
			
			$resp = static::MODEL_CLASS::getList($offset, $limit, $_POST);			
			
			$list = array();
            foreach ($resp as $key => $value) {				
				foreach ($value as $colName => $colData) {
					if($colName == "created_at" || $colName == "updated_at" || $colName == "closed_at" || $colName == 'last_order'){
						if(!empty($colData)){
							$colData = date("d.m.Y H:i", strtotime($colData));
						}
					}
					$list[$key][$colName] = $colData;
				}
            }

			\System\Response::okJSON([
				'list'      => $list, 
				'total_num' => static::MODEL_CLASS::getNumRecords($_POST),
			]);
			
		}
		
		if ($_POST['action'] == 'get') {// ответ в json
			$id = (int)($_POST['id'] ?? 0);
            if ($id) {
				$data = static::MODEL_CLASS::getFullInfo($id);
				\System\Response::okJSON(['data' => (object)$data]);
			}
			\System\Response::showJSONError(\System\Lang::getText('error_parametrs'));
		}
		
		
		
		//-------------------------------------------------
		if ($_POST['action'] == 'load_card') {
	        
			if ( !isset($_POST['id']) ) {
				\System\Core::exit(\System\Lang::getText('error_parametrs'));
	        }
			
			
			$id   = (int) $_POST['id'];
			$data = (array)static::MODEL_CLASS::getFullInfo($id);
			
			
			if ( !empty($id) && empty($data) ) {
			   \System\Core::exit(\System\Lang::getText('error_parametrs'));
			}
			
			
			echo \System\Core::$template_obj->loadTemplatePart('cards/'.static::$tableSettingsKey.'_card', $data);
			\System\Core::exit();
			
	    }
		
		
		
		//-------------------------------------------------
		if ($_POST['action'] == 'delete') {
			
			// TODO проверить права юзера
			
			$id = (int)$_POST['item_id'];
			if ($id > 0){
				
				// TODO отвязать связки перед удалением
				
				static::MODEL_CLASS::delete( ['id' => $id] );
				\System\Response::okJSON();
				
			}
			
			\System\Core::exit('error');
		}
		
		
	}
	
	
	
	//===========================================
	public static function getTableHead($only_values = false, $show_all = false, $filters = [])
	{
		
		$table_head = array();
		
		$table_head['id'] = array(
			'name' => 'ID',
			'column_td' => 'id',
			'disable_filter_menu' => true,
			'disable_filter' => true,
			'width' => 100,
		);
		
		return self::getTableHeadHtml($table_head, $only_values, $show_all);
		
	} 
	
	public static function getTableHeadHtml($table_head, $only_values = false, $show_all = false)
	{

		if ($only_values) {
			$only_value_array = array();
			foreach ($table_head as $key => $head) {
				$only_value_array[$key] = $head['name'];
			}
			$table_head = $only_value_array;
		}

		return $table_head;
	}
	
	
	
	
	
	//===========================================
	public function getDataForTemplate_List()
	{
		
		
		$filters = [];

		if ( isset($_GET['f']) ) {
			$filters = array_merge($filters, $_GET['f']);
		}
		

		$total = 0;
		$pagination_info = self::paginationInfoGET();
		
		$data = [
			'tableSettingsKey' 	=> static::$tableSettingsKey,
			'total'      		=> $total,
			'table_head' 		=> static::getTableHead(false, false, $filters),
			'tbl_columns' 		=> [],
			'page'       		=> $pagination_info['page'],
			'on_page'    		=> $pagination_info['on_page'],
			'filters'    		=> $filters,
			'filters_html'    	=> static::getFilters(),
		];
		$data["thead_html"] = '';
		$data["tbody_html"] = '';



		if (isset($_GET['id'])) {

			if (!empty(static::MODEL_CLASS)) {
				$className = static::MODEL_CLASS;
			}
			else {
				$className = '\\Models\\' . self::shortClassName(); //modelClassName
			}


			$tmp = (int)$_GET['id'];

			$check = $className::checkItemByID($tmp);
			if ($check) {
				$data['open_item'] = $tmp;
			}
		}
		
		return $data;
	}
	public function getDataForTemplate_addForm()
	{
		return [];
	}
	public function getDataForTemplate_editPage()
	{
		return [];
	}

	
	
	
	//===========================================
	public static function getFilters(){
		$filters = array(
			"search"	=>	array("type"=>"search-input")
		);
		return self::getFiltersHtml( $filters );
	}
	public static function getFiltersHtml(array $filters = []): string
	{
		\System\Router::setTemplateFilters($filters);//для того чтоб отключить search или filters в шапке ) 
	    $filtersHTML = "";

	    $activeGroup = null;
	    foreach ($filters as $key => $filterData) {
	        if($key == "search") continue;
	        $group = $filterData['group'] ?? null;
	        if ($group !== $activeGroup) {
	            if ($activeGroup !== null) $filtersHTML .= '</div>';
	            if ($group !== null) $filtersHTML .= '<div class="filter-group filter-group--' . htmlspecialchars((string)$group, ENT_QUOTES, 'UTF-8') . '">';
	            $activeGroup = $group;
	        }
	        $title = isset($filterData["title"]) ? $filterData["title"] : (($filterData["type"] ?? '') === "input-date" ? \System\Lang::getText('date') : ucfirst($key));

	        // Начало общего контейнера
	        $filtersHTML .= "<div class=\"filter-item\">";

	        // Лейбл всегда слева
	        if ($filterData["type"] !== "tabs") {
	            $filtersHTML .= "<label for=\"{$key}\">{$title}</label>";
	        }

	        // --- TABS ---
	        if ($filterData["type"] === "tabs") {
	            $filtersHTML .= "
	            <div class=\"filter-tabs-group-wrapper\">
	                <div class=\"filter-tabs-group\">
	                    <button class=\"filter-tab active\" data-category=\"all\">
	                        <span class=\"tab-text\">{$filterData["title"]}</span>
	                    </button>";

	            $tabs = [];
	            if ($key === "statuses") {
	                $tabs = \Models\OrderStatuses::getList(0, 0);
	            }

	            foreach ($tabs as $tab) {
	                $filtersHTML .= "<button class=\"filter-tab\" data-category=\"{$tab["id"]}\">
	                    <span class=\"tab-text\">{$tab["name"]}</span>
	                </button>";
	            }

	            $filtersHTML .= "</div></div>";
	        }

	        // --- SELECT ---
	        elseif ($filterData["type"] === "select") {
	            $filtersHTML .= "<select id=\"{$key}\" class=\"dropdown-filter\">
	                <option value=\"all\">" . \System\Lang::getText('all') . "</option>";

	            $options = [];
	            $escapeOptions = isset($filterData["custom_data"]) && $key !== "select-status";
	            if ($escapeOptions) $options = (array)$filterData["custom_data"];
	            elseif ($key === "select-warehouse") $options = \Models\Warehouses::getList();
	            elseif ($key === "select-manager") $options = \Models\TeamUsers::getList();
	            elseif ($key === "select-category") $options = \Models\Categories::getCategoriesWithProducts();
	            elseif ($key === "select-service") $options = \Models\Services::getList();
	            elseif ($key === "select-pay_method" || $key === "select-pay_method_postpay") $options = \Models\PaymentMethods::getList();
	            elseif ($key === "select-status") $options = $filterData["custom_data"];
	            elseif ($key === "statuses") $options = \Models\OrderStatuses::getList(0, 0);

	            foreach ($options as $opt) {
	                $selected = isset($filterData["value"]) && $opt["id"] == $filterData["value"] ? "selected" : "";
	                if ($escapeOptions) {
	                    $opt = ['id' => htmlspecialchars((string)$opt["id"], ENT_QUOTES, 'UTF-8', false), 'name' => htmlspecialchars((string)$opt["name"], ENT_QUOTES, 'UTF-8', false)];
	                }
	                $filtersHTML .= "<option {$selected} value=\"{$opt["id"]}\">{$opt["name"]}</option>";
	            }

	            $filtersHTML .= "</select>";
	        }

	        // --- CHECKBOX ---
	        elseif ($filterData["type"] === "checkbox") {
	            $checked = isset($filterData["checked"]) && !empty($filterData["checked"]) ? "checked" : "";
	            $filtersHTML .= "<input id=\"{$key}\" type=\"checkbox\" class=\"checkbox\" {$checked}>";
	        }

	        // --- DATE INPUT ---
	        elseif ($filterData["type"] === "input-date") {
	            $filtersHTML .= "<input id=\"{$key}\" type=\"date\" class=\"date-input\">";
	        }


	        // Закрываем общий контейнер
	        $filtersHTML .= "</div>";
	    }
	    if ($activeGroup !== null) $filtersHTML .= '</div>';

	    return $filtersHTML;
	}


	public static function getFiltersFromRequest(array $customFilters = [])
	{
		if (empty($customFilters)) {
			if (isset($_POST['filters']) && !empty($_POST['filters'])) {

				// Check if $_POST['filters'] is a string
				if (is_string($_POST['filters'])) {

					$_POST['filters'] = str_replace('?', '&', $_POST['filters']);
					parse_str($_POST['filters'], $filters);

					if (isset($filters['f'])) {
						$filters = array_merge($filters, (array)$filters['f']);
					}
				} else {
					// Handle the case where filters is not a string
					$filters = [];
					error_log('Expected filters to be a string, but received: ' . gettype($_POST['filters']));
				}
			} else {
				$filters = [];
			}
		} else {
			$filters = $customFilters;
		}

		if (!isset($filters['f'])) {
			$filters['f'] = [];
		}
		$filters = (array) $filters;


		unset($tmp_filters);


		return $filters;
	}
	
	
	
	
	
	//===========================================
	public function getPaginationAccordingToAssociatedClass(array $filters = [])
	{
		return [];
		
		
		if (!empty(static::MODEL_CLASS)) {
			$className = static::MODEL_CLASS;
		}
		else {
			$className = '\\Models\\' . self::shortClassName(); //modelClassName
		}


		$pagination_post = self::paginationInfoPOST();

		$pagination = \Helpers\Processing\Data::getPagination(
			$pagination_post['on_page'],
			$className::getNumRecords($filters),
			$pagination_post['page']
		);

		return $pagination;
	}
	
	public function paginationInfoGET()
	{
		$page = 1;
		$on_page = (int) ($this->getTableSettings()['filters']['on_page'] ?? 20);

		if (isset($_GET['cur_page']) && !empty($_GET['cur_page'])) {
			$tmp = (int) $_GET['cur_page'];
			if ($tmp > 0) {
				$page = $tmp;
			}
			unset($tmp);
		}
		if (isset($_GET['onpage']) && !empty($_GET['onpage']) && (int) $_GET['onpage'] != $on_page) {
			$tmp = (int) $_GET['onpage'];
			if ($tmp > 0) {
				$on_page = $tmp;
			}
			unset($tmp);
		}

		return ['page' => $page, 'on_page' => $on_page];
	}
	public function paginationInfoPOST()
	{
		$page = 1;
		$on_page = (int) ($this->getTableSettings()['filters']['on_page'] ?? 20);

		if (isset($_POST['page']) && !empty($_POST['page'])) {
			$tmp = (int) $_POST['page'];
			if ($tmp > 0) {
				$page = $tmp;
			}
			unset($tmp);
		}

		if (isset($_POST['on_page']) && !empty($_POST['on_page']) && (int)$_POST['on_page'] != $on_page) {
			$tmp = (int) $_POST['on_page'];
			if ($tmp > 0) {
				$on_page = $tmp;
			}
			unset($tmp);
		}
		return ['page' => $page, 'on_page' => $on_page];
	}
	
	private function getTableSettings(): array {
		return [];
	}
	
	
	
	
	//===========================================
	public function getListAccordingToAssociatedClass(array $pagination, array $filters)
	{
		return [];
		
		
		if (!empty(static::MODEL_CLASS)) {
			$className = static::MODEL_CLASS;
		} else {
			$className = '\\Models\\' . self::shortClassName(); //modelClassName
		}

		$pagination_post = self::paginationInfoPOST();

		$list = $className::getList($pagination['db']['start'], $pagination_post['on_page'], $filters);


		return $list;
	}



	
	
	
	//===========================================
	public static function setSymbolCheckIcon($item, array $check_array = [])
	{
		foreach ($check_array as $check) {
			$item[$check] = (isset($item[$check]) && $item[$check] == 1 ? '✓' : '');
		}

		return $item;
	}

	public static function setFormatedDate($item, array $date_array = [])
	{
		foreach ($date_array as $date) {
			if (isset($item[$date]) && $item[$date]) {
				$item[$date] = \Helpers\Processing\Dates::formatDateFromDb($item[$date]);
			}
		}

		return $item;
	}

	public static function setDashForEmptyValues($item)
	{
		if (isset($item['updt_1c'])) {
			unset($item['updt_1c']);
		}

		foreach ($item as $k => $v) {
			if (!trim('' . $v) || $v == '0000-00-00 00:00:00') {
				$item[$k] = '-';
			}
		}

		return $item;
	}

	public static function getLinkForOpenDetail($item, $keyForText = 'id')
	{
		$id = $item['id'];
		if (!isset($item['popup'])) {
			$item['popup'] = '';
		}

		if (!empty($id)) {
			$link = '<a class="' . (isset($item['type_popup']) && $item['type_popup'] == 'small' ? 'open_detail_button_small' : 'open_detail_button') . '" data-popup="' . $item['popup'] . '" data-id="' . $id . '" data-url="/ajax/' . static::$tableSettingsKey . '/" href="/' . static::$tableSettingsKey . '/' . $id . '/">' . $item[$keyForText] . '</a>';
		} else {
			$link = '-';
		}

		return $link;
	}

	/**
	 * Добавляет элемент после заданного ключа
	 *
	 * @param array 	&$table_head 	массив для вставки
	 * @param string 	$key 			ключ, после которого нужно вставить элемент
	 * @param string 	$newKey 		ключ нового элемента
	 * @param array 	$newValue 		значение нового элемента
	 *
	 * @return void
	 */
	public static function addItemAfterKey(array &$table_head, string $key, string $newKey, array $newValue): void
	{
		if (isset($table_head[$key])) {
			$keys   = (array)array_keys($table_head);
			$values = (array)array_values($table_head);

			$position = array_search($key, $keys, true);

			if ($position !== false) {
				array_splice($keys,   $position + 1, 0, $newKey);
				array_splice($values, $position + 1, 0, [$newValue]);
			}

			$table_head = array_combine($keys, $values);
		} else {
			$table_head[$newKey] = $newValue;
		}
	}
	
	
	public static function custom_escape_string($string) {
	    // Замена специальных символов
	    $escaped = str_replace(
	        ["\\", "\0", "\n", "\r", "'", "\"", "\x1a"], // Символы для экранирования
	        ["\\\\", "\\0", "\\n", "\\r", "\\'", "\\\"", "\\Z"], // Замены
	        $string
	    );
	    return $escaped;
	}
	
	
	
	// Функция для выделения совпадений
	public static function highlightSearchString(array &$data, string $search, array $keys = []): void
	{
		
		if (empty($search)) {
			return;
		}
		
		// Экранируем поисковый запрос для регулярного выражения
		$escaped_search = preg_quote($search, '/');
		
		// Обходим все текстовые элементы массива
		foreach ($data as $key => &$value) {
			
			if (!is_string($value)) {
				continue;
			}
			
			// Заменяем совпадения на выделенные
			if ( empty($keys) || in_array($key, $keys) ) {
				$value = preg_replace('/(' . $escaped_search . ')/iu', '<mark>$1</mark>', $value);
			}
			
		}
		
	}

}
