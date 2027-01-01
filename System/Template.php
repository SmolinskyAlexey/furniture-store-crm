<?php


namespace System;


// headerLinkArr    -   TODO ???


/**

 * Базовый класс для работы с шаблоном

 *

 * @package System

 */

class Template

{

	/**

	* @var array Список css файлов

	*/

	private static $css_files = [];


	/**

	* @var string Сгенерированный html код основного блока страницы (часть которая будет помещена в body)

	*/

	public $content = '';


	/**

	* @var array Список meta элементов

	*/

	private static $meta_titles = [];


	/**

	* @var array Список атрибутов link в head

	*/

	private static $head_links = [];


	/**

	* @var string Название страницы которое будет выведено в теге title

	*/

	public static $page_title = 'CRM Мебельный салон';

	/** @var string html левее кнопки «Создать» в верхней панели (статус смены на главной) */
	public static $topActions = '';

	public static $createBtn = false; // есть кнопка добавить или нет

	public static $filters = array();


	/**

	* Добавление css файла в список для вывода

	*

	* @param string $filepath Путь к файлу, может быть в формате URI или от корня сайта

	*/

	public static function addCssFile(string $filepath)

	{

		if (!in_array($filepath, self::$css_files)) {

			self::$css_files[] = $filepath;

		}

	}


	/**

	* Добавление meta элемента

	*

	* @param string $name

	* @param string $content

	*/

	public static function addMetaTitle(string $name, string $content = '')

	{

		if (!isset(self::$meta_titles[$name])) {

			self::$meta_titles[$name] = $content;

		}

	}


	/**

	* Проверка наличия файла шаблона

	*

	* @param string $filename Название файла с расширением файла

	*

	* @return bool

	*/

	public function templateFileExists(string $filename)

	{

		$path = '';


		if (file_exists(PATH .'/Tpl/'. $filename)) {

			$path = PATH .'/Tpl/'. $filename;

		}


		return $path;

	}


	/**

	* Генерация основного блока страницы

	*

	* @param string $template_name Название файла шаблона

	* @param array $data Массив данных которые будут использованы при генерации html

	*

	* @return string Готовый html код основного блока

	*/

	public function loadTemplate(string $template_name, array $data = [])

	{

		if (1 !== preg_match("/\.[a-z]{3,5}$/iu", $template_name)) {

			$template_name .= '.php';

		}


		$template_path = $this->templateFileExists($template_name);


		if ( !empty($template_path) ) {


			ob_start();


			require_once $template_path;


			$content = ob_get_contents();

			ob_end_clean();


			$this->content = $content;


			return $this->content;


		}

		exit("Не удалось загрузить шаблон $template_name");


	}


	/**

	* Получение и генерация части шаблона (для ajax)

	*

	* @param string $template_name Название файла шаблона

	* @param array $data Массив данных которые будут использованы при генерации html

	*

	* @return string Готовый html код

	*/

	public function loadTemplatePart(string $template_name, array $data = []) {

		if (1 !== preg_match("/\.[a-z]{3,5}$/iu", $template_name)) {

			$template_name .= '.php';

		}


		$template_path = $this->templateFileExists($template_name);

		if ( !empty($template_path) ) {


			ob_start();


			require_once $template_path;


			$content = ob_get_contents();

			ob_end_clean();


			return trim($content);


		}

		exit("Не удалось загрузить часть шаблона $template_name");


	}


	#===============================================================================

	# CSS & JS

	#===============================================================================
	public function generateBundleFile($ext, $_files, $minified_name = 'all') {
        return AssetBundle::generate(PATH, $ext, $_files, $minified_name);
    }


	/**

	* Генерация и вывод html кода страницы

	*

	* @param string $custom_head_html Кастомные html теги, которые будут выведены в head

	*/

