<?php

namespace Controllers\RootAdminBlock;

use System\Core;

class Translations extends \Controllers\_Base_
{
	public static $tableSettingsKey = 'translations';
	public static $current_object   = 'translation';

	protected const MODEL_CLASS = \Models\RootAdminBlock\Translations::class;

	
	
	
    public function __construct()
    {
        if ( empty(\System\Auth::$auth_user["isRootAdmin"]) ) {
            \System\Response::accessDenied();
        }

        \System\Template::$createBtn = true;
    }
	
	
	


	public function list()
	{
		
		$data = self::getDataForTemplate_List();
		$data['is_big_popup'] = true;
		$data['tableSettingsKey'] = 'translations';
		
		$DataList = self::MODEL_CLASS::getList(0,0);
		foreach ($DataList as $key => $dataforHTML) {
			
			$data["tbody_html"].='<tr>';
			
			foreach ($data["table_head"] as $col_name => $head_data):
				if($col_name != 'actions'):
					$colName = $col_name;
					$colData = $dataforHTML[$colName];
					
					$data["tbody_html"].="<td>{$colData}</td>";
				endif;
			endforeach;
			
			$data["tbody_html"].='
			<td class="actions-cell">
                <div class="actions-wrapper">
					<button class="btn btn-icon btn-secondary" onclick="window.showUniversalModal(\''.self::$tableSettingsKey.'\','.$dataforHTML["id"].')" title="Редактировать">✏️</button> 
                </div>
            </td>';
            $data["tbody_html"].='</tr>';
		}
		
		
		
		
		Core::$template_obj->loadTemplate('_default_', $data);
		Core::$template_obj->showHtml();
		
		
		
		
	}


	public function ajaxActions()
	{
		if (!isset($_POST['action'])) {
			Core::exit('error _POST action');
		}


		if ($_POST['action'] == 'add') {

			if (!isset($_POST['key']) || empty($_POST['key'])) {
				Core::exit('error key');
			}

			$_POST['key'] = trim($_POST['key']);

			$check = self::MODEL_CLASS::getFullInfoCustom(['key' => $_POST['key']]);
			if (!empty($check)) {
				Core::exit('error insert');
			}

			foreach (['value_ru', 'value_uk', 'value_en'] as $key) {
				if (!isset($_POST[$key]) || empty($_POST[$key])) {
					$_POST[$key] = '????';
				}
			}

			$resp = self::insertOrUpdate($_POST);
			if ($resp == 'empty') {
				\System\Response::okJSON(['status' => 'empty']);
			}
			else if (is_numeric($resp)) {
				
				self::file_put_contents22();
				
				\System\Response::okJSON(['id' => $resp]);
				
			}
			
			\System\Response::showJSONError('error');
			

		}
		else if ($_POST['action'] == 'edit') {

			$id = (int)$_POST['item_id'];
			if ($id > 0) {

				$check = self::MODEL_CLASS::getFullInfo($id);
				if (empty($check)) {
					\System\Core::exit('error');
				}
				
				$resp = self::insertOrUpdate($_POST);
				if ($resp == 'empty') {
					\System\Response::okJSON(['status' => 'empty']);
				}
				
				self::file_put_contents22();
				
				\System\Response::okJSON();
				
			}
		}

		else if ($_POST['action'] == 'list') {
			
            $offset = (isset($_POST['offset']) ? $_POST['offset'] : 0);
			$limit  = (isset($_POST['limit'])  ? $_POST['limit']  : 5);
			$resp   = self::MODEL_CLASS::getList($offset, $limit, $_POST);
            
			
			$list = array();
            foreach ($resp as $key => $value) {
				
				foreach ($value as $colName => $colData) {
					$list[$key][$colName] = $colData;
				}
				
            }
			
			
            \System\Response::okJSON([
                'list'      => $list,
                'total_num' => self::MODEL_CLASS::getNumRecords($_POST),
            ]);
			
		}
		else if ($_POST['action'] == 'detail') {
			if (isset($_POST['item']) && !empty($_POST['item'])) {
				$id = (int) $_POST['item'];
				if ($id > 0) {
					$item = self::MODEL_CLASS::getFullInfo($id);
					if (!empty($item)) {
						$item['is_new'] = false;
						$item['can_edit'] = true;

						echo Core::$template_obj->loadTemplatePart('admin_block/translations', $item);
						Core::exit();
					}
				}
			}
		}
		else if ($_POST['action'] == 'create_form') {
			echo Core::$template_obj->loadTemplatePart('admin_block/translations', ['is_new' => true, 'can_edit' => true]);
			Core::exit();
		}



		//-----------------------
		self::ajaxActionsCommon();
	}



