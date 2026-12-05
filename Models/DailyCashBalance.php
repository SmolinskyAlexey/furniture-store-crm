<?php
namespace Models;

/**
 * Balances are the sum of the whole cash_movements ledger. The cash on hand
 * at the end of 2026-03-25 is carried in the ledger by transfer movements
 * dated 2026-03-25 23:59:59 (see artifacts of the 2026-12 ledger migration).
 * daily_cash_balance is only a per-day cache of the ledger.
 */
class DailyCashBalance extends _Base_
{
    public static string $table_name = 'daily_cash_balance';

    /** Cache rows before this day are the archive of the old frozen-balance scheme and are never rewritten. */
    private const FIRST_LEDGER_DAY = '2026-03-26';

    /** Rebuild the cache from $startFrom (default: the first ledger day) through today. */
    public static function recalculateAllBalances(?string $startFrom = null): void
    {
        global $SQL;

        $start = ($startFrom !== null && preg_match('/^\d{4}-\d{2}-\d{2}$/D', $startFrom) && $startFrom > self::FIRST_LEDGER_DAY)
            ? $startFrom : self::FIRST_LEDGER_DAY;
        $cash = CashMovements::$table_name;
        $signed = "CASE WHEN direction = 'cash_in' THEN amount WHEN direction = 'cash_out' THEN -amount ELSE 0 END";

        $SQL->myQuery("DELETE FROM " . self::$table_name . " WHERE date >= '{$start}'");

        $SQL->myQuery("
            INSERT INTO " . self::$table_name . " (date, warehouse_id, payment_method, cash_in, cash_out, balance)
            WITH RECURSIVE
            date_range AS (
                SELECT DATE('{$start}') AS the_date
                UNION ALL
                SELECT DATE_ADD(the_date, INTERVAL 1 DAY) FROM date_range WHERE the_date < CURDATE()
            ),
            -- Every store and payment method that has ever had a movement.
            combos AS (
                SELECT DISTINCT warehouse_id, COALESCE(payment_method, 0) AS payment_method FROM {$cash}
            ),
            opening AS (
                SELECT warehouse_id, COALESCE(payment_method, 0) AS payment_method, SUM({$signed}) AS amount
                FROM {$cash} WHERE created_at < '{$start} 00:00:00'
                GROUP BY warehouse_id, COALESCE(payment_method, 0)
            ),
            daily AS (
                SELECT DATE(created_at) AS date, warehouse_id, COALESCE(payment_method, 0) AS payment_method,
                    SUM(CASE WHEN direction = 'cash_in' THEN amount ELSE 0 END) AS cash_in,
                    SUM(CASE WHEN direction = 'cash_out' THEN amount ELSE 0 END) AS cash_out,
                    SUM({$signed}) AS net
                FROM {$cash} WHERE created_at >= '{$start} 00:00:00'
                GROUP BY DATE(created_at), warehouse_id, COALESCE(payment_method, 0)
            )
            SELECT dr.the_date, c.warehouse_id, c.payment_method,
                COALESCE(d.cash_in, 0), COALESCE(d.cash_out, 0),
                ROUND(COALESCE(o.amount, 0) + SUM(COALESCE(d.net, 0)) OVER (
                    PARTITION BY c.warehouse_id, c.payment_method ORDER BY dr.the_date
                    ROWS BETWEEN UNBOUNDED PRECEDING AND CURRENT ROW), 2)
            FROM date_range dr
            CROSS JOIN combos c
            LEFT JOIN daily d ON d.date = dr.the_date AND d.warehouse_id = c.warehouse_id AND d.payment_method = c.payment_method
            LEFT JOIN opening o ON o.warehouse_id = c.warehouse_id AND o.payment_method = c.payment_method
            ORDER BY dr.the_date, c.warehouse_id, c.payment_method
        ");
    }

    /** Rebuild the cache from the day before $fromDate (the nightly cron passes yesterday). */
    public static function recalculateBalancesFrom(string $fromDate): void
    {
        self::recalculateAllBalances(date('Y-m-d', strtotime($fromDate . ' -1 day')));
    }

    public static function getCurrentBalancesGroupedByPaymentMethod($timetoday = null): array
    {
        global $SQL;
        if (empty($timetoday)) {
            $timetoday = time();
        }
        $today = date('Y-m-d', $timetoday);
        $tomorrow = date('Y-m-d', strtotime($today . ' +1 day'));
        $cash = CashMovements::$table_name;

        $query = "
            SELECT
                pm.id AS payment_method,
                pm.name AS payment_name,
                COALESCE(y.opening_balance, 0.00) AS opening_balance,
                COALESCE(t.cash_in_today, 0.00)   AS cash_in_today,
                COALESCE(t.cash_out_today, 0.00)  AS cash_out_today,
                COALESCE(y.opening_balance, 0.00)
                    + COALESCE(t.cash_in_today, 0.00)
                    - COALESCE(t.cash_out_today, 0.00) AS current_balance
            FROM (SELECT DISTINCT payment_method FROM {$cash}) AS all_methods
            JOIN payment_methods pm ON pm.id = all_methods.payment_method
            -- Balance at the start of the day: every movement before it.
            LEFT JOIN (
                SELECT payment_method,
                    SUM(CASE WHEN direction = 'cash_in' THEN amount WHEN direction = 'cash_out' THEN -amount ELSE 0 END) AS opening_balance
                FROM {$cash} WHERE created_at < '{$today} 00:00:00'
                GROUP BY payment_method
            ) y ON y.payment_method = all_methods.payment_method
            LEFT JOIN (
                SELECT payment_method,
                    SUM(CASE WHEN direction = 'cash_in'  THEN amount ELSE 0 END) AS cash_in_today,
                    SUM(CASE WHEN direction = 'cash_out' THEN amount ELSE 0 END) AS cash_out_today
                FROM {$cash}
                WHERE created_at >= '{$today} 00:00:00' AND created_at < '{$tomorrow} 00:00:00'
                GROUP BY payment_method
            ) t ON t.payment_method = all_methods.payment_method
            ORDER BY pm." . PaymentMethods::$default_sorting . ", payment_name ASC
        ";

        $results = $SQL->getAllResults($query) ?: [];

        foreach ($results as &$row) {
            $row['opening_balance'] = (float)$row['opening_balance'];
            $row['cash_in_today']   = (float)$row['cash_in_today'];
            $row['cash_out_today']  = (float)$row['cash_out_today'];
            $row['current_balance'] = (float)$row['current_balance'];
        }

        return $results;
    }
}
