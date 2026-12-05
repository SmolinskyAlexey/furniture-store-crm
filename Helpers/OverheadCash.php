<?php
namespace Helpers;

final class OverheadCashDateMismatch extends \RuntimeException
{
    public string $cashDate;
    public function __construct(string $cashDate) { $this->cashDate = $cashDate; parent::__construct('Cash date must be current'); }
}

/** An expense and its cash entries must be committed or rolled back together. */
final class OverheadCash
{
    private $db;

    public function __construct($db) { $this->db = $db; }

    private function query(string $sql)
    {
        $result = $this->db->query($sql);
        if ($result === false) throw new \RuntimeException('Ошибка сохранения в базе данных.');
        return $result;
    }

    private function quote(string $value): string
    {
        return "'" . $this->db->real_escape_string($value) . "'";
    }

    private function row(string $sql): ?array
    {
        $row = $this->query($sql)->fetch_assoc();
        return $row ?: null;
    }

    private function movement(int $expenseId, int $shiftId, int $warehouseId, int $methodId, string $amount, string $direction, string $operation, int $userId, string $time): int
    {
        $comment = $this->quote('Накладной расход #' . $expenseId . ($direction === 'cash_in' ? ': возврат списания' : ': списание'));
        $createdAt = $this->quote($time);
        $this->query("INSERT INTO cash_movements (shift_id, order_id, direction, mov_type, amount, payment_method, comment, warehouse_id, created_by, created_at) VALUES ($shiftId, 0, '$direction', 'other', $amount, $methodId, $comment, $warehouseId, $userId, $createdAt)");
        $movementId = (int)$this->db->insert_id;
        if ($movementId < 1) throw new \RuntimeException('Не удалось записать движение кассы.');
        $this->query("INSERT INTO overhead_expense_cash_movements (expense_id, movement_id, operation) VALUES ($expenseId, $movementId, '$operation')");
        return $movementId;
    }

