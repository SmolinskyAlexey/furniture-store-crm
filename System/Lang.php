<?php

/*

$column_names = \System\Lang::getColumnNames('containers');
$column_names['date_loading']

\System\Lang::getText('info')

'.Lang::getText('pieces_short').'




' . \System\Lang::getText('add_list') . '


<?php echo \System\Lang::getText('for_client'); ?>


strToLower(\System\Lang::getText('other_short'))


*/

namespace System;


/**
 * Класс для мультиязычности
 * @package System
 */
class Lang {

	protected static $curLangTexts  = [];
	
	protected static $allLangs      = ['ru', 'ua', 'en'];
	protected static $defaultLang   = 'ru';
	public static $currentLang      = 'en';
	
	public static $allLangsTexts = [];
	public static $lastModificationTime = 0;
	
	
	public static function init()
	{

		$uLang = \System\Auth::$auth_user["settings_lang"] ?? 'ru';
		self::$currentLang = strToLower($uLang);
		if (empty(self::$currentLang) or !in_Array(self::$currentLang, self::$allLangs)) {
			self::$currentLang = self::$defaultLang;
		}



		// метод уже вызывался
		#-------------------------------------------
		if ( empty(self::$curLangTexts) ) {


			// пробуем с кеша брать
			#-------------------------------------------
			self::$curLangTexts  = [];
			self::$allLangsTexts = [];
			self::$lastModificationTime = 0;


			if ( empty(self::$curLangTexts) ) {

				$path = PATH .'/langs/'. self::$currentLang .'.php';


				if (file_exists($path)) {
					
					#--------------------------------
					$lang_texts = [];
					
					require $path; // тут  $lang_texts
					
					self::$curLangTexts = $lang_texts;
					


					#--------------------------------
					self::$allLangsTexts = [];

					foreach (self::$allLangs as $l) {
						require PATH .'/langs/'. $l .'.php';
						self::$allLangsTexts[$l] = $lang_texts;
					}

					


					#--------------------------------
					self::$lastModificationTime = max(self::$lastModificationTime, filemtime($path));
					
					
					
					#--------------------------------
					unset($l);
					unset($lang_texts);
				}

				unset($path);
			}
			
		}



		
		
	}


	public static function getCurrentLang()
	{
		return self::$currentLang;
	}



	
	public static function getText(string $key)
	{
		
		$key = strToLower($key);
		
		if (isset(self::$curLangTexts[$key]) && !empty(self::$curLangTexts[$key])) {
			return self::$curLangTexts[$key];
		}
		else {
			
			self::insertEmptyTranslationToDB($key);
			
			return '**' . $key . '**';
			
		}
	}



	
	
	public static function insertEmptyTranslationToDB(string $key) {
		
		
		return;
		
		
		
		
		if ( !empty( \Models\RootAdminBlock\Translations::getItemId(['key'=>$key]) ) ) {
			return;
		}
		
		try {
			\Models\RootAdminBlock\Translations::insert( ['key'=>$key,'value_ru'=>'','value_uk'=>'','value_en'=>''] );
		}
		catch(Exception $e) {} 
		
		
		\Controllers\RootAdminBlock\Translations::file_put_contents22();
		
	}

	
	
	
	
	
	
	
	
	
	
	
	
	
	
	
	
	
	
	
	
}