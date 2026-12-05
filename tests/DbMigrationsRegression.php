<?php
declare(strict_types=1);

namespace System {
    class Auth { public static $auth_user = []; }
    class Response { public static function accessDenied() { throw new \RuntimeException('denied'); } }
}
namespace Controllers { class _Base_ {} }
namespace {
    $root = dirname(__DIR__);
    require $root . '/Helpers/DbMigrations.php';
    require $root . '/Controllers/RootAdminBlock/DbChangesLog.php';

    function check(bool $ok, string $message): void { if (!$ok) throw new RuntimeException('FAIL: ' . $message); }

    /** In-memory stand-in for System\DB: records statements, keeps the log table as rows. */
    final class FakeDb
    {
        public array $queries = [];
        public bool $logTable = false;
        public array $log = [];
        public ?string $failOn = null;
        public function escape($v) { return addslashes((string)$v); }
        public function getFirstResult($q) { return ['n' => $this->logTable ? 1 : 0]; }
        public function getAllResults($q) { return $this->log; }
        public function myQuery($q)
        {
            $this->queries[] = $q;
            if ($this->failOn !== null && str_contains($q, $this->failOn)) throw new RuntimeException('boom');
            if (str_starts_with($q, 'CREATE TABLE IF NOT EXISTS `db_changes_log`')) { $this->logTable = true; return true; }
            if (preg_match("/^INSERT INTO `db_changes_log`.*VALUES \('migration', '([^']+)', 'project', '(\w+)', (NULL|'.*')\)$/s", $q, $m)) {
                $this->log[] = ['change_name' => $m[1], 'status' => $m[2], 'executed_at' => '2026-12-05 10:00:00', 'error_message' => $m[3] === 'NULL' ? null : trim($m[3], "'")];
            } elseif (preg_match("/^UPDATE `db_changes_log` SET `status` = '(\w+)', `error_message` = (NULL|'.*'), .* `change_name` = '([^']+)'$/s", $q, $m)) {
                foreach ($this->log as &$row) if ($row['change_name'] === $m[3]) { $row['status'] = $m[1]; $row['error_message'] = $m[2] === 'NULL' ? null : trim($m[2], "'"); }
            }
            return true;
        }
    }

