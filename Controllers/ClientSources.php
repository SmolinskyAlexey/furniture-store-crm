<?php

namespace Controllers;

use System\Core;

/** Admin block → client sources: the list for the order and client cards, with clients/orders per source. */
class ClientSources extends _Base_ {

	public static $tableSettingsKey = 'client_sources';

	protected const MODEL_CLASS = \Models\ClientSources::class;
	protected const PAGE_ID = 'client-sources-page';

	protected const COLUMNS = [
		'id'            => 'id',
		'name'          => 'name',
		'sorting_order' => 'sorting_order',
		'is_active'     => 'is_active',
		'clients_count' => 'clients_count',
		'orders_count'  => 'orders_count',
		'orders_sum'    => 'orders_sum',
		'actions'       => 'actions',
	];

	public function __construct()
	{
		\System\Template::$createBtn = true;
	}


	/** @return array{name:string,sorting_order:int,is_active:int} the posted fields, cleaned */
	private static function postedFields(): array
	{
		$name = trim(strip_tags((string)($_POST['name'] ?? '')));
		$name = mb_substr(preg_replace('/\s+/u', ' ', $name), 0, 100);
		if ($name === '') {
			\System\Response::showJSONError('Укажите название источника');
		}
		return [
			'name'          => $name,
			'sorting_order' => max(0, min(100000, (int)($_POST['sorting_order'] ?? 100))),
			'is_active'     => !empty($_POST['is_active']) ? 1 : 0,
		];
	}

	public function ajax(): void
	{
		$action = (string)($_POST['action'] ?? '');

		if ($action === 'get_list') {
			$offset = max(0, (int)($_POST['offset'] ?? 0));
			$limit  = (int)($_POST['limit'] ?? 50);
			$limit  = ($limit > 0 && $limit <= 200) ? $limit : 50;
			$list = array_map(static function (array $row): array {
				$row['clients_count'] = (int)$row['clients_count'];
				$row['orders_count']  = (int)$row['orders_count'];
				$row['orders_sum']    = round((float)$row['orders_sum'], 2);
				$row['is_active']     = (int)$row['is_active'];
				return $row;
			}, \Models\ClientSources::getList($offset, $limit, $_POST));

			\System\Response::okJSON([
				'list'      => $list,
				'total_num' => \Models\ClientSources::getNumRecords($_POST),
			]);
		}
		else if ($action === 'add') {
			$id = self::MODEL_CLASS::insert(self::postedFields());
			if (empty($id)) {
				\System\Response::showJSONError(\System\Lang::getText('error_parametrs'));
			}
			\System\Response::okJSON(['id' => $id]);
		}
		else if ($action === 'edit') {
			$id = (int)($_POST['item_id'] ?? 0);
			if ($id <= 0 || !self::MODEL_CLASS::checkItemByID($id)) {
				\System\Response::showJSONError(\System\Lang::getText('error_parametrs'));
			}
			self::MODEL_CLASS::update($id, self::postedFields());
			\System\Response::okJSON();
		}
		else if ($action === 'delete') {
			// A source that clients or orders refer to is switched off instead: the statistics keep it.
			$id = (int)($_POST['item_id'] ?? 0);
			if ($id > 0 && \Models\ClientSources::isUsed($id)) {
				\System\Response::showJSONError('Этот источник уже указан у клиентов или в заказах. Снимите отметку «Активен», и он пропадёт из выбора, а статистика сохранится.');
			}
		}

		self::ajaxActionsCommon();
	}
}
