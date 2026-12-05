<?php

namespace Models;

class Attributes extends _Base_
{
	public static string $table_name = 'attributes';
    public static string $default_sorting = 'title ASC';
    	
    public static function getList(int $start = 0, int $num = 0, array $filters = []):array
    {
        global $SQL;

        $limit = '';

        if ($num > 0) {
            $limit = " LIMIT $start, $num";
        }
        $query = "SELECT `". self::$table_name ."`.*, COUNT(p.id) as pr_count FROM `". self::$table_name ."`  
        LEFT JOIN `". \Models\AttributesValues::$table_name ."` p ON p.attr_id = `". self::$table_name ."`.id ". self::getWhereSqlParts($filters) ."
        GROUP BY  `". self::$table_name ."`.id 
        ORDER BY id   $limit";

        return $SQL->getAllResults($query);
    }

	public static function getWhereSqlParts(array $filters = []): string {
		
		$db_cols = self::getCurrentColumnsNames();
		
		$sql_parts = [];

		forEach ($filters as $k => $v) {
			
			if ($k == 'search') {
				
				$search = safeString($v);
				
				if ( !empty($search) ) {
					
					$search = '"%'. $search .'%"';
					
					$searchArr = [];
					$searchArr[] = 'title  LIKE '.$search;
					
					$sql_parts[] = ' ( '. join(' OR ', $searchArr) .' ) ';
					
				}
				
			}
			else if ($k == 'ids'){
				
				$v = join(', ', getArrayWithIDs($v));
				
				if ( !empty($v) ) {
					$sql_parts[] = ' id IN ('. $v .') ';
				}
				
			}
			else {
				
				if ( in_array($k, $db_cols) ) {
					$sql_parts[] = ' `'. $k ."` = '" . $v . "' ";
				}
				
			}
			
		}
		
		
		
		//------------------------
		$sql_where = '';
		if ( !empty($sql_parts) ) {
			$sql_where = ' WHERE '. join(' AND ', $sql_parts);
		}

		return $sql_where;
		
	}

	
	
	
    public static function getNameById(int $id, $nameKey='title') {
        global $SQL;
        
		if (isSet(self::$namesCache[$id.$nameKey])) {
			return self::$namesCache[$id.$nameKey];
		}
		
        $name = $SQL->getFirstResult('
			SELECT 
				IF(`'. $nameKey .'` IS NOT NULL AND `'. $nameKey .'` != "", `'. $nameKey .'`, `title`) as `title` 
			FROM `' . self::$table_name . '` 
			WHERE id = '. $id,  
			['title' => '']
		)['title'];
        
		self::$namesCache[$id.$nameKey] = $name;
		
        return $name;
    }
	
	
	
	
	public static function getAttributesForProduct($productId = null){
		global $SQL;
		
        return $SQL->getAllResults("
			SELECT 
			    attributes.title AS attribute_name,
			    products_attribute_values.val AS attribute_value
			FROM 
			    products_attribute_values
			JOIN 
			    attributes ON attributes.id = products_attribute_values.attr_id AND products_attribute_values.val != ''
			WHERE 
			    products_attribute_values.product_id = {$productId}
		");
	}
	
}
