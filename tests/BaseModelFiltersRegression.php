<?php
declare(strict_types=1);

// getWhereSqlParts / getList / getNumRecords / getListIds: фильтры из $_POST не должны попадать в SQL без экранирования
namespace System {
    class Response { public static function showJSONError($m) { throw new \RuntimeException((string)$m); } }
}
namespace Models {
    require dirname(__DIR__) . '/Models/_Base_.php';
    class FilterDummy extends _Base_ {
        public static string $table_name = 'dummy';
        public const SEARCH_KEYS = ['name'];
        public static function getDbColumnsNames(): array { return ['id' => 'id', 'name' => 'name', 'status' => 'status', 'qty' => 'qty']; }
    }
}
namespace {
    require_once dirname(__DIR__) . '/Helpers/Processing/StringData.php';

    class FilterSql {
        public array $queries = [];
        public function escape($v) { return addslashes((string)$v); }
        public function getAllResults($q) { $this->queries[] = $q; return []; }
        public function getFirstResult($q) { $this->queries[] = $q; return ['num' => 0]; }
    }
    function check(bool $ok, string $message): void { if (!$ok) throw new RuntimeException('FAIL: ' . $message); }
    function where(array $f): string { return \Models\FilterDummy::getWhereSqlParts($f); }
    function rejects(array $f, string $class = InvalidArgumentException::class): bool {
        try { where($f); } catch (\Throwable $e) { return $e instanceof $class; }
        return false;
    }

    $SQL = new FilterSql();

    // 1. Существующие корректные форматы фильтров дают прежний SQL
    check(where(['status' => 'active']) === " WHERE `status` = 'active'", 'plain filter: ' . where(['status' => 'active']));
    check(where(['qty' => 5, 'id' => 7]) === " WHERE `qty` = '5' AND `id` = '7'", 'numeric plain filters');
    check(where(['status' => null]) === " WHERE `status` = ''", 'null plain filter keeps old empty string');
    check(where(['name' => ['operator' => 'LIKE', 'value' => '%test%']]) === " WHERE `name` LIKE '%test%'", 'LIKE keeps wildcards');
    check(where(['name' => ['operator' => '=', 'value' => 'abc']]) === " WHERE `name` = 'abc'", '= operator');
    check(where(['id' => ['operator' => 'IN', 'value' => [1, 2, 3]]]) === " WHERE `id` IN ('1','2','3')", 'IN array');
    check(where(['id' => ['operator' => 'in', 'value' => [4]]]) === " WHERE `id` IN ('4')", 'lowercase in (как в Controllers/Shifts)');
    check(where(['id' => ['operator' => 'IN', 'value' => '(1, 2,3)']]) === " WHERE `id` IN (1, 2,3)", 'preformatted numeric list');
    check(where(['action' => 'get_list', 'offset' => 0, 'limit' => 20, 'unknown' => "x' OR 1=1"]) === '', 'non-column keys from $_POST are ignored');
    check(where([]) === '', 'empty filters');

    // 2. Кавычки и слеши в значениях экранируются, SQL не выходит из строки
    $evil = "x' OR '1'='1";
    check(where(['status' => $evil]) === " WHERE `status` = 'x\\' OR \\'1\\'=\\'1'", 'plain quote: ' . where(['status' => $evil]));
    check(where(['status' => 'x\\']) === " WHERE `status` = 'x\\\\'", 'trailing backslash is doubled: ' . where(['status' => 'x\\']));
    check(where(['status' => "\\' OR 1=1 -- "]) === " WHERE `status` = '\\\\\\' OR 1=1 -- '", 'backslash + quote: ' . where(['status' => "\\' OR 1=1 -- "]));
    check(where(['name' => 'Диван «Лофт» ₴']) === " WHERE `name` = 'Диван «Лофт» ₴'", 'unicode unchanged');
    check(where(['name' => ['operator' => 'LIKE', 'value' => "%o'n%"]]) === " WHERE `name` LIKE '%o\\'n%'", 'LIKE quote');
    check(where(['name' => ['operator' => '=', 'value' => '"; DROP TABLE x; --']]) === " WHERE `name` = '\\\"; DROP TABLE x; --'", 'double quote');
    check(where(['id' => ['operator' => 'IN', 'value' => ["1') OR ('1'='1", 'a\\']]]) === " WHERE `id` IN ('1\\') OR (\\'1\\'=\\'1','a\\\\')", 'IN values escaped: ' . where(['id' => ['operator' => 'IN', 'value' => ["1') OR ('1'='1", 'a\\']]]));

