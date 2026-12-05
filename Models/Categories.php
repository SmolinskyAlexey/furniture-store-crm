<?php

namespace Models;

class Categories extends _Base_
{
    public static string $table_name = 'categories';
    public static string $owner_type = 'categories';
	
    public static string $default_sorting = 'parent_id,name ';
	
    protected static $default_sort_col = 'id';
    protected static $default_sort_dir = 'ASC';
    
	public const SEARCH_KEYS = [ 
		'id',
		'name',
	];
	
	
	
	
	
	public static function getCategoriesWithProducts($offset = 0, $limit = 0, array $filters = []): array {
        
        $result = [];
		
		$categories = self::getList($offset, $limit, $filters);
		
		foreach ($categories as $c) {
			
			$category_id  = $c['id'];
			$categoryName = ($c['name']??'-');
			
			if ( !empty($c['parent_id1']) ) {
				
				$category_id  = $c['parent_id'];
				$category     = (array)self::getColumnValue( ['name', 'parent_id'], [ 'id' => $category_id ]);
				$categoryName = ($category['name']??'-');
				
				if ( !empty($category['parent_id']) ) {
					
					$category_id  = $category['parent_id'];
					$category     = (array)self::getColumnValue( ['name', 'parent_id'], [ 'id' => $category_id ]);
					$categoryName = ($category['name']??'-');
					
					if ( !empty($category['parent_id']) ) {
						$category_id  = $category['parent_id'];
						$category     = (array)self::getColumnValue( ['name', 'parent_id'], [ 'id' => $category_id ]);
						$categoryName = ($category['name']??'-');
					}
					
				}
				
			}
			
			
			$i = \Models\Products::getNumRecords(['category_id'=>$category_id]);
			if ( !empty($i) ) {
				
				$result[] = [
					'id'      => $category_id,
					'title'   => $categoryName.' ('.$i.')',
					'name'    => self::getColumnValue('name', ['id' => $category_id]),
				];
				
			}
			
		}

        return $result;
    }

	
	public static function getList(int $start = 0, int $num = 0, array $filters = []): array {
        
		global $SQL;

        $limit = '';

        if ($num > 0) {
            $limit = " LIMIT $start, $num";
        }

        return $SQL->getAllResults("SELECT * FROM `". self::$table_name ."`  ". self::getWhereSqlParts($filters) ." ORDER BY parent_id,`name`   $limit");
    }

	public static function getWhereSqlParts(array $filters = []): string {
		
		$db_cols = self::getCurrentColumnsNames();
		
		$sql_parts = [];

		forEach ($filters as $k => $v) {
			
			if ($k == 'search') {
				
				$search = ($v);
				
				if ( !empty($search) ) {
					
					$search = '"%'. $search .'%"';
					
					$searchArr = [];
					$searchArr[] = '`id`  LIKE '.$search;
					$searchArr[] = '`name`  LIKE '.$search;
					$searchArr[] = '`parent_id`    LIKE '.$search;
					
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

	

	
	

	public static function getFullInfo(int $id, $defaultValue=NULL)
    {
        global $SQL;

        return $SQL->getFirstResult("
			SELECT 
				* 
			FROM `".self::$table_name."` AS c 
			WHERE id = ".(int)$id,  
			$defaultValue
		);
    }



}