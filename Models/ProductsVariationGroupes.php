<?php

namespace Models;

class ProductsVariationGroupes extends _Base_ {
	
	public static string $table_name      = 'products_variation_groupes';
	public static string $default_sorting = 'vgr.name';
	public static string $table_alias = '`vgr`';


	public static function getList(int $start = 0, int $num = 0, array $filters = []): array {
    
        global $SQL;
		
		
		//------------------------
        $limit = '';
        if ($num > 0) {
            $limit = " LIMIT ". $start .", ". $num ." ";
        }
		
		
		$query = "
			SELECT 
				vgr.*, 
				COUNT(p.id) as pr_count, 
				MAX(p.img1) as image
			FROM `". self::$table_name ."` ". self::$table_alias ." 
			LEFT JOIN `". \Models\Products::$table_name ."` p ON p.variations_group_id = vgr.id
			". self::getWhereSqlParts($filters) ."
			GROUP BY vgr.id
			". self::getSqlPart_havingCount($filters) ."
			ORDER BY ". self::$default_sorting ." 
			". $limit ."
		";

		
		//------------------------
		return $SQL->getAllResults($query);
		
		
    }
	
	public static function getListIds( array $filters = [] ): array {
		
        global $SQL;
		
		$query = "
			SELECT 
				vgr.id as id, 
				COUNT(p.id) as pr_count
			FROM `". self::$table_name ."` ". self::$table_alias ." 
			LEFT JOIN `". \Models\Products::$table_name ."` p ON p.variations_group_id = vgr.id
			". self::getWhereSqlParts($filters) ."
			GROUP BY vgr.id
			". self::getSqlPart_havingCount($filters) ."
		";
		
		
		$ids = $SQL->getAllResults($query);
		
		$ids = array_column((array)$ids, 'id');
		
		return $ids;
		
    }
	
	
	private static function getSqlPart_havingCount( array $filters = [] )
    {
		$having_sql_part = '';
		
		if ( isSet($filters['no_products']) && !empty($filters['no_products']) ) {
			
			$v = $filters['no_products'];
			
			if ($v == 'on') {
				$v = '1';
			}
			if ( !empty($v) ) {
				$having_sql_part = ' HAVING pr_count = 0 ';
			}
			
		}
		else if ( isSet($filters['one_product']) && !empty($filters['one_product']) ) {
			
			$v = $filters['one_product'];
			
			if ($v == 'on') {
				$v = '1';
			}
			if ( !empty($v) ) {
				$having_sql_part = ' HAVING pr_count = 1 ';
			}
			
		}
		
		return $having_sql_part;
		
    }
	
	public static function getWhereSqlParts(array $filters = []): string {
		
		$db_cols = self::getCurrentColumnsNames();
		
		unSet($filters['action']);
		unSet($filters['limit']);
		unSet($filters['offset']);
		
		
		$sql_parts_array = [];
		
		forEach ($filters as $k => $v) {
			
			if ($k == 'search') {
				
				$search = \Helpers\Processing\StringData::safeString($v);
				
				if ( !empty($search) ) {
					
					$search = '"%'. $search .'%"';
					
					$searchArr[] = 'vgr.name LIKE '.$search;
					$searchArr[] = 'vgr.name_en LIKE '.$search;
					$searchArr[] = 'vgr.description LIKE '.$search;
					$searchArr[] = 'vgr.description_en LIKE '.$search;
					
					$sql_parts_array[] = ' ( '. join(' OR ', $searchArr) .' ) ';
					
				}
				
			}
			
			else if ($k == 'no_products') {
				continue;
			}
			
			else if ($k == 'ids') {
				
				$v = join(', ', array_filter(array_map('intval', (array)$v)));
				
				if ( !empty($v) ) {
				  $sql_parts_array[] = ' vgr.id IN ('. $v .') ';
				}
				
			}
			
			else if ($k == 'only_in_export') {
				
				if ($v == 'on') {
					$v = '1';
				}
				if ( !empty($v) ) {
					$sql_parts_array[] = ' p.in_export = '. (int)$v .' ';
				}
				
			}
			
			else if ( in_array($k, [
				'empty_attr_id_1', 
				'empty_attr_id_2', 
				'empty_attr_id_3'])
				) {
				
				$k = str_replace('empty_', '', $k);
				
				if (in_array($k, $db_cols)) {
					
					if ($v == 'on') {
						$v = '1';
					}
					
					if ( !empty($v) ) {
						$sql_parts_array[] = ' ( vgr.'.$k.' = "" OR vgr.'.$k.' = 0 ) ';
					}
					
				}
				
				
			}
			
			else {
				
				if ( in_array($k, $db_cols) ) {
					
					$sql_parts_array[] = 'vgr.'. static::filterSql($k, $v);
					
				}
				
			}
			
		}
		
		//------------------------
		$sql_where = '';
		if ( !empty($sql_parts_array) ) {
			$sql_where = ' WHERE '. join(' AND ', $sql_parts_array);
		}
		
		return $sql_where;
		
	}


}