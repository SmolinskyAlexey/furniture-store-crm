<?php
namespace Helpers;

/** Roll back even when legacy model error responses terminate the request. */
final class OrderSaveTransaction
{
    private bool $active = false;
    private $connection;

    public function __construct($connection)
    {
        $this->connection = $connection;
        try {
            if (!$connection->begin_transaction()) {
                throw new \RuntimeException('begin_transaction failed');
            }
            $this->active = true;
        } catch (\Throwable $error) {
            error_log('[orders/transaction] ' . $error->getMessage());
            \System\Response::showJSONError('Не удалось начать сохранение заказа. Повторите попытку.');
        }
        register_shutdown_function(function (): void { $this->rollback(); });
    }

    public function rollback(): void
    {
        if ($this->active) {
            $this->active = false;
            $this->connection->rollback();
        }
    }

    public function lockOrder(int $id): ?array
    {
        $result = $this->connection->query("SELECT * FROM orders WHERE id = {$id} FOR UPDATE");
        if ($result === false) {
            throw new \RuntimeException('Could not lock order');
        }

        $order = $result->fetch_assoc();
        $result->free();
        return $order;
    }

    public function commit(): void
    {
        try {
            if (!$this->connection->commit()) {
                throw new \RuntimeException('commit failed');
            }
            $this->active = false;
        } catch (\Throwable $error) {
            $this->rollback();
            error_log('[orders/transaction] ' . $error->getMessage());
            \System\Response::showJSONError('Заказ и оплаты не сохранены. Повторите попытку.');
        }
    }
}
