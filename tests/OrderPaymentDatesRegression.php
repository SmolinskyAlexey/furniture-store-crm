<?php
declare(strict_types=1);

namespace System {
    class Response {
        public static function showJSONError($message, $code = 200, $extra = []): void {
            $GLOBALS['response'] = ['status' => 'error', 'error' => $message] + $extra;
            throw new \TestResponse();
        }
        public static function okJSON($data = []): void {
            $GLOBALS['response'] = ['status' => 'ok'] + $data;
            throw new \TestResponse();
        }
    }
    class Auth { public static $auth_user = ['id' => 1, 'warehouse_id' => 1]; }
    class Template { public static $createBtn; }
    class Lang { public static function getText($key) { return $key; } }
}
namespace Controllers { class _Base_ {} }
namespace Models {
    class CashMovements { public static string $table_name = 'cash_movements'; }
    class Refunds {
        public static function getFullInfoCustom($where) { return $GLOBALS['refund'] ?? null; }
        public static function getFullInfo($id) { return $GLOBALS['refund']; }
        public static function insert($values) { $GLOBALS['store']['refund'] = $values; return 10; }
        public static function update($id, $values) { $GLOBALS['store']['refund'] = $values; return true; }
    }
    class Orders {
        public static function insert($values) {
            $GLOBALS['insertCount'] = ($GLOBALS['insertCount'] ?? 0) + 1;
            $id = 41 + $GLOBALS['insertCount'];
            $GLOBALS['store']['order'] = $values;
            $GLOBALS['store']['requests'][$values['request_token']] = [$values['request_payload_hash'], $id];
            return $id;
        }
        public static function update($id, $values) { $GLOBALS['store']['order'] = $values; return true; }
        public static function getFullInfo($id) { return $GLOBALS['oldOrder']; }
    }
    class Clients {
        public static function update($id, $values) { $GLOBALS['store']['client'] = $values; return true; }
        public static function getColumnValue($col, $where) { return $GLOBALS['client_phone'] ?? ''; }
        public static function getFullInfoCustom($where) { return null; }
        public static function orderCandidates($phone, $email = '') {
            $GLOBALS['store']['lookup_phone'] = $phone;
            $cards = $GLOBALS['candidates'] ?? [];
            return ['by' => $cards ? 'phone' : '', 'cards' => $cards, 'truncated' => false];
        }
        public static function acceptedOrderChoice($lookup, $name, $choice, $key) {
            return $key === 'key-' . count($lookup['cards']) . '-' . $name ? $choice : '';
        }
        public static function orderChoiceReply($lookup, $name) {
            return ['error' => 'choose', 'data' => ['code' => 'client_choice', 'can_create' => $name !== '', 'clients' => $lookup['cards']]];
        }
        public static function resolveOrderClient($cards, $name, $choice = '', $truncated = false) {
            $GLOBALS['store']['resolve'] = [count($cards), $name, $choice];
            if ($choice === 'new') return ['id' => 0, 'ask' => false];
            if ($choice !== '') return ['id' => (int)$choice, 'ask' => false];
            return ['id' => 0, 'ask' => $cards !== []];
        }
        public static function insert($values) { $GLOBALS['store']['new_client'] = $values; return 77; }
        public static function fillEmptySource($id, $sourceId) { $GLOBALS['store']['client_source'] = $sourceId; }
    }
    class ClientSources {
        public static function validId($id) { return (is_scalar($id) && (int)$id > 0) ? (int)$id : null; }
    }
    class Shifts {
        public static function getCurrentShiftId($id) { return 1; }
        public static function appendCashMovement($shift, $entry, $direction, $type = 'other') {
            if ($type === 'other') $type = $direction;
            return self::save($entry, $type);
        }
        public static function updateOrderCashMovement($id, $type, $entry) { return self::save($entry, $type); }
        private static function save($entry, $type) {
            $GLOBALS['cashCalls']++;
            if ($GLOBALS['failCash'] && $GLOBALS['cashCalls'] === 2) return false;
            $GLOBALS['store']['cash'][$type] = \Helpers\OrderPayments::cashValues($entry);
            return true;
        }
    }
}
namespace Helpers {
    class StockRegister {
        public static function deleteMovementWithSource($type, $id) { $GLOBALS['store']['stock_removed'] = $id; }
    }
}
namespace {
    require dirname(__DIR__) . '/Helpers/Processing/ClientPhone.php';
    require dirname(__DIR__) . '/Helpers/OrderPayments.php';
    require dirname(__DIR__) . '/Helpers/OrderSaveTransaction.php';
    require dirname(__DIR__) . '/Controllers/Orders.php';
    require dirname(__DIR__) . '/Controllers/Refunds.php';
    class TestResponse extends RuntimeException {}
    class TestConnection {
        private array $before;
        public function begin_transaction(): bool { $this->before = $GLOBALS['store']; return true; }
        public function commit(): bool { $GLOBALS['committed'] = true; return true; }
        public function rollback(): bool { $GLOBALS['store'] = $this->before; $GLOBALS['rolledBack'] = true; return true; }
        public function prepare($sql) { return new TestStatement($sql); }
        public function query($sql) {
            check(str_contains($sql, 'FROM orders WHERE id = 42 FOR UPDATE'), 'Locks the order before any mutation');
            return new class {
                public function fetch_assoc(): ?array { return $GLOBALS['oldOrder']; }
                public function free(): void {}
            };
        }
    }
    class TestDB {
        public TestConnection $SQLi;
        public function __construct() { $this->SQLi = new TestConnection(); }
        public function getFirstResult($sql) {
            check(str_contains($sql, 'order_id = 42 AND NOT'), 'Checks for independent and nonzero cash movements');
            return $GLOBALS['cashConflict'] ? ['id' => 9] : null;
        }
        public function myQuery($sql) {
            check(str_contains($sql, "order_id = 42 AND direction = 'cash_in' AND amount = 0 AND mov_type IN"), 'Removes only empty order payments');
            if ($GLOBALS['failCash']) return null;
            $GLOBALS['store']['empty_payments_removed'] = true;
            return 1;
        }
    }
    class TestStatement {
        private string $sql;
        private array $params = [];
        private array $results = [];
        public int $affected_rows = 0;
        public function __construct(string $sql) { $this->sql = $sql; }
        public function bind_param($types, &...$values): void { $this->params = &$values; }
        public function execute(): bool {
            return true;
        }
        public function bind_result(&...$values): void { $this->results = &$values; }
        public function fetch(): ?bool {
            if (str_contains($this->sql, 'GET_LOCK')) { $this->results[0] = 1; return true; }
            $row = $GLOBALS['store']['requests'][$this->params[0]] ?? null;
            if ($row === null) return null;
            foreach ($row as $i => $value) $this->results[$i] = $value;
            return true;
        }
        public function close(): void {}
    }
    function check(bool $ok, string $message): void { if (!$ok) throw new RuntimeException($message); }
    if (($argv[1] ?? '') === 'child') {
        [$action, $scenario, $field] = explode(':', $argv[2] . '::');
        $_POST = ['action' => $action, 'item_id' => 42, 'client_id' => 1, 'warehouse_id' => 1, 'status_id' => 1,
            'order_request_token' => str_repeat('a', 32),
            'discount' => 0, 'serv_assembly' => 0, 'serv_packaging' => 0, 'serv_lifting' => 0, 'serv_delivery' => 0];
        $GLOBALS['oldOrder'] = ['id' => 42, 'status_id' => 1, 'payment_method_id' => 0, 'payment_method_2_id' => 0,
            'payment_method_postpay_id' => 0, 'payment_method_postpay2_id' => 0, 'payment_method_services_id' => 0];
        foreach (\Helpers\OrderPayments::FIELDS as $name => $label) {
            $_POST[$name] = $scenario === 'zero' ? 0 : 100;
            $_POST[$name . '_date'] = $scenario === 'zero' ? '' : '2026-10-16';
            $GLOBALS['oldOrder'][$name] = $scenario === 'clear' ? 100 : 0;
            $GLOBALS['oldOrder'][$name . '_date'] = $scenario === 'clear' ? '2026-10-15' : null;
        }
        foreach (['payment_method_id', 'payment_method_2_id', 'payment_method_postpay_id', 'payment_method_postpay2_id', 'payment_method_services_id'] as $method) $_POST[$method] = 1;
        if ($scenario === 'missing') $_POST[$field . '_date'] = '';
        if ($scenario === 'invalid') $_POST[$field . '_date'] = '2026-02-30';
        if ($scenario === 'clear') foreach (\Helpers\OrderPayments::FIELDS as $name => $_) {
            $_POST[$name] = 0; $_POST[$name . '_date'] = '';
        }
        if ($scenario === 'complete') $_POST['status_id'] = 3;
        if (str_starts_with($scenario, 'client_')) {
            // The phone is in a card with another name: the manager is asked; the answer picks the card or a new one
            $_POST['client_id'] = 0;
            $_POST['client_name'] = 'Мария';
            $_POST['client_info'] = '050 123 45 67';
            $GLOBALS['candidates'] = [['id' => 5, 'name' => 'Ольга <b>', 'phone' => '0501234567', 'orders_count' => '2', 'last_order_at' => '2026-03-01 10:00:00']];
            if ($scenario === 'client_pick') $_POST['client_choice'] = '5';
            if ($scenario === 'client_new') $_POST['client_choice'] = 'new';
            // An answer given for other cards or another name (client_choice_key differs): asked again
            if ($scenario === 'client_stale') $_POST['client_choice'] = 'new';
            $_POST['client_choice_key'] = $scenario === 'client_stale' ? 'key-1-Ольга' : 'key-1-Мария';
        }
        $GLOBALS['store'] = ['sentinel' => 'untouched'];
        $GLOBALS['cashCalls'] = 0;
        $GLOBALS['failCash'] = $scenario === 'failure';
        if ($scenario === 'deleted') $GLOBALS['oldOrder']['deleted_at'] = '2026-11-30 12:00:00';
        if ($action === 'delete' && $scenario === 'paid') $GLOBALS['oldOrder']['prepay'] = 100;
        if ($action === 'delete' && $scenario === 'refund') $GLOBALS['refund'] = ['id' => 10];
        $GLOBALS['cashConflict'] = $scenario === 'independent_cash';
        $SQL = new TestDB();
        $controller = new \Controllers\Orders();
        if (str_starts_with($action, 'refund_')) {
            $controller = new \Controllers\Refunds();
            $_POST['action'] = substr($action, 7);
            $_POST['order_id'] = 42;
            $_POST['item_id'] = 10;
            $_POST['total_refund_amount'] = 150;
            $_POST['refund_type'] = $scenario === 'invalid_type' ? 0 : 1;
            $_POST['refund_comment'] = 'test';
            $GLOBALS['oldOrder']['warehouse_id'] = 1;
            $GLOBALS['refund'] = ['id' => 10, 'order_id' => 42, 'type' => '', 'reason' => '',
                'total_refund_amount' => 100, 'payment_method_id' => 1];
            if ($scenario === 'relinked') $GLOBALS['refund']['order_id'] = 41;
        }
        try { $controller->ajax(); } catch (TestResponse) {}
        if ($scenario === 'replay') {
            try { (new \Controllers\Orders())->ajax(); } catch (TestResponse) {}
            $same = $GLOBALS['response'];
            $_POST['discount'] = 1;
            try { (new \Controllers\Orders())->ajax(); } catch (TestResponse) {}
            $changed = $GLOBALS['response'];
            $_POST['discount'] = 0;
            $_POST['order_request_token'] = str_repeat('b', 32);
            try { (new \Controllers\Orders())->ajax(); } catch (TestResponse) {}
            echo json_encode(['same' => $same, 'changed' => $changed, 'independent' => $GLOBALS['response'], 'inserts' => $GLOBALS['insertCount']]);
            exit;
        }
        // Registered after the transaction callback: inspect the state after shutdown rollback.
        register_shutdown_function(static function (): void {
            echo json_encode(['response' => $GLOBALS['response'], 'store' => $GLOBALS['store'],
                'committed' => $GLOBALS['committed'] ?? false, 'rolled_back' => $GLOBALS['rolledBack'] ?? false]);
        });
        exit;
    }
    $count = 0;
    foreach (['add', 'edit', 'delete', 'refund_add', 'refund_edit'] as $action) {
        $scenarios = ['zero:', 'valid:', 'failure:', 'clear:', 'complete:'];
        if ($action === 'add') array_push($scenarios, 'client_ask:', 'client_pick:', 'client_new:', 'client_stale:');
        foreach (array_keys(\Helpers\OrderPayments::FIELDS) as $field) {
            $scenarios[] = 'missing:' . $field;
            $scenarios[] = 'invalid:' . $field;
        }
        if ($action === 'edit') $scenarios[] = 'deleted:';
        if ($action === 'delete') {
            $scenarios = ['unpaid:', 'deleted:', 'paid:', 'refund:', 'independent_cash:', 'failure:'];
        }
        if ($action === 'refund_add') $scenarios = ['valid:', 'deleted:', 'invalid_type:'];
        if ($action === 'refund_edit') $scenarios = ['valid:', 'deleted:', 'relinked:', 'failure:'];
        foreach ($scenarios as $scenario) {
            $pipes = [];
            $process = proc_open([PHP_BINARY, '-d', 'display_errors=stderr', __FILE__, 'child', $action . ':' . $scenario],
                [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
            $raw = stream_get_contents($pipes[1]); $errors = stream_get_contents($pipes[2]);
            fclose($pipes[1]); fclose($pipes[2]); $status = proc_close($process);
            $result = json_decode($raw, true);
            check($status === 0 && is_array($result), "$action/$scenario: $raw $errors");
            $blockedDelete = $action === 'delete' && in_array($scenario, ['paid:', 'refund:', 'independent_cash:'], true);
            if (str_starts_with($scenario, 'missing:') || str_starts_with($scenario, 'invalid:')
                || in_array($scenario, ['failure:', 'invalid_type:', 'relinked:', 'client_ask:', 'client_stale:'], true) || $blockedDelete
                || ($action !== 'delete' && $scenario === 'deleted:')) {
                check($result['response']['status'] === 'error' && $result['store'] === ['sentinel' => 'untouched'] && !$result['committed'], "$action/$scenario rejects without persisting");
                if ($scenario === 'failure:') check($result['rolled_back'], 'Partial order and first cash movement rolled back');
                if ($scenario === 'client_ask:' || $scenario === 'client_stale:') {
                    check(($result['response']['code'] ?? '') === 'client_choice' && $result['response']['can_create'] === true
                        && $result['response']['clients'][0]['id'] === 5,
                        'Another name on a known phone: the cards are offered, no client or order is saved: ' . json_encode($result['response'], JSON_UNESCAPED_UNICODE));
                }
            } else {
                check($result['response']['status'] === 'ok' && $result['committed'] && !$result['rolled_back'], "$action/$scenario commits");
                if ($scenario === 'client_pick:') {
                    check($result['store']['resolve'] === [1, 'Мария', '5'] && $result['store']['lookup_phone'] === '0501234567'
                        && $result['store']['order']['client_id'] === 5 && !isset($result['store']['new_client']), 'The chosen card gets the order');
                }
                if ($scenario === 'client_new:') {
                    check($result['store']['order']['client_id'] === 77 && $result['store']['new_client']['name'] === 'Мария'
                        && $result['store']['new_client']['phone'] === '0501234567', 'A new card with the typed name and phone gets the order');
                }
                if ($action === 'delete' && $scenario === 'unpaid:') {
                    check($result['store']['stock_removed'] === 42 && $result['store']['empty_payments_removed']
                        && $result['store']['order']['isMarkedForDeletion'] === 1, 'Unpaid order removed together with stock and empty payments');
                }
                if ($action === 'delete' && $scenario === 'deleted:') {
                    check($result['store'] === ['sentinel' => 'untouched'], 'A repeated delete leaves history intact');
                }
                if (str_starts_with($action, 'refund_')) {
                    check($result['store']['refund']['type'] === 'money' && (float)$result['store']['cash']['cash_out']['amount'] === 150.0,
                        'Refund type and money are saved together');
                }
                foreach ($result['store']['cash'] ?? [] as $entry) {
                    check(!array_key_exists('created_at', $entry) || !empty($entry['created_at']), 'Never write an empty timestamp');
                    if ($scenario === 'valid:' && in_array($action, ['add', 'edit'], true)) {
                        check($entry['created_at'] === '2026-10-16 00:00:00', 'Explicit past date honored');
                    }
                }
            }
            $count++;
        }
    }
    check(\Helpers\OrderPayments::validDate('2024-02-29') && !\Helpers\OrderPayments::validDate('2026-02-29'), 'Calendar validation');
    check(!isset(\Helpers\OrderPayments::cashValues(['created_at' => ''])['created_at']), 'Empty timestamp omitted');
    check(!isset(\Helpers\OrderPayments::cashValues(['created_at' => null])['created_at']), 'NULL timestamp omitted');
    check(str_starts_with(\Helpers\OrderPayments::cashValues(['created_at' => date('Y-m-d')])['created_at'], date('Y-m-d') . ' '), 'Selected today gets time');
    $pipes = [];
    $process = proc_open([PHP_BINARY, __FILE__, 'child', 'add:replay:'], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    $replay = json_decode(stream_get_contents($pipes[1]), true);
    $errors = stream_get_contents($pipes[2]); fclose($pipes[1]); fclose($pipes[2]); $status = proc_close($process);
    check($status === 0 && is_array($replay), 'Replay test: ' . $errors);
    check($replay['same']['status'] === 'ok' && $replay['same']['id'] === 42, 'Same request returns original order');
    check($replay['changed']['status'] === 'error', 'Changed request with same token is rejected');
    check($replay['independent']['status'] === 'ok' && $replay['independent']['id'] === 43 && $replay['inserts'] === 2, 'Different token creates a separate order');
    echo "PASS: $count controller scenarios; strict dates, omission and transaction rollback\n";
}
