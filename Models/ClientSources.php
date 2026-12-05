<?php

namespace Models;

/** Where clients come from (Instagram, a recommendation, ...): chosen in the order, copied to the client. */
class ClientSources extends _Base_ {

	public static string $table_name  = 'client_sources';
	public static string $table_alias = 'cs';

	protected static $default_sort_col = 'sorting_order';
	protected static $default_sort_dir = 'ASC';

	public const SEARCH_KEYS = ['id', 'name'];

	/** @return list<array{id:int,name:string}> active sources for a select, plus $keepId when it is inactive */
	public static function options(int $keepId = 0): array
	{
		global $SQL;
		$rows = (array)$SQL->getAllResults('SELECT `id`, `name` FROM `client_sources` WHERE `is_active` = 1' . ($keepId > 0 ? ' OR `id` = ' . $keepId : '') . ' ORDER BY `sorting_order`, `name`');
		return array_map(fn($row) => ['id' => (int)$row['id'], 'name' => (string)$row['name']], $rows);
	}

	public static function validId(mixed $id): ?int
	{
		$id = is_scalar($id) ? (int)$id : 0;
		return ($id > 0 && self::checkItemByID($id)) ? $id : null;
	}

	/** Sources with the number of clients, orders and the sum of orders (without cancelled and deleted ones). */
	public static function getList(int $start = 0, int $num = 0, array $filters = []): array
	{
		global $SQL;
		$limit = $num > 0 ? ' LIMIT ' . max(0, $start) . ', ' . $num : '';
		return (array)$SQL->getAllResults('
			SELECT cs.*,
				(SELECT COUNT(*) FROM `clients` c WHERE c.`source_id` = cs.`id`) AS clients_count,
				COALESCE(st.orders_count, 0) AS orders_count,
				COALESCE(st.orders_sum, 0) AS orders_sum
			FROM `client_sources` cs
			LEFT JOIN (
				SELECT o.`client_source_id`, COUNT(*) AS orders_count, SUM(o.`total_amount_income`) AS orders_sum
				FROM `orders` o
				WHERE o.`deleted_at` IS NULL AND o.`isMarkedForDeletion` = 0 AND o.`client_source_id` IS NOT NULL AND ' . Clients::notCancelledSql('o') . '
				GROUP BY o.`client_source_id`
			) st ON st.`client_source_id` = cs.`id`
			' . static::getWhereSqlParts($filters) . '
			ORDER BY cs.`sorting_order` ASC, cs.`name` ASC
			' . $limit);
	}

	public static function isUsed(int $id): bool
	{
		global $SQL;
		$row = $SQL->getFirstResult('SELECT (SELECT COUNT(*) FROM `clients` WHERE `source_id` = ' . $id . ') + (SELECT COUNT(*) FROM `orders` WHERE `client_source_id` = ' . $id . ') AS n');
		return !empty($row['n']);
	}
}
