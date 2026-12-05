<?php

namespace System;

/**
 * Ядро системы
 *
 * @package System
*/
class Core
{
	/**
	 * @var object|null Объект для работы с шаблоном
	 */
	public static $template_obj = null;

    /**
     * @var array|bool Заголовки входящего запроса
     */
    public static $headers = false;

    public $tmpObj = [];
	
	
	
	
	/**
	 * Инициализация классов и методов необходимых для работы системы
	*/
	public function load()
	{
		// все, что ДО подключения к БД
		self::$headers = apache_request_headers();
		
		Router::init();
		
	}

	private static function isSessionlessRequest()
	{
		$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
		return Router::$is_api || strpos($uri, '/tools/cron/') === 0;
	}

	private static function startSessionIfNeeded()
	{
		if (self::isSessionlessRequest() || session_status() === PHP_SESSION_ACTIVE) {
			return;
		}

		if (!self::startSession()) {
			error_log('Session start failed: check PHP session storage (session.save_handler / session.save_path)');
		}
	}

	private static function startSession()
	{
		try {
			// Сессионная cookie недоступна из JS и не уходит с чужих сайтов; остальные параметры — как в php.ini
			$p = session_get_cookie_params();
			session_set_cookie_params(['lifetime' => $p['lifetime'], 'path' => $p['path'], 'domain' => $p['domain'],
				'secure' => $p['secure'] || (($_SERVER['HTTPS'] ?? '') !== '' && $_SERVER['HTTPS'] !== 'off'), 'httponly' => true, 'samesite' => 'Lax']);
			return @session_start();
		}
		catch (\Throwable $e) {
			error_log('Session start failed: '.$e->getMessage());
			return false;
		}
	}

	private static function closeSessionAfterAuth()
	{
		if (session_status() !== PHP_SESSION_ACTIVE) {
			return;
		}

		$controller = Router::$current_controller ?? '';
		if (strpos($controller, '\\Auth') !== false) {
			return;
		}

		if (
			is_object(Router::$current_controller_obj) &&
			method_exists(Router::$current_controller_obj, 'shouldKeepSessionOpen') &&
			Router::$current_controller_obj->shouldKeepSessionOpen()
		) {
			return;
		}

		session_write_close();
	}
	
	public static function run()
	{
		// все, что ПОСЛЕ подключения к БД
		if (self::$template_obj === null) {
			self::$template_obj = new Template();
		}
		
		if (!self::isSessionlessRequest()) {
			self::startSessionIfNeeded();
			Auth::authBySession();
		}
		
		
		Router::init2();
		
		Lang::init();
		Router::setTemplatePageTitle();
		
		
		if (Router::$current_controller === null) {
			$class = '\\'.Router::$default_controller;
		}
		else {
			$class = '\\'.Router::$current_controller;
		}
		
		Router::$current_controller_obj = new $class();
		self::closeSessionAfterAuth();
		
        
		$controllerMethodName = Router::$current_method;
		
		Router::$current_controller_obj->$controllerMethodName();
		
		
		
		
		self::exit();
		
	}
	
	
	
	
	
	
	
	
	
	
	
	
	
	
	
	
	
	
	public static function exit($addDebugData='')
	{
		// CORS
		@header("Access-Control-Allow-Origin: *");
		
		exit(''.$addDebugData);
	}
	
	
	
	
	
	
	
	
	
	
	
	
	
	
	
	
	
	
	
	
}
