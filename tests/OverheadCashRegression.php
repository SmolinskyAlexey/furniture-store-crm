<?php
declare(strict_types=1);
require dirname(__DIR__) . '/Helpers/OverheadCash.php';

final class TestRows {
    private array $rows;
    public function __construct(array $rows) { $this->rows = $rows; }
    public function fetch_assoc() { return array_shift($this->rows); }
}
final class TestDatabase {
    private $process;
    private array $pipes = [];
    private $mysql = null;
    public int $insert_id = 0;
    public ?string $failOn = null;
    public function __construct() {
        if ($port = getenv('TEST_OVERHEAD_MYSQL_PORT')) {
            $this->mysql = new mysqli('127.0.0.1', 'root', '', 'overhead_test', (int)$port);
            $this->mysql->set_charset('utf8mb4');
            foreach ([
                'CREATE TABLE warehouses (id INT PRIMARY KEY) ENGINE=InnoDB',
                'CREATE TABLE services (id INT PRIMARY KEY) ENGINE=InnoDB',
                'CREATE TABLE payment_methods (id INT PRIMARY KEY) ENGINE=InnoDB',
                'CREATE TABLE shifts (id INT PRIMARY KEY, warehouse_id INT, closed_at DATETIME NULL) ENGINE=InnoDB',
                'CREATE TABLE overhead_expenses (id INT AUTO_INCREMENT PRIMARY KEY, warehouse_id INT, service_id INT, amount DECIMAL(10,2), date DATE, comment TEXT, manager_id INT, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB',
                'CREATE TABLE cash_movements (id INT AUTO_INCREMENT PRIMARY KEY, shift_id INT, order_id INT, direction VARCHAR(10), mov_type VARCHAR(20), amount DECIMAL(10,2), payment_method INT, comment TEXT, warehouse_id INT, created_by INT, created_at DATETIME) ENGINE=InnoDB',
                'INSERT INTO warehouses VALUES (1),(2)', 'INSERT INTO services VALUES (1)', 'INSERT INTO payment_methods VALUES (1),(2)',
                'INSERT INTO shifts VALUES (1,1,NULL),(2,2,NULL)',
            ] as $sql) $this->query($sql);
            $this->query("INSERT INTO overhead_expenses (id, warehouse_id, service_id, amount, date, comment, manager_id, created_at) VALUES (100, 1, 1, 50.00, '2026-01-01', 'legacy', 7, '2026-02-03 12:34:56')");
            $migration = require dirname(__DIR__) . '/db/migrations/20261122_overhead_cash.php';
            foreach ($migration['up_sql'] as $sql) $this->query($sql);
            foreach ($migration['up_sql'] as $sql) $this->query($sql);
            $legacy = $this->query('SELECT cash_payment_method_id, cash_movement_id, cash_version FROM overhead_expenses WHERE id = 100')->fetch_assoc();
            if ($legacy['cash_payment_method_id'] !== null || $legacy['cash_movement_id'] !== null || (int)$legacy['cash_version'] !== 0) throw new RuntimeException('Migration changed the legacy cash state');
            $this->query('UPDATE overhead_expenses SET actual_expense_date = DATE(created_at) WHERE id = 100 AND actual_expense_date IS NULL');
            $legacyDate = $this->query('SELECT actual_expense_date, date FROM overhead_expenses WHERE id = 100')->fetch_assoc();
            if ($legacyDate['actual_expense_date'] !== '2026-02-03' || $legacyDate['date'] !== '2026-01-01') throw new RuntimeException('Legacy date backfill changed the original date');
            $report = $this->query("SELECT SUM(amount) total FROM overhead_expenses WHERE COALESCE(actual_expense_date, DATE(created_at)) >= '2026-02-01' AND COALESCE(actual_expense_date, DATE(created_at)) <= '2026-02-28'")->fetch_assoc();
            if ((float)$report['total'] !== 50.0) throw new RuntimeException('Report does not use the actual date');
            $this->query('DELETE FROM overhead_expenses WHERE id = 100');
            $this->query('ALTER TABLE overhead_expenses AUTO_INCREMENT = 1');
            return;
        }
        $this->process = proc_open(['python', __DIR__ . '/OverheadCashSqlite.py'], [['pipe', 'r'], ['pipe', 'w'], ['pipe', 'w']], $this->pipes);
        if (!is_resource($this->process)) throw new RuntimeException('Cannot start SQLite adapter');
    }
    public function query(string $sql) {
        if ($this->failOn !== null && str_contains($sql, $this->failOn)) { $this->failOn = null; return false; }
        if ($this->mysql) {
            $result = $this->mysql->query($sql);
            $this->insert_id = (int)$this->mysql->insert_id;
            return new TestRows($result instanceof mysqli_result ? $result->fetch_all(MYSQLI_ASSOC) : []);
        }
        fwrite($this->pipes[0], json_encode(['sql' => $sql]) . "\n");
        $response = json_decode((string)fgets($this->pipes[1]), true);
        if (empty($response['ok'])) throw new RuntimeException('SQLite adapter: ' . ($response['error'] ?? 'no response') . ': ' . $sql);
        $this->insert_id = (int)$response['insert_id'];
        return new TestRows($response['rows']);
    }
    public function begin_transaction() { $this->query('BEGIN'); return true; }
    public function commit() { $this->query('COMMIT'); return true; }
    public function rollback() { $this->query('ROLLBACK'); return true; }
    public function real_escape_string(string $s): string { return $this->mysql ? $this->mysql->real_escape_string($s) : str_replace("'", "''", $s); }
    public function __destruct() { foreach ($this->pipes as $pipe) fclose($pipe); if (is_resource($this->process)) proc_close($this->process); }
}
function check(bool $value, string $message): void { if (!$value) throw new RuntimeException($message); }
function one(TestDatabase $db, string $sql): array { return $db->query($sql)->fetch_assoc() ?: []; }
function values(int $method = 1, string $amount = '100.50', int $warehouse = 1): array {
    return ['warehouse_id' => $warehouse, 'service_id' => 1, 'amount' => $amount, 'date' => '2026-01-01', 'actual_expense_date' => date('Y-m-d'), 'comment' => "O'Reilly", 'cash_payment_method_id' => $method];
}
function fails(callable $fn, string $part): void {
    try { $fn(); } catch (Throwable $e) { check(str_contains($e->getMessage(), $part), 'Unexpected error: ' . $e->getMessage()); return; }
    throw new RuntimeException('Expected failure: ' . $part);
}
$_ENV['ONE_WH_IN_SHIFT'] = false;
$db = new TestDatabase();
$cash = new \Helpers\OverheadCash($db);
$past = values();
$past['actual_expense_date'] = '2026-01-01';
fails(fn() => $cash->save(0, $past, 7), 'Cash date must be current');
check((int)one($db, 'SELECT count(*) n FROM overhead_expenses')['n'] === 0, 'old actual date never posts a cash movement');
$id = $cash->save(0, values(), 7);
check($id === 1, 'created expense');
$entry = one($db, 'SELECT * FROM cash_movements WHERE id = 1');
check($entry['direction'] === 'cash_out' && (float)$entry['amount'] === 100.5 && (int)$entry['shift_id'] === 1, 'created cash out in open shift');
check(substr($entry['created_at'], 0, 10) !== '2026-01-01', 'movement uses current time, not historic expense date');
check(one($db, 'SELECT comment FROM overhead_expenses WHERE id = 1')['comment'] === "O'Reilly", 'comment escaped');
$cash->save($id, values(), 7, 1);
check((int)one($db, 'SELECT count(*) n FROM cash_movements')['n'] === 1, 'unchanged save does not create movements');
$pastEdit = values();
$pastEdit['actual_expense_date'] = '2026-01-01';
fails(fn() => $cash->save($id, $pastEdit, 7, 2), 'Cash date must be current');
check((int)one($db, 'SELECT count(*) n FROM cash_movements')['n'] === 1, 'date edit cannot rewrite history');
fails(fn() => $cash->save($id, values(2), 7, 1), 'уже изменён');
$cash->save($id, values(2, '125.00', 2), 7, 2);
$reverse = one($db, 'SELECT * FROM cash_movements WHERE id = 2');
$replacement = one($db, 'SELECT * FROM cash_movements WHERE id = 3');
check($reverse['direction'] === 'cash_in' && (int)$reverse['shift_id'] === 1 && (float)$reverse['amount'] === 100.5, 'old amount reversed in current original shift');
check($replacement['direction'] === 'cash_out' && (int)$replacement['shift_id'] === 2 && (int)$replacement['payment_method'] === 2 && (float)$replacement['amount'] === 125.0, 'new amount in new cash and shift');
$db->query("UPDATE shifts SET closed_at = '2026-11-22' WHERE id = 2");
fails(fn() => $cash->save($id, null, 7, 3), 'открытая смена');
check((int)one($db, 'SELECT count(*) n FROM overhead_expenses')['n'] === 1, 'no delete without open shift');
$db->query('INSERT INTO shifts VALUES (3,2,NULL)');
$db->failOn = 'INSERT INTO overhead_expense_cash_movements';
fails(fn() => $cash->save($id, null, 7, 3), 'Ошибка сохранения');
check((int)one($db, 'SELECT count(*) n FROM cash_movements')['n'] === 3, 'movement rolls back on failure');
$cash->save($id, null, 7, 3);
check((int)one($db, 'SELECT count(*) n FROM overhead_expenses')['n'] === 0, 'expense deleted');
check((int)one($db, 'SELECT count(*) n FROM overhead_expense_cash_movements')['n'] === 4, 'audit links retained after deletion');
check((int)one($db, 'SELECT shift_id FROM cash_movements ORDER BY id DESC LIMIT 1')['shift_id'] === 3, 'deletion reversal in new shift');
$legacy = $cash->save(0, values(0), 7);
$cash->save($legacy, values(0, '200.00'), 7, 1);
check((int)one($db, 'SELECT count(*) n FROM cash_movements')['n'] === 4, 'legacy expense stays unlinked without explicit opt-in');
$cash->save($legacy, values(1, '200.00'), 7, 2);
check((int)one($db, 'SELECT count(*) n FROM cash_movements')['n'] === 5, 'explicit opt-in deducts once');
$cash->save($legacy, values(0, '200.00'), 7, 3);
check(one($db, 'SELECT direction FROM cash_movements ORDER BY id DESC LIMIT 1')['direction'] === 'cash_in', 'unchecking deduction reverses it');
$cash->save($legacy, values(1, '200.00'), 7, 4);
$lastMovement = (int)one($db, 'SELECT id FROM cash_movements ORDER BY id DESC LIMIT 1')['id'];
$db->query("DELETE FROM cash_movements WHERE id = $lastMovement");
fails(fn() => $cash->save($legacy, null, 7, 5), 'отсутствует');
check((int)one($db, 'SELECT count(*) n FROM overhead_expenses')['n'] === 1, 'damaged link does not delete expense');
$db->query("UPDATE shifts SET closed_at = '2026-11-22' WHERE id = 1");
fails(fn() => $cash->save(0, values(1), 7), 'открытая смена');
check((int)one($db, 'SELECT count(*) n FROM overhead_expenses')['n'] === 1, 'failed new deduction does not create expense');
if ($port = getenv('TEST_OVERHEAD_MYSQL_PORT')) {
    $db->begin_transaction();
    $db->query('SELECT id FROM shifts WHERE id = 3 FOR UPDATE');
    $other = new mysqli('127.0.0.1', 'root', '', 'overhead_test', (int)$port);
    $other->query('SET innodb_lock_wait_timeout = 1');
    $blocked = false;
    try { $other->query("UPDATE shifts SET closed_at = NOW() WHERE id = 3"); }
    catch (mysqli_sql_exception $e) { $blocked = $e->getCode() === 1205; }
    $db->rollback();
    $other->close();
    check($blocked, 'closing a locked shift waits for the cash transaction');
}
echo 'PASS: overhead cash transaction and corrections (' . (getenv('TEST_OVERHEAD_MYSQL_PORT') ? 'MariaDB' : 'SQLite adapter') . ")\n";