    $dir = sys_get_temp_dir() . '/furniture-migrations-' . bin2hex(random_bytes(4));
    mkdir($dir);
    try {
        file_put_contents("$dir/20260102_b.php", "<?php return ['up_sql' => ['ALTER TABLE t ADD COLUMN IF NOT EXISTS b INT']];");
        file_put_contents("$dir/20260101_a.php", "<?php return ['up_sql' => ['ALTER TABLE t ADD COLUMN IF NOT EXISTS a INT', 'CREATE TABLE IF NOT EXISTS u (id INT)']];");
        $out = [];
        $say = function (string $line) use (&$out) { $out[] = $line; };

        check(array_keys(\Helpers\DbMigrations::files($dir)) === ['20260101_a', '20260102_b'], 'files are ordered by name');

        // Dry run: nothing executed, no log table created
        $db = new FakeDb();
        check(\Helpers\DbMigrations::run($db, $dir, true, false, $say), 'dry run succeeds');
        check($db->queries === [] && !$db->logTable, 'dry run executes nothing');
        check(in_array('Dry run: 2 migration(s) pending.', $out, true), 'dry run reports pending count');

        // Real run: statements in order, each migration logged once
        check(\Helpers\DbMigrations::run($db, $dir, false, false, $say), 'real run succeeds');
        $executed = array_values(array_filter($db->queries, fn($q) => str_starts_with($q, 'ALTER') || str_starts_with($q, 'CREATE TABLE IF NOT EXISTS u')));
        check($executed === ['ALTER TABLE t ADD COLUMN IF NOT EXISTS a INT', 'CREATE TABLE IF NOT EXISTS u (id INT)', 'ALTER TABLE t ADD COLUMN IF NOT EXISTS b INT'], 'statements run in file order');
        check(array_column($db->log, 'status', 'change_name') === ['20260101_a' => 'success', '20260102_b' => 'success'], 'both logged as success');

        // Second run applies nothing
        $before = count($db->queries);
        $out = [];
        \Helpers\DbMigrations::run($db, $dir, false, false, $say);
        check(!array_filter(array_slice($db->queries, $before), fn($q) => str_starts_with($q, 'ALTER')), 'applied migrations do not run again');
        check(in_array('Nothing to apply.', $out, true), 'rerun says nothing to apply');

        // A failure is logged, stops the run, and a fixed retry updates the same log row
        file_put_contents("$dir/20260103_c.php", "<?php return ['up_sql' => ['ALTER TABLE broken ADD x INT']];");
        file_put_contents("$dir/20260104_d.php", "<?php return ['up_sql' => ['ALTER TABLE t ADD COLUMN IF NOT EXISTS d INT']];");
        $db->failOn = 'broken';
        check(!\Helpers\DbMigrations::run($db, $dir, false, false, $say), 'failed migration returns false');
        check(($db->log[2]['status'] ?? '') === 'error' && $db->log[2]['error_message'] === 'boom', 'failure logged with its message');
        check(!in_array('ALTER TABLE t ADD COLUMN IF NOT EXISTS d INT', $db->queries, true), 'later migrations wait for the failed one');
        $db->failOn = null;
        check(\Helpers\DbMigrations::run($db, $dir, false, false, $say), 'retry succeeds');
        check(count($db->log) === 4 && $db->log[2]['status'] === 'success' && $db->log[2]['error_message'] === null, 'retry updates the error row instead of adding one');

        // Fake run marks applied without executing
        file_put_contents("$dir/20260105_e.php", "<?php return ['up_sql' => ['ALTER TABLE t ADD COLUMN IF NOT EXISTS e INT']];");
        \Helpers\DbMigrations::run($db, $dir, false, true, $say);
        check(!in_array('ALTER TABLE t ADD COLUMN IF NOT EXISTS e INT', $db->queries, true) && end($db->log)['change_name'] === '20260105_e', 'fake run logs without executing');

        // Malformed migration files are refused
        file_put_contents("$dir/bad.php", "<?php return ['up_sql' => []];");
        try { \Helpers\DbMigrations::statements("$dir/bad.php"); throw new LogicException('accepted'); } catch (UnexpectedValueException $e) {}

        // Page: status labels, HTML escaped, missing log table explained
        $html = \Controllers\RootAdminBlock\DbChangesLog::render([['name' => '<x>', 'status' => 'error', 'executed_at' => null, 'error_message' => '<b>']], false);
        check(str_contains($html, '&lt;x&gt;') && str_contains($html, '&lt;b&gt;') && !str_contains($html, '<b>&lt;'), 'page escapes names and errors');
        check(str_contains($html, 'ошибка') && str_contains($html, 'Таблицы журнала ещё нет'), 'page shows status and missing table');
    } finally {
        array_map('unlink', glob("$dir/*.php"));
        rmdir($dir);
    }

    // Real project files: no key in code, POST + hash_equals, idempotent migrations, root-only route
    $inc = file_get_contents($root . '/db/inc.php');
    check(str_contains($inc, "\$_ENV['MIGRATIONS_HTTP_KEY']") && str_contains($inc, 'hash_equals') && str_contains($inc, "!== 'POST'"), 'HTTP runner: env key, POST only, constant-time compare');
    check(!preg_match('/\$_GET|key=/', $inc . file_get_contents($root . '/db/migrations.php')), 'no key in GET parameters or links');
    foreach (\Helpers\DbMigrations::files($root . '/db/migrations') as $name => $path) {
        foreach (\Helpers\DbMigrations::statements($path) as $sql) {
            check(!preg_match('/\bADD (COLUMN|UNIQUE KEY|KEY|INDEX)\b(?! IF NOT EXISTS)|\bCREATE TABLE\b(?! IF NOT EXISTS)/i', $sql), "$name is idempotent: $sql");
        }
    }
    check((bool)preg_match("#'/db_changes_log/'\s*=>.*'role' => 'root'#", file_get_contents($root . '/System/Router.php')), 'journal page is root-only');

    echo "PASS: DB migrations runner, log, HTTP key guard and journal page\n";
}
