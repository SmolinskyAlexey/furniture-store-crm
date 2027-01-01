<?php

namespace System;

/**
 * Класс для обработки текущего URI
 *
 * @package System
 */
class Router
{
	/**
	 * @var string Запрашиваемый URI
	 */
	public static $request_uri = '';

	/**
	 * @var string Запрашиваемая сущность
	 */
	public static $request_entity = '';

	/**
	 * @var array Список правил для роутинга
	 */
	public static $rules = [];

	/**
	 * @var string|null Контроллер который будет использоваться по умолчанию
	 */
	public static $default_controller = null;


    /**
     * @var bool API запрос
     */
    public static $is_api = false;

	/**
	 * @var string|null Контроллер который был определен при анализе URI
	 */
	public static $current_controller = null;
	public static $current_controller_obj = null;

	/**
	 * @var string|null Метод контроллера который будет вызван для обработки запроса
	 */
	public static $current_method = null;


    /* bool Нужна авторизация запроса или нет */
    public static $need_auth = true;
	
	
	/* string Ссылка для кнопки "Создать" */
	public static $create_link = '';



	
	
	public static function getMainRules()
	{
		
		
		$route_rules = [
            '/.well-known/oauth-protected-resource/' => ['controller' => \Controllers\API\OAuth::class, 'method' => 'protectedResourceMetadata', 'need_auth' => false],
            '/.well-known/oauth-authorization-server/' => ['controller' => \Controllers\API\OAuth::class, 'method' => 'authorizationServerMetadata', 'need_auth' => false],
            '/mcp/oauth/authorize/' => ['controller' => \Controllers\API\OAuth::class, 'method' => 'authorize', 'need_auth' => false],
            '/mcp/connections/' => ['controller' => \Controllers\API\OAuth::class, 'method' => 'connections', 'need_auth' => false],

            # Home & test form
            #============================================
            '/' 						=> ['controller' => \Controllers\Index::class, 				'method' => 'showIndexPage', 	'title' => 'home'],
            '/ajax//' 					=> ['controller' => \Controllers\Index::class, 				'method' => 'ajax'], 

            # Auth
            #============================================
			'/login/' 					=> ['controller' => \Controllers\Auth::class, 				'method' => 'loginPage', 	'title' => 'login',   				'need_auth' => false],
			'/logout/' 					=> ['controller' => \Controllers\Auth::class, 				'method' => 'logout'],
			'/ajax/auth/' 				=> ['controller' => \Controllers\Auth::class, 				'method' => 'ajax', 		'need_auth' => false],


			
			
			# Admin -> Orders
			'/orders/' 					=> ['controller' => \Controllers\Orders::class, 			'method' => 'list', 		'title' => 'acrchieve_orders',],
			'/ajax/orders/' 			=> ['controller' => \Controllers\Orders::class, 			'method' => 'ajax'],
            
			# Admin -> Catalog
			'/catalog/' 				=> ['controller' => \Controllers\Catalog::class, 			'method' => 'list', 		'title' => 'vitrina',],
			'/ajax/catalog/' 			=> ['controller' => \Controllers\Catalog::class, 			'method' => 'ajax'],

			# Admin -> Categories
			'/categories/' 				=> ['controller' => \Controllers\Categories::class, 		'method' => 'list', 		'title' => 'categories', 'role' => 'admin'],
			'/ajax/categories/' 		=> ['controller' => \Controllers\Categories::class, 		'method' => 'ajax'],
			
			# Admin -> Shifts
			'/shifts/' 					=> ['controller' => \Controllers\Shifts::class, 			'method' => 'list', 		'title' => 'shifts' ],
			'/ajax/shifts/' 			=> ['controller' => \Controllers\Shifts::class, 			'method' => 'ajax'],

			# AI assistant (MCP connection help, for every signed-in user)
			'/ai-assistant/' 			=> ['controller' => \Controllers\AiAssistant::class, 		'method' => 'page', 		'title' => 'ai_assistant'],
			
			# Admin -> Clients
			'/clients/' 				=> ['controller' => \Controllers\Clients::class, 			'method' => 'list', 		'title' => 'clients',],
			'/ajax/clients/' 			=> ['controller' => \Controllers\Clients::class, 			'method' => 'ajax'],
				
			#Admin -> warehouses
			'/warehouses/'				=> ['controller' => \Controllers\Warehouses::class, 		'method' => 'list', 		'title' => 'warehouses', 'role' => 'root'],
			'/ajax/warehouses/'			=> ['controller' => \Controllers\Warehouses::class, 		'method' => 'ajax', 'write_role' => 'root'],
			
			#Admin -> Refunds
			'/refunds/'					=> ['controller' => \Controllers\Refunds::class, 			'method' => 'list', 		'title' => 'refunds', 'role' => 'admin'],
			'/ajax/refunds/'			=> ['controller' => \Controllers\Refunds::class, 			'method' => 'ajax'],
			
			#Admin -> Users
			'/users/'					=> ['controller' => \Controllers\Users::class, 				'method' => 'list', 		'title' => 'users',],
			'/ajax/users/'				=> ['controller' => \Controllers\Users::class, 				'method' => 'ajax'],
			'/users_login_log/'			=> ['controller' => \Controllers\UsersLoginLog::class, 		'method' => 'list', 		'title' => 'users_login_log', 'role' => 'root'],
			'/ajax/users_login_log/'	=> ['controller' => \Controllers\UsersLoginLog::class, 		'method' => 'ajax', 'role' => 'root'],

			#Admin -> Users
			'/attributes/'				=> ['controller' => \Controllers\Attributes::class, 		'method' => 'list', 		'title' => 'attributes', 'role' => 'admin'],
			'/ajax/attributes/'			=> ['controller' => \Controllers\Attributes::class, 		'method' => 'ajax'],

			#Admin -> Users
			'/reports/'					=> ['controller' => \Controllers\Reports::class, 			'method' => 'list', 		'title' => 'reports', 'role' => 'root'],
			'/ajax/reports/'			=> ['controller' => \Controllers\Reports::class, 			'method' => 'ajax', 'role' => 'root'],

			#Admin -> Users
			'/import/'					=> ['controller' => \Controllers\Import::class, 			'method' => 'list', 		'title' => 'import', 'role' => 'developer'],
			'/ajax/import/'				=> ['controller' => \Controllers\Import::class, 			'method' => 'ajax', 'role' => 'developer'],
			'/export/'					=> ['controller' => \Controllers\Export::class, 			'method' => 'list', 		'title' => 'export', 'role' => 'developer'],
			'/ajax/export/'				=> ['controller' => \Controllers\Export::class, 			'method' => 'ajax', 'role' => 'developer'],

			#Admin -> Contractors
			'/contractors/'				=> ['controller' => \Controllers\Contractors::class, 		'method' => 'list', 		'title' => 'contractors', 'role' => 'admin'],
			'/ajax/contractors/'		=> ['controller' => \Controllers\Contractors::class, 		'method' => 'ajax'],
			
			#Admin -> SupplierRequests
			'/supplier_requests/'		=> ['controller' => \Controllers\SupplierRequests::class, 	'method' => 'list', 		'title' => 'supplier_requests', 'role' => 'admin'],
			'/ajax/supplier_requests/'	=> ['controller' => \Controllers\SupplierRequests::class, 	'method' => 'ajax'],

			#Admin -> TeamUsers
			'/team_users/'				=> ['controller' => \Controllers\TeamUsers::class, 			'method' => 'list', 		'title' => 'team_users', 'role' => 'root'],
			'/ajax/team_users/'			=> ['controller' => \Controllers\TeamUsers::class, 			'method' => 'ajax', 'write_role' => 'root'],
			
			#Admin -> stock_tansfers
			'/stock_transfers/'			=> ['controller' => \Controllers\StockTransfers::class, 	'method' => 'list', 		'title' => 'stock_transfers', 'role' => 'admin'],
			'/ajax/stock_transfers/'	=> ['controller' => \Controllers\StockTransfers::class, 	'method' => 'ajax'],
			
			#Admin -> write_offs
			'/write_offs/'				=> ['controller' => \Controllers\WriteOffs::class, 			'method' => 'list', 		'title' => 'write_offs', 'role' => 'admin'],
			'/ajax/write_offs/'			=> ['controller' => \Controllers\WriteOffs::class, 			'method' => 'ajax'],
			
			#Admin -> Накладные расходы
			'/overhead_expenses/'		=> ['controller' => \Controllers\OverheadExpenses::class, 	'method' => 'list', 		'title' => 'overhead_expenses', ],
			'/ajax/overhead_expenses/'	=> ['controller' => \Controllers\OverheadExpenses::class, 	'method' => 'ajax'],
			
			#Admin -> services
			'/services/'				=> ['controller' => \Controllers\Services::class, 			'method' => 'list', 		'title' => 'services', 'role' => 'root'],
			'/ajax/services/'			=> ['controller' => \Controllers\Services::class, 			'method' => 'ajax', 'write_role' => 'root'],
			'/client_sources/'			=> ['controller' => \Controllers\ClientSources::class, 		'method' => 'list', 		'title' => 'client_sources', 'role' => 'root'],
			'/ajax/client_sources/'		=> ['controller' => \Controllers\ClientSources::class, 		'method' => 'ajax', 'role' => 'root'],
			
			
			
			#============================================
			# RootAdminBlock
			#============================================
			'/translations/{id:([0-9]+)}' 			=> ['controller' => \Controllers\RootAdminBlock\Translations::class, 			'method' => 'list', 		'title' => 'translation', 	'create_btn' => true],
			'/translations/' 						=> ['controller' => \Controllers\RootAdminBlock\Translations::class, 			'method' => 'list', 		'title' => 'translations', 	'create_btn' => true],
			'/ajax/translations/' 					=> ['controller' => \Controllers\RootAdminBlock\Translations::class, 			'method' => 'ajaxActions'],
			'/ajax/translations/filters/' 			=> ['controller' => \Controllers\RootAdminBlock\Translations::class, 			'method' => 'getFilters'],
			
			'/db_changes_log/' 						=> ['controller' => \Controllers\RootAdminBlock\DbChangesLog::class, 			'method' => 'list', 		'title' => 'db_changes_log', 'role' => 'root'],
			
			
            # Admin -> DebugLogViewer
            #============================================
            '/debug-log-viewer/clear/' 	=> ['controller' => \Controllers\DebugLogViewer::class, 	'method' => 'clear', 		'title' => 'DebugLog clear', 'role' => 'developer'],
            '/debug-log-viewer/' 		=> ['controller' => \Controllers\DebugLogViewer::class, 	'method' => 'view', 		'title' => 'Log', 'role' => 'developer'],
			
			
			
			
			
			# TOOLS
            #============================================
			'/tools/skleika-dublei/'				=> ['controller' => \Controllers\Tools::class, 				'method' => 'skleikaDublei', 		'need_auth' => true, 'role' => 'developer'],

			'/tools/cron/'				=> ['controller' => \Controllers\Tools::class, 				'method' => 'cron', 		'need_auth' => false],

			
			
			
            
			
        ];
		
		
		
		
		return $route_rules;
		
	}
	public static function getApiRules() {
		return [
            '/api/oauth/register' => ['controller' => \Controllers\API\OAuth::class, 'method' => 'register', 'need_auth' => false],
            '/api/oauth/token' => ['controller' => \Controllers\API\OAuth::class, 'method' => 'token', 'need_auth' => false],
            '/api/oauth/revoke' => ['controller' => \Controllers\API\OAuth::class, 'method' => 'revoke', 'need_auth' => false],
            '/.well-known/oauth-protected-resource/api/mcp' => ['controller' => \Controllers\API\OAuth::class, 'method' => 'protectedResourceMetadata', 'need_auth' => false],
            '/.well-known/oauth-protected-resource/api/mcp/sse' => ['controller' => \Controllers\API\OAuth::class, 'method' => 'protectedResourceMetadata', 'need_auth' => false],
            '/api/mcp/sse' => ['controller' => \Controllers\API\Mcp::class, 'method' => 'endpoint'],
            '/api/mcp/messages' => ['controller' => \Controllers\API\Mcp::class, 'method' => 'endpoint'],
            '/api/mcp' => ['controller' => \Controllers\API\Mcp::class, 'method' => 'endpoint'],
			'/api/catalog/search/' => ['controller' => \Controllers\API\Catalog::class, 'method' => 'search'],
			'/api/catalog/get/{id:([0-9]+)}' => ['controller' => \Controllers\API\Catalog::class, 'method' => 'get'],
			'/api/catalog/stock-check/' => ['controller' => \Controllers\API\Catalog::class, 'method' => 'stockCheck'],
			'/api/ai-tools/tools/' => ['controller' => \Controllers\API\AiTools::class, 'method' => 'tools'],
			'/api/ai-tools/call/' => ['controller' => \Controllers\API\AiTools::class, 'method' => 'call'],
			'/api/mcp/' => ['controller' => \Controllers\API\Mcp::class, 'method' => 'endpoint'],
			'/api/debug-log/write/' => ['controller' => \Controllers\API\DebugLog::class, 'method' => 'write'],
			'/api/debug-log/read/' => ['controller' => \Controllers\API\DebugLog::class, 'method' => 'read'],
			'/api/debug-log/clear/' => ['controller' => \Controllers\API\DebugLog::class, 'method' => 'clear'],
		];
	}
	
	
	
	
	/**
	 * Обработка текущего URI
	*/
	public static function init()
	{
	    
		
		self::$request_uri = $_SERVER['REQUEST_URI'];
		
		self::checkIsApiURI();
		
		
		if (preg_match_all('@(.+)\?@iu', self::$request_uri, $matches) > 0) {
            self::$request_uri = $matches[1][0];
            unSet($matches);
        }
		
		
		
		if (
			!self::$is_api && 
			(1 !== preg_match("@\/$@", self::$request_uri)) && 
			!preg_match("/\.(webmanifest|json)(\?.*)?$/i", self::$request_uri)
		) {
			self::$request_uri = self::$request_uri.'/';
		}



		self::$request_entity = array_values( array_diff( explode('/',self::$request_uri), array('') ) )[0] ?? '';
		
		
		self::$default_controller = \Controllers\Index::class;
		self::$current_method     = 'showIndexPage';
		
		
    }
	
