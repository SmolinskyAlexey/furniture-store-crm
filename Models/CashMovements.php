<?php
namespace Models;

class CashMovements extends _Base_
{
    public static string $table_name = 'cash_movements';

    public static function getMovementsForShift(int $shift_id){
        return self::getList( 0, 0, array("shift_id" => $shift_id) );
    }

    /** All rows of one order payment type; legacy data may hold duplicates. */
    public static function getOrderMovements(int $order_id, string $mov_type): array {
        return self::getList(0, 0, ['order_id' => $order_id, 'mov_type' => $mov_type]);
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