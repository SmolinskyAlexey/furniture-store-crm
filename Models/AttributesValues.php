<?php

namespace Models;

class AttributesValues extends _Base_
{
	public static string $table_name = 'products_attribute_values';
    
	public static function insertOrUpdate( int $product_id = 0, int $attr_id = 0, $val = '' )
    {
        global $SQL;
		
		
		// Некорректное значение отклоняем, существующее не трогаем
		if (!self::isValidValue($val)) {
			throw new \InvalidArgumentException('Attribute value must be a scalar');
		}
        return $SQL->myQuery('
			INSERT INTO `'. self::$table_name .'` (product_id, attr_id, val) 
			VALUES ('. $product_id .', '. $attr_id . ', "' . $SQL->escape((string)$val) . '") 
			ON DUPLICATE KEY UPDATE val = VALUES(val);
        ');
        
    }
	
	
	/**
	 * Имя колонки со значением подставляется в SQL, поэтому допускаем только известные колонки.
	 */
	private static function valueColumn($valueKey): string
	{
		if (!in_array($valueKey, ['val', 'val_ua', 'val_en'], true)) {
			throw new \InvalidArgumentException('Unknown attribute value column');
		}
		return $valueKey;
	}

	/**
	 * Значение атрибута: строка, число или bool (массивы, объекты и null недопустимы).
	 */
	public static function isValidValue($val): bool
	{
		return is_scalar($val);
	}


	public static function getValueByProduct( int $product_id = 0, int $attr_id = 0, $valueKey = 'val' )
    {
        global $SQL;
		$valueKey = self::valueColumn($valueKey);
		
        $val = $SQL->getFirstResult('
			SELECT IF(`'. $valueKey .'` IS NOT NULL AND `'. $valueKey .'` != "", `'. $valueKey .'`, `val`) as `val`
			FROM `'. self::$table_name .'` 
			WHERE 
				`product_id` = '. $product_id .' AND 
				`attr_id` = '. $attr_id . '
			LIMIT 1
        ',  ['val'=>''])['val'];
        
        return $val;
    }
	
	
	public static function getValuesByAttr( int $attr_id = 0, $valueKey = 'val' ): array {
        global $SQL;
		$valueKey = self::valueColumn($valueKey);
		
        $query = '
			SELECT IF(`'. $valueKey .'` IS NOT NULL AND `'. $valueKey .'` != "", `'. $valueKey .'`, `val`) as `val`
			FROM `'. self::$table_name .'` 
			WHERE 
				`attr_id` = '. $attr_id . '
			GROUP BY val
			ORDER BY val
        ';
        
        $res = $SQL->getAllResults($query);
		
		$attributeValues = [];
		foreach ($res as $row) {
			if ( !empty($row['val']) ) {
				$attributeValues[] = $row['val'];
			}
		}
		
		return $attributeValues;
    }

    public static function getValuesByAttrAutocomplete( int $attr_id = 0, $valueKey = 'val', $valueSearch = '' ): array {
        global $SQL;
		$valueKey = self::valueColumn($valueKey);
		
        $query = '
			SELECT IF(`'. $valueKey .'` IS NOT NULL AND `'. $valueKey .'` != "", `'. $valueKey .'`, `val`) as `val`
			FROM `'. self::$table_name .'` 
			WHERE 
				`attr_id` = '. $attr_id . ' AND `val` LIKE "%'.$SQL->escape($valueSearch).'%"
			GROUP BY val
			ORDER BY val
        ';
        
        $res = $SQL->getAllResults($query);
		
		$attributeValues = [];
		foreach ($res as $row) {
			if ( !empty($row['val']) ) {
				$attributeValues[] = $row['val'];
			}
		}
		
		return $attributeValues;
    }
	
	
	
	
	
	
	
}
