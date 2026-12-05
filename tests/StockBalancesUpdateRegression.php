<?php
declare(strict_types=1);

// updateStockBalance: без запроса атрибутов (колонки attributes_ids в stock_balances нет),
// UPDATE существующей строки или INSERT новой с числовыми значениями.
namespace System {
    class Response { public static function showJSONError($m) { throw new \RuntimeException((string)$m); } }
}
namespace Models {
    require dirname(__DIR__) . '/Models/_Base_.php';
    require dirname(__DIR__) . '/Models/StockBalances.php';
    // Models\Attributes намеренно не объявлен: обращение к нему уронит тест.
}
namespace {
    class TestSql {
        public array $queries = [];
        public $row = null;
        public function escape($v) { return addslashes((string)$v); }
        public function getFirstResult($q, $default = null) { $this->queries[] = $q; return $this->row; }
        public function myQuery($q) { $this->queries[] = $q; return true; }
        public function getInsertId() { return 11; }
    }
    function check(bool $ok, string $message): void { if (!$ok) throw new RuntimeException('FAIL: ' . $message); }
    $norm = fn(string $q) => preg_replace('/\s+/', ' ', trim($q));

    $SQL = new TestSql();
    $SQL->row = ['id' => 1, 'qty' => 4];
    \Models\StockBalances::updateStockBalance(7, 2, -3);
    check(count($SQL->queries) === 2, 'lookup + update: ' . json_encode($SQL->queries));
    check($norm($SQL->queries[1]) === 'UPDATE stock_balances SET `qty` = `qty` + -3 WHERE product_id = 7 AND warehouse_id = 2', 'update query: ' . $norm($SQL->queries[1]));
    check(!str_contains(implode(' ', $SQL->queries), 'attributes_ids'), 'no attributes_ids column used');

    $SQL->queries = []; $SQL->row = null;
    \Models\StockBalances::updateStockBalance(9, 5, 2);
    $ins = $norm(end($SQL->queries));
    check(str_starts_with($ins, 'INSERT INTO') && str_contains($ins, 'stock_balances') && !str_contains($ins, 'attributes_ids'), 'insert new balance: ' . $ins);

    echo "PASS: StockBalances::updateStockBalance updates or inserts without attributes lookup\n";
}
