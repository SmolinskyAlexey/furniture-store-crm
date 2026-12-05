<?php
declare(strict_types=1);

namespace Controllers;

/**
 * "ИИ-помощник" page for every signed-in user: the MCP address to add in
 * ChatGPT/Claude, step-by-step connection, what the assistant can read for
 * this account, and the account's active connections with revocation.
 */
class AiAssistant extends _Base_
{
	/** The page stores a one-use revoke nonce in the session (System\Core closes it otherwise). */
	public function shouldKeepSessionOpen(): bool
	{
		return true;
	}

	public function page(): void
	{
		$user = \System\Auth::$auth_user;
		$userId = \System\Auth::getAuthUserId();
		try {
			$endpoint = \Controllers\API\OAuth::resource();
		} catch (\Throwable) {
			$endpoint = '';
		}
		$connections = [];
		$connectionsError = false;
		try {
			$connections = (new \Controllers\API\OAuth())->connectionList($userId);
		} catch (\Throwable) {
			$connectionsError = true;
		}
		$warehouseId = (int)($user['warehouse_id'] ?? 0);
		$data = [
			'endpoint' => $endpoint,
			'access' => self::access($user, self::warehouseName($warehouseId)),
			'connections' => $connections,
			'connections_error' => $connectionsError,
			'nonce' => \Controllers\API\OAuth::connectionsNonce($userId),
		];
		\System\Core::$template_obj->loadTemplate('ai_assistant', $data);
		\System\Core::$template_obj->showHtml();
	}

	/**
	 * Mirrors the grants of Controllers\API\OAuth::businessScope() and
	 * FurnitureBusinessService::access(): root sees every store, a store admin
	 * their store with its cash, a seller their own orders; no store, catalog only.
	 *
	 * @return array{role:string,store:string,orders:bool,cash:bool}
	 */
	public static function access(array $user, string $storeName): array
	{
		$root = !empty($user['isRootAdmin']);
		$store = (int)($user['warehouse_id'] ?? 0);
		if ($root) {
			return ['role' => 'root', 'store' => '', 'orders' => true, 'cash' => true];
		}
		if ($store < 1) {
			return ['role' => 'catalog', 'store' => '', 'orders' => false, 'cash' => false];
		}
		$admin = !empty($user['isWarehouseAdmin']);
		return ['role' => $admin ? 'store_admin' : 'seller', 'store' => $storeName, 'orders' => true, 'cash' => $admin];
	}

	private static function warehouseName(int $id): string
	{
		if ($id < 1) {
			return '';
		}
		global $SQL;
		$statement = $SQL->SQLi->prepare('SELECT name FROM warehouses WHERE id = ? LIMIT 1');
		if ($statement === false) {
			return '№' . $id;
		}
		try {
			$statement->bind_param('i', $id);
			$statement->execute();
			$row = $statement->get_result()->fetch_assoc();
		} finally {
			$statement->close();
		}
		$name = trim((string)($row['name'] ?? ''));
		return $name !== '' ? $name : '№' . $id;
	}
}
