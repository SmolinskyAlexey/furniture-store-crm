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

// A new order's phone (or email) is in client cards: a card is taken silently only when it is clearly the same client
$cards = [
	['id' => 10, 'name' => 'Ольга', 'last_order_at' => '2025-01-10 10:00:00'],
	['id' => 11, 'name' => 'Ольга  Петровна ', 'last_order_at' => null],
	['id' => 12, 'name' => 'Иван', 'last_order_at' => '2026-03-01 09:00:00'],
];
$one = [['id' => 5, 'name' => 'Ольга', 'last_order_at' => null]];
$take = static fn(int $id): array => ['id' => $id, 'ask' => false];
$ask = ['id' => 0, 'ask' => true];
check(Clients::resolveOrderClient([], 'Мария') === $take(0), 'no card with this phone: a new card');
check(Clients::resolveOrderClient([], '') === $take(0), 'no card and no name: nothing to attach');
check(Clients::resolveOrderClient($cards, 'ольга петровна') === $take(11), 'the same name wins, case and spaces ignored');
check(Clients::resolveOrderClient($one, ' ольга ') === $take(5), 'one card with the same name');
check(Clients::resolveOrderClient($one, 'Мария') === $ask, 'one card with another name: asked, not attached silently');
check(Clients::resolveOrderClient($cards, 'Мария') === $ask, 'several cards, another name: asked');
check(Clients::resolveOrderClient($one, '') === $take(5), 'no name typed, one card: that card');
check(Clients::resolveOrderClient($cards, '  ') === $ask, 'no name typed, several cards: asked');
check(Clients::resolveOrderClient($one, 'Мария', '5') === $take(5), 'the manager chose the card');
check(Clients::resolveOrderClient($one, 'Мария', 'new') === $take(0), 'the manager chose a new card');
check(Clients::resolveOrderClient($one, 'Ольга', 'new') === $take(0), 'a new card even with the same name, when chosen');
check(Clients::resolveOrderClient($cards, '', 'new') === $ask, 'a new card needs a name: asked again');
check(Clients::resolveOrderClient($one, 'Мария', '12') === $ask, 'a card that does not have this phone cannot be chosen');
check(Clients::resolveOrderClient($one, 'Мария', '5 OR 1') === $ask, 'only a card id or new is accepted');
check(Clients::resolveOrderClient($one, 'Ольга', '12') === $ask, 'an answer that fits no card is asked again, not replaced by the name match');
$twins = [['id' => 20, 'name' => 'Ольга', 'last_order_at' => null], ['id' => 21, 'name' => ' ольга', 'last_order_at' => null], ['id' => 22, 'name' => 'Иван', 'last_order_at' => null]];
check(Clients::resolveOrderClient($twins, 'Ольга') === $ask, 'two cards with the same name and phone can be two people: asked, not the first one');
check(Clients::resolveOrderClient($twins, 'Ольга', '21') === $take(21), 'the manager chose one of them');
check(Clients::resolveOrderClient($twins, 'Иван') === $take(22), 'the only card with this name is still taken');
check(Clients::resolveOrderClient($one, 'Ольга', '', true) === $ask, 'not every card was read: nothing is taken silently');
check(Clients::resolveOrderClient($one, 'Мария', '5', true) === $take(5), 'not every card was read: the manager chose');

// The answer counts only for the cards and the name it was given for
$lookup = ['by' => 'phone', 'cards' => $twins, 'truncated' => false];
$key = Clients::orderChoiceKey($lookup, 'Ольга');
check(strlen($key) === 32 && $key === Clients::orderChoiceKey(['by' => 'phone', 'cards' => array_reverse($twins), 'truncated' => false], ' ОЛЬГА '), 'the key does not depend on card order, case or spaces');
check($key !== Clients::orderChoiceKey($lookup, 'Мария'), 'another name: another key');
check($key !== Clients::orderChoiceKey(['by' => 'phone', 'cards' => array_slice($twins, 0, 2), 'truncated' => false], 'Ольга'), 'other cards (another phone, a card added meanwhile): another key');
check($key !== Clients::orderChoiceKey(['by' => 'email'] + $lookup, 'Ольга'), 'found by email: another key');
check(Clients::acceptedOrderChoice($lookup, 'Ольга', ' 21 ', $key) === '21', 'the answer for these cards and this name is taken');
check(Clients::acceptedOrderChoice($lookup, 'Мария', 'new', $key) === '', 'the name changed after the answer: the old answer is dropped');
check(Clients::acceptedOrderChoice($lookup, 'Ольга', 'new', '') === '', 'an answer without a key is dropped');
check(Clients::acceptedOrderChoice($lookup, 'Ольга', ['new'], $key) === '' && Clients::acceptedOrderChoice($lookup, 'Ольга', 'new', ['x']) === '', 'only strings are accepted');

// The question names what matched, lists the cards with the same name first and says when not all are shown
$reply = Clients::orderChoiceReply($lookup, 'Иван');
check($reply['data']['code'] === 'client_choice' && $reply['data']['can_create'] === true && $reply['data']['choice_key'] === Clients::orderChoiceKey($lookup, 'Иван'), 'the reply carries the key for this question');
check(array_column($reply['data']['clients'], 'id') === [22, 20, 21], 'the card with the same name is first: ' . json_encode(array_column($reply['data']['clients'], 'id')));
$reply = Clients::orderChoiceReply($lookup, 'Ольга');
check(str_contains($reply['error'], 'с таким же именем') && str_starts_with($reply['error'], 'Этот телефон') && $reply['data']['matched_by'] === 'phone', 'several cards with the same name: ' . $reply['error']);
$reply = Clients::orderChoiceReply(['by' => 'email', 'cards' => [['id' => 5, 'name' => '<b>Ольга</b>', 'phone' => '', 'orders_count' => '2', 'last_order_at' => '2026-03-01 10:00:00']], 'truncated' => false], 'Мария');
check(str_starts_with($reply['error'], 'Этот email уже есть в карточке клиента с другим именем') && $reply['data']['matched_by'] === 'email', 'found by email, not by phone: ' . $reply['error']);
check($reply['data']['clients'] === [['id' => 5, 'name' => '<b>Ольга</b>', 'phone' => '', 'orders_count' => 2, 'last_order_at' => '01.03.2026']], 'card fields as data');
$reply = Clients::orderChoiceReply(['by' => 'phone', 'cards' => $twins, 'truncated' => true], '');
check($reply['data']['can_create'] === false && $reply['data']['truncated'] === true && str_contains($reply['error'], 'показаны первые ' . Clients::ORDER_CANDIDATES_LIMIT), 'more cards than read: said so: ' . $reply['error']);

echo "PASS: client status, source and debt filters\n";
