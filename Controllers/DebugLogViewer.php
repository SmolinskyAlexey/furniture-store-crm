<?php

namespace Controllers;

class DebugLogViewer extends _Base_
{

	public static $tableSettingsKey = 'debug_log_viewer';
	
	
	public function view(): void
	{


        // Путь к файлу лога
        //-----------------
        $logFile = PATH .'/logs/error.log';


        // Проверка существования файла
        if (!file_exists($logFile)) {
            \System\Core::$template_obj->content = "Файл лога не найден: $logFile";
			\System\Core::$template_obj->showHtml();
        }

        // Читаем содержимое файла построчно
        $logContents = file($logFile);
        if (!$logContents) {
            \System\Core::$template_obj->content = "file is empty";
			\System\Core::$template_obj->showHtml();
        }


        //-----------------
        $parsedLines = [];
        $logLines    = [];

        // Группировка ошибок
        $groupedErrors = [];
        $currentError  = [];
        $currentKey    = null;

        $er_type = '';
        $referer = '';

        foreach ($logContents as $line) {

            if ( empty($line) ) {
                continue;
            }

            // Регулярное выражение для извлечения необходимых частей строки
            // Захватываем дату и всё после неё
            preg_match('/^\[(.*?)\] (.*?)$/',  $line,  $matches);

            // Если строка не подошла под шаблон, возвращаем её без изменений
            if (empty($matches)) {

                if ( empty($line) ) {
                    continue;
                }

                // Добавляем строку к текущей ошибке
                $last_key = array_key_last($groupedErrors);

                if(!is_null($last_key))
                {
                    $groupedErrors[$last_key]['message'] .=  $line.'<br/>';
                }
                else
                {
                    $groupedErrors[] = [ 'message' => $line.'<br/>' ];
                }

                unset($last_key);


            }
            else {


                // Очистка даты перед преобразованием
                //-----------------
                $rawDate = $matches[1]; // Оригинальная дата из лога
                $rawDate = preg_replace('/\.\d+/', '', $rawDate); // Убираем миллисекунды
                $rawDate = preg_replace('/ [A-Za-z\/]+$/', '', $rawDate); // Убираем часовой пояс

                // Преобразуем дату в удобный формат (19 Nov 2024 03:02)
                $timestamp = strtotime($rawDate);
                if ($timestamp === false) {
                    $formattedDate = $rawDate; // Если дата не распознается, оставить как есть
                }
                else {
                    $formattedDate = date('d M Y H:i:s', $timestamp);
                }


                //-----------------
                $message = $matches[2]; // Сообщение лога

                // Удаляем лишние мета-данные
                $message = preg_replace('/\[(fcgid:[a-z]+|pid \d+:tid \d+|remote [^\]]+)\]|mod_fcgid: stderr:/', '', $message);
                $message = trim($message); // Убираем лишние пробелы

                if (strpos($message, 'Partial results are valid but processing is incomplete') !== false) {
                    continue;
                }
                if (strpos($message, 'mod_fcgid: can\'t lock process table in pid') !== false) {
                    continue;
                }
                if (strpos($message, 'PHP Request Shutdown: Can not authenticate to IMAP server: [ALERT] Invalid credentials (Failure) (errflg=2) in Unknown on line 0') !== false) {
                    continue;
                }


                //-----------------
                if 		(strpos($message, 'PHP Fatal error') 	!== false) {$er_type = 'fatal_error';}
                else if (strpos($message, 'PHP Parse error') 	!== false) {$er_type = 'parse_error';}
                else if (strpos($message, 'PHP Warning') 		!== false) {$er_type = 'warning';}
                else if (strpos($message, 'ERROR') 	 			!== false) {$er_type = 'error';}
                else if (strpos($message, 'PHP Notice') 		!== false) {$er_type = 'notice';}
                else if (strpos($message, 'WARNING') 			!== false) {$er_type = 'warning';}
                else if (strpos($message, 'INFO') 	 			!== false) {$er_type = 'info';}

                $message = str_replace( ['PHP Fatal error:', 'PHP Parse error:', 'PHP Warning:', 'PHP Notice:'],  '',  $message );


                // Подсветка путей к файлам
				$root = $_SERVER["PHP_DOCUMENT_ROOT"] ?? $_SERVER["DOCUMENT_ROOT"] ?? '';
				
                $message = str_replace( [$root.'/web', $root],  '',  $message );
                $message = preg_replace(
                    '/(\/[a-zA-Z0-9_\-\/\.]+\.php:[0-9]+)/',
                    '<br/><b class="er_file">$1</b>',
                    $message
                );


                // Подсветка рефереров
                preg_match('/(referer: [^\s]+)/',  $message,  $referer_matches);
                $referer = '';
                if ( isSet($referer_matches[1]) && !empty($referer_matches[1]) ) {
                    $referer = $referer_matches[1];
                }
                $message = preg_replace('/(referer: [^\s]+)/', '', $message);
                $message = trim($message);

                if ( empty($message) ) {
                    continue;
                }


                // Форматируем и возвращаем строку
                $errKey = $formattedDate.$er_type;

                if ( !isSet($groupedErrors[$errKey]) ) {
                    $groupedErrors[$errKey] = [];
                    $groupedErrors[$errKey]['message'] = '';
                }

                $groupedErrors[$errKey]['er_date'] = $formattedDate;
                $groupedErrors[$errKey]['er_type'] = $er_type;
                $groupedErrors[$errKey]['message'] .= ''.$message .' <br/>';
                $groupedErrors[$errKey]['referer'] = $referer;

            }


        }

        foreach ($groupedErrors as $err) {

            $err['message'] = trim($err['message']);

            if ( empty($err) || empty($err['message']) ) {
                continue;
            }

            $parsedLines[] = '
                
                <div>
                    
                    '. ( !empty($err['er_date']) ? '<span class="er_date"> ['. $err['er_date'] .'] </span>' : '' ) .' 
                    <span class="er_type er_type_'. ($err['er_type']??'unknown') .'">'. ($err['er_type']??'unknown') .'</span>
                    <div>
                        
                        '. $err['message'] .'
                        
                        '. ( !empty($err['referer']) ? '<br/><span class="referer"> '. $err['referer'] .' </span>' : '' ) .' 
                        
                    </div>
                    
                </div>	
                
            ';

        }


        ob_start();
        ?>


        <center class="header">
            <br/>
            <?php
             echo 'totalLines: '. count($logContents) .' <br/>';
             echo '<a href="/debug-log-viewer/clear/" target="_blank"> clear </a> ';
            ?>
            <br/>
        </center>

        <div class="log-container">
            <div class="log-line">
                <?php
                $parsedLines = array_reverse($parsedLines);
                echo implode("\r\n <br/> <hr/> <br/> ", $parsedLines);
                ?>
            </div>
        </div>


        <br/>
        <br/>
        <br/>
        <br/>


        <?php
        $content = ob_get_contents();
        ob_end_clean();


        \System\Core::$template_obj->content = $content;
        \System\Core::$template_obj->showHtml();

	}
	
	public function clear(): void
	{


        // Путь к файлу лога
        //-----------------
        $logFile = PATH .'/logs/error.log';
        @file_put_contents($logFile, '');

        \System\Core::exit("file is empty now!");

	}
	
}