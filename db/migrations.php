<?php
require __DIR__ . '/inc.php';

$dryRun  = migrationParam('dry_run');
$fakeRun = migrationParam('fake_run');

if (!$isCli) {
	echo '<pre>';
}
migrationOut('Database: ' . $_ENV['DB_DATABASE'] . ($dryRun ? ' [dry run]' : '') . ($fakeRun ? ' [fake run]' : ''));
$ok = \Helpers\DbMigrations::run($SQL, __DIR__ . '/migrations', $dryRun, $fakeRun, 'migrationOut');
if (!$isCli) {
	echo '</pre>';
}
exit($ok ? 0 : 1);
