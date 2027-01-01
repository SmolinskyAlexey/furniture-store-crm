<?php

namespace Models;

class _Base_ {

	// Операторы фильтров getList/getNumRecords/getListIds (в вызовах проекта: 'in', 'IN', 'LIKE', '='; регистр не важен)
	protected const FILTER_OPERATORS = ['=', 'LIKE', 'IN'];

	protected static $db_columns = [];
	
    protected static $default_sort_col = 'id';
    protected static $default_sort_dir = 'DESC';
    public static string $default_sorting = 'id DESC';
	
	public static string $table_name  = '_xxx_';
	public static string $table_alias = '';
	
	public static string $owner_type  = '_xxx_';
	
    public static $namesCache = [];
	
	
	//------------------------------
    public const INT_KEYS = [];
    public const FLOAT_KEYS = [];
    public const CHECKBOX_KEYS = [];
    public const DATE_KEYS = [];
    public const DATETIME_KEYS = [];
    public const STRING_KEYS = [];
    /** Колонки с датой и временем, которые фильтруются по дню */
    public const DAY_FILTER_KEYS = [];
    public const TEXT_KEYS = [];
    public const ENUM_KEYS = [];
	
    public const SEARCH_KEYS = [];


	//------------------------------
	
	
    public static function getDbColumnsNames(): array {
        global $SQL;

        $items = $SQL->getAllResults("
            SELECT COLUMN_NAME as col 
			FROM INFORMATION_SCHEMA.COLUMNS 
			WHERE TABLE_NAME = '" . static::$table_name . "'
		");


        $res = [];
        forEach ($items as $item) {
            $res[$item['col']] = $item['col'];
        }

        return $res;
    }

    public static function getCurrentColumnsNames(): array {
        if (!isSet(static::$db_columns[static::$table_name])) {
            static::$db_columns[static::$table_name] = static::getDbColumnsNames();
        }

        return static::$db_columns[static::$table_name];
    }


	/** Одно условие фильтра: значение или ['operator' => ..., 'value' => ...]; чужие колонки пропускаются */
	protected static function filterSql($field, $value): string {

		if (is_array($value) && isset($value['operator'], $value['value'])) {

			// Имя колонки и значения подставляются в SQL, поэтому проверяем и экранируем их здесь
			if (!is_string($value['operator'])) {
				throw new \InvalidArgumentException('Invalid filter operator');
			}
			$col      = static::sqlColumn($field);
			// Строгий белый список: в SQL попадает только значение из константы, а не пользовательская строка
			$index = array_search(strtoupper($value['operator']), static::FILTER_OPERATORS, true);
			if ($index === false) {
				throw new \InvalidArgumentException('Unsupported filter operator');
			}
			$operator = static::FILTER_OPERATORS[$index];
			$val      = $value['value'];

			if ($operator !== 'IN') {
				return "`$col` $operator '" . static::sqlValue($val) . "'";
			}
			if (is_array($val)) {
				$val = '(' . implode(',', array_map(fn($v) => "'" . static::sqlValue($v) . "'", $val)) . ')';
			}
			else if (!is_string($val) || !preg_match('/^\(\s*\d+(\s*,\s*\d+)*\s*\)$/', $val)) {
				// допускается только готовый числовой список вида (1,2,3)
				throw new \InvalidArgumentException('IN filter value must be an array');
			}
			return "`$col` IN $val";
		}

		if (!in_array($field, static::getCurrentColumnsNames())) {
			return '';
		}
		$col = in_array($field, static::DAY_FILTER_KEYS, true) ? "DATE(`$field`)" : "`$field`";
		return $col . " = '" . static::sqlValue($value ?? '') . "'";
	}

	/** Дополнительные условия поиска (например, по товарам документа); $search уже экранирован и в кавычках */
	protected static function searchExtra(string $search): array {
		return [];
	}

	public static function getWhereSqlParts(array $filters = []): string {
		
		/*
			$filters = [
				'status' => 'active',
				'name' => ['operator' => 'LIKE', 'value' => '%test%'],
				'id' => ['operator' => 'IN', 'value' => [1, 2, 3]],
			];
			модель::getWhereSqlParts($filters)
		*/
		
		$db_cols = static::getCurrentColumnsNames();
		
		$sql_parts_array = [];
		
		if (in_array('isMarkedForDeletion', $db_cols)) {
			$sql_parts_array[] = ' `isMarkedForDeletion` = 0 ';
		}
		
		// поиск
		if ( ( !empty(static::SEARCH_KEYS) || !empty(static::STRING_KEYS) ) && !empty($filters['search']) ) {
			$search = is_scalar($filters['search']) ? \Helpers\Processing\StringData::safeString($filters['search']) : '';
			
			if ( !empty($search) ) {
				
				$search = '"%'. $search .'%"';
				$searchArr = [];
				
                if(!empty(static::SEARCH_KEYS)){
    				foreach (static::SEARCH_KEYS as $k) {
    					$searchArr[] = '`'.$k.'` LIKE '.$search;
    				}
                }

                if(!empty(static::STRING_KEYS)){
    				foreach (static::STRING_KEYS as $k) {
                        $searchArr[] = '`'.$k.'` LIKE '.$search;
                    }
                }
				
				$sql_parts_array[] = ' ( '. join(' OR ', array_merge($searchArr, static::searchExtra($search))) .' ) ';
				
				unSet($searchArr);
				unSet($search);
				
			}
			unSet($filters['search']);
		}
		foreach ($filters as $field => $value) {
			$sql_part = static::filterSql($field, $value);
			if ($sql_part !== '') {
				$sql_parts_array[] = $sql_part;
			}
		}


		return (!empty($sql_parts_array) ? ' WHERE '. join(' AND ', $sql_parts_array) : '');
	}


	public static function getList(int $start = 0, int $num = 0, array $filters = []): array {
        global $SQL;

        $limit = '';

        if ($num > 0) {
            $limit = " LIMIT $start, $num";
        }
        return $SQL->getAllResults("
			SELECT * 
			FROM `". static::$table_name ."` ". static::$table_alias ."
			". static::getWhereSqlParts($filters) ." 
			ORDER BY `". static::$default_sort_col ."` ". static::$default_sort_dir ."   
			$limit
		");
    }
	
    public static function getListIds( array $filters = [] ): array {
        
		global $SQL;
		
		$ids = $SQL->getAllResults("
			SELECT `id` 
			FROM `". static::$table_name ."` ". static::$table_alias ." 
			". static::getWhereSqlParts($filters)
		);
		
		
		$ids = array_column((array)$ids, 'id');
		
		return $ids;

    }
	
	public static function getNumRecords(array $filters = array(), $fast_filter = ''): int {
        global $SQL;
		
		
        $num = 0;
        $res = $SQL->getFirstResult('
			SELECT COUNT(id) AS num 
			FROM `'. static::$table_name .'` '. static::$table_alias .' 
			'. static::getWhereSqlParts($filters) .' 
		');

        if ( !empty($res) ) {
            $num = (int)$res['num'];
        }
		
        return $num;
    }
	
    public static function checkItemByID(int $id): bool {
        global $SQL;

        $check_order = $SQL->getFirstResult('SELECT `id` FROM `' . static::$table_name . '` WHERE `id` = ' . $id);

        if (!empty($check_order)) {
            unset($check_order);

            // проверка пройдена!
            return true;
        }


        // запись по ИД не найдена!
        return false;
    }
	
    public static function getItemId(array $conditions, $exactMatch = TRUE, $orderBy_part = 'ORDER BY id DESC'): int {
        global $SQL;

        $where_part = static::sqlWhere($conditions, $exactMatch);

        $id = (int)$SQL->getFirstResult('SELECT id FROM `'. static::$table_name .'` WHERE '. $where_part .' '. $orderBy_part .' LIMIT 1', ['id'=>0])['id'];
		
        return $id;
    }
	
    public static function getItemIdByTechName($tech_name = ''): int {
        
		global $SQL;
		
		$id = (int)$SQL->getFirstResult('SELECT `id` FROM `'. static::$table_name .'` WHERE '."`tech_name` = '". static::sqlValue((string)$tech_name) ."'".' LIMIT 1', ['id'=>0])['id'];
		
		return $id;
    }

    public static function getNameById(int $id, $nameKey='name') {
        global $SQL;
        
        $name = $SQL->getFirstResult('SELECT `name` FROM `'. static::$table_name .'` WHERE id = '. $id,  [$nameKey=>''])[$nameKey];
        
        return $name;
    }
	
    public static function getColumnValue($col_name, array $conditions, $exactMatch = TRUE, $default_value = null, $orderBy_part = 'ORDER BY id DESC') {
        global $SQL;
        
		$col_name_is_array = is_array($col_name);

        if ($col_name_is_array) {
            $col_name = implode('`,`', array_map([static::class, 'sqlColumn'], $col_name));
        }
		else if (!is_string($col_name)) {
            return $default_value;
        }
		else {
            static::sqlColumn($col_name);
        }

        $where_part = static::sqlWhere($conditions, $exactMatch);
        
        $value = $default_value;
        $item  = $SQL->getFirstResult('SELECT `' . $col_name . '` FROM `' . static::$table_name . '` WHERE ' . $where_part . ' ' . $orderBy_part . ' LIMIT 1');
        if (!empty($item)) {
            if ($col_name_is_array) {
                $value = $item;
            }
			else if (isSet($item[$col_name])) {
                $value = $item[$col_name];
            }
        }

        return $value;
    }
	
    public static function getShortInfo(int $id, $defaultValue = NULL) {
        global $SQL;

        $item = $SQL->getFirstResult('SELECT * FROM `' . static::$table_name . '` WHERE id = ' . (int)$id, $defaultValue);

        return $item;
    }
	
    public static function getFullInfo(int $id, $defaultValue=NULL) {
        global $SQL;

        return $SQL->getFirstResult("SELECT * FROM `".static::$table_name."` WHERE id = ".(int)$id,  $defaultValue);
    }

    public static function getFullInfoCustom(array $conditions, $exactMatch=TRUE) {
        global $SQL; 

        $where_part = static::sqlWhere($conditions, $exactMatch);

        $item = $SQL->getFirstResult("SELECT * FROM `".static::$table_name."` WHERE $where_part ORDER BY id DESC");
		
        return $item;
    }


    /**
     * WHERE из пар колонка => значение (AND). Значения передаются сырыми и экранируются здесь один раз;
     * NULL сравнивается как пустая строка (как было до экранирования). LIKE-шаблоны % и _ не экранируются.
     */
    protected static function sqlWhere(array $conditions, $exactMatch = TRUE): string {
        $parts = [];
        foreach ($conditions as $key => $value) {
            $value = static::sqlValue($value ?? '');
            $parts[] = '`' . static::sqlColumn($key) . '`' . ($exactMatch ? " = '" . $value . "'" : " LIKE '%" . $value . "%'");
        }
        return implode(' AND ', $parts);
    }

    /**
     * Имя колонки подставляется в SQL: допускаем только буквы, цифры и подчёркивание.
     */
    protected static function sqlColumn($key): string {
        if (!is_string($key) || !preg_match('/^[A-Za-z0-9_]+$/', $key)) {
            throw new \InvalidArgumentException('Invalid column name');
        }
        return $key;
    }

    /**
     * Значение для SQL в одинарных кавычках: экранируем, массивы и объекты отклоняем.
     */
    protected static function sqlValue($value): string {
        global $SQL;
        if (!is_scalar($value)) {
            throw new \InvalidArgumentException('Invalid value for column');
        }
        return (string)$SQL->escape((string)$value);
    }

    /**
     * Вставка строки.
     * Контракт: значения передаются сырыми (без $SQL->escape()), экранирование выполняет модель.
     * Предварительно экранированное значение будет экранировано повторно.
     */
    public static function insert(array $data) {
        global $SQL;

        $sql_columns = '';
        $sql_values = '';

        foreach ($data as $key => $value) {
            if (!empty($key)) {
                if (!empty($sql_columns)) {
                    $sql_columns .= ',';
                }
                if (!empty($sql_values)) {
                    $sql_values .= ',';
                }
                if($key == "errors") {
                    $value = substr($value, 0, 256);
                }
                $sql_columns .= " `" . static::sqlColumn($key) . "`";
                if( !is_null($value)){
                    $sql_values .= " '" . static::sqlValue($value) . "'";
                }else{
                    $sql_values .= " NULL";
                }
            }
        }

        if (!empty($sql_values) && !empty($sql_columns)) {

            try {
                $result = $SQL->myQuery("INSERT INTO `". static::$table_name ."` ($sql_columns) VALUES ($sql_values)");
            } catch (\Exception $e) {
                \System\Response::showJSONError( "Не удалось добавить запись в таблицу ". static::$table_name .". ".$e->getMessage() );
            }
            
            $id = ($result[0]??0);
            
            
            return $id;
            
        }
        
		return false;
		
    }

    /**
     * Удаление по условиям (колонка => значение).
     * Контракт: значения передаются сырыми (без $SQL->escape()), экранирование выполняет модель.
     * Предварительно экранированное значение будет экранировано повторно.
     */
    public static function delete(array $where) {
        global $SQL;

        $sql_part = '';

        foreach ($where as $key => $value) {
            if (!empty($key) && (!empty($value) || $value === 0)) {
                if (!empty($sql_part)) {
                    $sql_part .= ' AND';
                }
                $sql_part .= " `" . static::sqlColumn($key) . "` = '" . static::sqlValue($value) . "'";
            }
        }

        if (!empty($sql_part)) {
            $elements = $SQL->getAllResults("SELECT * FROM `".static::$table_name."` WHERE $sql_part");
            if (!empty($elements)) {
                foreach ($elements as $element) {
                    if (isset($element['ID'])) {
                        $id = $element['ID'];
                        $id_sql = ' ID = '.$id;
                    }
                    else {
                        $id = $element['id'];
                        $id_sql = ' id = '.$id;
                    }

                    $SQL->myQuery("DELETE FROM `".static::$table_name."` WHERE $id_sql");
                }
            }
        }
    }

    /**
     * Обновление строки по id.
     * Контракт: значения передаются сырыми (без $SQL->escape()), экранирование выполняет модель.
     * Предварительно экранированное значение будет экранировано повторно.
     */
    public static function update(int $item_id, array $data): bool {
        global $SQL;

        if ($item_id < 1) {
            return false;
        }

        $sql_part = '';

        foreach ($data as $key => $value) {
            if (!empty($key) ) {
                if (!empty($sql_part)) {
                    $sql_part .= ',';
                }

                if (is_null($value)) {
                    $sql_part .= " `" . static::sqlColumn($key) . "` = NULL";
                }
                else {
                    $sql_part .= " `" . static::sqlColumn($key) . "` = '" . static::sqlValue($value) . "'";
                }
            }
        }

        if (!empty($sql_part)) {
            try {
                $result = $SQL->myQuery("UPDATE `". static::$table_name ."` SET $sql_part WHERE id = $item_id");
            } catch (\Exception $e) {
                \System\Response::showJSONError( "Не удалось обновить запись в таблице ". static::$table_name .". ".$e->getMessage() );
            }
            return $result;
        }
        else {
            return false;
        }
    }

    /**
     * Обновление по произвольным условиям.
     * Контракт: значения передаются сырыми (без $SQL->escape()), экранирование выполняет модель.
     * Предварительно экранированное значение будет экранировано повторно.
     */
    public static function customUpdate(array $values, array $cond_arr) {
        global $SQL;

        $sql_part = '';
        $where_part = '';

        foreach ($cond_arr as $key => $value) {
            if (!empty($key)) {
                if (!empty($where_part)) {
                    $where_part .= ' AND ';
                }

                $where_part .= " `" . static::sqlColumn($key) . "` = '" . static::sqlValue($value) . "'";
            }
        }

        $items = $SQL->getAllResults('SELECT * FROM `'.static::$table_name."` WHERE $where_part");

        if (!empty($items)) {
            $last_result = true;
            $original_values = $values;
            foreach ($items as $item) {
                $values = $original_values;

                foreach ($values as $key => $value) {
                    if (!empty($key)) {
                        if (!empty($sql_part)) {
                            $sql_part .= ',';
                        }

                        $sql_part .= " `" . static::sqlColumn($key) . "` = '" . static::sqlValue($value) . "'";
                    }
                }

                if (!empty($sql_part)) {
                    try {
                        $last_result = $SQL->myQuery("UPDATE `".static::$table_name."` SET $sql_part WHERE id = $item[id]");
                    } catch (\Exception $e) {
                        \System\Response::showJSONError( "Не удалось обновить запись в таблице ". static::$table_name .". ".$e->getMessage() );
                    }
                } else {
                    $last_result = false;
                }
            }

            return $last_result;
        } else {
            return false;
        }
    }
	

    public static function getNameWithLangById($item_id = 0){//только для name, name_en, name_ua
        $objectInfo = self::getFullInfo($item_id);
        $currentLang = \System\Lang::$currentLang;
        $suffix = "_".$currentLang;
        return isset($objectInfo["name".$suffix]) ? ( !empty($objectInfo["name".$suffix]) ? $objectInfo["name".$suffix] : $objectInfo["name"] ?? \System\Lang::getText("unknown") ) : \System\Lang::getText("unknown"); 
    }


}