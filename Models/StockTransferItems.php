<?php

namespace Models;

class StockTransferItems extends _Base_ {
    public static string $table_name  = 'stock_transfer_items';
    public static string $table_alias = 'sti';
    public static string $owner_type  = 'stock_transfer_item';

    public const INT_KEYS = ['transfer_id', 'product_id', 'quantity'];
    public const FLOAT_KEYS = ['price_purchase'];

    public static function getReceiptItems(int $transfer_id): array {
        global $SQL;

        if ($transfer_id <= 0) {
            return [];
        }

        $list = $SQL->getAllResults("
            SELECT
                sti.id AS order_item_id,
                sti.product_id AS product_id,
                sti.quantity,
                p.name AS name,
                p.img1 AS image,
                p.img2 AS image1,
                p.img3 AS image2,
                p.img4 AS image3,
                p.img5 AS image4,
                c.name AS category
            FROM 
                stock_transfer_items sti
            JOIN 
                products p ON sti.product_id = p.id
            LEFT JOIN
                categories c ON p.category_id = c.id
            WHERE 
                sti.transfer_id = " . (int)$transfer_id
        );

        foreach ($list as $key => $listitem) {
            $list[$key]["images"] = [];
            for ($i = 0; $i < 5; $i++) {    
                $ti = $i;
                if ($ti == 0) {
                    $ti = "";
                }
                $img_key = "image{$ti}"; 
                $list[$key]["images"][$i] = [];
                if (isset($list[$key][$img_key]) && !empty($list[$key][$img_key])) {
                    if (strpos($list[$key][$img_key], "http") !== 0) {
                        $preview_path = "/assets/productImages/{$list[$key]['product_id']}/preview/" . basename($list[$key][$img_key]);
                        $list[$key]["images"][$i]["preview"] = $preview_path;
                    }
                    $list[$key]["images"][$i]["full"] = $list[$key][$img_key];
                }
                unset($list[$key][$img_key]); 
            }
            $list[$key]["attributes"] = \Models\Attributes::getAttributesForProduct($listitem["product_id"]);
        }

        return $list;
    }
}