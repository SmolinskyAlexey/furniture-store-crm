<?php

namespace Controllers;

class _Base_ {
	
	public static $tableSettingsKey = '';

	protected const PAGE_ID     = 'defaultPage';
	protected const TABLE_CLASS = 'default-table';
	/** Колонки списка: ключ строки => ключ подписи в langs */
	protected const COLUMNS     = [];
	/** Поля строки, которые не отдаём в браузер */
	protected const HIDDEN_KEYS = [];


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
			
			\System\Response::okJSON([
				'list'      => array_map([static::class, 'listRow'], (array)static::MODEL_CLASS::getList($offset, $limit, $_POST)),
				'total_num' => static::MODEL_CLASS::getNumRecords($_POST),
			]);
			
		}
		
		if ($_POST['action'] == 'get') {// ответ в json
			$id = (int)($_POST['id'] ?? 0);
            if ($id) {
				$data = static::cardData($id);
				\System\Response::okJSON(['data' => (object)array_diff_key($data, array_flip(static::HIDDEN_KEYS))]);
			}
			\System\Response::showJSONError(\System\Lang::getText('error_parametrs'));
		}


		//-------------------------------------------------
		if ($_POST['action'] == 'load_card') {
	        
			if ( !isset($_POST['id']) ) {
				\System\Core::exit(\System\Lang::getText('error_parametrs'));
	        }
			
			
			$id   = (int) $_POST['id'];
			$data = static::cardData($id);
			
			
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
	/** Шапка списка из COLUMNS */
	public static function getTableHead(): array
	{
		return array_map(fn($name) => ['name' => $name], static::COLUMNS);
	}


	//===========================================
	/** Данные шаблона _default_: шапка и фильтры; строки подгружает CRMListPage через get_list */
	public function getDataForTemplate_List(): array
	{
		return [
			'page-id'      => static::PAGE_ID,
			'table-id'     => static::TABLE_CLASS,
			'table_head'   => static::getTableHead(),
			'filters_html' => static::getFilters(),
			'tbody_html'   => '',
		];
	}

	public function list(): void
	{
		\System\Core::$template_obj->loadTemplate('_default_', $this->getDataForTemplate_List());
		\System\Core::$template_obj->showHtml();
	}

	/** Данные карточки записи (действия get и load_card) */
	protected static function cardData(int $id): array
	{
		return (array)static::MODEL_CLASS::getFullInfo($id);
	}

	/** Строка списка для браузера: даты в обычном виде, остальное добавляет контроллер раздела */
	public static function listRow(array $row): array
	{
		$row = array_diff_key($row, array_flip(static::HIDDEN_KEYS));
		foreach (['created_at', 'updated_at', 'closed_at', 'last_order'] as $key) {
			if (!empty($row[$key])) {
				$row[$key] = date('d.m.Y H:i', strtotime($row[$key]));
			}
		}
		return $row;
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


	//===========================================


}
