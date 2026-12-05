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

// Simple markers ({{client_info}}, as in Tpl/print/order_receipt.html) print data, they never run it
$evil = [
	'<?php echo "EXECUTED"; ?>',
	'{{ strtoupper("marker-exec") }}',
	'{if 1}IF-RAN{/if}',
	'{foreach from=$x item=$y}LOOP{/foreach}',
	'$a[b] <?= 1+1 ?>',
];
foreach ($evil as $value) {
	$out = \Helpers\Models::replacementTemplate('Клиент: {{client_info}}|{{client_info}}', ['client_info' => $value]);
	check($out === 'Клиент: ' . $value . '|' . $value, 'order data is printed as it is, not run: ' . $out);
}
check(\Helpers\Models::replacementTemplate('{{empty}}-{{zero}}-{{missing}}-{{num}}', ['empty' => '', 'zero' => 0, 'num' => 42]) === '--' . '-42', 'empty, zero and missing values print nothing, numbers print');
check(\Helpers\Models::replacementTemplate('<strong>{{html}}</strong>{if $n > 1} много{/if}', ['html' => 'До сплати: <b>5</b>', 'n' => 2]) === '<strong>До сплати: <b>5</b></strong> много', 'trusted HTML from the controller stays, conditions still work');
check(\Helpers\Models::replacementTemplate("x\n{{a}}\n{{a}}\r\nend", ['a' => 'v']) === "x\nv\nv\r\nend", 'line breaks after a marker are kept, as with the old text substitution');
check(\Helpers\Models::replacementTemplate("{{x}}\rB|{{x}}\n\rC", ['x' => 'X']) === "X\rB|X\n\rC", 'a lone \r after a marker is kept too');
check(\Helpers\Models::replacementTemplate("{if 1}a{/if}{{missing}}\nB", []) === 'aB', 'an empty marker leaves nothing: the line break after it follows {/if} and is dropped, as before');
check(\Helpers\Models::replacementTemplate("{{x}}{{missing}}\nB|{{missing}}{{x}}\nC", ['x' => 'X']) === "X\nB|X\nC", 'an empty marker next to a filled one keeps the old line breaks');
eval('namespace System; class Lang { public static function getText($key) { return $key === "none" ? "" : "T:" . $key; } }');
check(\Helpers\Models::replacementTemplate("{{lang_none}}\n{{x}}|{{lang_pay}}\nZ", ['x' => 'X']) === "X|T:pay\nZ", 'lang_ texts print, an empty one behaves as an empty value');
$receipt = (string)file_get_contents(dirname(__DIR__) . '/Tpl/print/order_receipt.html');
check(preg_match_all('/{{\w+}}/', $receipt) > 10 && !preg_match('/{{\s*\$|{if|{foreach/', $receipt), 'the real receipt uses simple markers only');
@rmdir(PATH);
echo "PASS: templates render in memory with the old scope, no temp file in the web root\n";
