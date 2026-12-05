<?php
declare(strict_types=1);

// Clients list: status (potential / active / inactive / lost), source and debt filters accept only known values.
define('PATH', dirname(__DIR__));
require dirname(__DIR__) . '/Helpers/Processing/StringData.php';
require dirname(__DIR__) . '/Models/_Base_.php';
require dirname(__DIR__) . '/Models/Clients.php';

use Models\Clients;

function check(bool $ok, string $message): void { if (!$ok) throw new RuntimeException('FAIL: ' . $message); }

check(Clients::getWhereSqlParts([]) === '', 'no filters, no WHERE');
check(Clients::getWhereSqlParts(['action' => 'get_list', 'offset' => '0', 'limit' => '20']) === '', 'request fields that are not filters are ignored');

$lost = Clients::getWhereSqlParts(['segment' => 'lost']);
check(str_contains($lost, "= 'lost'") && str_contains($lost, 'INTERVAL ' . Clients::LOST_DAYS . ' DAY') && str_contains($lost, 'INTERVAL ' . Clients::ACTIVE_DAYS . ' DAY'), 'lost segment uses both thresholds: ' . $lost);
check(Clients::LOST_DAYS > Clients::ACTIVE_DAYS, 'a client is inactive before being lost');
check(array_keys(Clients::SEGMENTS) === ['potential', 'active', 'inactive', 'lost'], 'four statuses as in the logistics WebCRM');
check(Clients::getWhereSqlParts(['segment' => "lost' OR '1'='1"]) === '', 'unknown segment is ignored');
check(Clients::getWhereSqlParts(['segment' => ['lost']]) === '', 'segment must be a string');

check(str_contains(Clients::getWhereSqlParts(['source_id' => 'none']), 'cl.`source_id` IS NULL'), 'clients without a source');
check(str_contains(Clients::getWhereSqlParts(['source_id' => '3 OR 1=1']), 'cl.`source_id` = 3') && !str_contains(Clients::getWhereSqlParts(['source_id' => '3 OR 1=1']), 'OR 1=1'), 'source id is an integer');
check(Clients::getWhereSqlParts(['source_id' => 'all']) === '', 'all sources');

check(Clients::getWhereSqlParts(['only_debt' => 'false']) === '', 'unchecked debt box');
check(str_contains(Clients::getWhereSqlParts(['only_debt' => '1']), 'st.`debt` > 0'), 'only clients with debt');

$phone = Clients::getWhereSqlParts(['search' => '050 123-45']);
check(str_contains($phone, "cl.`phone` LIKE '%05012345%'"), 'a typed phone with spaces finds the stored digits: ' . $phone);
$quoted = Clients::getWhereSqlParts(['search' => "O'Neil\" end\\"]);
check(!str_contains($quoted, "O'Neil") && !str_contains($quoted, 'Neil"') && !str_contains($quoted, '\\"'),'quotes and a trailing backslash cannot leave the LIKE string: ' . $quoted);

$sql = (new ReflectionMethod(Clients::class, 'statsSql'))->invoke(null);
check(str_contains($sql, "`deleted_at` IS NULL") && str_contains($sql, "`isMarkedForDeletion` = 0") && str_contains($sql, "'canceled'"), 'deleted, marked for deletion and cancelled orders do not count');

// An order with a phone that several old cards share goes to one predictable card
$cards = [
	['id' => 10, 'name' => 'Ольга', 'last_order_at' => '2025-01-10 10:00:00'],
	['id' => 11, 'name' => 'Ольга  Петровна ', 'last_order_at' => null],
	['id' => 12, 'name' => 'Иван', 'last_order_at' => '2026-03-01 09:00:00'],
];
check(Clients::pickClient([]) === 0, 'no card with this phone');
check(Clients::pickClient($cards, 'ольга петровна') === 11, 'the same name wins, case and spaces ignored');
check(Clients::pickClient($cards, 'Мария') === 12, 'another name: the card with the latest order');
check(Clients::pickClient($cards) === 12, 'no name: the card with the latest order');
check(Clients::pickClient([['id' => 5, 'name' => 'А', 'last_order_at' => null], ['id' => 7, 'name' => 'Б', 'last_order_at' => null]]) === 5, 'no orders anywhere: the oldest card');

echo "PASS: client status, source and debt filters\n";
