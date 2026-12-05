<?php
declare(strict_types=1);

namespace Models { class _Base_ {} }
namespace {
    require dirname(__DIR__) . '/Models/AttributesValues.php';

    class TestSql {
        public array $queries = [];
        public array $row = ['val' => ''];
        public function escape($v) { return addslashes((string)$v); }
        public function getFirstResult($q, $default = []) { $this->queries[] = $q; return $this->row ?: $default; }
        public function myQuery($q) { $this->queries[] = $q; return true; }
    }
    function check(bool $ok, string $message): void { if (!$ok) throw new RuntimeException('FAIL: ' . $message); }

    $logFile = tempnam(sys_get_temp_dir(), 'av');
    ini_set('error_log', $logFile);
    $SQL = new TestSql();

    // Пустое значение и отсутствие строки: возвращается '' и ничего не пишется в error_log
    check(\Models\AttributesValues::getValueByProduct(844, 1, 'val') === '', 'empty value returns empty string');
    $SQL->row = [];
    check(\Models\AttributesValues::getValueByProduct(844, 1, 'val') === '', 'missing row returns empty string');
    $SQL->row = ['val' => 'Дуб'];
    check(\Models\AttributesValues::getValueByProduct(844, 1, 'val') === 'Дуб', 'filled value returned');
    clearstatcache();
    check(filesize($logFile) === 0, 'empty attribute value is not logged as an error');

    // Неизвестное имя колонки отклоняется, запрос не выполняется и подмены на val нет
    $SQL->queries = [];
    foreach (['val` ; DROP TABLE x; --', 'foo', '', null] as $bad) {
        $thrown = false;
        try { \Models\AttributesValues::getValueByProduct(1, 1, $bad); } catch (InvalidArgumentException) { $thrown = true; }
        check($thrown, 'unknown valueKey is rejected');
    }
    $thrown = false;
    try { \Models\AttributesValues::getValuesByAttr(1, 'x'); } catch (InvalidArgumentException) { $thrown = true; }
    check($thrown && $SQL->queries === [], 'unknown valueKey: no query executed');
    \Models\AttributesValues::getValueByProduct(1, 1, 'val_ua');
    check(str_contains($SQL->queries[0], '`val_ua`'), 'val_ua allowed');

    // Значение при записи экранируется
    $SQL->queries = [];
    $evil = 'a"b' . chr(39) . ' ); DROP TABLE x; --';
    \Models\AttributesValues::insertOrUpdate(1, 1, $evil);
    check(str_contains($SQL->queries[0], addslashes($evil)), 'insertOrUpdate escapes the value: ' . $SQL->queries[0]);

    // Некорректное значение (массив, объект, null) отклоняется и не стирает существующее значение
    $SQL->queries = [];
    foreach ([['x'], new stdClass(), null] as $bad) {
        $thrown = false;
        try { \Models\AttributesValues::insertOrUpdate(1, 1, $bad); } catch (InvalidArgumentException) { $thrown = true; }
        check($thrown, 'non-scalar value is rejected');
    }
    check($SQL->queries === [], 'rejected value executes no query');
    check(\Models\AttributesValues::isValidValue('0') && \Models\AttributesValues::isValidValue(5) && !\Models\AttributesValues::isValidValue([]), 'isValidValue');

    unlink($logFile);
    echo "PASS: attribute values (empty value not logged, column whitelist, rejection of bad data, escaping)\n";
}
