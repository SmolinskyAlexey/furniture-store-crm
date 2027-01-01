<?php

namespace Models;

class Products extends _Base_
{
    public static string $table_name  = 'products';
	public static string $table_alias = 'p';
    public static string $owner_type  = 'product';
	
    public static string $default_sorting = 'v.id ASC, p.source_sku ASC';
	
    protected static $default_sort_col = 'id';
    protected static $default_sort_dir = 'ASC';
    
	public const SEARCH_KEYS = [ 
		'id',
		'source_name',
	];


	public static function getList(int $start = 0, int $num = 0, array $filters = []): array {
        
		global $SQL;
		
		
		//------------------------
        $limit = '';
        if ($num > 0) {
            $limit = " LIMIT ". $start .", ". $num ." ";
        }


		//------------------------
		$query = "
			SELECT 
				p.*,
				v.id AS variations_group_id,
				v.name AS variations_group_name,
				v.attr_id_1 AS variations_group_attr_id_1,
				v.attr_id_2 AS variations_group_attr_id_2,
				v.attr_id_3 AS variations_group_attr_id_3
				
			FROM `". self::$table_name ."` as ". self::$table_alias ." 
			LEFT JOIN `". \Models\ProductsVariationGroupes::$table_name ."` as v  ON  p.variations_group_id = v.id

				
			". self::getWhereSqlParts($filters) ." 
			ORDER BY ". self::$default_sorting ." 
			". $limit;

		return $SQL->getAllResults($query);
		
    }

	public static function getListIds( array $filters = [] ): array {
		
        global $SQL;
		
		
		$ids = $SQL->getAllResults("
			SELECT p.id as id
			FROM `". self::$table_name ."` as  ". self::$table_alias ."
			LEFT JOIN `". \Models\ProductsVariationGroupes::$table_name ."` as v  ON  p.variations_group_id = v.id
			". self::getWhereSqlParts($filters)
		);
		
		$ids = array_column((array)$ids, 'id');
		
		return $ids;

    }
	
	
	public static function update( int $item_id, array $data): bool { 
	

		return parent::update( $item_id, $data);
	}
	
	
	public static function getWhereSqlParts(array $filters = []): string {
		
		$db_cols = self::getCurrentColumnsNames();
		
		$sql_parts_array = [];

		if( in_array("only_deleted", array_keys($filters)) ){
            $sql_parts_array[] = "`deleted_at` IS NOT NULL";
        }else{
            $sql_parts_array[] = "`deleted_at` IS NULL";
        }
		
		forEach ($filters as $k => $v) {
			
			if ($k == 'category_id') {
				
				if ( !empty($v) ) {
					$sql_parts_array[] = ' p.category_id = '. (int)$v .' ';
				}
				
			}
			else if ($k == 'in_stock' || $k == 'only_negative') {
				if (!empty($v)) {
					$wh_id = (int)($_POST['warehouse_id'] ?? 0);
					$sql_parts_array[] = ' p.id IN (
						SELECT product_id 
						FROM stock_balances 
						WHERE '. ($wh_id ? 'warehouse_id = '. $wh_id .' AND ' : '') .'qty '. ($k == 'in_stock' ? '>' : '<') .' 0
					) ';
				}
			}
			
			else if ($k == 'search') {
				
				$search = \Helpers\Processing\StringData::safeString($v);
				$attributes_ids = array_column(\Models\Attributes::getList(0, 100, ['in_search' => 1]), 'id');

				if ( !empty($search) ) {
					
					$search = '"%'. $search .'%"';
					$searchArr = ['p.id LIKE '. $search, 'p.name LIKE '. $search];
					
					if (!empty($attributes_ids)) {
						$searchArr[] = ' p.`id` IN (
							SELECT `product_id`
							FROM `'. \Models\AttributesValues::$table_name .'` as av
							WHERE 
								av.attr_id IN ('. join(',', array_map('intval', $attributes_ids)) .') AND (
									av.`val` LIKE '. $search .'  OR  av.`val_ua` LIKE '. $search .'  OR  av.`val_en` LIKE '. $search .' 
								)
						) ';
					}
					
					$sql_parts_array[] = ' ( '. join(' OR ', $searchArr) .' ) ';
					
				}
				
			}
			else if ($k == 'ids') {
				
				$v = join(', ', array_values(array_unique(array_filter(array_map('intval', (array)$v)))));
				
				if ( !empty($v) ) {
				  $sql_parts_array[] = ' p.id IN ('. $v .') ';
				}
				
			}
			
