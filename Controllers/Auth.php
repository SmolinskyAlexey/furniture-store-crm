<?php

namespace Controllers;

use System\Core;
use System\Response;

class Auth
{
	
	public static $tableSettingsKey = 'auth';
	
	public function loginPage()
	{
        try { $oauthReturn = \Controllers\API\OAuth::loginReturn($_GET['mcp_oauth'] ?? null); }
        catch (\Throwable) { Response::showJSONError('Срок подключения OAuth истёк. Начните подключение заново в ChatGPT/Claude/Codex.', 400); }
		
		if ( \System\Auth::isAuthUser() ) {
			http_response_code(302);
			header('Location: ' . $oauthReturn);
			exit;
		}
		
		
		
		$ReturnUrl = '';
		
		if ((isSet($_SERVER['HTTP_REFERER']) && !empty($_SERVER['HTTP_REFERER']))) {
			
			// split url to check its pieces
			$refererData = parse_url($_SERVER['HTTP_REFERER']);
			$refererHost = strToLower($refererData['host'] ?? '');
			
			// check domain
			if ($refererHost == strToLower($_SERVER['HTTP_HOST'])) {
				$ReturnUrl = (isSet($refererData['path']) ? $refererData['path'] : '/') . (isSet($refererData['query']) ? '?' . $refererData['query'] : '');
			}
			if ($ReturnUrl == '/login/') {
				$ReturnUrl = '';
			}
		}
		
		if (!empty($ReturnUrl)) {
			$_SESSION['ReturnUrl'] = $ReturnUrl;
		}
		
		
		\System\Template::$page_title = 'login';
		
		Core::$template_obj->loadTemplate('login');
		Core::$template_obj->showHtml();
	}

	public function logout()
	{
	    
		
		
		
		\Models\UsersLoginLog::add(\System\Auth::getAuthUserId(), 'logout');
		
		//-----------
		session_destroy();
		
	    unset($_SESSION['is_active']);
	    unset($_SESSION['auth_user']);
		
		
		//-----------
		unset($_COOKIE['atk']);
        setcookie('atk', '', ['expires' => time() - 3600, 'path' => '/', 'domain' => $_SERVER['SERVER_NAME'], 'secure' => true, 'httponly' => true, 'samesite' => 'Lax']);
	    
		
		//-----------
		Response::pageForbidden();
		
	}




	public function ajax()
	{
		if (empty($_POST['action'])) {
			\System\Response::showJSONError('empty action');
		}
		
		
		
		if ($_POST['action'] == 'login') {
			
			if (  empty($_POST['login']) ||  empty($_POST['pass'])) {
				\System\Response::showJSONError('empty login|pass');
			}
			
			
			$login = \Helpers\Processing\StringData::safeString($_POST['login']);
			$pass  = \Helpers\Processing\StringData::safeString($_POST['pass']);
			
			if (!empty($login) && !empty($pass)) {
				
				$auth = new \System\Auth($login, $pass);
				
				if ( $auth::isAuthUser() ) {
                    try { $oauthReturn = \Controllers\API\OAuth::loginReturn($_POST['mcp_oauth'] ?? null); }
                    catch (\Throwable) { Response::showJSONError('Срок подключения OAuth истёк. Начните подключение заново.', 400, ['code'=>'oauth_login_expired']); }
                    if ($oauthReturn === '/' && ($_POST['return'] ?? '') === 'ai-assistant') { $oauthReturn = '/ai-assistant/'; }
					\System\Response::okJSON(['redirect_url'=>$oauthReturn]);
				}
				
			}
			
		}


		
		
		
		
		
		\System\Response::showJSONError('error');
		
	}
	
	
	
}