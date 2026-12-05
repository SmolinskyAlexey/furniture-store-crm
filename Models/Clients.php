<?php

namespace Models;

class Clients extends _Base_ {

	public static string $table_name  = 'clients';
	public static string $table_alias = 'cl';

    protected static $default_sort_col = 'id';
    protected static $default_sort_dir = 'ASC';

	public const SEARCH_KEYS = [
		'id',
		'name',
		'email',
		'phone',
		'comment',
	];

	/**
	 * Client status, computed from the client's orders (deleted and cancelled orders do not count), as in the
	 * logistics WebCRM. Furniture is bought rarely, so the client becomes lost after a year, not after 180 days.
	 */
	public const ACTIVE_DAYS = 180;
	public const LOST_DAYS   = 365;
	/** The client card lists at most this many orders. */
	public const ORDERS_TAB_LIMIT = 200;
	public const SEGMENTS = [
		'potential' => ['name' => 'Потенциальный', 'color' => '#e0f9ff', 'hint' => 'Ещё не покупал: нет заказов или все отменены'],
		'active'    => ['name' => 'Активный',      'color' => '#cdffcc', 'hint' => 'Заказ за последние ' . self::ACTIVE_DAYS . ' дней или есть незакрытый заказ'],
		'inactive'  => ['name' => 'Неактивный',    'color' => '#fff5b8', 'hint' => 'Последний заказ ' . self::ACTIVE_DAYS . '–' . self::LOST_DAYS . ' дней назад'],
		'lost'      => ['name' => 'Потерянный',    'color' => '#ffc2c2', 'hint' => 'Последний заказ больше года назад'],
	];

	/** SQL condition: the order (alias $alias) is not cancelled. */
	public static function notCancelledSql(string $alias = 'o'): string
	{
		return "NOT EXISTS (SELECT 1 FROM `order_statuses` os_c WHERE os_c.`id` = $alias.`status_id` AND os_c.`tech_name` = 'canceled')";
	}

	/** Per-client order totals: count, last order, open orders, sum and debt. */
	private static function statsSql(string $where = ''): string
	{
		return "SELECT o.`client_id`,
				COUNT(*) AS orders_count,
				MAX(o.`created_at`) AS last_order_at,
				SUM(NOT EXISTS (SELECT 1 FROM `order_statuses` os_f WHERE os_f.`id` = o.`status_id` AND os_f.`tech_name` IN ('finished', 'canceled'))) AS open_orders,
				SUM(COALESCE(o.`total_amount_income`, 0)) AS orders_sum,
				SUM(GREATEST(COALESCE(o.`total_amount_debt`, 0), 0)) AS debt
			FROM `orders` o
			WHERE o.`deleted_at` IS NULL AND o.`isMarkedForDeletion` = 0 AND o.`client_id` > 0 AND " . self::notCancelledSql('o') . $where . "
			GROUP BY o.`client_id`";
	}

	private static function segmentSql(): string
	{
		return "CASE
			WHEN st.`client_id` IS NULL THEN 'potential'
			WHEN st.`open_orders` > 0 OR st.`last_order_at` >= NOW() - INTERVAL " . self::ACTIVE_DAYS . " DAY THEN 'active'
			WHEN st.`last_order_at` >= NOW() - INTERVAL " . self::LOST_DAYS . " DAY THEN 'inactive'
			ELSE 'lost' END";
	}

	private static function fromSql(): string
	{
		return 'FROM `clients` cl
			LEFT JOIN (' . self::statsSql() . ') st ON st.`client_id` = cl.`id`
			LEFT JOIN `client_sources` src ON src.`id` = cl.`source_id`';
	}