	public static function getTableHead($only_values = false, $show_all = false, $filters = [])
	{

		$table_head = [];

		$table_head['id'] = array(
			'name'  => 'id',
			'width' => 60,
			'disable_filter' => true,
			'disable_filter_menu' => true
		);
		$table_head['key'] = array(
			'name'  => 'key',
			'width' => 200,
		);

		$table_head['value_ru'] = array(
			'name'  => 'RU',
			'width' => 250,
		);
		$table_head['value_uk'] = array(
			'name'  => 'UA',
			'width' => 250,
		);
		$table_head['value_en'] = array(
			'name'  => 'EN',
			'width' => 250,
		);
		$table_head['actions'] = array(
			'name' => 'actions',
			'column_td' => 'actions',
			
		);

		return self::getTableHeadHtml($table_head, $only_values, $show_all);
	}

	public static function getFilters()
	{

		#============================================
		$active_filters = self::getFiltersFromRequest();
		$active_filters['f'] = self::fast_filters($active_filters['f']);


		$filters_array = [];

		#============================================
		# fast_filters
		#============================================
		$fast_filters = array();

		foreach ($filters_array as $f) {

			if (isset($f['fast_filter']) && $f['fast_filter']) {

				$fast_filters[] = array(
					'target' 	=> $f['filter_name'],
					'name' 		=> (isset($f['title']) ? $f['title'] : ''),
					'class'     => (isset($f['class']) ? $f['class'] : '')
				);
			}
		}

		echo \Helpers\Html\Tables::getFiltersBlock($filters_array, $active_filters);
		return;

	}

	public function getFastFiltersCount()
	{
		$result = array();
		echo json_encode($result);
		return;
	}

	public static function fast_filters($active_filters)
	{
		return $active_filters;
	}

	public static function insertOrUpdate($data, $info = array())
	{
		$res = '';
		$new_data = [];
		$is_new = !isset($data['item_id']) || empty($data['item_id']);
		$db_cols = self::MODEL_CLASS::getCurrentColumnsNames();

		foreach ($_POST as $key => $value) {
			if (in_array($key, $db_cols) && $key != 'item_id') {
				$new_data[$key] = \Helpers\Processing\StringData::safeString($value);
			}
		}
		
		if (empty($new_data)) {
			$res = 'empty';
		}
		else {
			
			if ( !empty($new_data['key']) ) {
				$new_data['key'] = str_replace(" ", "_",  strToLower($new_data['key']));
			}
			
			$res = $is_new ? self::MODEL_CLASS::insert($new_data) : self::MODEL_CLASS::update($data['item_id'], $new_data);
		}
		
		return $res;
	}



	
	
	public static function file_put_contents22(): void
	{
		
		//==================================================================
		if (!is_dir(PATH .'/tmp_files/')) {
			mkDir(PATH .'/tmp_files/');
		}
		if (!is_dir(PATH .'/tmp_files/langs/')) {
			mkDir(PATH .'/tmp_files/langs/');
		}
		
		$lang_dir = PATH .'/langs/';
		if (!is_dir($lang_dir)) {
			mkDir($lang_dir);
		}
		
		$lang_dir_js = PATH .'/assets/js/langs/';
		if (!is_dir($lang_dir_js)) {
			mkDir($lang_dir_js);
		}
		
		



		//==================================================================
		$allData = array(
			'ru' => array(),
			'ua' => array(),
			'en' => array()
		);

		$allTrArr = self::MODEL_CLASS::getList(0, 100000000000, []);

		foreach ($allTrArr as $item) {
			$allData['ru'][$item['key']] = $item['value_ru'];
			$allData['ua'][$item['key']] = $item['value_uk'];
			$allData['en'][$item['key']] = $item['value_en'];
		}
		

		//==================================================================
		foreach ($allData as $k => $lang_texts) {
				
			//--------------------------------------------------------------
			// generate-1
			//--------------------------------------------------------------
			$php_code = '<?php '. PHP_EOL .'  
				$lang_texts = array_merge($lang_texts, '. var_export($lang_texts, true) .'); 
			';


			// save-1
			$tmpPath = PATH .'/tmp_files/langs/tmp.php';
			
			if (!file_put_contents($tmpPath, $php_code)) {
				\System\Response::showJSONError('file_put_contents! php_code');
				echo json_encode(['error' => 'error ftp_put ByTechname ']);
				exit;
			}
			reName($tmpPath,  $lang_dir . $k .'.php');
			unset($php_code);
			
			


			//--------------------------------------------------------------
			// generate-2
			//--------------------------------------------------------------
			$jsTextByTechname = '';

			foreach ($lang_texts as $langKey => $langValue) {
				$jsTextByTechname .= '' . PHP_EOL . ' LANGS.lang_texts["'. $langKey .'"] = "' . str_replace('"', '\"', $langValue) . '"; ';
			}



			// save-2
			$tmpPathJS = PATH .'/tmp_files/langs/tmp.js';

			if (!file_put_contents($tmpPathJS, ''.$jsTextByTechname)) {
				\System\Response::showJSONError('file_put_contents! js');
				echo json_encode(['error' => 'error ftp_put by_tech_name js ' . $ftp_file]);
				exit;
			}
			reName($tmpPathJS, $lang_dir_js . $k .'.js');
			unset($jsTextByTechname);
			
		}





		//=======================================
		

	}
	
	
	
	
}