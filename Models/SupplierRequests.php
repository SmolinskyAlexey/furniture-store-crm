<?php

namespace Models;

class SupplierRequests extends _Base_ {
    
    public static string $table_name  = 'supplier_requests';
    public static string $table_alias = 'sr';
    public static string $owner_type  = 'supplier_request';


	//------------------------------
    public const INT_KEYS = [
        'id',
        'order_id',
        'manager_id',
        'product_id',
        'warehouse_dest_id',
        'supplier_id'
    ];
    public const DATE_KEYS = [
        'planned_delivery_date'
    ];
    public const DATETIME_KEYS = [
        'created_at'
    ];
    public const TEXT_KEYS = [
        'comment'
    ];
    public const ENUM_KEYS = [
        'status' // 'pending', 'finished'
    ];
	
    public const SEARCH_KEYS = [
        'id', 
        'comment', 
    ];
	
	
	/** Ищем и по товарам документа */
	protected static function searchExtra(string $search): array {
		return ["EXISTS (
			SELECT 1 FROM `supplier_request_items` i
			LEFT JOIN `products` p ON i.product_id = p.id
			WHERE i.supplier_request_id = `sr`.id AND (p.name LIKE $search OR p.id LIKE $search)
		)"];
	}

	public static function getWhereSqlParts(array $filters = []): string {
		$where = parent::getWhereSqlParts($filters);
		return $where .($where === '' ? ' WHERE ' : ' AND '). '`deleted_at` IS '. (array_key_exists('only_deleted', $filters) ? 'NOT NULL' : 'NULL');
	}
}
