<?php

namespace Controllers\RootAdminBlock;

use Helpers\DbMigrations;
use System\Core;

/**
 * Root-only page: which db/migrations files are applied, pending or failed.
 * It only reads. Migrations run from the CLI (php db/migrations.php) or from
 * db/migrations.php over POST with MIGRATIONS_HTTP_KEY from .env.
 */
class DbChangesLog extends \Controllers\_Base_
{
	public static $tableSettingsKey = 'db_changes_log';

	public function __construct()
	{
		if ( empty(\System\Auth::$auth_user["isRootAdmin"]) ) {
			\System\Response::accessDenied();
		}
	}

	public static function getTableHead($only_values = false, $show_all = false, $filters = [])
	{
		$table_head = array();
		$table_head['name']          = array('name' => 'name',    'column_td' => 'name');
		$table_head['status']        = array('name' => 'status',  'column_td' => 'status');
		$table_head['executed_at']   = array('name' => 'date',    'column_td' => 'executed_at');
		$table_head['error_message'] = array('name' => 'comment', 'column_td' => 'error_message');
		return self::getTableHeadHtml($table_head, $only_values, $show_all);
	}

	public function list(): void
	{
		global $SQL;
		Core::$template_obj->loadTemplate('_default_', [
			'page-id'    => 'db-changes-log-page',
			'table_head' => self::getTableHead(),
			'tbody_html' => self::rowsHtml(array_reverse(DbMigrations::status($SQL, PATH . '/db/migrations'))),
		]);
		Core::$template_obj->showHtml();
	}

	public static function rowsHtml(array $rows): string
	{
		$badges = ['success' => ['finished', 'Применена'], 'error' => ['error', 'Ошибка'], 'pending' => ['pending', 'Не применена']];
		$html = '';
		foreach ($rows as $row) {
			[$class, $label] = $badges[$row['status']];
			$date = empty($row['executed_at']) ? '—' : date('d.m.Y H:i', strtotime($row['executed_at']));
			$html .= '<tr><td>' . htmlspecialchars($row['name'], ENT_QUOTES) . '</td>'
				. '<td><span class="badge badge-' . $class . '">' . $label . '</span></td>'
				. '<td>' . $date . '</td>'
				. '<td>' . htmlspecialchars($row['error_message'] ?? '—', ENT_QUOTES) . '</td></tr>';
		}
		return $html;
	}
}
