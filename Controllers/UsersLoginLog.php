<?php

namespace Controllers;

use System\Core;

/** Admin block → login log: a read-only list, root only (Router). */
class UsersLoginLog extends _Base_ {

	public static $tableSettingsKey = 'users_login_log';

	protected const MODEL_CLASS = \Models\UsersLoginLog::class;

	public static function getTableHead($only_values = false, $show_all = false, $filters = [])
	{
		$table_head = array();
		$table_head['id']          = array('name' => 'id',           'column_td' => 'id');
		$table_head['created_at']  = array('name' => 'date',         'column_td' => 'created_at');
		$table_head['event']       = array('name' => 'event',        'column_td' => 'event');
		$table_head['user_id']     = array('name' => 'display_name', 'column_td' => 'user_id');
		$table_head['IP']          = array('name' => 'ip_address',   'column_td' => 'IP');
		$table_head['device_info'] = array('name' => 'browser',      'column_td' => 'device_info');
		return self::getTableHeadHtml($table_head, $only_values, $show_all);
	}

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

	public function list(): void
	{
		$data = self::getDataForTemplate_List();
		$data['page-id'] = 'users-login-log-page';
		Core::$template_obj->loadTemplate('_default_', $data);
		Core::$template_obj->showHtml();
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
