<?php

namespace Models;

class OrderItems extends _Base_
{
	public static string $table_name = 'order_items';


	public static function getItemsByIds(array $item_ids) { 
    
        global $SQL;

        if (empty($item_ids)) {
	        return []; // возвращаем пустой массив, если нет ID
	    }
	    foreach ($item_ids as $key => $value) {
	    	$item_ids[$key] = "'".$value."'";
	    }
        $itemsIds = implode(",", $item_ids);
		$query = "
	        SELECT
	       		p.id, 
	            p.name AS name,
	            c.name AS category,
	            p.price,
	            p.img1 AS image
	        FROM 
	            products p
            JOIN
        		categories c ON p.category_id = c.id
	        WHERE 
	            p.id IN(".$itemsIds.")";

        $list = $SQL->getAllResults($query);

        return $list;
    }

	public static function getOrderItems(int $order_id) {
    
        global $SQL;


        $list = $SQL->getAllResults("
	        SELECT
	        	og.id AS order_item_id,
	            og.product_id AS product_id,
	            og.warehouse_id AS warehouse_id,
	            og.through_warehouse AS through_warehouse,
	            og.source_price,
	            og.price,
	            og.quantity,
	            p.name AS name,
	            p.img1 AS image,
	            p.img2 AS image1,
	            p.img3 AS image2,
	            p.img4 AS image3,
	            p.img5 AS image4,
	            c.name AS category
	        FROM 
	            " . self::$table_name . " og
	        JOIN 
	            products p ON og.product_id = p.id
            LEFT JOIN
        		categories c ON p.category_id = c.id
	        WHERE 
	            og.order_id = ". $order_id
	    );
        foreach ($list as $key => $listitem) {
        	$list[$key]["images"] = (array)array();
	        for ($i=0; $i < 5; $i++) {    
	        	$ti = $i;
	        	if($ti == 0){$ti = "";}
	        	$img_key = "image{$ti}"; 
        		$list[$key]["images"][$i] = [];
	        	if (isset($list[$key][$img_key]) ) { 
		        	if(!empty($list[$key][$img_key])){
		        		if(strpos($list[$key][$img_key], "http") !== 0){//если текст не начинается с http
			        		$preview_path = "/assets/productImages/{$list[$key]["product_id"]}/preview/".basename($list[$key][$img_key]);
			        		$list[$key]["images"][$i]["preview"] = $preview_path;
			        	}
		        		$list[$key]["images"][$i]["full"] = $list[$key][$img_key];
		        	}
		        	unset($list[$key][$img_key]); 
		        } 
	        }
	        $list[$key]["attributes"] = \Models\Attributes::getAttributesForProduct($listitem["product_id"]);
	    }

        return $list;
    }




	

}