    // 3. Имена колонок, операторы и нескалярные значения отклоняются
    check(rejects(['id` = 1 OR `1' => ['operator' => '=', 'value' => 1]]), 'column injection in operator form');
    check(rejects(['t.id' => ['operator' => '=', 'value' => 1]]), 'qualified column name in operator form');
    check(rejects([0 => ['operator' => '=', 'value' => 1]]), 'numeric key in operator form');
    check(rejects(['id' => ['operator' => 'IN', 'value' => '1) OR (1=1']]), 'IN raw string');
    check(rejects(['id' => ['operator' => 'IN', 'value' => '(1) OR 1=1']]), 'IN list followed by SQL');
    check(rejects(['id' => ['operator' => 'IN', 'value' => 5]]), 'IN scalar');
    check(rejects(['id' => ['operator' => 'IN', 'value' => [['x']]]]), 'IN nested array');
    check(rejects(['id' => ['operator' => ['='], 'value' => 1]]), 'operator is array');
    check(rejects(['name' => ['operator' => '=', 'value' => ['a']]]), 'operator value is array');
    check(rejects(['name' => ['x', 'y']]), 'plain array value on a real column');
    check(rejects(['name' => new stdClass()]), 'plain object value');
    check(rejects(['name' => ['operator' => 'OR 1=1 --', 'value' => 1]], Exception::class), 'unsupported operator');

    // 3a. SQL injection через operator: допустим только белый список '=', 'LIKE', 'IN' (любой регистр), всё остальное отклоняется
    $badOps = ["= 'x' OR 1=1 -- ", "= ", " =", "IN ", "in\0", "LIKE ", "=' OR '1'='1", "IN (1) OR 1=1 -- ",
        "LIKE 'a' OR 1=1 -- ", "!=", "<>", ">", "<=", "NOT IN", "IS NULL", "BETWEEN", "0", "", "İN", "ın", "=\n", "LIKE\t"];
    foreach ($badOps as $op) {
        check(rejects(['status' => ['operator' => $op, 'value' => 'abc']]), 'operator rejected: ' . json_encode($op));
        check(rejects(['id' => ['operator' => $op, 'value' => [1, 2]]]), 'operator rejected for array value: ' . json_encode($op));
    }
    foreach ([1, 0, null, true, ['='], new stdClass()] as $op) {
        check(rejects(['status' => ['operator' => $op, 'value' => 'abc']]), 'non-string operator rejected: ' . json_encode($op));
    }
    // ни одна из этих попыток не должна вернуть SQL с пользовательским оператором
    foreach ($badOps as $op) {
        try { $sql = where(['status' => ['operator' => $op, 'value' => 'abc']]); } catch (\InvalidArgumentException $e) { $sql = ''; }
        check($sql === '', 'no SQL built for operator: ' . json_encode($op));
    }
    // допустимые операторы в любом регистре дают канонический SQL
    check(where(['status' => ['operator' => 'like', 'value' => 'a']]) === " WHERE `status` LIKE 'a'", 'lowercase like');
    check(where(['status' => ['operator' => 'In', 'value' => [1]]]) === " WHERE `status` IN ('1')", 'mixed-case In');
    check(where(['status' => ['operator' => '=', 'value' => 'a']]) === " WHERE `status` = 'a'", 'equals');

    // 4. Поиск: кавычки превращаются в сущности, массив не ломает запрос
    $w = where(['search' => "o'n\"e\\"]);
    check(!str_contains($w, "o'n") && !str_contains($w, '\\') && str_contains($w, '`name` LIKE "%'), 'search is sanitized: ' . $w);
    check(where(['search' => ['x']]) === '', 'array search is ignored');

    // 5. Пути getList / getListIds / getNumRecords используют тот же WHERE
    $SQL->queries = [];
    \Models\FilterDummy::getList(0, 10, ['status' => $evil]);
    \Models\FilterDummy::getListIds(['status' => $evil]);
    \Models\FilterDummy::getNumRecords(['status' => $evil]);
    check(count($SQL->queries) === 3, 'three queries');
    foreach ($SQL->queries as $q) {
        check(str_contains($q, "`status` = 'x\\' OR \\'1\\'=\\'1'") && !str_contains($q, "'x' OR"), 'query escaped: ' . $q);
    }

    echo "PASS: _Base_ filters (getList/getListIds/getNumRecords) escape values, validate columns and keep valid formats\n";
}
