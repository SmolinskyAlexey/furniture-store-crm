<?php
namespace Helpers;

/**
 * Schema migrations in db/migrations/*.php. Each file returns ['up_sql' => [statement, ...]];
 * files run once, in file-name order, and the result is kept in db_changes_log.
 * A failed migration stops the run: later files may depend on it. DDL in MariaDB commits
 * implicitly, so every statement should be idempotent (IF [NOT] EXISTS) to make a retry safe.
 */
final class DbMigrations
{
    public const LOG_TABLE = 'db_changes_log';

    /** @return array<string,string> migration name => file path, sorted by name */
    public static function files(string $dir): array
    {
        $files = [];
        foreach (glob(rtrim($dir, '/\\') . '/*.php') ?: [] as $path) {
            $files[basename($path, '.php')] = $path;
        }
        ksort($files, SORT_STRING);
        return $files;
    }

    /** @return string[] the statements of one migration file */
    public static function statements(string $path): array
    {
        $migration = require $path;
        $sql = is_array($migration) ? ($migration['up_sql'] ?? null) : null;
        if (!is_array($sql) || $sql === []) {
            throw new \UnexpectedValueException(basename($path) . ': up_sql must be a non-empty array');
        }
        foreach ($sql as $statement) {
            if (!is_string($statement) || trim($statement) === '') {
                throw new \UnexpectedValueException(basename($path) . ': every up_sql item must be an SQL string');
            }
        }
        return array_values($sql);
    }

    public static function ensureLogTable($SQL): void
    {
        $SQL->myQuery('CREATE TABLE IF NOT EXISTS `' . self::LOG_TABLE . '` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `change_type` ENUM("migration", "seed") NOT NULL,
            `change_name` VARCHAR(255) NOT NULL,
            `category` ENUM("core", "core_ext", "project") NOT NULL,
            `status` ENUM("success", "error") NOT NULL,
            `executed_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `error_message` TEXT DEFAULT NULL,
            INDEX idx_change_name (`change_name`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
    }

    /** @return array<string,array> migration name => its log row; null when the log table does not exist yet */
    public static function logRows($SQL): ?array
    {
        $exists = $SQL->getFirstResult("SELECT COUNT(*) AS n FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = '" . self::LOG_TABLE . "'");
        if (empty($exists['n'])) {
            return null;
        }
        $rows = [];
        foreach ((array)$SQL->getAllResults('SELECT `change_name`, `status`, `executed_at`, `error_message` FROM `' . self::LOG_TABLE . "` WHERE `change_type` = 'migration' ORDER BY `id`") as $row) {
            $rows[$row['change_name']] = $row; // the latest row of a name wins
        }
        return $rows;
    }

    /** @return array<int,array{name:string,status:string,executed_at:?string,error_message:?string}> */
    public static function status($SQL, string $dir): array
    {
        $log = self::logRows($SQL) ?? [];
        $list = [];
        foreach (self::files($dir) as $name => $path) {
            $row = $log[$name] ?? null;
            $list[] = [
                'name'          => $name,
                'status'        => $row['status'] ?? 'pending',
                'executed_at'   => $row['executed_at'] ?? null,
                'error_message' => $row['error_message'] ?? null,
            ];
        }
        return $list;
    }

    /**
     * Applies every migration that has not succeeded yet.
     * $dryRun prints the statements only; $fakeRun marks them applied without running them
     * (for a database where they were applied by hand).
     * @param callable(string):void $out
     * @return bool false when a migration failed
     */
    public static function run($SQL, string $dir, bool $dryRun, bool $fakeRun, callable $out): bool
    {
        if (!$dryRun) {
            self::ensureLogTable($SQL);
        }
        $log = self::logRows($SQL) ?? [];
        $pending = 0;
        foreach (self::files($dir) as $name => $path) {
            if (($log[$name]['status'] ?? null) === 'success') {
                continue;
            }
            $pending++;
            $statements = self::statements($path);
            $out("== $name");
            foreach ($statements as $statement) {
                $out('   ' . $statement);
            }
            if ($dryRun) {
                continue;
            }
            if (!$fakeRun) {
                try {
                    foreach ($statements as $statement) {
                        $SQL->myQuery($statement);
                    }
                } catch (\Throwable $e) {
                    self::writeLog($SQL, $name, 'error', $e->getMessage(), isset($log[$name]));
                    $out('   ERROR: ' . $e->getMessage());
                    return false;
                }
            }
            self::writeLog($SQL, $name, 'success', null, isset($log[$name]));
            $out($fakeRun ? '   marked as applied' : '   OK');
        }
        $out($pending === 0 ? 'Nothing to apply.' : ($dryRun ? "Dry run: $pending migration(s) pending." : 'Done.'));
        return true;
    }

    private static function writeLog($SQL, string $name, string $status, ?string $error, bool $exists): void
    {
        $nameSql  = "'" . $SQL->escape($name) . "'";
        $errorSql = $error === null ? 'NULL' : "'" . $SQL->escape(mb_substr($error, 0, 2000)) . "'";
        if ($exists) {
            $SQL->myQuery('UPDATE `' . self::LOG_TABLE . "` SET `status` = '$status', `error_message` = $errorSql, `executed_at` = CURRENT_TIMESTAMP WHERE `change_type` = 'migration' AND `change_name` = $nameSql");
            return;
        }
        $SQL->myQuery('INSERT INTO `' . self::LOG_TABLE . "` (`change_type`, `change_name`, `category`, `status`, `error_message`) VALUES ('migration', $nameSql, 'project', '$status', $errorSql)");
    }
}
