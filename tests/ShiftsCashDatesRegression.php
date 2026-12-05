<?php
declare(strict_types=1);
namespace System {
    class Auth { public static $auth_user = ['warehouse_id' => 1]; }
    class Response { public static function showJSONError($message) { throw new \DomainException($message); } }
}
namespace Models {
    class _Base_ {}
    class CashMovements {
        public static bool $exists = true;
        public static array $saved = [];
        public static int $inserts = 0;
        public static $updateResult = 0;
        public static array $row = ['id' => 1, 'order_id' => 42, 'mov_type' => 'prepay', 'direction' => 'cash_in',
            'amount' => '0.00', 'created_at' => '2026-10-01 10:00:00', 'payment_method' => '1',
            'warehouse_id' => '1', 'shift_id' => '5'];
        public static ?array $rows = null;
        public static array $where = [];
        public static bool $readFailed = false;
        public static function getOrderMovements($orderId, $type) { return self::$readFailed ? null : (self::$rows ?? (self::$exists ? [self::$row] : [])); }
        public static function customUpdate($data, $where) { self::$saved = $data; self::$where = $where; return self::$updateResult; }
        public static function insert($data) { self::$saved = $data; self::$inserts++; return 1; }
    }
}
namespace {
    require dirname(__DIR__) . '/Helpers/OrderPayments.php';
    require dirname(__DIR__) . '/Helpers/ClosedCashPeriod.php';
    require dirname(__DIR__) . '/Models/Shifts.php';
    function check(bool $ok, string $message): void { if (!$ok) throw new RuntimeException($message); }
    foreach ([null, ''] as $empty) {
        check(\Models\Shifts::updateOrderCashMovement(42, 'prepay', ['amount' => 0, 'created_at' => $empty]), 'Idempotent update succeeds');
        check(!array_key_exists('created_at', \Models\CashMovements::$saved), 'No empty date sent to SQL');
    }
    check(\Models\CashMovements::$inserts === 0, 'Zero affected rows never causes duplicate insert');
    foreach ([false, null] as $failed) {
        \Models\CashMovements::$updateResult = $failed;
        check(!\Models\Shifts::updateOrderCashMovement(42, 'prepay', ['amount' => 100]), 'Silent SQL failure cannot commit the order');
    }
    \Models\CashMovements::$updateResult = 0;
    \Models\CashMovements::$readFailed = true;
    $insertsBefore = \Models\CashMovements::$inserts;
    check(!\Models\Shifts::updateOrderCashMovement(42, 'prepay', ['amount' => 100]), 'A failed read of the movements fails the save');
    check(\Models\CashMovements::$inserts === $insertsBefore, 'A failed read is not taken for "no payment yet": nothing inserted');
    \Models\CashMovements::$readFailed = false;
    \Models\Shifts::updateOrderCashMovement(42, 'prepay', ['amount' => 100, 'created_at' => '2026-10-16']);
    check(\Models\CashMovements::$saved['created_at'] === '2026-10-16 00:00:00', 'Past date honored on update');
    \Models\CashMovements::$exists = false;
    \Models\Shifts::updateOrderCashMovement(42, 'postpay2', ['amount' => 100, 'created_at' => '2026-10-16']);
    check(\Models\CashMovements::$saved['created_at'] === '2026-10-16 00:00:00', 'Missing movement inserted once with selected date');
    \Models\Shifts::appendCashMovement(1, ['amount' => 100, 'created_at' => '2026-10-16', 'comment' => 'fixture'], 'cash_in', 'prepay');
    check(\Models\CashMovements::$saved['created_at'] === '2026-10-16 00:00:00', 'New order honors selected payment date');
    \Models\Shifts::appendCashMovement(1, ['amount' => 0, 'created_at' => null, 'comment' => 'fixture'], 'cash_in', 'prepay');
    check(!array_key_exists('created_at', \Models\CashMovements::$saved), 'Zero placeholder omits created_at');
    $rejected = static function (callable $write, string $message): void {
        $before = \Models\CashMovements::$saved;
        try { $write(); } catch (\DomainException $e) {
            check(str_contains($e->getMessage(), '25.03.2026'), $message . ': closed-period message');
            check(\Models\CashMovements::$saved === $before, $message . ': nothing written');
            return;
        }
        throw new RuntimeException($message . ': not rejected');
    };
    \Models\CashMovements::$saved = [];
    $rejected(fn() => \Models\Shifts::appendCashMovement(1, ['amount' => 100, 'created_at' => '2026-03-25', 'comment' => 'x'], 'cash_in', 'prepay'), 'New payment dated in closed period');
    $rejected(fn() => \Models\Shifts::updateOrderCashMovement(42, 'prepay', ['amount' => 100, 'created_at' => '2026-03-20']), 'Missing movement inserted into closed period');
    \Models\Shifts::appendCashMovement(1, ['amount' => 0, 'created_at' => '2026-03-20', 'comment' => 'x'], 'cash_in', 'prepay');
    check(\Models\CashMovements::$saved['amount'] === 0, 'Zero placeholder may keep an old date');
    \Models\CashMovements::$exists = true;
    \Models\CashMovements::$row = array_replace(\Models\CashMovements::$row, ['amount' => '500.00', 'created_at' => '2026-03-20 00:00:00']);
    $rejected(fn() => \Models\Shifts::updateOrderCashMovement(42, 'prepay', ['amount' => 600, 'created_at' => '2026-03-20']), 'Closed payment amount change');
    $rejected(fn() => \Models\Shifts::updateOrderCashMovement(42, 'prepay', ['amount' => 500, 'created_at' => '2026-04-02']), 'Closed payment moved out of the period');
    \Models\CashMovements::$updateResult = 1;
    check(\Models\Shifts::updateOrderCashMovement(42, 'prepay', ['amount' => 500.0, 'created_at' => '2026-03-20', 'comment' => 'note']), 'Unchanged closed payment with a new comment saves');
    \Models\CashMovements::$row = array_replace(\Models\CashMovements::$row, ['amount' => '0.00']);
    check(\Models\Shifts::updateOrderCashMovement(42, 'prepay', ['amount' => 300, 'created_at' => '2026-12-05']), 'Old zero placeholder paid today');
    $zeroRow = array_replace(\Models\CashMovements::$row, ['id' => 7, 'amount' => '0.00', 'created_at' => '2026-10-01 10:00:00']);
    $paidRow = array_replace(\Models\CashMovements::$row, ['id' => 5, 'amount' => '250.00', 'created_at' => '2026-10-02 10:00:00']);
    \Models\CashMovements::$rows = [$paidRow, $zeroRow];
    check(\Models\Shifts::updateOrderCashMovement(42, 'prepay', ['amount' => 300, 'created_at' => '2026-10-02']), 'Duplicate group updates');
    check(\Models\CashMovements::$where === ['id' => 5], 'Only the paid row of a duplicate group is updated');
    \Models\CashMovements::$rows = [$zeroRow, array_replace($zeroRow, ['id' => 9])];
    \Models\Shifts::updateOrderCashMovement(42, 'prepay', ['amount' => 300, 'created_at' => '2026-10-02']);
    check(\Models\CashMovements::$where === ['id' => 9], 'Newest zero row receives the first payment');
    \Models\CashMovements::$rows = [$paidRow, array_replace($paidRow, ['id' => 6])];
    try { \Models\Shifts::updateOrderCashMovement(42, 'prepay', ['amount' => 300]); throw new RuntimeException('Two paid rows must be refused'); }
    catch (\DomainException $e) { check(str_contains($e->getMessage(), 'несколько'), 'Two paid rows refused'); }
    echo "PASS: actual Shifts insert/update paths; timestamp omission, explicit dates, no duplicate fallback, closed cash period, single target row\n";
}
