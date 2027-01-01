<?php

namespace Models;

class Refunds extends _Base_
{
    public static string $table_name  = 'return_items';
    public static string $table_alias = 'ri';
    public static string $owner_type  = 'return_items';
	
	public const SEARCH_KEYS = ['id', 'reason', 'comment'];
	public const DAY_FILTER_KEYS = ['created_at'];
    
	/** Ищем и по товарам документа */
	protected static function searchExtra(string $search): array {
		return ["EXISTS (
			SELECT 1 FROM `product_return_items` i
			LEFT JOIN `products` p ON i.product_id = p.id
			WHERE i.return_id = `ri`.id AND (p.name LIKE $search OR p.id LIKE $search)
		)"];
	}


}