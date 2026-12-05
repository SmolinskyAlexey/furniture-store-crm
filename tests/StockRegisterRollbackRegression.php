<?php
declare(strict_types=1);

// Удаление документа (заявка поставщику, заказ, перемещение, списание) откатывает остатки
// на сумму его движений. Раньше removeBySource падал с TypeError и ничего не откатывал.
namespace Models {
    class StockMovements {
        public static string $table_name = 'stock_movements';
        public static array $deleted = [];
        public static function delete(array $where) { self::$deleted[] = $where; return true; }
    }
    class StockBalances {
        public static array $calls = [];
        public static function updateStockBalance(int $product_id, int $warehouse_id, int $delta) {
            self::$calls[] = [$product_id, $warehouse_id, $delta];
            return true;
        }
    }
}
namespace {
    require dirname(__DIR__) . '/Helpers/StockRegister.php';

    class TestSql {
        public array $queries = [];
        public function escape($v) { return addslashes((string)$v); }
        public function getAllResults($q) {
            $this->queries[] = $q;
            return [
                ['product_id' => '7', 'warehouse_id' => '2', 'delta' => '3'],
                ['product_id' => '8', 'warehouse_id' => '2', 'delta' => '0'],
                ['product_id' => '9', 'warehouse_id' => '5', 'delta' => '-1'],
            ];
        }
    }
    function check(bool $ok, string $message): void { if (!$ok) throw new RuntimeException('FAIL: ' . $message); }

    $SQL = new TestSql();

    \Helpers\StockRegister::removeBySource('suppl_receipt', '15');
    check(\Models\StockBalances::$calls === [[7, 2, -3], [9, 5, 1]], 'balances reversed by movement sums: ' . json_encode(\Models\StockBalances::$calls));
    check(\Models\StockMovements::$deleted === [['source_type' => 'suppl_receipt', 'source_id' => 15]], 'movements of the source deleted');
    check(str_contains($SQL->queries[0], "`source_type` = 'suppl_receipt' AND `source_id` = 15 "), 'select uses typed source: ' . $SQL->queries[0]);

    // Тип источника экранируется, id приводится к числу
    $SQL->queries = [];
    \Helpers\StockRegister::deleteMovementWithSource("x' OR '1'='1", '3 OR 1=1');
    check(str_contains($SQL->queries[0], "'x\\' OR \\'1\\'=\\'1'") && str_contains($SQL->queries[0], '`source_id` = 3 '), 'source escaped once and id cast: ' . $SQL->queries[0]);

    echo "OK StockRegisterRollbackRegression\n";
}
