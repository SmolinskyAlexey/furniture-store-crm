<?php
declare(strict_types=1);

namespace System {
    class Response {
        public static function showJSONError($message, $code = 200, $extra = []): void {
            $GLOBALS['response'] = ['status' => 'error', 'error' => $message];
            throw new \TestResponse();
        }
        public static function okJSON($data = []): void {
            $GLOBALS['response'] = ['status' => 'ok'] + $data;
            throw new \TestResponse();
        }
    }
    class Auth {
        public static $auth_user = ['id' => 7, 'warehouse_id' => 1];
        public static function getAuthUserId(): int { return (int)(self::$auth_user['id'] ?? 0); }
    }
    class Template { public static $createBtn; }
    class Core { public static function exit($m = '') { throw new \TestResponse(); } }
}
namespace Controllers { class _Base_ {} }
namespace Helpers {
    class OverheadCash {
        public function __construct($db) {}
        public function save($id, $values, $user, $version) {
            $GLOBALS['store'][$id ? 'update' : 'insert'] = $values + ['manager_id' => $user];
            if ($id) unset($GLOBALS['store']['update']['manager_id']);
            return $id ?: 1;
        }
    }
}
namespace Models {
    class OverheadExpenses {
        public static function insert($values) { $GLOBALS['store']['insert'] = $values; return 1; }
        public static function update($id, $values) { $GLOBALS['store']['update'] = $values; return true; }
        public static function checkItemByID($id) { return ['id' => $id]; }
    }
}
namespace {
    require dirname(__DIR__) . '/Controllers/OverheadExpenses.php';
    require dirname(__DIR__) . '/Helpers/Reports.php';

    class TestResponse extends RuntimeException {}
    class TestSql {
        public array $queries = [];
        public $SQLi = null;
        public function escape($v) { return addslashes((string)$v); }
        public function getFirstResult($q) { $this->queries[] = $q; return ['total' => '12.5']; }
    }
    function check(bool $ok, string $message): void { if (!$ok) throw new RuntimeException('FAIL: ' . $message); }
    function save(string $action, array $post): array {
        $_POST = ['action' => $action, 'item_id' => 5, 'warehouse_id' => 3, 'service_id' => 2, 'cash_form_version' => '1', 'cash_version' => '0',
            'date' => '2026-10-20', 'actual_expense_date' => date('Y-m-d'), 'comment' => 'x'] + $post;
        $GLOBALS['store'] = [];
        try { (new \Controllers\OverheadExpenses())->ajax(); } catch (TestResponse) {}
        return $GLOBALS['store'];
    }

    // 1. Дробная часть суммы сохраняется (раньше было (int) и копейки обрезались)
    foreach ([['1234.56', '1234.56'], ['1 234,5', '1234.50'], ["1\u{00A0}000,99", '1000.99'], ['700', '700.00'], ['', '0.00'], ['0.005', '0.01']] as [$in, $out]) {
        check(\Controllers\OverheadExpenses::parseAmount($in) === $out, "parseAmount('$in') = $out, got " . \Controllers\OverheadExpenses::parseAmount($in));
    }
    $SQL = new TestSql();
    $s = save('add', ['amount' => '1234,56']);
    check($s['insert']['amount'] === '1234.56', 'add keeps kopecks');
    check($s['insert']['manager_id'] === 7, 'add records the creating manager');
    check($s['insert']['date'] === $s['insert']['actual_expense_date'], 'new expense records the chosen actual date as its initial legacy date');
    $s = save('edit', ['amount' => '99.99']);
    check($s['update']['amount'] === '99.99', 'edit keeps kopecks');
    check($s['update']['date'] === '2026-10-20', 'edit preserves the submitted legacy date');
    check(!array_key_exists('manager_id', $s['update']), 'edit does not overwrite manager_id');
    check(\Controllers\OverheadExpenses::formatAmount('1000.00') === '1 000', 'whole amount shown without kopecks');
    check(\Controllers\OverheadExpenses::formatAmount('1000.50') === '1 000,50', 'fractional amount shown with kopecks');

    // 2. Отчёт: дата расхода, склад и менеджер
    $SQL = new TestSql();
    $total = \Helpers\Reports::getOverheadsValue('2026-10-01', '2026-10-31', 3, 5);
    check($total === 12.5 && is_float($total), 'returns float with fractional part');
    $q = $SQL->queries[0];
    check(str_contains($q, "COALESCE(`actual_expense_date`, DATE(`created_at`)) >= '2026-10-01'") && str_contains($q, "COALESCE(`actual_expense_date`, DATE(`created_at`)) <= '2026-10-31'"), 'filters by actual expense date with legacy fallback: ' . $q);
    check(str_contains($q, '`warehouse_id` = 3'), 'warehouse filter uses overhead_expenses.warehouse_id');
    check(str_contains($q, '`manager_id` = 5'), 'manager filter uses overhead_expenses.manager_id');
    check(!str_contains($q, 'shift_id') && !str_contains(strtoupper($q), 'SELECT ID'), 'no broken shift subquery');
    $SQL->queries = [];
    \Helpers\Reports::getOverheadsValue('', '', null, null);
    check(!str_contains($SQL->queries[0], 'WHERE'), 'no filters, no WHERE');
    $SQL->queries = [];
    \Helpers\Reports::getOverheadsValue('2026-10-01', '', 0, 0);
    check(str_contains($SQL->queries[0], ">= '2026-10-01'") && !str_contains($SQL->queries[0], '<='), 'one-sided period');

    // 3. getStats отдаёт числа, а не уже отформатированные строки (иначе (float)"1 248 017 ₴" == 1)
    $reportsSource = file_get_contents(dirname(__DIR__) . '/Controllers/Reports.php');
    check(!preg_match('/\$stats\[\'(overheads_value|stock_value|profit)\'\]\s*=\s*number_format/', $reportsSource), 'getStats keeps raw numbers');

    // 4. PHP 8.5: нет неявно nullable параметров в коде проекта
    $violations = [];
    foreach (['Controllers', 'Models', 'Helpers', 'System', 'Services', 'CoreExt'] as $dir) {
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(dirname(__DIR__) . '/' . $dir, FilesystemIterator::SKIP_DOTS));
        foreach ($it as $file) {
            if ($file->getExtension() !== 'php') continue;
            $code = '';
            foreach (token_get_all(file_get_contents($file->getPathname())) as $t) {
                if (is_array($t) && in_array($t[0], [T_COMMENT, T_DOC_COMMENT], true)) continue;
                $code .= is_array($t) ? $t[1] : $t;
            }
            if (preg_match_all('/(?<![?\w|\\\\])(array|string|int|float|bool|callable|iterable|object|[A-Z][A-Za-z0-9_\\\\]*)\s+&?\$[A-Za-z_0-9]+\s*=\s*null\b/', $code, $m)) {
                $violations[] = $file->getPathname() . ': ' . implode(', ', $m[0]);
            }
        }
    }
    check($violations === [], 'implicit nullable parameters: ' . implode('; ', $violations));

    // 5. Отладочный вывод пересчёта балансов убран
    $balances = file_get_contents(dirname(__DIR__) . '/Models/DailyCashBalance.php');
    check(!str_contains($balances, '[Balances]'), 'no [Balances] debug error_log');

    // 6. Сессии: только файловые, без fallback на Memcached
    $core = file_get_contents(dirname(__DIR__) . '/System/Core.php');
    check(!preg_match('/memcache|fallback activated|switchSessionToFileHandler/i', $core), 'no session fallback in Core');

    echo "PASS: overhead amounts, report filters/date, PHP 8.5 nullable, debug log and sessions\n";
}
