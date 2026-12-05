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
	public function __construct()
	{
		if ( empty(\System\Auth::$auth_user["isRootAdmin"]) ) {
			\System\Response::accessDenied();
		}
	}

	public function list(): void
	{
		global $SQL;
		$rows = DbMigrations::status($SQL, PATH . '/db/migrations');
		$logExists = DbMigrations::logRows($SQL) !== null;

		\System\Core::$template_obj->content = self::render($rows, $logExists);
		\System\Core::$template_obj->showHtml();
	}

	public static function render(array $rows, bool $logExists): string
	{
		$labels = ['success' => 'применена', 'error' => 'ошибка', 'pending' => 'не применена'];
		$colors = ['success' => '#1e7e34', 'error' => '#c82333', 'pending' => '#b8860b'];
		$html  = '<div class="db-changes-log" style="padding:15px">';
		$html .= '<p>Миграции из <code>db/migrations</code>. Запуск: <code>php db/migrations.php --dry_run</code>, затем без <code>--dry_run</code>; '
			. 'из браузера — форма <code>/db/migrations.php</code> (POST, ключ <code>MIGRATIONS_HTTP_KEY</code> из .env).</p>';
		if (!$logExists) {
			$html .= '<p><b>Таблицы журнала ещё нет:</b> она создаётся при первом запуске миграций.</p>';
		}
		$html .= '<table class="table"><thead><tr><th>Миграция</th><th>Статус</th><th>Когда</th><th>Ошибка</th></tr></thead><tbody>';
		foreach ($rows as $row) {
			$status = (string)$row['status'];
			$html .= '<tr><td>' . htmlspecialchars($row['name'], ENT_QUOTES) . '</td>'
				. '<td style="color:' . ($colors[$status] ?? '#000') . '">' . htmlspecialchars($labels[$status] ?? $status, ENT_QUOTES) . '</td>'
				. '<td>' . htmlspecialchars((string)$row['executed_at'], ENT_QUOTES) . '</td>'
				. '<td>' . htmlspecialchars((string)$row['error_message'], ENT_QUOTES) . '</td></tr>';
		}
		if ($rows === []) {
			$html .= '<tr><td colspan="4">Файлов миграций нет.</td></tr>';
		}
		return $html . '</tbody></table></div>';
	}
}
