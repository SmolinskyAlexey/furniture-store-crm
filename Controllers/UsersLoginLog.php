<?php

namespace Controllers;

use System\Core;

/** Admin block → login log: a read-only list, root only (Router). */
class UsersLoginLog extends _Base_ {

	public static $tableSettingsKey = 'users_login_log';

	protected const MODEL_CLASS = \Models\UsersLoginLog::class;
	protected const PAGE_ID = 'users-login-log-page';

	protected const COLUMNS = [
		'id'          => 'id',
		'created_at'  => 'date',
		'event'       => 'event',
		'user_id'     => 'display_name',
		'IP'          => 'ip_address',
		'device_info' => 'browser',
	];


	/** @return array<int,string> account id => name; 0 is a login that does not exist */
	private static function userNames(): array
	{
		return [0 => 'Неизвестный логин'] + array_column(\Models\Users::getList(), 'display_name', 'id');
	}

	public static function getFilters()
	{
		$users = [];
		foreach (self::userNames() as $id => $name) {
			$users[] = ['id' => $id, 'name' => $name];
		}
		$filters = array(
			'select-user'  => array('type' => 'select', 'title' => \System\Lang::getText('display_name'), 'custom_data' => $users),
			'select-event' => array('type' => 'select', 'title' => \System\Lang::getText('event'), 'custom_data' => [
				['id' => 'login', 'name' => 'Вход'], ['id' => 'failed', 'name' => 'Отказ'], ['id' => 'logout', 'name' => 'Выход'],
			]),
			'search'       => array('type' => 'search-input'),
		);
		return self::getFiltersHtml($filters);
	}


	/** Only get_list: the common actions (delete and others) must not reach the log. */
	public function ajax(): void
	{
		if (($_POST['action'] ?? '') !== 'get_list') {
			\System\Response::showJSONError(\System\Lang::getText('error_parametrs'));
		}

		$offset = max(0, (int)($_POST['offset'] ?? 0));
		$limit  = (int)($_POST['limit'] ?? 50);
		$limit  = ($limit > 0 && $limit <= 200) ? $limit : 50;
		$names  = self::userNames();
		$list = array_map(static function (array $row) use ($names): array {
			$row['created_at'] = date('d.m.Y H:i', strtotime($row['created_at']));
			$row['user_name']  = $names[$row['user_id']] ?? '№ ' . $row['user_id'];
			return $row;
		}, self::MODEL_CLASS::getList($offset, $limit, $_POST));

		\System\Response::okJSON([
			'list'      => $list,
			'total_num' => self::MODEL_CLASS::getNumRecords($_POST),
		]);
	}
}
