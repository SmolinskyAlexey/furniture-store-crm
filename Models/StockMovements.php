<?php

namespace Models;

class StockMovements extends _Base_ {
   public static string $table_name  = 'stock_movements';
   public static string $table_alias = 'sm';
   public static string $owner_type  = 'stock_movements';

   /**
   *  source_id Индекс
     warehouse_id Индекс
     product_id Индекс
     delta 
   * */
   public const INT_KEYS = ['source_id', 'warehouse_id', 'product_id', 'delta'];
   public const FLOAT_KEYS = [];


   /**
    * Получение всех движений по конкретному товару с сортировкой по дате (новые сверху)
    * * @param int $product_id ID товара
    * @param int|null $limit Опциональное ограничение количества записей
    */
   public static function getByProduct(int $product_id, ?int $limit = null) {
      global $SQL;

      $limitSql = $limit ? "LIMIT " . (int)$limit : "";
      
      $result = $SQL->getAllResults("
         SELECT * FROM " . self::$table_name . "
         WHERE product_id = " . (int)$product_id . "
         ORDER BY id DESC
         {$limitSql}
      ");
      
      return $result;
   }
}