	public static function init2()
	{
		
		
		
		if (self::$is_api) {
            self::$rules = self::getApiRules();
        }
		else {
            self::$rules = self::getMainRules();
        }



        //----------
		$curr_obj = new Router();
		
		$page_forbidden = false;
		$page_not_found = true;
		
		
		
		foreach (self::$rules as $pattern => $params) {
			
			$normal_pattern = $curr_obj->normalizePattern($pattern);
			
			if (1 === preg_match('|^' . $normal_pattern . '/?$|iu', self::$request_uri)) {
			
			
			
				
				$page_not_found = false;
				$has_access = true;
                
				$curr_obj->setGETArray($pattern, $normal_pattern);
				
				
                if (isset($params['need_auth']) && $params['need_auth'] === false) {
                    self::$need_auth = false;
                }
				

                if (!self::$is_api) {
                    if (!isset($params['need_auth']) || $params['need_auth'] === true) {
                        if (!Auth::isAuthUser()) {
                            $has_access = false;
                        }
                    }
                }
				
				
				// Роль: те же правила, что в меню (Tpl/sidebar.php). role — на весь адрес, write_role — только на add/edit/delete
				if ($has_access && !self::$is_api && Auth::isAuthUser()) {
					$need_role = $params['role'] ?? null;
					if ($need_role === null && isset($params['write_role']) && in_array((string)($_POST['action'] ?? ''), ['add', 'edit', 'delete'], true)) {
						$need_role = $params['write_role'];
					}
					if ($need_role !== null && !self::userHasRole((string)$need_role)) {
						self::denyByRole();
					}
				}
				
				if ($has_access && !$page_not_found) {
					
					self::$current_controller = $params['controller'];
					self::$current_method     = $params['method'];
					
					
					if (isSet($params['title']) && is_string($params['title'])) {
						Template::$page_title = $params['title'];
					}
					
					
					if (isset($params['create_link'])) {
						self::$create_link = $params['create_link'];
					}
				}
				else if (!$page_not_found) {
					$page_forbidden = true;
				}
				
				break;
				
			}
			
		}
		unSet($curr_obj);
		
		
		
		if (!self::$is_api && !Auth::isAuthUser() && $_POST && isSet($_POST['action']) && $_POST['action'] != 'login') {
			\System\Response::showJSONError('redirect_to_login');
        }
		else if ($page_forbidden) {
		    Response::pageForbidden();
        }
		else if ($page_not_found) {
		    Response::pageNotFound();
        }
		
	}

