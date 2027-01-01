<?php

namespace Models;

/** Журнал входов, как wp_users_login_log в CRM, плюс отказы и выходы. */
class UsersLoginLog extends _Base_
{
    public static string $table_name = 'cp_users_login_log';
    public const SEARCH_KEYS = ['IP', 'device_info'];

    /**
     * user_id = 0: такого логина нет. Сам введённый логин не храним: в это поле часто попадает пароль.
     * Базовый insert() при ошибке обрывает запрос, а сбой журнала не должен мешать входу.
     */
    public static function add(int $userId, string $event): void
    {
        global $SQL;

        try {
            $device = mb_substr(mb_scrub((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 'UTF-8'), 0, 255, 'UTF-8');
            $SQL->myQuery("INSERT INTO `" . static::$table_name . "` (`user_id`, `event`, `IP`, `device_info`) VALUES ("
                . $userId . ", '" . static::sqlValue($event) . "', '" . static::sqlValue($_SERVER['REMOTE_ADDR'] ?? '') . "', '" . static::sqlValue($device) . "')");
        } catch (\Throwable $e) {
            error_log('Login log: ' . $e->getMessage());
        }
    }
}
