<?php
namespace Helpers;

/**
 * Cash movements dated on or before CLOSED_THROUGH belong to a closed period:
 * a non-zero movement there may not be created, changed or moved. Zero-amount
 * placeholders (empty order payments) are free, so an old order can still be
 * paid today. Callers check rows read in the same transaction as the write,
 * after locking the order row.
 */
final class ClosedCashPeriod
{
    public const CLOSED_THROUGH = '2026-03-25';
    public const ERROR = 'Оплата относится к закрытому кассовому периоду (по 25.03.2026 включительно): её сумму, дату, способ оплаты, склад и смену менять нельзя. Новую оплату внесите текущей датой.';

    private const FINANCIAL_FIELDS = [
        'created_at', 'amount', 'direction', 'payment_method',
        'warehouse_id', 'shift_id', 'order_id', 'mov_type',
    ];

    /** Check one movement change against the configured period; $before/$after null = insert/delete. */
    public static function check(?array $before, ?array $after): void
    {
        self::assertAllowed(self::CLOSED_THROUGH, $before, $after);
    }

    public static function isClosedDate(?string $value): bool
    {
        return $value !== null && $value !== '' && substr($value, 0, 10) <= self::CLOSED_THROUGH;
    }

    /** $after is the complete proposed row, or null for a deletion. */
    public static function assertAllowed(?string $closedThrough, ?array $before, ?array $after): void
    {
        if ($closedThrough === null || $closedThrough === '') return;
        self::date($closedThrough, true);
        if ($before === null && $after === null) return;

        foreach ([$before, $after] as $row) {
            if ($row === null) continue;
            foreach (self::FINANCIAL_FIELDS as $field) {
                if (!array_key_exists($field, $row)) {
                    throw new \InvalidArgumentException('Incomplete cash movement: ' . $field);
                }
                self::value($field, $row[$field]);
            }
            if (!isset($row['created_at'])) throw new \InvalidArgumentException('Missing movement date');
            self::date((string)$row['created_at'], false);
        }

        if ($before !== null && $after !== null) {
            $changed = false;
            foreach (self::FINANCIAL_FIELDS as $field) {
                if (self::value($field, $before[$field]) !== self::value($field, $after[$field])) {
                    $changed = true;
                }
            }
            if (!$changed) return;
        }

        foreach ([$before, $after] as $row) {
            if ($row === null) continue;
            // A zero-value placeholder has no effect on a period's balance.
            // Protect each non-zero side independently when a payment moves.
            if (self::value('amount', $row['amount']) !== '0.00'
                && self::date((string)$row['created_at'], false) <= $closedThrough) {
                throw new \DomainException('Cash movement belongs to a closed period');
            }
        }
    }

    private static function date(string $value, bool $dateOnly): string
    {
        $format = $dateOnly || strlen($value) === 10 ? '!Y-m-d' : '!Y-m-d H:i:s';
        $parsed = \DateTimeImmutable::createFromFormat($format, $value);
        $errors = \DateTimeImmutable::getLastErrors();
        if (!$parsed || ($errors !== false && ($errors['warning_count'] || $errors['error_count']))
            || $parsed->format(substr($format, 1)) !== $value || ($dateOnly && strlen($value) !== 10)) {
            throw new \InvalidArgumentException('Invalid cash period date');
        }
        return $parsed->format('Y-m-d');
    }

    private static function value(string $field, $value): ?string
    {
        if ($field === 'amount' && $value === null) {
            throw new \InvalidArgumentException('Missing cash amount');
        }
        if ($value === null) return null;
        if ($field === 'amount' && is_float($value)) {
            $value = number_format($value, 2, '.', '');
        }
        $value = (string)$value;
        if ($field === 'amount') {
            if (!preg_match('/^([+-]?)(\d+)(?:\.(\d{1,2}))?$/D', $value, $m)) {
                throw new \InvalidArgumentException('Invalid cash amount');
            }
            $integer = ltrim($m[2], '0');
            $fraction = str_pad($m[3] ?? '', 2, '0');
            $integer = $integer === '' ? '0' : $integer;
            return (($m[1] === '-' && ($integer !== '0' || $fraction !== '00')) ? '-' : '') . $integer . '.' . $fraction;
        }
        if ($value === '') return null;
        // Balances are kept per day: a new time on the same day moves no money between days.
        if ($field === 'created_at') return substr($value, 0, 10);
        return $value;
    }
}