	/** root — главный админ; developer — разработчик или root; admin — админ склада или root */
	public static function userHasRole(string $role): bool
	{
		$user = Auth::$auth_user ?? [];
		$root = !empty($user['isRootAdmin']);
		switch ($role) {
			case 'root':      return $root;
			case 'developer': return $root || !empty($user['isDeveloper']);
			case 'admin':     return $root || !empty($user['isWarehouseAdmin']);
		}
		return false;
	}

	private static function denyByRole(): void
	{
		if (strpos((string)self::$request_uri, '/ajax/') === 0 || isset($_POST['action'])) {
			Response::showJSONError('Недостаточно прав');
		}
		http_response_code(302);
		header('Location: /');
		exit;
	}

	/**
	 * Приведение правила для использования в методах preg_*
	 *
	 * @param string $pattern Правило из массива $rules
	 *
	 * @return string|null Обработанный результат. null возвращается в случае ошибки
	 */
	private function normalizePattern(string $pattern)
	{
		// Преобразуем динамические части шаблона в регулярные выражения, убирая лишние скобки
		$pattern = preg_replace_callback(
			"/{([a-z0-9_]+):([^}]+)}/iu",
			function ($matches) {
				return $matches[2]; // Оставляем только внутреннее выражение без дополнительных скобок
			},
			$pattern
		);

		// Экранируем все остальные слэши
		$pattern = preg_replace("/\//iu", "\/", $pattern);

		return $pattern;
	}



	
	public static function setTemplateFilters($filters = array()){
		Template::$filters = $filters;
	}
	public static function setTemplatePageTitle()
	{
		
		
		preg_match('~\/\d+\/$~', self::$request_uri, $matches);
		if (isSet($matches[0])) {
			Template::$page_title .= ' #'.str_replace('/', '',$matches[0]);
		}
		
	}
	
	
	/**
	 * Добавление данных в $_GET после определения правила роутинга
	 *
	 * @param $pattern string Правило из массива $rules
	 * @param $normal_pattern string Правило для методов preg_*
	 */
	private function setGETArray(string $pattern, string $normal_pattern)
	{
		if (false !== mb_strpos($pattern, "{")) {
			// Выбираем имена всех переменных из шаблона
			preg_match_all("|{([a-z0-9_]+):|iu", $pattern, $names_arr, PREG_PATTERN_ORDER);

			// Проверяем соответствие URI и шаблона
			if (preg_match("|^" . $normal_pattern . "/?$|iu", self::$request_uri, $values_arr)) {

				// Перебираем имена переменных и сохраняем их значения в $_GET
				for ($i = 0; $i < count($names_arr[1]); $i++) {
					if (isset($values_arr[$i + 1])) {
						// Присваиваем значение в $_GET
						$_GET[$names_arr[1][$i]] = $values_arr[$i + 1];
					}
				}
			}
		}
	}




	
	
	
    /**
     * Проверяет является ли текущий запрос к API
     */
    public static function checkIsApiURI()
    {
        if (\mb_strripos(self::$request_uri, '/api/') !== false) {
            self::$is_api = true;
        }
    }



	
	
	
	





















}