			else if ($k == 'price_min') {  //TODO
				$sql_parts_array[] = ' p.source_price > ' . (int)$v . ' ';

			}
			else if ($k == 'price_max') { //TODO
				$sql_parts_array[] = ' p.source_price < ' . (int)$v . ' ';

			}
			
			else if ($k == 'balance_min') {
				$sql_parts_array[] = ' p.source_qnt >= ' . (int)$v . ' ';

			}
			else if ($k == 'balance_max') {
				$sql_parts_array[] = ' p.source_qnt <= ' . (int)$v . ' ';

			}
			
			else if ( ($k == 'empty_variations_group') && in_array('variations_group_id', $db_cols) ) {
				
				if ($v == 'on') {
					$v = '1';
				}
				
				if ( !empty($v) ) {
					$sql_parts_array[] = ' ( 
						v.name IS NULL  OR  
						v.name = "" OR 
						p.variations_group_id = 0 OR 
						p.variations_group_id = 0 
					) ';
				}
				
			}
			
			else if ( in_array($k, ['empty_description_ua']) ) {
				
				$k = str_replace('empty_', '', $k);
				
				if (in_array($k, $db_cols)) {
					
					if ($v == 'on') {
						$v = '1';
					}
					
					if ( !empty($v) ) {
						$sql_parts_array[] = ' ( p.'.$k.' = "" OR p.'.$k.' IS NULL ) ';
					}
					
				}
				
			}
			
			else if ($k == 'no_photo') {
				
				if ($v == 'on') {
					$v = '1';
				}
				
				if ( !empty($v) ) {
					$sql_parts_array[] = ' ( p.img1 = "" OR p.img1 IS NULL ) ';
				}
				
			}
			
			
			else if ($k == 'attr_value'){
				
				if ( !empty($v) ) {
					
					$attr_id_filter = '';
					
					if ( isset( $filters['attr_id'] ) && !empty( $filters['attr_id'] ) ) {
						$attr_id_filter = 'attr_id = '. (int) $filters['attr_id'] .' AND ';
					}
					
					$sql_parts_array[] = ' p.`id` IN (
						SELECT `product_id`
						FROM `'. \Models\AttributesValues::$table_name .'` 
						WHERE 
							'. $attr_id_filter .' (
								`val` LIKE "%'. \Helpers\Processing\StringData::safeString($v) .'%"  OR  `val_ua` LIKE "%'. \Helpers\Processing\StringData::safeString($v) .'%"  OR  `val_en` LIKE "%'. \Helpers\Processing\StringData::safeString($v) .'%" 
							)
						) 
					';
				}
				
			}
			
			
			else {
				
				if ( in_array($k, $db_cols) ) {
					
					$sql_parts_array[] = 'p.'. static::filterSql($k, $v);
					
				}
				
			}
		}
		if(!isset($filters["type_show"]) || $filters["type_show"] != "all_products"){
			$sql_parts_array[] = "(p.price > 0 or p.source_price > 0)";  
		}  
		//------------------------
		$sql_where = '';
		if ( !empty($sql_parts_array) ) {
			$sql_where = ' WHERE '. join(' AND ', $sql_parts_array);
		}
		
		
		return $sql_where;
		
	}


	public static function findProductsByNameAndAttributesSQL($name, $attributes = []) {
	    global $SQL;

	    if (empty($attributes)) {
	        return false;
	    }

	    $escape = function($str) use ($SQL) {
	        return $SQL->escape($str);
	    };

	    $escapedName = $escape(mb_strtolower($name, 'UTF-8'));

	    $conditions = [];
	    foreach ($attributes as $attrId => $value) {
	        $safeVal = $escape(mb_strtolower($value, 'UTF-8'));
	        $safeAttrId = (int)$attrId;
	        $conditions[] = "(pav.attr_id = {$safeAttrId} AND LOWER(pav.val) = '{$safeVal}')";
	    }

	    $orConditions = implode(" OR ", $conditions);
	    $attrCount = count($attributes);

	    $query = "
	        SELECT p.*
	        FROM products_attribute_values pav
	        JOIN products p ON p.id = pav.product_id
	        WHERE LOWER(p.name) = '{$escapedName}'
	          AND ({$orConditions})
	        GROUP BY pav.product_id
	        HAVING COUNT(DISTINCT pav.attr_id) = {$attrCount}
	    ";

	    return $SQL->getFirstResult($query);
	}


}
