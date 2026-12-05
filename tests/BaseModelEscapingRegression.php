<?php
declare(strict_types=1);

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
        public function myQuery($q) { $this->queries[] = $q; return true; }
        public function getAllResults($q) { $this->queries[] = $q; return [['id' => 3]]; }
    }
    function check(bool $ok, string $message): void { if (!$ok) throw new RuntimeException('FAIL: ' . $message); }
    function rejected(callable $f): bool { try { $f(); } catch (InvalidArgumentException) { return true; } return false; }

    $SQL = new TestSql();
    $evil = "x' , amount = '0";

    \Models\Dummy::insert(['name' => $evil, 'qty' => 5]);
    check(str_contains($SQL->queries[0], addslashes($evil)) && !str_contains($SQL->queries[0], "'x' ,"), 'insert escapes values: ' . $SQL->queries[0]);
    $SQL->queries = [];
    \Models\Dummy::update(3, ['name' => $evil]);
    check(str_contains($SQL->queries[0], addslashes($evil)), 'update escapes values');
    $SQL->queries = [];
    \Models\Dummy::customUpdate(['name' => $evil], ['code' => $evil]);
    check(substr_count($SQL->queries[0], addslashes($evil)) === 1 && substr_count($SQL->queries[1], addslashes($evil)) === 1, 'customUpdate escapes values and conditions');
    $SQL->queries = [];
    \Models\Dummy::delete(['code' => $evil]);
    check(str_contains($SQL->queries[0], addslashes($evil)), 'delete escapes condition');

    // Имена колонок и нескалярные значения отклоняются до выполнения запроса
    $SQL->queries = [];
    check(rejected(fn() => \Models\Dummy::insert(['a` ) VALUES (1); --' => 1])), 'insert rejects bad column');
    check(rejected(fn() => \Models\Dummy::update(3, ['a`=1,`b' => 1])), 'update rejects bad column');
    check(rejected(fn() => \Models\Dummy::insert(['name' => ['x']])), 'insert rejects array value');
    check(rejected(fn() => \Models\Dummy::update(3, ['name' => new stdClass()])), 'update rejects object value');
    check($SQL->queries === [], 'rejected data executes no query');

    // NULL и обычные значения работают как раньше
    \Models\Dummy::update(3, ['name' => null, 'qty' => 0]);
    check(str_contains($SQL->queries[0], '`name` = NULL') && str_contains($SQL->queries[0], "`qty` = '0'"), 'null and zero preserved');

    // Совместимость: значения без кавычек и слешей (как после StringData::safeString), Unicode, числа и дроби не меняются
    require_once dirname(__DIR__) . '/Helpers/Processing/StringData.php';
    $SQL->queries = [];
    $safe = \Helpers\Processing\StringData::safeString("O'Neil \ \"Дольче\" 100%");
    \Models\Dummy::insert(['name' => $safe, 'u' => 'Диван «Лофт» ₴', 'qty' => 5, 'price' => 1234.5, 'expr' => 'NOW()']);
    check(str_contains($SQL->queries[0], "'" . $safe . "'") && !str_contains($safe, chr(92)), 'safeString output is stored unchanged: ' . $SQL->queries[0]);
    check(str_contains($SQL->queries[0], "'Диван «Лофт» ₴'") && str_contains($SQL->queries[0], "'5'") && str_contains($SQL->queries[0], "'1234.5'"), 'unicode and numbers unchanged');

    // Контракт: сырые значения (кавычки, слеши, Unicode, NULL, числа) экранирует модель; обратное преобразование даёт исходное
    $raws = ["O'Neil", 'say "hi"', 'C:\\temp\\new', "a\\'b", 'Диван «Лофт» ₴', '100%_x', 0, 5, 1234.5, -0.25];
    foreach ($raws as $raw) {
        $SQL->queries = [];
        \Models\Dummy::insert(['name' => $raw]);
        check(preg_match("/VALUES \\(\\s*'(.*)'\\s*\\)/su", $SQL->queries[0], $m) === 1, 'insert shape: ' . $SQL->queries[0]);
        check(stripslashes($m[1]) === (string)$raw, 'raw value round-trips: ' . var_export($raw, true) . ' -> ' . $SQL->queries[0]);
        $SQL->queries = [];
        \Models\Dummy::update(3, ['name' => $raw]);
        check(str_contains($SQL->queries[0], "`name` = '" . addslashes((string)$raw) . "'"), 'update raw value: ' . var_export($raw, true));
    }
    $SQL->queries = [];
    \Models\Dummy::insert(['name' => null]);
    check(str_contains($SQL->queries[0], 'NULL'), 'insert null: ' . $SQL->queries[0]);

    echo "PASS: _Base_ insert/update/customUpdate/delete escaping and column validation\n";
}