	public static function getWhereSqlParts(array $filters = []): string
	{
		$parts = [];

		$search = isset($filters['search']) && is_scalar($filters['search']) ? \Helpers\Processing\StringData::safeString($filters['search']) : '';
		if ($search !== '') {
			$like = '"%' . str_replace('\\', '\\\\', $search) . '%"';
			$or = [];
			foreach (static::SEARCH_KEYS as $key) {
				$or[] = 'cl.`' . $key . '` LIKE ' . $like;
			}
			// "050 123-45" finds 0501234567: the phone is kept as digits
			$digits = preg_replace('/\D+/', '', (string)$filters['search']);
			if (strlen($digits) >= 5) {
				$or[] = "cl.`phone` LIKE '%" . $digits . "%'";
			}
			$parts[] = '(' . implode(' OR ', $or) . ')';
		}

		$segment = $filters['segment'] ?? '';
		if (is_string($segment) && isset(self::SEGMENTS[$segment])) {
			$parts[] = self::segmentSql() . " = '" . $segment . "'";
		}

		$source = $filters['source_id'] ?? '';
		if ($source === 'none') {
			$parts[] = 'cl.`source_id` IS NULL';
		} elseif (is_scalar($source) && (int)$source > 0) {
			$parts[] = 'cl.`source_id` = ' . (int)$source;
		}

		$onlyDebt = $filters['only_debt'] ?? '';
		if (!empty($onlyDebt) && $onlyDebt !== 'false') {
			$parts[] = 'st.`debt` > 0';
		}

		if (isset($filters['id']) && is_scalar($filters['id']) && (int)$filters['id'] > 0) {
			$parts[] = 'cl.`id` = ' . (int)$filters['id'];
		}

		return $parts ? ' WHERE ' . implode(' AND ', $parts) : '';
	}

