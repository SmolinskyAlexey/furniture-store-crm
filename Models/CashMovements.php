<?php
namespace Models;

class CashMovements extends _Base_
{
    public static string $table_name = 'cash_movements';

    /**
     * The rows that carried the frozen 25.03.2026 balance into the ledger (migration-opening-transfer.sql)
     * are dated this moment, with shift, order and author 0. They move the balance, but they are not
     * income or expense: turnover reports leave them out.
     */
    public const OPENING_TRANSFER_AT = '2026-03-25 23:59:59';

    /** SQL condition, never NULL: the row (alias $alias) is an opening transfer. */
    public static function openingTransferSql(string $alias = ''): string {
        $c = $alias !== '' ? $alias . '.' : '';
        return "({$c}created_at = '" . self::OPENING_TRANSFER_AT . "' AND {$c}shift_id = 0 AND {$c}order_id <=> 0"
            . " AND {$c}created_by = 0 AND {$c}mov_type = 'other')";
    }

    public static function getMovementsForShift(int $shift_id){
        return self::getList( 0, 0, array("shift_id" => $shift_id) );
    }

    /**
     * All rows of one order payment type; legacy data may hold duplicates.
     * null when the read failed: without mysqli exceptions (the PHP 8.0 default) a failed SELECT
     * looks like "no rows", and the caller would insert a second payment.
     */
    public static function getOrderMovements(int $order_id, string $mov_type): ?array {
        global $SQL;
        $rows = self::getList(0, 0, ['order_id' => $order_id, 'mov_type' => $mov_type]);
        if (isset($SQL->SQLi) && $SQL->SQLi->errno !== 0) {
            error_log('[cash] order movements read failed: ' . $SQL->SQLi->error);
            return null;
        }
        return (array)$rows;
    }

    public static function getCurrentTimeTotalCash(int $shift_id){
        global $SQL;

        return $SQL->getFirstResult("
            SELECT 
                w.shift_id,
                SUM(CASE WHEN w.direction = 'cash_in' THEN w.amount ELSE 0 END) AS cash_in_total,
                SUM(CASE WHEN w.direction = 'cash_out' THEN w.amount ELSE 0 END) AS cash_out_total
            FROM " . self::$table_name . " AS w
            WHERE w.shift_id = '{$shift_id}'
            GROUP BY w.shift_id
        ");
    }

    public static function getTodayCashFlowByPaymentMethod()
    {
        global $SQL;

        $today = date('Y-m-d');

        $query = "
            SELECT 
                CASE 
                    WHEN w.payment_method IS NULL OR w.payment_method = 0 THEN 0 
                    ELSE w.payment_method 
                END AS payment_method,
                SUM(CASE WHEN w.direction = 'cash_in'  THEN w.amount ELSE 0 END) AS income,
                SUM(CASE WHEN w.direction = 'cash_out' THEN w.amount ELSE 0 END) AS outcome,
                SUM(CASE WHEN w.direction = 'cash_in'  THEN w.amount ELSE -w.amount END) AS net
            FROM " . self::$table_name . " AS w
            WHERE DATE(w.created_at) = '$today'
            GROUP BY 
                CASE 
                    WHEN w.payment_method IS NULL OR w.payment_method = 0 THEN 0 
                    ELSE w.payment_method 
                END
            ORDER BY net DESC
        ";

        return $SQL->getAllResults($query) ?: [];
    }
}