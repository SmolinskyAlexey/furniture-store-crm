<?php

namespace Helpers;

class Models
{
     
 

    public static function getCommonDataForTemplateReplacement($owner_type = '', int $owner_id = 0, $params = [], int $template_id = 0)
    {

        #----------------------------------------------------------------------
        $owner_data = [];
		
		// Данные тек. сотрудника
        $owner_data['cur_user_name']     = \System\Auth::$auth_user['display_name'];
		
		
		// Тек. дата
		$timestamp_for_db = time();
		
        $owner_data['cur_date'] = date('d.m.Y', $timestamp_for_db);
		
		$owner_data['cur_month'] = mb_strtolower(date('F', $timestamp_for_db), 'UTF-8');
		$owner_data['cur_month'] = strtr($owner_data['cur_month'], [
			'january' => 'январь',
			'february' => 'февраль',
			'march' => 'март',
			'april' => 'апрель',
			'may' => 'май',
			'june' => 'июнь',
			'july' => 'июль',
			'august' => 'август',
			'september' => 'сентябрь',
			'october' => 'октябрь',
			'november' => 'ноябрь',
			'december' => 'декабрь',
		]);
		$owner_data['cur_month_year'] = $owner_data['cur_month'] .' '. date('Y');
		
		
        #----------------------------------------------------------------------
        return $owner_data;
    }

 





 
    public static function replacementTemplate($content, $item_info, array $params = [])
    {

        if (!empty($content)) {

            #----------------------------------------------------------------------
            if (empty($item_info)) {
                $item_info = [];
            }

            // Simple markers ({{client_info}}) become references to their values. The values are never pasted
            // into the template source: an order field containing "<?php" or "{{ ... }}" used to run as code.
            [$content, $simpleValues] = self::compileSimpleMarkers($content, $item_info);



            //-------------------------
            $content = str_replace(array(
                '{else}',
                '{endl}',
                '{{',
                '}}',
            ), array(
                '<?php } else { ?>',
                '<?php echo "\n"; ?>',
                '<?php echo ',
                '; ?>',
            ), $content);



            //-------------------------
            preg_match_all('/\{if\s+(.*?)\}/', $content, $conditions);

            foreach ($conditions[0] as $key => $if) {

                $replace = '<?php if (' . html_entity_decode($conditions[1][$key]) . ') { ?>';

                $content = str_replace($if, $replace, $content);
            }
            $content = str_replace('{/if}', '<?php } ?>', $content);



            //-------------------------
            preg_match_all('/\{foreach[\s][\w\$=\s\[\]]+\}/', $content, $cycles);

            if (isset($cycles[0])) {

                foreach ($cycles[0] as $cycle) {

                    preg_match('/from=\$[\w\[\]]+/',  $cycle, $from);
                    preg_match('/key=\$[\w]+/',       $cycle, $key);
                    preg_match('/item=\$[\w]+/',      $cycle, $item);

                    $from   = ((isset($from[0]) && isset(explode('=', $from[0])[1]) && isset(explode('=', $from[0])[1]))  ?  explode('=', $from[0])[1]  :  '');
                    $key    = ((isset($key[0])  && isset(explode('=', $key[0])[1])  && isset(explode('=', $key[0])[1]))   ?  explode('=', $key[0])[1]   :  '');
                    $item   = ((isset($item[0]) && isset(explode('=', $item[0])[1]) && isset(explode('=', $item[0])[1]))  ?  explode('=', $item[0])[1]  :  '');

                    $replace = '<?php foreach(' . $from . ' as ';
                    if (!empty($key)) {
                        $replace .= $key . ' => ';
                    }
                    $replace .= $item . ') { ?>';

                    $content = str_replace($cycle, $replace, $content);
                }
            }
            $content = str_replace('{/foreach}',  '<?php } ?>',  $content);



            #----------------------------------------------------------------------
            preg_match_all('/\$[\w\[\]]+/',  $content,  $vars);

            if (isset($vars[0])) {

                foreach ($vars[0] as $var) {
                    $replace = str_replace(array('[', ']'), array('[\'', '\']'), $var);
                    $content = str_replace($var, $replace, $content);
                }
            }



            #----------------------------------------------------------------------
            // Runs in memory, as in WebCRM (TplEngine, 3c71850c7). The old PATH/temp_tpl.php was shared by
            // parallel requests and reachable over HTTP with the last filled document (client data).
            $content = self::renderCompiled($content, $item_info, $params, $simpleValues);



            #----------------------------------------------------------------------
            $content = trim($content);
            #----------------------------------------------------------------------

        }

        return $content;
    }

