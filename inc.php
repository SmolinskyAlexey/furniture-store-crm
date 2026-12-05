<?php
//---------------------------------------------------



#------------------------------------------------------
define('PATH', __DIR__);

// Клиенты в Украине, сервер в Германии: PHP-время = Киев, как и у MySQL (time_zone=SYSTEM=EET).
if (!@date_default_timezone_set('Europe/Kyiv')) { date_default_timezone_set('Europe/Kiev'); } // старые tzdata знают только Kiev

//ini_set('memory_limit', '250M');
ini_set('memory_limit', '-1');
ini_set('max_execution_time', '12000'); 

//ini_set('xdebug.max_nesting_level', 1000000);

error_reporting(E_ALL);

ini_set("log_errors", 	1);
ini_set("error_log", 	PATH.'/logs/error.log');



//------------------------------------------------------
$composerAutoload = PATH . '/vendor/autoload.php';
if (is_file($composerAutoload)) {
    require_once $composerAutoload;
}



#------------------------------------------------------
spl_autoload_register(function (string $class_name) {
	
	//---------------------------------------------------------
    $class_path = str_replace('\\', '/', $class_name);
	
	if (file_exists(PATH.'/'.$class_path.'.php')) {
        require_once PATH.'/'.$class_path.'.php';
        return;
    }
	
	if (file_exists(PATH.'/vendor/'.$class_path.'.php')) {
        require_once PATH.'/vendor/'.$class_path.'.php';
        return;
    }
	
	if (file_exists(PATH.'/php_libs/'.$class_path.'.php')) {
		require_once PATH.'/php_libs/'.$class_path.'.php';
        return;
	}
    
	
	//---------------------------------------------------------
    $class_path = str_replace('_', '/', $class_name);
	
	if (file_exists(PATH.'/vendor/'.$class_path.'.php')) {
        require_once PATH.'/vendor/'.$class_path.'.php';
        return;
    }
	
	
	
	// Twig_Loader_Array
	//---------------------------------------------------------
	// Класс не найден: не печатаем пути и не обрываем запрос — PHP сам выдаст «Class not found» в error.log
	return;
	
});





#------------------------------------------------------
$dotenv = Dotenv\Dotenv::createImmutable(PATH);
$dotenv->load();



// APP_ENV=local
if (filter_var($_ENV['APP_DEBUG'] ?? false, FILTER_VALIDATE_BOOLEAN)) { // строка "false" раньше считалась true
    ini_set("display_errors", 			1);
    ini_set("display_startup_errors", 	1);
} else {
    // Сервер мог включить вывод ошибок: посетителю не показываем трассировки и пути, всё уходит в logs/error.log
    ini_set("display_errors", 			0);
    ini_set("display_startup_errors", 	0);
}
#------------------------------------------------------







#------------------------------------------------------


// var_dump($_ENV); exit;
// echo ['APP_DEBUG'] ;  exit;
// echo "test 12341111222! \r\n";

$SQL = new \System\DB([
    'db_name' => $_ENV['DB_DATABASE'],
    'db_user' => $_ENV['DB_USERNAME'],
    'db_pass' => $_ENV['DB_PASSWORD'],
    'db_host' => $_ENV['DB_HOST'],
    'db_port' => $_ENV['DB_PORT'] ?? null,
]);