	/** Clients with their status, source, number of orders, sum and debt. */
	public static function getList(int $start = 0, int $num = 0, array $filters = []): array
	{
		global $SQL;
		$limit = $num > 0 ? ' LIMIT ' . max(0, $start) . ', ' . $num : '';
		return (array)$SQL->getAllResults('
			SELECT cl.*,
				src.`name` AS source_name,
				COALESCE(st.`orders_count`, 0) AS orders_count,
				st.`last_order_at`,
				COALESCE(st.`open_orders`, 0) AS open_orders,
				COALESCE(st.`orders_sum`, 0) AS orders_sum,
				COALESCE(st.`debt`, 0) AS debt,
				' . self::segmentSql() . ' AS segment
			' . self::fromSql() . '
			' . static::getWhereSqlParts($filters) . '
			ORDER BY cl.`id` ' . static::$default_sort_dir . '
			' . $limit);
	}

	public static function getNumRecords(array $filters = array(), $fast_filter = ''): int
	{
		global $SQL;
		$row = $SQL->getFirstResult('SELECT COUNT(*) AS num ' . self::fromSql() . ' ' . static::getWhereSqlParts($filters));
		return (int)($row['num'] ?? 0);
	}

	/** Status, totals and source of one client; empty when the client does not exist. */
	public static function summary(int $clientId): array
	{
		return $clientId > 0 ? (self::getList(0, 1, ['id' => $clientId])[0] ?? []) : [];
	}

	/** The client's orders, newest first, with paid and debt amounts. Cancelled orders are listed but not counted. */
	public static function orders(int $clientId, int $limit = self::ORDERS_TAB_LIMIT): array
	{
		global $SQL;
		if ($clientId <= 0) {
			return [];
		}
		return (array)$SQL->getAllResults('
			SELECT o.`id`, o.`order_number`, o.`created_at`, o.`status_id`, os.`name` AS status_name, os.`tech_name` AS status_tech,
				o.`total_amount_income` AS total,
				(COALESCE(o.`prepay`, 0) + COALESCE(o.`prepay_2`, 0) + COALESCE(o.`postpay`, 0) + COALESCE(o.`postpay2`, 0)) AS paid,
				GREATEST(COALESCE(o.`total_amount_debt`, 0), 0) AS debt,
				o.`warehouse_id`, w.`name` AS warehouse_name, src.`name` AS source_name
			FROM `orders` o
			LEFT JOIN `order_statuses` os ON os.`id` = o.`status_id`
			LEFT JOIN `warehouses` w ON w.`id` = o.`warehouse_id`
			LEFT JOIN `client_sources` src ON src.`id` = o.`client_source_id`
			WHERE o.`client_id` = ' . $clientId . ' AND o.`deleted_at` IS NULL AND o.`isMarkedForDeletion` = 0
			ORDER BY o.`created_at` DESC, o.`id` DESC
			LIMIT ' . max(1, $limit));
	}

	/** The most cards read for one phone (production has at most 9); with more the manager always decides. */
	public const ORDER_CANDIDATES_LIMIT = 100;

	/**
	 * Cards an order without a chosen client may belong to: those with its phone, else those with its email.
	 * Oldest first, with the number and date of their orders, so the manager can tell them apart.
	 *
	 * @return array{by:string, cards:list<array<string,mixed>>, truncated:bool} by: 'phone', 'email' or '' (no card)
	 */
	public static function orderCandidates(string $phone, string $email = ''): array
	{
		global $SQL;
		foreach (['phone' => trim($phone), 'email' => trim($email)] as $column => $value) {
			if ($value === '') {
				continue;
			}
			$live = 'o.`client_id` = cl.`id` AND o.`deleted_at` IS NULL AND o.`isMarkedForDeletion` = 0';
			$rows = (array)$SQL->getAllResults("
				SELECT cl.`id`, cl.`name`, cl.`phone`,
					(SELECT COUNT(*) FROM `orders` o WHERE $live) AS orders_count,
					(SELECT MAX(o.`created_at`) FROM `orders` o WHERE $live) AS last_order_at
				FROM `clients` cl
				WHERE cl.`$column` = '" . $SQL->escape($value) . "'
				ORDER BY cl.`id` ASC
				LIMIT " . (self::ORDER_CANDIDATES_LIMIT + 1));
			if ($rows) {
				return [
					'by' => $column,
					'cards' => array_slice($rows, 0, self::ORDER_CANDIDATES_LIMIT),
					'truncated' => count($rows) > self::ORDER_CANDIDATES_LIMIT,
				];
			}
		}
		return ['by' => '', 'cards' => [], 'truncated' => false];
	}

	/**
	 * Which card a new order without a chosen client goes to. One phone can be a family's or a contact person's,
	 * and two cards with the same name and phone can still be two people, so a card is taken silently only when
	 * it is clearly the one: the only card with the same name, or no name typed and a single card. Otherwise the
	 * manager decides ($choice: a card id from $cards, or 'new'; see acceptedOrderChoice()).
	 *
	 * @param list<array{id:mixed,name:mixed}> $cards from orderCandidates()
	 * @param bool $truncated not every card was read: nothing is taken silently
	 * @return array{id:int, ask:bool} id 0 without ask: a new card is created (when a name is typed)
	 */
	public static function resolveOrderClient(array $cards, string $name, string $choice = '', bool $truncated = false): array
	{
		if (!$cards) {
			return ['id' => 0, 'ask' => false];
		}
		$wanted = self::sameNameKey($name);
		$choice = trim($choice);
		if ($choice === 'new' && $wanted !== '') {
			return ['id' => 0, 'ask' => false];
		}
		if (ctype_digit($choice)) {
			foreach ($cards as $card) {
				if ((int)$card['id'] === (int)$choice) {
					return ['id' => (int)$card['id'], 'ask' => false];
				}
			}
		}
		if ($choice !== '' || $truncated) {
			return ['id' => 0, 'ask' => true];
		}
		if ($wanted !== '') {
			$same = array_values(array_filter($cards, static fn(array $card): bool => self::sameNameKey((string)$card['name']) === $wanted));
			if (count($same) === 1) {
				return ['id' => (int)$same[0]['id'], 'ask' => false];
			}
		} elseif (count($cards) === 1) {
			return ['id' => (int)$cards[0]['id'], 'ask' => false];
		}
		return ['id' => 0, 'ask' => true];
	}

	/**
	 * Ties the manager's answer to what was asked: the cards found and the typed name. When the phone, email or
	 * name changes, or a card is added meanwhile, the old answer no longer fits and the manager is asked again.
	 */
	public static function orderChoiceKey(array $lookup, string $name): string
	{
		$ids = array_map(static fn(array $card): int => (int)$card['id'], $lookup['cards'] ?? []);
		sort($ids);
		return substr(hash('sha256', json_encode([(string)($lookup['by'] ?? ''), $ids, self::sameNameKey($name), !empty($lookup['truncated'])])), 0, 32);
	}

	/** The answer sent with the order, or '' when it was given for other cards or another name. */
	public static function acceptedOrderChoice(array $lookup, string $name, mixed $choice, mixed $key): string
	{
		if (!is_string($choice) || !is_string($key) || trim($choice) === '') {
			return '';
		}
		return hash_equals(self::orderChoiceKey($lookup, $name), $key) ? trim($choice) : '';
	}

	/**
	 * The question to the manager: why the order is not saved yet, and the cards to choose from (those with the
	 * same name first). Card names are data: the page shows them as text.
	 *
	 * @return array{error:string, data:array<string,mixed>}
	 */
	public static function orderChoiceReply(array $lookup, string $name): array
	{
		$wanted = self::sameNameKey($name);
		$canCreate = $wanted !== '';
		$cards = $lookup['cards'] ?? [];
		$isSame = static fn(array $card): bool => $canCreate && self::sameNameKey((string)$card['name']) === $wanted;
		$same = array_values(array_filter($cards, $isSame));
		$cards = array_merge($same, array_values(array_filter($cards, static fn(array $card): bool => !$isSame($card))));
		$what = ($lookup['by'] ?? '') === 'email' ? 'Этот email' : 'Этот телефон';
		if (!$canCreate) {
			$error = $what . ' есть в нескольких карточках клиентов. Выберите карточку или впишите имя клиента, чтобы создать новую.';
		} elseif (count($same) > 1) {
			$error = $what . ' есть в нескольких карточках клиента с таким же именем. Выберите карточку или создайте новую.';
		} elseif (count($same) === 1) {
			$error = $what . ' есть в нескольких карточках клиентов. Выберите карточку или создайте новую.';
		} else {
			$error = $what . (count($cards) === 1 ? ' уже есть в карточке клиента с другим именем.' : ' уже есть в карточках клиентов с другими именами.')
				. ' Выберите карточку или создайте новую.';
		}
		if (!empty($lookup['truncated'])) {
			$error .= ' Карточек больше ' . self::ORDER_CANDIDATES_LIMIT . ', показаны первые ' . self::ORDER_CANDIDATES_LIMIT . '.';
		}
		return ['error' => $error, 'data' => [
			'code' => 'client_choice',
			'can_create' => $canCreate,
			'matched_by' => (string)($lookup['by'] ?? ''),
			'truncated' => !empty($lookup['truncated']),
			'choice_key' => self::orderChoiceKey($lookup, $name),
			'clients' => array_map(static fn(array $card): array => [
				'id' => (int)$card['id'],
				'name' => (string)($card['name'] ?? ''),
				'phone' => (string)($card['phone'] ?? ''),
				'orders_count' => (int)($card['orders_count'] ?? 0),
				'last_order_at' => empty($card['last_order_at']) ? '' : date('d.m.Y', strtotime((string)$card['last_order_at'])),
			], $cards),
		]];
	}

	/** A name compared without case and extra spaces. */
	private static function sameNameKey(string $name): string
	{
		return mb_strtolower(trim(preg_replace('/\s+/u', ' ', $name) ?? ''));
	}

	/** Gives the client the order's source when the client has none yet. */
	public static function fillEmptySource(int $clientId, ?int $sourceId): void
	{
		global $SQL;
		if ($clientId > 0 && $sourceId !== null && $sourceId > 0) {
			$SQL->myQuery('UPDATE `clients` SET `source_id` = ' . $sourceId . ' WHERE `id` = ' . $clientId . ' AND `source_id` IS NULL');
		}
	}
}
