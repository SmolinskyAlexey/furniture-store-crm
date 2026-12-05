<?php

namespace Models;

class RefundItems extends _Base_ {
	
	public static string $table_name = 'product_return_items';
	
	
	public static function getRefundItems(int $return_id) {
    
        global $SQL;
		
		
        $list = $SQL->getAllResults("
	        SELECT
	        	ri.id AS refund_item_id,
	            ri.product_id AS product_id,
	            ri.quantity as refund_quantity,
	            p.name AS name,
	            p.img1 AS image,
	            p.img2 AS image1
	        FROM 
	            " . self::$table_name . " ri
	        JOIN 
	            products p ON ri.product_id = p.id
	        WHERE 
	            ri.return_id = ". $return_id
	    );
		
        return $list;
    }















}