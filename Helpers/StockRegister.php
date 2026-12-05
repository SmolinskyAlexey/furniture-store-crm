<?php

namespace Helpers;

class StockRegister {
	
	// delete all by source
    public static function removeBySource($source_type, $source_id) {
    	/*	*
    	 * - removeMovementsBySource($source_type, $source_id)
		 * Удаляет строки из stock_movements
		 * Пересчитывает stock_balances по товару
    	 * 	*/


    	/**
    	 * 
    	 * stock_movements
    	 * 
    	 *  created_at
			source_type 
			source_id 
			warehouse_id 
			product_id
			delta 
	 	* */
	 	// Раньше здесь вызывался getDeltaMovements(int $source_type, ...) со строковым типом источника:
	 	// PHP 8 бросал TypeError, и удаление заявки поставщику падало. Откат остатков — в одном месте.
	 	self::deleteMovementWithSource($source_type, $source_id);
    }
	
	// insert
    public static function recordMovement($source_type, $source_id, $warehouse_id, $product_id, $delta, $nochange_balance = false) {
        /**
         * 	* Создает запись в stock_movements
		 *	* Обновляет stock_balances (insert/update)
     	* */
     	\Models\StockMovements::insert([
			"source_type"	=>	$source_type,//* order, receipt, transfer, write_off, client_return 
			"source_id"	=>	$source_id,//order_id, receipt_id, transfer_id, write_off_id, client_return_id
			"warehouse_id"	=>	$warehouse_id, 
			"product_id"	=>	$product_id,
			"delta"	=>	$delta, 
     	]);
     	if ($nochange_balance == false) {
     		\Models\StockBalances::updateStockBalance($product_id, $warehouse_id,$delta);
    	}
		
    }
    public static function deleteMovementWithSource($source_type, $source_id){
    	global $SQL;

    	$source_type = (string)$source_type;
    	$source_id = (int)$source_id;
    	$query = "SELECT product_id, warehouse_id, SUM(delta) as delta FROM `". \Models\StockMovements::$table_name ."` WHERE `source_type` = '" . $SQL->escape($source_type) . "' AND `source_id` = {$source_id} GROUP BY product_id, warehouse_id;";
    	$resultsforDelete = $SQL->getAllResults($query);
    	\Models\StockMovements::delete([
    		"source_type"	=>	$source_type,//* order, receipt, transfer, write_off, client_return
			"source_id"	=>	$source_id,//order_id, receipt_id, transfer_id, write_off_id, client_return_id
    	]);
    	foreach ((array)$resultsforDelete as $item) {
    		$delta = -((int)$item["delta"]);
    		if ($delta === 0) {
    			continue;
    		}
    		\Models\StockBalances::updateStockBalance((int)$item["product_id"], (int)$item["warehouse_id"], $delta);
    	}
    }
	
    public static function getBalance($product_id, $warehouse_id, $ignore_source = false) {
        // sum all for this product + warehouse
        // optionally skip source
        if ( !empty($warehouse_id) ) {
        	
        	return (int)\Models\StockBalances::getColumnValue("qty", [
        		"product_id"   => $product_id,
				"warehouse_id" => $warehouse_id,
			]);
			
    	}
		else {
			
    		global $SQL;
        	
        	return $SQL->getAllResults("
				SELECT 
					`qty`, `warehouse_id` 
				FROM `". \Models\StockBalances::$table_name ."` 
				WHERE `product_id` = " . (int)$product_id
			);
			
    	}
		
    }
	
	
	
	
	
	
	
	
	
	
	
	
	
}