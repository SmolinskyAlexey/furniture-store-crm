<?php
declare(strict_types=1);

// Журнал входов: каждый вход и отказ пишется, введённые логин и пароль не попадают в базу, сбой журнала не мешает входу.
$root = dirname(__DIR__);
require $root . '/Models/_Base_.php';
require $root . '/Models/Users.php';
require $root . '/Models/UsersLoginLog.php';
require $root . '/System/Auth.php';

function check(bool $ok, string $message): void { if (!$ok) throw new RuntimeException('FAIL: ' . $message); }

$SQL = new class {
    public array $log = [];
    public bool $logBroken = false;
    public function escape($v) { return addslashes((string)$v); }
    public function getFirstResult($q, $default = null)
    {
        return str_contains($q, "'shop'") ? ['id' => '2', 'user_pass' => password_hash('right-pass', PASSWORD_DEFAULT), 'auth_token' => 'token'] : $default;
    }
    public function myQuery($q)
    {
        if (!str_contains($q, 'cp_users_login_log')) return 1;
        if ($this->logBroken) throw new RuntimeException('table is missing');
        $this->log[] = $q;
        return [1, 1];
    }
};
$_SERVER['SERVER_NAME'] = 'localhost';
$_SERVER['REMOTE_ADDR'] = '203.0.113.7';
$_SERVER['HTTP_USER_AGENT'] = "Bad\xff 'x' " . str_repeat('L', 5000);
$errorLog = tempnam(sys_get_temp_dir(), 'furniture-login-log-');
ini_set('error_log', $errorLog);
ob_start(); // setcookie() после вывода дал бы предупреждение

try {
    new \System\Auth('typed-secret', 'typed-pass');
    check(count($SQL->log) === 1 && str_contains($SQL->log[0], "VALUES (0, 'failed', '203.0.113.7'"), 'unknown login is logged as account 0');
    new \System\Auth('shop', 'typed-pass');
    check(str_contains($SQL->log[1] ?? '', "VALUES (2, 'failed'"), 'wrong password is logged with the account');
    check(!\System\Auth::isAuthUser(), 'refused');
    new \System\Auth('shop', 'right-pass');
    check(str_contains($SQL->log[2] ?? '', "VALUES (2, 'login'") && \System\Auth::isAuthUser(), 'sign-in is logged');
    $all = implode("\n", $SQL->log);
    check(!str_contains($all, 'typed-') && !str_contains($all, 'right-pass'), 'typed login and password are never stored');
    check(mb_check_encoding($all, 'UTF-8') && strlen($SQL->log[2]) < 600, 'browser string is valid UTF-8 and cut');

    \System\Auth::$auth_user = [];
    $SQL->logBroken = true;
    new \System\Auth('shop', 'right-pass');
    check(\System\Auth::isAuthUser(), 'a broken log does not stop the sign-in');
    $errors = (string)file_get_contents($errorLog);
    check(str_contains($errors, 'Login log: table is missing') && !str_contains($errors, 'right-pass'), 'the failure is in error.log without the password');
} finally {
    ob_end_clean();
    unlink($errorLog);
}
echo "PASS: login log rows, no typed secrets, sign-in survives a broken log\n";
