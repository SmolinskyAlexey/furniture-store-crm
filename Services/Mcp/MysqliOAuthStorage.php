<?php
declare(strict_types=1);
namespace Services\Mcp;

/** Uses Furniture's existing mysqli connection, avoiding a new PDO extension requirement. */
final class MysqliOAuthStorage implements OAuthStorage
{
    private object $db;
    private bool $transaction = false;
    public function __construct(?object $connection = null)
    {
        global $SQL;
        $this->db = $connection ?? $SQL->SQLi;
    }
    private function query(string $sql, ?int $id = null): array
    {
        $statement = $this->db->prepare($sql);
        if ($statement === false) { throw new \RuntimeException('OAuth storage unavailable'); }
        try {
            if ($id !== null) { $statement->bind_param('i', $id); }
            if (!$statement->execute()) { throw new \RuntimeException('OAuth storage unavailable'); }
            return $statement->get_result()->fetch_all(MYSQLI_ASSOC);
        } finally { $statement->close(); }
    }
    public function user(int $id, bool $lock = false): array
    {
        if ($lock && !$this->transaction) { throw new \RuntimeException('OAuth row lock requires transaction'); }
        return $this->query('SELECT id,user_login,warehouse_id,isRootAdmin,isWarehouseAdmin,mcp_oauth_state,SHA2(user_pass,256) AS auth_version FROM cp_users WHERE id = ? LIMIT 1' . ($lock ? ' FOR UPDATE' : ''), $id)[0] ?? [];
    }
    public function grant(): array
    {
        $rows = $this->query("SELECT id,tech_name,can_get_list FROM api_keys WHERE tech_name = 'AgentAI' AND can_get_list = 1 LIMIT 2");
        return count($rows) === 1 ? $rows[0] : [];
    }
    public function begin(): void
    {
        if ($this->transaction || !$this->db->begin_transaction()) { throw new \RuntimeException('OAuth transaction unavailable'); }
        $this->transaction = true;
    }
    public function save(int $id, string $state): void
    {
        if (!$this->transaction) { throw new \RuntimeException('OAuth state write requires transaction'); }
        $statement = $this->db->prepare('UPDATE cp_users SET mcp_oauth_state = ? WHERE id = ?');
        if ($statement === false) { throw new \RuntimeException('OAuth storage unavailable'); }
        try {
            $statement->bind_param('si', $state, $id);
            if (!$statement->execute()) { throw new \RuntimeException('OAuth storage unavailable'); }
        } finally { $statement->close(); }
    }
    public function commit(): void
    {
        if (!$this->db->commit()) { throw new \RuntimeException('OAuth commit failed'); }
        $this->transaction = false;
    }
    public function rollback(): void
    {
        if ($this->transaction) { $this->db->rollback(); $this->transaction = false; }
    }
}
