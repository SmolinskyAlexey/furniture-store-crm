<?php
declare(strict_types=1);

// Document templates render in memory: no PATH/temp_tpl.php in the web root, same output and scope as the old include.
define('PATH', sys_get_temp_dir() . '/furniture-tpl-' . getmypid());
@mkdir(PATH);
require dirname(__DIR__) . '/Helpers/Models.php';

function check(bool $ok, string $message): void { if (!$ok) throw new RuntimeException('FAIL: ' . $message); }

$tpl = 'Клиент: {{$client_info}}{if $debt > 0} долг {{$debt}}{/if}|{foreach from=$items item=$row}[{{$row[name]}}]{/foreach}|{{$content}}';
$data = ['client_info' => 'Ольга, 0501234567', 'debt' => 150, 'items' => [['name' => 'Диван'], ['name' => 'Стол']], 'content' => 'X'];
$html = \Helpers\Models::replacementTemplate($tpl, $data);
check($html === 'Клиент: Ольга, 0501234567 долг 150|[Диван][Стол]|X', 'conditions, loops and values render; an item named "content" does not replace the template: ' . $html);
check(!file_exists(PATH . '/temp_tpl.php'), 'nothing is written to the web root');

$level = ob_get_level();
try {
	\Helpers\Models::replacementTemplate('{{ intdiv(1, 0) }}', []);
	check(false, 'a failing template throws');
} catch (\DivisionByZeroError) {
	check(ob_get_level() === $level, 'output buffers are closed after a failing template');
}

check(\Helpers\Models::replacementTemplate('{{$a}}', ['a' => 'one']) . \Helpers\Models::replacementTemplate('{{$a}}', ['a' => 'two']) === 'onetwo', 'calls do not share state');
@rmdir(PATH);
echo "PASS: templates render in memory with the old scope, no temp file in the web root\n";
