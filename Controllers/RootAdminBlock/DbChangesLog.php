<?php

namespace Controllers\RootAdminBlock;

use Helpers\DbMigrations;

/**
 * Root-only page: which db/migrations files are applied, pending or failed.
 * It only reads. Migrations run from the CLI (php db/migrations.php) or from
 * db/migrations.php over POST with MIGRATIONS_HTTP_KEY from .env.
 */
class DbChangesLog extends \Controllers\_Base_
{
	public static $tableSettingsKey = 'db_changes_log';

	protected const PAGE_ID = 'db-changes-log-page';

	protected const COLUMNS = [
		'name'          => 'name',
		'status'        => 'status',
		'executed_at'   => 'date',
		'error_message' => 'comment',
	];

	public function __construct()
	{
		if ( empty(\System\Auth::$auth_user["isRootAdmin"]) ) {
			\System\Response::accessDenied();
		}
	}


	public function getDataForTemplate_List(): array
	{
		global $SQL;
		$rows = array_reverse(DbMigrations::status($SQL, PATH . '/db/migrations'));
		return ['tbody_html' => self::rowsHtml($rows)] + parent::getDataForTemplate_List();
	}

	/** Поиска и фильтров здесь нет */
	public static function getFilters(): string
	{
		return self::getFiltersHtml();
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