	public function showHtml(string $custom_head_html = '') {


		self::addMetaTitle('viewport', 'width=device-width, initial-scale=1');


		//---------------------------------------------------------------------------------------------------

		self::addMetaTitle('theme-color', '#fff');

		self::addMetaTitle('msapplication-navbutton-color', '#fff');

		self::addMetaTitle('apple-mobile-web-app-status-bar-style', '#fff');


		//---------------------------------------------------------------------------------------------------
		self::addHeadLink('https://crm-static.soft-pro.com/img_favicon/apple-touch-icon.png', 			['rel' => 'apple-touch-icon']);
		self::addHeadLink('https://crm-static.soft-pro.com/img_favicon/apple-touch-icon-72x72.png', 	['rel' => 'apple-touch-icon', 'sizes' => '72x72']);
		self::addHeadLink('https://crm-static.soft-pro.com/img_favicon/apple-touch-icon-114x114.png', 	['rel' => 'apple-touch-icon', 'sizes' => '114x114']);


		self::addCssFile('https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css', 	['rel' => 'stylesheet']);


		//======================================================================
		$html = '<!DOCTYPE html><html lang="ru">

			<head>

				<meta charset="utf-8" />

				<title>'.  \System\Lang::getText(self::$page_title) .' | CRM Мебельный салон - Рабочее место продавца </title>

			';


		forEach (self::$meta_titles as $name => $content) {

			$html .= '<meta name="'. $name .'" content="'. $content .'" />';

		}

		$html .= $custom_head_html;


		if (!empty(self::$head_links)) {

			forEach (self::$head_links as $head_link) {

				$curr_link = '<link';

				forEach ($head_link as $key => $value) {

					$curr_link .= " $key=\"$value\"";

				}

				$curr_link .= ' />';

				$html .= $curr_link;

			}

		}


		//-------------------------------------------------------
		$tmp = self::generateBundleFile('css', [ 
			'/assets/css/style.css',
            '/assets/css/layout.css',
            '/assets/css/tables-forms.css',
            '/assets/css/modals.css',
            '/assets/css/order-wizard.css',
            '/assets/css/notifications-login-responsive.css',
            '/assets/css/catalog.css',
            '/assets/css/reports.css',
            '/assets/css/modal-fields-responsive.css',
            '/assets/css/cards.css',
            '/assets/css/search.css',
            '/assets/css/autocomplete.css',
            '/assets/css/theme.css',
		], 'libs');

		$html .= '<link rel="stylesheet" href="'. $tmp .'" />';


		$headerLinkArr = [
			//'<https://fonts.gstatic.com/>; rel=dns-prefetch',
			'<'.$tmp.'>; rel=preload; as=style'
		];


		//-------------------------------------------------------


		//-------------------------------------------------------
		forEach (self::$css_files as $link) {
			$html .= '<link rel="stylesheet" href="'. $link .'" />';
		}


		//-------------------------------------------------------


		//=======================
		$html .= '
			</head>
		';


		//======================================================================
		$html .= '
			<body 
			 class="bg-light request_entity-'. \System\Router::$request_entity .'" 
			 data-clarity-unmask="true"
			>
		';


		//-------------------------------------------------------
		if ( !\System\Auth::isAuthUser() ) {
			
			$html .= '
				<div class="main-content">
				'. $this->content .'
				</div>
			';
			
		}
		else {

			$html .= '

		
			<!-- Боковое меню -->
			'. $this->getMenu() .'


			<!-- Основной контент -->
			<div class="main-content">
			
				<!-- Верхняя панель -->
				'. $this->getHeader() .'


				<!-- Контентная область -->
				<div class="content-area" id="contentArea">
					'. $this->content .'
				</div>

			</div>


			<div id="modalContainer" class="modal-overlay"></div>
			
			<!-- Модальное окно выбора товара в заказе --> 
			'.$this->getChooseProductInOrder().'
			
';
            

		}


		//-------------------------------------------------------

		$tmp = self::generateBundleFile('js', [
            '/assets/js/features/login.js',
			'/assets/js/core/Frontend.js',
            '/assets/js/core/Api.js',
            '/assets/js/core/ListPage.js',
            '/assets/js/ui/format.js',
            '/assets/js/OrdersWizard.js',
            '/assets/js/OrdersTemplates.js',
			
            '/assets/js/CatalogWizard.js',
            '/assets/js/CatalogTemplates.js',
			
            '/assets/js/ShiftsWizard.js',
            '/assets/js/ShiftsTemplates.js',
			
            '/assets/js/RefundsWizard.js',
            '/assets/js/RefundsTemplates.js',
			
            '/assets/js/ClientsWizard.js',
            '/assets/js/ClientsTemplates.js',
			
            '/assets/js/SupplierRequestsWizard.js',
            '/assets/js/SupplierRequestsTemplates.js',

            '/assets/js/StockTransfersWizard.js',
            '/assets/js/StockTransfersTemplates.js',
			
            '/assets/js/WriteOffsWizard.js',
            '/assets/js/WriteOffsTemplates.js',
			
            '/assets/js/OverheadExpensesWizard.js',
            '/assets/js/OverheadExpensesTemplates.js',
			
			'/assets/js/CategoriesWizard.js',
			'/assets/js/CategoriesTemplates.js',
			
			'/assets/js/ServicesWizard.js',
			'/assets/js/ServicesTemplates.js',
			
			'/assets/js/ClientSourcesWizard.js',
			'/assets/js/ClientSourcesTemplates.js',
			
			'/assets/js/UsersLoginLogWizard.js',
			'/assets/js/UsersLoginLogTemplates.js',
			
			'/assets/js/DirectoryWizard.js',
			
			'/assets/js/ContractorsWizard.js',
			'/assets/js/ContractorsTemplates.js',

			'/assets/js/ReportsWizard.js',
			'/assets/js/ReportsTemplates.js',
            
			'/assets/js/script.js',
            '/assets/js/features/shifts.js',
            '/assets/js/features/filters.js',
            '/assets/js/features/cash.js',
            '/assets/js/features/documents.js',
            '/assets/js/features/modals.js',
            '/assets/js/features/products.js',
            '/assets/js/features/persistence.js',
            '/assets/js/features/shift-orders.js',
            '/assets/js/ui/notifications.js',
            '/assets/js/ui/autocomplete.js',

		], 'libs');
		
		$html .= '<script src="'. $tmp .'"></script>';
		
		$headerLinkArr[] = '<'.$tmp.'>; rel=preload; as=script';


		//-------------------------------------------------------
		$tmp = self::generateBundleFile('js', ['/assets/js/langs/'. Lang::getCurrentLang() .'.js'], 'langs');
		$html .= '<script src="'. $tmp .'"></script>';
		$headerLinkArr[] = '<'.$tmp.'>; rel=preload; as=script';


		//-------------------------------------------------------


		//-------------------------------------------------------
		$html .= '</body>';
		$html .= '</html>';
		//======================================================================


		//======================================================================
		Response::echoGzEncodeIfNeeded($html);
		
		Core::exit();

	}