    /** $values is null for deletion; payment method 0 means no cash deduction. */
    public function save(int $id, ?array $values, int $userId, int $version = 0): int
    {
        if (!$this->db->begin_transaction()) throw new \RuntimeException('Не удалось начать сохранение.');
        try {
            $old = $id > 0 ? $this->row("SELECT * FROM overhead_expenses WHERE id = $id FOR UPDATE") : null;
            if ($id > 0 && !$old) throw new \InvalidArgumentException('Расход не найден.');
            if ($old && (int)$old['cash_version'] !== $version) throw new \InvalidArgumentException('Расход уже изменён. Откройте его заново.');
            $oldMethod = (int)($old['cash_payment_method_id'] ?? 0);
            $oldMovement = (int)($old['cash_movement_id'] ?? 0);
            if (($oldMethod > 0) !== ($oldMovement > 0)) throw new \InvalidArgumentException('Нарушена связь расхода с кассой. Обратитесь к администратору.');
            if ($oldMovement) {
                $linked = $this->row("SELECT cm.* FROM cash_movements cm JOIN overhead_expense_cash_movements l ON l.movement_id = cm.id WHERE l.expense_id = $id AND l.operation = 'debit' AND cm.id = $oldMovement FOR UPDATE");
                if (!$linked || $linked['direction'] !== 'cash_out' || (int)$linked['payment_method'] !== $oldMethod || (int)$linked['warehouse_id'] !== (int)$old['warehouse_id'] || number_format((float)$linked['amount'], 2, '.', '') !== number_format((float)$old['amount'], 2, '.', '')) throw new \InvalidArgumentException('Связанное движение кассы изменено или отсутствует. Обратитесь к администратору.');
            }
            $newMethod = (int)($values['cash_payment_method_id'] ?? 0);
            $changed = $oldMethod !== $newMethod || ($oldMethod && $values !== null && (
                (int)$old['warehouse_id'] !== (int)$values['warehouse_id'] ||
                number_format((float)$old['amount'], 2, '.', '') !== $values['amount'] ||
                (string)($old['actual_expense_date'] ?? '') !== $values['actual_expense_date']
            ));
            if ($values === null) $changed = $oldMethod > 0;

            $shiftIds = [];
            $cashTime = '';
            if ($changed) {
                $warehouses = [];
                if ($oldMethod) $warehouses[] = (int)$old['warehouse_id'];
                if ($newMethod) $warehouses[] = (int)$values['warehouse_id'];
                $warehouses = array_unique($warehouses);
                sort($warehouses, SORT_NUMERIC);
                foreach ($warehouses as $warehouse) {
                    $filter = !empty($_ENV['ONE_WH_IN_SHIFT']) ? '' : " AND warehouse_id = $warehouse";
                    $shift = $this->row("SELECT id FROM shifts WHERE closed_at IS NULL $filter ORDER BY id DESC LIMIT 1 FOR UPDATE");
                    if (!$shift) throw new \InvalidArgumentException('Для списания или корректировки нужна открытая смена соответствующего салона.');
                    $shiftIds[$warehouse] = (int)$shift['id'];
                }
                $cashTime = (string)($this->row('SELECT NOW() AS cash_time')['cash_time'] ?? '');
                if (strlen($cashTime) < 19) throw new \RuntimeException('Не удалось определить дату кассы.');
                $cashDate = substr($cashTime, 0, 10);
                if ($newMethod && $values['actual_expense_date'] !== $cashDate) throw new OverheadCashDateMismatch($cashDate);
            }

            if ($values !== null) {
                $warehouse = (int)$values['warehouse_id'];
                $service = (int)$values['service_id'];
                $amount = $values['amount'];
                $date = $this->quote($values['date']);
                $actualDate = $this->quote($values['actual_expense_date']);
                $comment = $this->quote($values['comment']);
                if (!$this->row("SELECT id FROM warehouses WHERE id = $warehouse") || !$this->row("SELECT id FROM services WHERE id = $service")) throw new \InvalidArgumentException('Выберите салон и тип расхода.');
                if ($newMethod && !$this->row("SELECT id FROM payment_methods WHERE id = $newMethod")) throw new \InvalidArgumentException('Выберите действующий вид оплаты.');
                if (!$id) {
                    $this->query("INSERT INTO overhead_expenses (warehouse_id, service_id, amount, date, actual_expense_date, comment, manager_id) VALUES ($warehouse, $service, $amount, $date, $actualDate, $comment, $userId)");
                    $id = (int)$this->db->insert_id;
                    if (!$id) throw new \RuntimeException('Не удалось создать расход.');
                } else {
                    $this->query("UPDATE overhead_expenses SET warehouse_id = $warehouse, service_id = $service, amount = $amount, date = $date, actual_expense_date = $actualDate, comment = $comment WHERE id = $id");
                }
            }
            if ($changed && $oldMethod) {
                $oldWarehouse = (int)$old['warehouse_id'];
                $oldAmount = number_format((float)$old['amount'], 2, '.', '');
                $this->movement($id, $shiftIds[$oldWarehouse], $oldWarehouse, $oldMethod, $oldAmount, 'cash_in', 'reversal', $userId, $cashTime);
            }
            if ($changed && $newMethod) {
                $oldMovement = $this->movement($id, $shiftIds[$warehouse], $warehouse, $newMethod, $amount, 'cash_out', 'debit', $userId, $cashTime);
            }
            if ($values === null) {
                $this->query("DELETE FROM overhead_expenses WHERE id = $id");
            } else {
                $methodSql = $newMethod ?: 'NULL';
                $movementSql = $newMethod ? $oldMovement : 'NULL';
                $this->query("UPDATE overhead_expenses SET cash_payment_method_id = $methodSql, cash_movement_id = $movementSql, cash_version = cash_version + 1 WHERE id = $id");
            }
            if (!$this->db->commit()) throw new \RuntimeException('Не удалось завершить сохранение.');
            return $id;
        } catch (\Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }
}
