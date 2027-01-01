<?php

namespace Controllers\RootAdminBlock;

use System\Core;

class Translations extends \Controllers\_Base_
{
	public static $tableSettingsKey = 'translations';

	protected const MODEL_CLASS = \Models\RootAdminBlock\Translations::class;
	protected const PAGE_ID = 'translations-page';

	protected const COLUMNS = [
		'id'       => 'id',
		'key'      => 'key',
		'value_ru' => 'RU',
		'value_uk' => 'UA',
		'value_en' => 'EN',
		'actions'  => 'actions',
	];


    public function __construct()
    {
        if ( empty(\System\Auth::$auth_user["isRootAdmin"]) ) {
            \System\Response::accessDenied();
        }

        \System\Template::$createBtn = true;
    }


	public function ajax()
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


		//-----------------------
		self::ajaxActionsCommon();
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