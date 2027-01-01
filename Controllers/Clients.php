<?php

namespace Controllers;

use System\Core;

class Clients extends _Base_ {

	public static $tableSettingsKey = 'clients';

    protected const MODEL_CLASS = \Models\Clients::class;
	protected const PAGE_ID = 'clients-page';

	protected const COLUMNS = [
		'id'           => '№',
		'name'         => 'name',
		'phone'        => 'phone',
		'segment'      => 'client_status',
		'source_name'  => 'client_source',
		'orders_count' => 'orders_count',
		'debt'         => 'debt',
		'last_order'   => 'last_order',
		'email'        => 'email',
		'comment'      => 'comment',
		'created_at'   => 'created_at',
		'actions'      => 'actions',
	];

	public function __construct()
	{
		\System\Template::$createBtn = true;
	}


	public static function getFilters()
	{
		$segments = [];
		foreach (\Models\Clients::SEGMENTS as $id => $segment) {
			$segments[] = ['id' => $id, 'name' => $segment['name']];
		}
		$sources = \Models\ClientSources::options();
		$sources[] = ['id' => 'none', 'name' => 'Не указан'];

		$filters = array(
			'select-segment' => array('type' => 'select', 'title' => \System\Lang::getText('client_status'), 'custom_data' => $segments),
			'select-source'  => array('type' => 'select', 'title' => \System\Lang::getText('client_source'), 'custom_data' => $sources),
			'only-debt'      => array('type' => 'checkbox', 'title' => \System\Lang::getText('only_with_debt')),
			'search'         => array('type' => 'search-input'),
		);
		return self::getFiltersHtml($filters);
	}


	/** One list row for the page: status name and color, dates as d.m.Y. */
	public static function listRow(array $row): array
	{
		$segment = \Models\Clients::SEGMENTS[$row['segment'] ?? ''] ?? null;
		$row['segment_name']  = $segment['name'] ?? '';
		$row['segment_color'] = $segment['color'] ?? '';
		$row['segment_hint']  = $segment['hint'] ?? '';
		$row['last_order']    = !empty($row['last_order_at']) ? date('d.m.Y', strtotime($row['last_order_at'])) : '';
		$row['created_at']    = !empty($row['created_at']) ? date('d.m.Y', strtotime($row['created_at'])) : '';
		$row['orders_count']  = (int)($row['orders_count'] ?? 0);
		$row['debt']          = round((float)($row['debt'] ?? 0), 2);
		$row['orders_sum']    = round((float)($row['orders_sum'] ?? 0), 2);
		unset($row['last_order_at']);
		return $row;
	}

	/** Source from the form: an existing source id, or null for "not set". */
	private static function postedSourceId(): ?int
	{
		return \Models\ClientSources::validId($_POST['source_id'] ?? null);
	}

    public function ajax(): void {

		if (!isset($_POST['action'])) {
            \System\Core::exit('error _POST action');
		}

		//-----------------------
        if ($_POST['action'] == 'get_list') {
            $offset = (int)($_POST['offset'] ?? 0);
			$limit  = (int)($_POST['limit'] ?? 20);
			$limit  = ($limit > 0 && $limit <= 200) ? $limit : 20;
			$resp   = \Models\Clients::getList(max(0, $offset), $limit, $_POST);

			$list = array_map([self::class, 'listRow'], $resp);

            \System\Response::okJSON([
                'list'      => $list,
                'total_num' => \Models\Clients::getNumRecords($_POST),
            ]);
        }

		//-----------------------
		else if ($_POST['action'] == 'load_card') {

			$id = (int)($_POST['id'] ?? 0);
			$data = $id > 0 ? (array)\Models\Clients::getFullInfo($id) : [];
			if ($id > 0 && empty($data)) {
				\System\Core::exit(\System\Lang::getText('error_parametrs'));
			}
			$data['summary'] = $id > 0 ? self::listRow(\Models\Clients::summary($id)) : [];
			$data['orders']  = $id > 0 ? \Models\Clients::orders($id) : [];
			$data['sources'] = \Models\ClientSources::options((int)($data['source_id'] ?? 0));

			echo \System\Core::$template_obj->loadTemplatePart('cards/clients_card', $data);
			\System\Core::exit();
		}

		//-----------------------
		else if ($_POST['action'] == 'add') {

			$clientName = trim((string)($_POST['name'] ?? ''));
			$clientPhone = \Helpers\Processing\ClientPhone::normalize((string)($_POST['phone'] ?? '')) ?: trim((string)($_POST['phone'] ?? ''));
			$clientEmail = trim((string)($_POST['email'] ?? ''));

			if ($clientName === '' || $clientPhone === '') {
				\System\Response::showJSONError('Не заполнено одно из обязательных полей (Имя, Номер Телефона)');
			}

			$clientsSearch = \Models\Clients::getFullInfoCustom(["phone" => $clientPhone]);
			if (isset($clientsSearch["id"])) {
				\System\Response::showJSONError('Дубликат по полю phone');
			}
			if ($clientEmail !== '') {
				$clientsSearch = \Models\Clients::getFullInfoCustom(["email" => $clientEmail]);
				if (isset($clientsSearch["id"])) {
					\System\Response::showJSONError('Дубликат по полю E-Mail');
				}
			}

			$id = self::MODEL_CLASS::insert([
				'name'       => $clientName,
				'phone'      => $clientPhone,
				'email'      => $clientEmail === '' ? NULL : $clientEmail,
				'comment'    => $_POST['comment'] ?? '',
				'source_id'  => self::postedSourceId(),
				'created_at' => date("Y-m-d H:i:s"),
			]);
			if (!empty($id)) {
				\System\Response::okJSON(['id' => $id]);
			}
			\System\Response::showJSONError('Ошибка при создании клиента.');
		}
		else if ($_POST['action'] == 'edit') {

			$id = (int) ($_POST['item_id'] ?? 0);
			if ($id > 0) {

				$check = self::MODEL_CLASS::checkItemByID($id);
				if (empty($check)) {
					exit('error');
				}

				$update = [
					'name'      => $_POST['name'] ?? '',
					'phone'     => \Helpers\Processing\ClientPhone::normalize((string)($_POST['phone'] ?? '')) ?: trim((string)($_POST['phone'] ?? '')),
					'email'     => $_POST['email'] ?? '',
					'comment'   => $_POST['comment'] ?? '',
					'source_id' => self::postedSourceId(),
				];

				self::MODEL_CLASS::update($id, $update);

				\System\Response::okJSON();

			}
			\System\Response::showJSONError('Не передан id');

		}

		//-----------------------
		self::ajaxActionsCommon();

    }

}
