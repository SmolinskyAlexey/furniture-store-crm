<?php

namespace System;

/**
 * Класс для авторизации
 * @package System
*/
class Auth
{
    /**
     * @var array Данные текущего авторизованого пользователя (wp_users)
     */
    public static $auth_user = [];

    /**
     * @var array Данные текущего авторизованного ключа API
     */
    public static $auth_api = [];

    /**
     * Выполнятется попытка авторизации пользователя
     *
     * @param string $unique_val Уникальное значение, может быть логином, телефоном или email
     * @param string $pass Пароль в открытом виде
     */
    public function __construct(string $unique_val, string $pass)
    {
        
		$user = \Models\Users::getFullInfoCustom(['user_login' => $unique_val]);
		$pass_match = false;

		if (!empty($user)) {
			
			if (password_verify($pass, $user['user_pass'])) {
				$pass_match = true;
			}
			else if (is_string($user['user_pass']) && hash_equals($user['user_pass'], md5($pass))) {
				$pass_match = true;
				\Models\Users::update($user['id'], ['user_pass' => password_hash($pass, PASSWORD_DEFAULT)]);
			}

			if ($pass_match) {
				if (empty($user['auth_token'])) {
					$auth_token = bin2hex(random_bytes(32));
					\Models\Users::update($user['id'], ['auth_token' => $auth_token]);
				}
				else {
					$auth_token = $user['auth_token'];
				}
				
				
				self::$auth_user = $user;
				
				$_SESSION['auth_user'] = $user['id'];
				$_SESSION['is_active'] = 1;
				
				
				setcookie('atk', $auth_token, ['expires' => time() + (3 * 24 * 3600), 'path' => '/', 'domain' => $_SERVER['SERVER_NAME'], 'secure' => true, 'httponly' => true, 'samesite' => 'Lax']);
				
			}
		}
		
		\Models\UsersLoginLog::add((int)($user['id'] ?? 0), $pass_match ? 'login' : 'failed');
		
		
		
		
		
		return true;
		
		
    }

    /**
     * Проверка авторизован ли текущий пользователь
     *
     * @return bool
     */
    public static function isAuthUser()
    {
        return !empty(self::$auth_user);
    }


    /**
     * Выполняет авторизацию пользователя через сессию
     */
    public static function authBySession()
    {
		
        if ( !empty($_SESSION['auth_user']) ) {
			
            $user = \Models\Users::getShortInfo($_SESSION['auth_user']);
			
            if ( !empty($user) ) {
			    self::$auth_user = $user;
            }
			
        }
		
    }


    /**
     * Проверяет авторизован ли текущий запрос к API
     *
     * @return bool true - запрос авторизован
     */
    public static function isAuthApi()
    {
        return !empty(self::$auth_api);
    }

    /**
     * Compatible AI-host predicate. It identifies the already authenticated
     * project API key; it does not grant any object permission by itself.
     */
    public static function isAuthApi_AgentAI(): bool
    {
        return !empty(self::$auth_api['tech_name']) && self::$auth_api['tech_name'] === 'AgentAI';
    }

    public static function getAuthUserId(): int
    {
        return (int) (self::$auth_user['id'] ?? 0);
    }

    /** Furniture has no separate employee entity. */
    public static function getAuthEmployeeId(): int
    {
        return 0;
    }

    /**
     * Safe, transport-neutral context for the future AI catalog. Keep API
     * grants as booleans and never return the API key itself.
     */
    public static function getAuthContext(): array
    {
        return [
            'user_id' => self::getAuthUserId(),
            'employee_id' => self::getAuthEmployeeId(),
            'api_key_id' => (int) (self::$auth_api['id'] ?? 0),
            'is_api' => self::isAuthApi(),
            'is_agent_ai' => self::isAuthApi_AgentAI(),
            'grants' => [
                'can_add' => !empty(self::$auth_api['can_add']),
                'can_edit' => !empty(self::$auth_api['can_edit']),
                'can_get_list' => !empty(self::$auth_api['can_get_list']),
                'can_download_files' => !empty(self::$auth_api['can_download_files']),
                'can_delete' => !empty(self::$auth_api['can_delete']),
            ],
        ];
    }

    /**
     * Activates a context that was already verified by the caller. Token
     * parsing and lookup deliberately stay outside this method; this prevents
     * a transport from creating a context out of an unverified bearer value.
     */
    public static function activateAiAgentOAuthContext(array $apiKey, array $user): bool
    {
        if (($apiKey['tech_name'] ?? '') !== 'AgentAI' || empty($user['id'])) {
            return false;
        }

        self::$auth_api = $apiKey;
        self::$auth_user = $user;
        return true;
    }


    

    /**
     * Выполняет авторизацию запроса к API
     */
    public static function authApi()
    {
        if (self::authenticateApiKey((string) (Core::$headers['Auth-Key'] ?? ''))) {
            return;
        }
        Response::showJSONError('invalid api key', 403);
    }

    /**
     * Shared API-key activation primitive for direct API and future MCP.
     * It performs the same lookup/context assignment as authApi(), but leaves
     * response formatting to the calling transport.
     */
    public static function authenticateApiKey(string $apiKey): bool
    {
        $apiKey = \Helpers\Processing\StringData::safeString($apiKey);
        if (empty($apiKey)) {
            return false;
        }

        $check = \Models\ApiKeys::getShortInfoByKey($apiKey);
        if (empty($check)) {
            return false;
        }

        self::authApi_withoutApiKey();
        self::$auth_api = $check;
        return true;
    }

    public static function authApi_withoutApiKey()
    {
        
        self::$auth_api = [];
		
		
		
    }

	
	
	
}






