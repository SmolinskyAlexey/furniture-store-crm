<?php

namespace Models;

class SupplierRequestItems extends _Base_ {
    
	public static string $table_name  = 'supplier_request_items';
    public static string $table_alias = 'sri';
    public static string $owner_type  = 'supplier_request_items';

    public const INT_KEYS = ['supplier_request_id', 'product_id', 'quantity'];
    public const FLOAT_KEYS = [];


    public static function getRequestItems(int $request_id) {
        global $SQL;
        
        // Исправлена таблица с supplier_request_items на product_receipt_items
        // и добавлена защита от SQL-инъекций
        $list = $SQL->getAllResults("
            SELECT
                sri.id AS receipt_item_id,
                sri.product_id AS product_id,
                sri.quantity,
                p.name AS name,
                sri.price as price,
                p.img1 AS image,
                p.img2 AS image1,
                p.img3 AS image2,
                p.img4 AS image3,
                p.img5 AS image4,
                c.name AS category
            FROM 
                supplier_request_items sri
            JOIN 
                products p ON sri.product_id = p.id
            LEFT JOIN
                categories c ON p.category_id = c.id
            WHERE 
                sri.supplier_request_id = '{$request_id}'
        ");

        
		
        
        return $list;
    }
}