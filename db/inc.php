<?php
// Bootstrap for db/migrations.php.
// CLI (cron, SSH): php db/migrations.php [--dry_run] [--fake_run]
// Browser: POST only, with the key from MIGRATIONS_HTTP_KEY in .env (at least 32 characters).
// Without that key the browser gets 403: the key is never kept in code, URLs or logs.

require dirname(__DIR__) . '/inc.php';

const MIGRATIONS_HTTP_KEY_MIN_LENGTH = 32;

$isCli = (PHP_SAPI === 'cli');

if (!$isCli) {
	header('Cache-Control: no-store');
	header('X-Robots-Tag: noindex');
	header('Content-Type: text/html; charset=utf-8');

	if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
		echo '<!DOCTYPE html><html><head><meta charset="utf-8"><meta name="robots" content="noindex"><title>migrations</title></head><body>'
			. '<form method="post" autocomplete="off"><p><b>DB migrations</b></p>'
			. '<label>Key <input type="password" name="key" autocomplete="off" required></label><br>'
			. '<label><input type="checkbox" name="dry_run" value="1" checked> dry_run (только показать SQL)</label><br>'
			. '<label><input type="checkbox" name="fake_run" value="1"> fake_run (отметить применёнными, не выполняя)</label><br>'
			. '<button type="submit">Run</button></form></body></html>';
		exit;
	}

	$configuredKey = (string)($_ENV['MIGRATIONS_HTTP_KEY'] ?? '');
	$postedKey     = $_POST['key'] ?? null;
	unset($_POST['key'], $_REQUEST['key']);
	if (strlen($configuredKey) < MIGRATIONS_HTTP_KEY_MIN_LENGTH) {
		http_response_code(403);
		exit('Migrations over HTTP are not configured on this server.');
	}
	if (!is_string($postedKey) || !hash_equals($configuredKey, $postedKey)) {
		http_response_code(403);
		exit('Access denied.');
	}
}

function migrationParam(string $name): bool
{
	global $argv;
	if (PHP_SAPI === 'cli') {
		return in_array('--' . $name, (array)$argv, true);
	}
	return !empty($_POST[$name]);
}

function migrationOut(string $line): void
{
	echo PHP_SAPI === 'cli' ? $line . PHP_EOL : htmlspecialchars($line, ENT_QUOTES) . "\n";
}
