<?php

namespace Models;

class StockBalances extends _Base_ {
    public static string $table_name  = 'stock_balances';
    public static string $table_alias = 'sb';
    public static string $owner_type  = 'stock_balances';

    public const INT_KEYS = ['product_id', 'warehouse_id', 'qty'];
    public const FLOAT_KEYS = [];

    // Колонки attributes_ids в stock_balances нет: ветка «с атрибутами» была мёртвой (опечатка $attributess) и убрана.
    public static function updateStockBalance(int $product_id, int $warehouse_id, int $delta) {
        global $SQL;

        $itemInfo = self::getFullInfoCustom(array("product_id"=>$product_id, "warehouse_id"=>$warehouse_id));
        if ($itemInfo) {
            // если уже есть товар в balance
            return $SQL->myQuery("
                UPDATE ".self::$table_name."
                    SET `qty` = `qty` + {$delta}
                WHERE product_id = {$product_id} AND warehouse_id = {$warehouse_id}
            ");
        }

        return self::insert(array("product_id"=>$product_id, "warehouse_id"=>$warehouse_id, "qty" => $delta));
    }
}