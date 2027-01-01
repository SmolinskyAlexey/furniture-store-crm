<?php

namespace Models;

class StockTransfers extends _Base_ {
    public static string $table_name  = 'stock_transfers';
    public static string $table_alias = 'st';
    public static string $owner_type  = 'stock_transfer';

    public const INT_KEYS = ['from_warehouse_id', 'to_warehouse_id', 'manager_id'];
    public const DATETIME_KEYS = ['created_at', 'updated_at'];
    public const TEXT_KEYS = ['comment'];
    
    public const SEARCH_KEYS = [
        'id', 
        'comment', 
    ];

	/** Ищем и по товарам документа */
	protected static function searchExtra(string $search): array {
		return ["EXISTS (
			SELECT 1 FROM `stock_transfer_items` i
			LEFT JOIN `products` p ON i.product_id = p.id
			WHERE i.transfer_id = `st`.id AND (p.name LIKE $search OR p.id LIKE $search)
		)"];
	}
}