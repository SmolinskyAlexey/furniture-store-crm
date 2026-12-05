<?php
namespace Helpers\Processing;

class StringData
{


	
	
	
	
	
    /** functions.php - safeString **/
    public static function safeString($data, $limit = 0, $noTags = TRUE) {
    
        if (is_array($data)) {
            return $data;
        }

        $search = array("\\\\", "\\0", "\\n", "\\r", "\Z", "\'", '\"', '"', "'");
        $replace = array("\\", "\0", "\n", "\r", "\x1a", "'", '"', '&quot;', '&#039;');
        $data = str_replace($search, $replace, trim(''.$data));

        $search = array("\\\\", "\\0", "\\n", "\\r", "\Z", "\'", '\"');
        $replace = array("\\", "\0", "\n", "\r", "\x1a", "'", '"');
        $data = str_replace($search, $replace, trim($data));

        $data = trim( str_replace('\\', '', trim($data)) );

        if ($limit > 0) {
            $data = substr($data, 0, $limit);
        }

        if ($noTags != FALSE) {
            $data = strip_tags($data);
        }
        return trim($data);
    }
	
	public static function pagination($items_per_page, $total_items, $current_page) {
	
		$current_page = intval($current_page);
		$num_pages = ceil(($total_items / $items_per_page));
		if (empty($current_page) || $current_page < 1) {
			$current_page = 1;
		}

		if ($current_page > $num_pages && $num_pages > 0) {
			$current_page = $num_pages;
		}

		$num_from = (($current_page * $items_per_page) - $items_per_page);


		$result = array(
			'db' => array(
				'start' => $num_from
			)
		);

		if ($current_page > 1) {
			$result['pages']['previous'] = ($current_page - 1);
		}
		$result['pages']['current'] = $current_page;
		if ($current_page < $num_pages) {
			$result['pages']['next'] = ($current_page + 1);
		}

		return $result;
	}
	
	
	
	


	
	
	
    /** functions.php - cancelSafeString **/
    public static function cancelSafeString(string $string)
    {
        $search = ['&quot;', '&#039;'];
        $replace = ['"', "'"];

        $string = str_replace($search, $replace, trim(''.$string));

        return trim($string);
    }

    /** functions.php - translit **/
    public static function translit(string $str)
    {
        $translit = array(
            "А" => "a", "Б" => "b", "В" => "v", "Г" => "g", "Д" => "d", "Е" => "e", "Ё" => "e", "Ж" => "zh", "З" => "z", "И" => "i", "Й" => "y", "К" => "k", "Л" => "l", "М" => "m", "Н" => "n", "О" => "o", "П" => "p", "Р" => "r", "С" => "s", "Т" => "t", "У" => "u", "Ф" => "f", "Х" => "h", "Ц" => "ts", "Ч" => "ch", "Ш" => "sh", "Щ" => "shch", "Ъ" => "", "Ы" => "y", "Ь" => "", "Э" => "e", "Ю" => "yu", "Я" => "ya",
            "а" => "a", "б" => "b", "в" => "v", "г" => "g", "д" => "d", "е" => "e", "ё" => "e", "ж" => "zh", "з" => "z", "и" => "i", "й" => "y", "к" => "k", "л" => "l", "м" => "m", "н" => "n", "о" => "o", "п" => "p", "р" => "r", "с" => "s", "т" => "t", "у" => "u", "ф" => "f", "х" => "h", "ц" => "ts", "ч" => "ch", "ш" => "sh", "щ" => "shch", "ъ" => "", "ы" => "y", "ь" => "", "э" => "e", "ю" => "yu", "я" => "ya",
            "A" => "a", "B" => "b", "C" => "c", "D" => "d", "E" => "e", "F" => "f", "G" => "g", "H" => "h", "I" => "i", "J" => "j", "K" => "k", "L" => "l", "M" => "m", "N" => "n", "O" => "o", "P" => "p", "Q" => "q", "R" => "r", "S" => "s", "T" => "t", "U" => "u", "V" => "v", "W" => "w", "X" => "x", "Y" => "y", "Z" => "z"
        );
        $result = strtr(''.$str, $translit);
        $result = preg_replace("/[^a-zA-Z0-9_\.]/i", "-", $result);
        $result = preg_replace("/\-+/i", "-", $result);
        $result = preg_replace("/(^\-)|(\-$)/i", "", $result);
        return $result;
    }

    /** functions.php - prepareFileName **/
    public static function prepareFileName(string $filename)
    {
        $safe_name = strtolower(self::translit($filename));
        $safe_name = preg_replace('/[^A-zА-яЁё\d_\ \.\-]/', '', $safe_name);
		
        $safe_name = str_replace('/',  '-',  $safe_name);
        $safe_name = str_replace([" ", "'"], ['-', ''], $safe_name);

        return $safe_name;
    }





	
	
	
	
}