    /**
     * Replaces each simple marker {{name}} with a call that prints its value at render time.
     * The value is chosen as replacementTemplateSimple chose it (lang_* texts, '' for empty), but it stays data;
     * an empty value is pasted as '' as before.
     * @return array{0: string, 1: list<string>} the template with references, and the values by index
     */
    private static function compileSimpleMarkers(string $content, $item_info): array
    {
        $item_info = is_array($item_info) ? $item_info : [];
        $values = [];
        $indexes = [];
        $content = preg_replace_callback('/{{(\w+)}}/', static function (array $m) use (&$values, &$indexes, $item_info): string {
            $key = $m[1];
            if (strpos($key, 'lang_') !== false) {
                $value = \System\Lang::getText(substr($key, 5));
            } else {
                $value = empty($item_info[$key]) ? '' : $item_info[$key];
            }
            $value = is_scalar($value) ? (string)$value : '';
            if ($value === '') {
                /* An empty value was pasted as '' before; keep that, so a line break after it still follows the code before it */
                return '';
            }
            if (!isset($indexes[$key])) {
                $values[] = $value;
                $indexes[$key] = count($values) - 1;
            }
            return '<?php echo \\Helpers\\Models::simpleMarkerValue(' . $indexes[$key] . '); ' . "\x3F>";
        }, $content);
        /* PHP drops one line break (\r\n, \n or \r) right after a closing tag; before, the value text stood there: repeat it */
        $content = preg_replace('/(simpleMarkerValue\(\d+\); \x3F>)(\r\n|\n|\r)/', '$1$2$2', $content);
        return [$content, $values];
    }

    /** The value of simple marker $index in the template being rendered now (called from compiled templates). */
    public static function simpleMarkerValue(int $index): string
    {
        $frame = self::$renderStack[array_key_last(self::$renderStack) ?? -1] ?? null;
        return (string)($frame['simple'][$index] ?? '');
    }

    /** @var list<array{code: string, ob_level: int, simple: list<string>}> templates being rendered; extract() cannot overwrite them */
    private static array $renderStack = [];

    /**
     * Runs a compiled template with the scope the old include had: the $item_info keys as variables,
     * plus $item_info and $params themselves. Output buffers opened by the template are closed on error.
     */
    private static function renderCompiled(string $code, $item_info, array $params, array $simpleValues = []): string
    {
        self::$renderStack[] = ['code' => $code, 'ob_level' => ob_get_level(), 'simple' => array_values($simpleValues)];
        unset($simpleValues);
        unset($code);
        try {
            extract($item_info);
            ob_start();
            eval('?>' . self::$renderStack[array_key_last(self::$renderStack)]['code']);
            return (string)ob_get_clean();
        } catch (\Throwable $tplError) {
            $tplFrame = self::$renderStack[array_key_last(self::$renderStack)];
            while (ob_get_level() > $tplFrame['ob_level']) {
                ob_end_clean();
            }
            throw $tplError;
        } finally {
            array_pop(self::$renderStack);
        }
    }

    public static function replacementTemplateSimple($content, $item_info, array $params = [])
    {
        if (!empty($content)) {

            if (empty($item_info)) {
                $item_info = [];
            }

            preg_match_all('/{{\w+}}/', $content, $vars);

            foreach ($vars[0] as $var) {

                $item_info_key = trim($var, '{}');
                if(strpos($item_info_key, "lang_") !== false){
                    $item_info[$item_info_key] =  \System\Lang::getText(substr($item_info_key, 5));  
                }
                else if (!isset($item_info[$item_info_key]) || empty($item_info[$item_info_key])) {
                    $item_info[$item_info_key] = '';
                }

                $content = str_replace($var, $item_info[$item_info_key], $content);
            }
        }

        return $content;
    }







 
    /** functions.php - searchClientByPhoneOrName **/
    public static function searchClientByPhoneOrName(string $search)
    {
        $clients = \Models\Clients::searchByNameOrPhone($search);

        $res = [];
        if (!empty($clients)) {
            foreach ($clients as $client) {
                $res[] = [
                    'val' => $client['name'],
                    'id' => $client['id'],
                    'city' => $client['city'],
                    'city_id' => $client['city_id']
                ];
            }
        }

        return $res;
    }
 
     
     
      
     
 



    
     

    





}