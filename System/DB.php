<?php

namespace System;

class DB
	{
	 // Query types
	 const OTHER   = 0;
	 const SELECT  = 1;
	 const INSERT  = 2;
	 const UPDATE  = 3;
	 const DELETE  = 4;
	 const REPLACE = 5;
	 
	 
	 public $SQLi;
	 public $DB_settings;
     
	 public $LastQuery;
	 public $QueryResult;
	 
	 
	 
	 
	 #=====================================================================================
	 public function __construct($DB_settings)
		{
		 $this->ConnectToDB($DB_settings);
		}

	 
	 
	 
	 #=====================================================================================
	 public function ConnectToDB($DB_settings)
		{
		 $DB_host = ((isSet($DB_settings['db_host']) AND !empty($DB_settings['db_host']))  ?  $DB_settings['db_host']       :  'localhost');
		 $DB_port = ((isSet($DB_settings['db_port']) AND !empty($DB_settings['db_port']))  ?  (int)$DB_settings['db_port']  :  NULL);
		 
		 
		 // Connect
		 //--------------------------------------------------------
		 $this->DB_settings = $DB_settings;
		 try {
			 $this->SQLi = new \MySQLi($DB_host,  $DB_settings['db_user'],  $DB_settings['db_pass'],  $DB_settings['db_name'],  $DB_port);
			}
		 catch (\mysqli_sql_exception $e) {
			 self::connectionFailed($e->getCode(), $e->getMessage());
			}
		 if ($this->SQLi->connect_errno) {
			 self::connectionFailed($this->SQLi->connect_errno, (string)$this->SQLi->connect_error);
			}
		 
		 
		 // Encoding & Charset
		 //--------------------------------------------------------
		 $this->SQLi->Select_DB($DB_settings['db_name']);
		 
		 $this->SQLi->Set_Charset('utf8mb4');
		 // Раньше SET NAMES utf8 откатывал соединение на 3-байтовый utf8 (эмодзи терялись). Коллация — как у всех таблиц.
		 $this->SQLi->Query('SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci');
		}
	 
	 
	 
	 // БД недоступна (например, сервер MySQL перезапускается): посетителю короткое сообщение и 503,
	 // подробности только в error.log. Раньше PHP показывал трассировку с путями сервера.
	 private static function connectionFailed($code, string $message): void
		{
		 error_log('[DB] connect failed (' . $code . '): ' . $message);
		 if (PHP_SAPI === 'cli') {
			 fwrite(STDERR, 'DB connect failed (' . $code . '): ' . $message . PHP_EOL);
			 exit(1);
			}
		 if (!headers_sent()) {
			 http_response_code(503);
			 header('Retry-After: 60');
			 header('Content-Type: text/html; charset=utf-8');
			}
		 echo 'База данных временно недоступна. Обновите страницу через минуту.';
		 exit;
		}
	 
	 
	 
	 #=====================================================================================
	 public function myQuery($query) // Сам запрос
		{
		 $this->LastQuery = Trim($query);
		 // echo $this->LastQuery.'<br/>';
		 
		 
		 // Выполняем запрос
		 // -------------------------------------------------------------------------------------------------------------------------
		 $this->QueryResult = $this->SQLi->Query($this->LastQuery);
		 
		 if ($this->QueryResult !== FALSE)
			{
			 // Определяем тип
			 // -------------------------------------------------------------------------------------------------------------------------
			 if      (Preg_Match('@^SELECT\s?@',   $this->LastQuery))   {$type = self::SELECT;}
			 else if (Preg_Match('@^INSERT\s?@',   $this->LastQuery))   {$type = self::INSERT;}
			 else if (Preg_Match('@^UPDATE\s?@',   $this->LastQuery))   {$type = self::UPDATE;}
			 else if (Preg_Match('@^DELETE\s?@',   $this->LastQuery))   {$type = self::DELETE;}
			 else if (Preg_Match('@^REPLACE\s?@',  $this->LastQuery))   {$type = self::REPLACE;}
			 else
				{
				 $type = self::OTHER;
				}
			 
			 
			 
			 // Возврат
			 // -------------------------------------------------------------------------------------------------------------------------
			 if (($type == self::UPDATE) OR ($type == self::DELETE) OR ($type == self::REPLACE))
				{
				 // Returns the number of rows affected by the last query.
				 return $this->SQLi->affected_rows;
				}
			 else if ($type == self::INSERT)
				{
				 // Returns Insert_ID and the number of rows affected by the last query.
				 return array(
					 $this->SQLi->insert_id,
					 $this->SQLi->affected_rows,
					);
				}
			 else
				{
				 // SELECT, OTHER
				 return $this->QueryResult;
				}
			}
		 return NULL;
		}
	 

	 
	 public function getAllResults($query, $FetchParams=MYSQLI_ASSOC) // Для forEach ($all as $item) {}
		{
		 $arr = array();
		 
		 $res = $this->myQuery($query);
		 
		 if (($res != NULL) AND $res !== FALSE)
			{
			 $QueryResult = $this->QueryResult;
			 

             if ($FetchParams == MYSQLI_ASSOC)
                {
                 while ($row = $QueryResult->Fetch_Assoc()) {
                     $arr[] = $row;
                    }
                }
             else if ($FetchParams == MYSQLI_NUM)
                {
                 while ($row = $QueryResult->Fetch_Row()) {
                     $arr[] = $row;
                    }
                }
             else
                {
                 while ($row = $QueryResult->Fetch_Object()) {
                     $arr[] = $row;
                    }
                }


			 
			 if (!empty($arr)) {
				 $this->FreeMemory();
				}
			}
		 
		 return $arr;
		}
	 
	 public function getFirstResult($query, $defaultValue=NULL) // Перв рез.  и значение по умолчанию.. 
		{
		 
		 $res = $this->getAllResults($query);
		 
		 if (!empty($res)) {
			 return $res[0];
			}
		 else {
			 return $defaultValue;
			}
		}
	 
	 
	 
	 
	 #=====================================================================================
	 public function FreeMemory()
		{
		 if (is_Object($this->QueryResult))
			{
			 // $this->QueryResult->Free();
			 
			 $this->QueryResult = FALSE;
			}
		}
	 
	 
	 
	 
	 
	 
	 #=====================================================================================
	 public function escape($value) {
		if (empty($value) && gettype($value) != "string") {return NULL;}
        return $this->SQLi->real_escape_string($value);
     }
	 public function SafeString($data, $limit=0, $noTags=TRUE)
		{
		 $search  = array("\\\\",  "\\0",  "\\n",  "\\r",  "\Z",    "\'",  '\"',  '"',       "'");
		 $replace = array("\\",    "\0",   "\n",   "\r",   "\x1a",  "'",   '"',   '&quot;',  '&#039;');
		 
		 $search  = array("\\\\",  "\\0",  "\\n",  "\\r",  "\Z",    "\'",  '\"');
		 $replace = array("\\",    "\0",   "\n",   "\r",   "\x1a",  "'",   '"');
		 
		 $data    = Str_Replace($search, $replace, Trim($data));
		 
		 
		 if ($limit > 0)
			{
			 $data = SubStr($data, 0, $limit);
			}
		 
		 if ($noTags != FALSE)
			{
			 $data = Strip_Tags($data);
			}
		 
		 
		 // $data = AddCSlashes($this->SQLi->Real_Escape_String($data), '%_');
		 $data = $this->SQLi->real_escape_string($data);
		 
		 return $data;
		 // $data = StripSlashes(StripCSlashes($data));
		 // $data = Str_Replace('\\',  '',  $data);
		}

	 



	 
	 #=====================================================================================

    /*
    $connection = @fsockopen($_ENV['DB_HOST'], $_ENV['DB_PORT'], $errno, $errstr, 5);

    if ($connection) {
        echo "Connection to ".$_ENV['DB_HOST']." on port ".$_ENV['DB_PORT']." is successful.";
        fclose($connection);
    } else {
        echo "Connection to ".$_ENV['DB_HOST']." on port ".$_ENV['DB_PORT']." failed: $errstr ($errno)";
    }
    exit;




    try {
        $pdo = new PDO("mysql:host=".$_ENV['DB_HOST'].";dbname=".$_ENV['DB_DATABASE'].";charset=utf8mb4",  $_ENV['DB_USERNAME'],  $_ENV['DB_PASSWORD']);
    }
    catch (PDOException $e) {
        echo "Connection failed: " . $e->getMessage();
    }
    exit;
    */





}
#===============================================================================================================