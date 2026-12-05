<?php
declare(strict_types=1);
require __DIR__ . '/../Helpers/ClosedCashPeriod.php';

use Helpers\ClosedCashPeriod;

$old = ['created_at' => '2026-03-25 23:59:59', 'amount' => '100.00',
    'direction' => 'cash_in', 'payment_method' => '3', 'warehouse_id' => '1',
    'shift_id' => '5', 'order_id' => '7', 'mov_type' => 'prepay', 'comment' => 'old'];
$new = $old;
$new['created_at'] = '2026-03-26 00:00:00';
$assertions = 0;
$check = static function (?array $before, ?array $after, ?string $cutoff, ?string $expected = null) use (&$assertions): void {
    ++$assertions;
    try { ClosedCashPeriod::assertAllowed($cutoff, $before, $after); }
    catch (Throwable $e) {
        if ($expected !== null && $e instanceof $expected) return;
        throw new RuntimeException('Unexpected rejection in case ' . $assertions, 0, $e);
    }
    if ($expected !== null) throw new RuntimeException('Expected rejection in case ' . $assertions);
};
$check($old, array_replace($old, ['comment' => 'changed', 'amount' => '100']), '2026-03-25');
$check($old, array_replace($old, ['amount' => '101']), '2026-03-25', DomainException::class);
$check($old, $new, '2026-03-25', DomainException::class);
$check($new, $old, '2026-03-25', DomainException::class);
$check(null, $old, '2026-03-25', DomainException::class);
$check($old, null, '2026-03-25', DomainException::class);
$check(null, $new, '2026-03-25');
$check($new, null, '2026-03-25');
$check($old, array_replace($old, ['warehouse_id' => 2]), '2026-03-25', DomainException::class);
$check($old, array_replace($old, ['shift_id' => 6]), '2026-03-25', DomainException::class);
$check($old, $new, null);
$check(null, $new, '2026-02-30', InvalidArgumentException::class);
$check(null, array_replace($new, ['created_at' => '2026-03-32']), '2026-03-25', InvalidArgumentException::class);
$incomplete = $old; unset($incomplete['payment_method']);
$check($old, $incomplete, '2026-03-25', InvalidArgumentException::class);
$check($old, array_replace($old, ['amount' => '1e2']), '2026-03-25', InvalidArgumentException::class);
$zeroOld = array_replace($old, ['amount' => '0.00']);
$zeroNew = array_replace($new, ['amount' => '0']);
$check($zeroOld, $new, '2026-03-25'); // First payment of an old order today.
$check($zeroOld, null, '2026-03-25');
$check(null, $zeroOld, '2026-03-25');
$check($zeroOld, $old, '2026-03-25', DomainException::class);
$check($old, $zeroNew, '2026-03-25', DomainException::class);
$check($new, array_replace($new, ['amount' => '200.00']), '2026-03-25');
$check($zeroOld, array_replace($zeroOld, ['amount' => null]), '2026-03-25', InvalidArgumentException::class);
$check($old, array_replace($old, ['payment_method' => null]), '2026-03-25', DomainException::class);
$check($old, array_replace($old, ['payment_method' => '']), '2026-03-25', DomainException::class);
$check($new, array_replace($new, ['amount' => 100.0]), '2026-03-25');
$check($old, array_replace($old, ['amount' => 100.0]), '2026-03-25'); // Float input equal to the stored amount.
$check($old, array_replace($old, ['amount' => 0.1 + 0.2 + 99.7]), '2026-03-25'); // Float noise is rounded to cents.
$configured = static function (?array $before, ?array $after, ?string $expected = null) use (&$assertions): void {
    ++$assertions;
    try { ClosedCashPeriod::check($before, $after); }
    catch (Throwable $e) {
        if ($expected !== null && $e instanceof $expected) return;
        throw new RuntimeException('Unexpected configured rejection in case ' . $assertions, 0, $e);
    }
    if ($expected !== null) throw new RuntimeException('Expected configured rejection in case ' . $assertions);
};
$configured(null, $old, DomainException::class);
$configured(null, $new);
$configured($zeroOld, $new);
$configured($old, $new, DomainException::class);
foreach ([['2026-03-25', true], ['2026-03-25 23:59:59', true], ['2026-03-26', false], ['', false], [null, false]] as [$date, $closed]) {
    ++$assertions;
    if (ClosedCashPeriod::isClosedDate($date) !== $closed) throw new RuntimeException('isClosedDate ' . var_export($date, true));
}
echo "Closed cash period policy: $assertions assertions passed\n";