	/**

	* Получение html кода хедера

	*

	* @param string $header_file Файл в котором находится код хедера

	*

	* @return string HTML код

	*/

	public function getHeader() {
		
		
		if ( empty(\System\Router::$current_controller_obj) ) {
			return '';
		}
		
		if ( !\System\Auth::isAuthUser() ) {
			return '';
		}

		$k_filters = array_keys(self::$filters);
		$k_not_search = $k_filters;
		$keyArray = array_search('search', $k_not_search);
		if($keyArray !== false){
			unset( $k_not_search[$keyArray] );
		}
		return '
			
			<div class="top-bar">
				<div>
	                <h1 class="page-title" id="pageTitle">'. \System\Lang::getText(\System\Template::$page_title) .'</h1>

	                <div class="search-filter-group">
	                    '.(in_array("search", $k_filters) ? '
	                    <div class="search-wrapper search-bar">
	                        <input type="text" placeholder="'.(\System\Lang::getText("search")).'..." class="search-input-with-clear search-input">
	                        <button class="clear-btn" type="button">
			                    <svg width="20" height="20" viewBox="0 0 20 20" fill="currentColor">
			                        <path d="M15 5L5 15M5 5l10 10" stroke="currentColor" stroke-width="2" stroke-linecap="round"></path>
			                    </svg>
			                </button>
	                        <button class="search-btn" type="submit">🔍</button>
	                    </div>' : '').(!empty($k_not_search) ? '
	                    <button class="filter-btn" onclick="showFiltersModal()">
	                        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
	                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/>
	                        </svg>
	                        '.(\System\Lang::getText("filters")).'
	                    </button>' : '').'
	                </div>
	                
	                <div class="top-actions">
	                    '. self::$topActions . self::getCreateButton() .'
	                </div>
                </div>
                '.(!empty($k_not_search) ? '
            	<div class="active-filters filters-row"><span class="active-filters-title">'.(\System\Lang::getText("active_filters")).': </span><div class="active-filters-value"></div></div>' : '').'
            </div>

		';

	}


	public function getChooseProductInOrder(): string {
		
		if ( !\System\Auth::isAuthUser() ) {
			return '';
		}
		
		
		return $this->loadTemplatePart('choose_product_in_order', []);
		
	}


	public function getMenu() {
		
		if ( empty(\System\Router::$current_controller_obj) ) {
			return '';
		}
		if ( !\System\Auth::isAuthUser() ) {
			return '';
		}
		
		return $this->loadTemplatePart('sidebar', []);
		
	}


	public function getFiltersModal(string $filters_html): string {
		return $this->loadTemplatePart('filters_modal', ['filters_html' => $filters_html]);
	}

	public function getListsFooter(string $key = ''): string {
		
		if ( !\System\Auth::isAuthUser() ) {
			return '';
		}
		
		return $this->loadTemplatePart('lists_footer', ['key'=>$key]);
		
	}


	public function getCreateButton()

	{
		
		
		if ( !\System\Auth::isAuthUser() ) {
			return '';
		}


		if ( !self::$createBtn ) {
			return '';
		}


		return '

			<button class="btn btn-primary" onclick="window.showUniversalModal(\''.\System\Router::$request_entity.'\',0);">
				<i class="fa-solid fa-plus"></i> '.(([
					'orders' => 'Новый заказ', 'supplier_requests' => 'Новая заявка', 'stock_transfers' => 'Новое перемещение',
					'refunds' => 'Новый возврат', 'write_offs' => 'Новое списание', 'clients' => 'Новый клиент',
					'catalog' => 'Новый товар', 'contractors' => 'Новый контрагент', 'categories' => 'Новая категория',
					'attributes' => 'Новый атрибут',
				])[\System\Router::$request_entity] ?? \System\Lang::getText('create_item')).'
			</button>

		';


	}


	/**

	* Добавление атрибута link в head

	*

	* @param string $link Ссылка на файл

	* @param array $params Дополнительные параметры

	*/

	public static function addHeadLink(string $link, array $params = [])

	{

		$hash = md5($link);

		if (!isset(self::$head_links[$hash])) {

			$params['href'] = $link;

			self::$head_links[$hash] = $params;

		}

	}


}

