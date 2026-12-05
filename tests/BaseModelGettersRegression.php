<?php
declare(strict_types=1);

// Геттеры модели (getItemId, getColumnValue, getFullInfoCustom, getItemIdByTechName) экранируют значения
// один раз и проверяют имена колонок. Раньше значения подставлялись в SQL как есть.
namespace System {
    class Response { public static function showJSONError($m) { throw new \RuntimeException((string)$m); } }
}
namespace Models {
    require dirname(__DIR__) . '/Models/_Base_.php';
    class Dummy extends _Base_ { public static string $table_name = 'dummy'; }
}
namespace {
    class TestSql {
        public array $queries = [];
        public function escape($v) { return addslashes((string)$v); }
        public function getFirstResult($q, $default = null) { $this->queries[] = $q; return ['id' => 4, 'name' => 'N', 'parent_id' => 1]; }
    }
    function check(bool $ok, string $message): void { if (!$ok) throw new RuntimeException('FAIL: ' . $message); }
    function rejected(callable $f): bool { try { $f(); } catch (InvalidArgumentException) { return true; } return false; }

    $SQL = new TestSql();
    $evil = "x' OR '1'='1";
    $esc = addslashes($evil);

    check(\Models\Dummy::getItemId(['phone' => $evil, 'qty' => 0]) === 4, 'getItemId returns id');
    check(str_contains($SQL->queries[0], "WHERE `phone` = '$esc' AND `qty` = '0' ORDER BY id DESC LIMIT 1"), 'getItemId escapes: ' . $SQL->queries[0]);

    $SQL->queries = [];
    check(\Models\Dummy::getColumnValue('name', ['email' => $evil], false) === 'N', 'getColumnValue returns column');
    check(str_contains($SQL->queries[0], "SELECT `name` FROM `dummy` WHERE `email` LIKE '%$esc%'"), 'getColumnValue LIKE escapes: ' . $SQL->queries[0]);

    $SQL->queries = [];
    check(\Models\Dummy::getColumnValue(['name', 'parent_id'], ['id' => 7])['parent_id'] === 1, 'getColumnValue with column list');
    check(str_contains($SQL->queries[0], "SELECT `name`,`parent_id` FROM `dummy` WHERE `id` = '7'"), 'column list query: ' . $SQL->queries[0]);

    $SQL->queries = [];
    \Models\Dummy::getFullInfoCustom(['user_login' => $evil, 'client_id' => null]);
    check(str_contains($SQL->queries[0], "WHERE `user_login` = '$esc' AND `client_id` = '' ORDER BY id DESC"), 'getFullInfoCustom escapes, null as empty string: ' . $SQL->queries[0]);

    $SQL->queries = [];
    \Models\Dummy::getItemIdByTechName($evil);
    check(str_contains($SQL->queries[0], "`tech_name` = '$esc'"), 'getItemIdByTechName escapes: ' . $SQL->queries[0]);

    // Значение после StringData::safeString (без кавычек и слешей) не меняется — двойного экранирования нет
    require_once dirname(__DIR__) . '/Helpers/Processing/StringData.php';
    $safe = \Helpers\Processing\StringData::safeString("O'Neil \"Дольче\" 100%");
    $SQL->queries = [];
    \Models\Dummy::getFullInfoCustom(['name' => $safe]);
    check(str_contains($SQL->queries[0], "`name` = '$safe'"), 'safeString value unchanged: ' . $SQL->queries[0]);

    // Плохие имена колонок отклоняются до запроса
    $SQL->queries = [];
    check(rejected(fn() => \Models\Dummy::getItemId(['id` = 1 OR `x' => 1])), 'getItemId rejects bad column');
    check(rejected(fn() => \Models\Dummy::getColumnValue('name` FROM users -- ', ['id' => 1])), 'getColumnValue rejects bad column name');
    check(rejected(fn() => \Models\Dummy::getColumnValue(['name', 'x`y'], ['id' => 1])), 'getColumnValue rejects bad column in list');
    check(rejected(fn() => \Models\Dummy::getFullInfoCustom(['name' => ['a']])), 'getFullInfoCustom rejects array value');
    check($SQL->queries === [], 'rejected input executes no query');

    echo "PASS: _Base_ getters escape values once and validate columns\n";
}
