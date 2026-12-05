<?php

namespace Models;

class ApiKeys extends _Base_
{
    public static string $table_name = 'api_keys';

    public static function getShortInfoByKey(string $api_key): array
    {
        global $SQL;

        $api_key = trim($api_key);
        if ($api_key === '' || empty($SQL)) {
            return [];
        }

        $key = $SQL->escape($api_key);
        $row = $SQL->getFirstResult("
            SELECT
                `id`,
                `provider_id`,
                `name`,
                `tech_name`,
                `key`,
                `can_add`,
                `can_edit`,
                `can_get_list`,
                `can_download_files`,
                `can_delete`
            FROM `" . self::$table_name . "`
            WHERE `key` = '" . $key . "'
            LIMIT 1
        ", []);

        return is_array($row) ? $row : [];
    }
}
