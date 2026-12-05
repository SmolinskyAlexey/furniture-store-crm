<?php

namespace Controllers;

class Tools {
	
	protected const MODEL_CLASS = \Models\Users::class; 

	/** Runs a cache rebuild; a failure is logged and reported, the old cache rows stay. */
	private static function recalculateBalances(callable $rebuild, string $what): string
	{
		try {
			return $what . ' success: ' . (int)$rebuild() . ' rows';
		} catch (\Throwable $error) {
			error_log('[cash cache] ' . $what . ' failed: ' . $error->getMessage());
			return $what . ' FAILED, the previous cache is kept (see error log)';
		}
	}

    /* Get the status and results of a query task */
    public function cron(): void {
    	self::authorizeCronRequest();
    	if (!isset($_GET['action'])) {
			\System\Core::exit('error _GET action');
		}
		if($_GET['action'] == 'getBalance'){
			
			$balances = \Models\DailyCashBalance::getCurrentBalancesGroupedByPaymentMethod( strtotime($_GET["date"] ?? date("Y-m-d")) );

			$html = "<table cellpadding='10' cellspacing='0' class='table'>";
			$html .= "<thead>
			    <tr style='background:#f0f0f0;'>
			        <th>Способ оплаты</th>
			        <th>Остаток на вчера</th>
			        <th>Приход сегодня</th>
			        <th>Расход сегодня</th>
			        <th><strong>Остаток сейчас</strong></th>
			    </tr>
			</thead><tbody>";

			foreach ($balances as $row) {
			    $html .= "<tr>";
			    $html .= "<td>" . htmlspecialchars($row['payment_name']) . "</td>";
			    $html .= "<td align='right'>" . number_format($row['opening_balance'], 2, ',', ' ') . "</td>";
			    $html .= "<td align='right'>" . number_format($row['cash_in_today'],    2, ',', ' ') . "</td>";
			    $html .= "<td align='right'>" . number_format($row['cash_out_today'],   2, ',', ' ') . "</td>";
			    $html .= "<td align='right' style='font-weight: bold; background:#e6ffe6;'>" 
			           . number_format($row['current_balance'], 2, ',', ' ') 
			           . "</td>";
			    $html .= "</tr>";
			}

			$html .= "</tbody></table>";

			echo $html;
		
		}
		if($_GET['action'] == 'recalculateAllBalances'){
			echo self::recalculateBalances(fn() => \Models\DailyCashBalance::recalculateAllBalances(), 'recalculated all balances');
		}

		if($_GET['action'] == 'recalculate7daybalances'){
			echo self::recalculateBalances(fn() => \Models\DailyCashBalance::recalculateBalancesFrom( date( 'Y-m-d', strtotime('-7 days') ) ), 'recalculated recalculate7daybalances balances');
		}

    	if ($_GET['action'] == 'cron_close_active_shifts') {
    		//recalc balances; a failed rebuild keeps the old cache and must not stop closing the shifts
    		echo self::recalculateBalances(fn() => \Models\DailyCashBalance::recalculateBalancesFrom( date( 'Y-m-d', strtotime('-1 days') ) ), 'balances') . "\n";
			
			$todayShifts = \Models\Shifts::getAllShiftsToday();
			if(is_array($todayShifts) && count($todayShifts) > 0){
				foreach ($todayShifts as $shift) {
					global $SQL;
					$id = (int)$shift['id'];
					$db = $SQL->SQLi;
					try {
						if (!$db->begin_transaction()) throw new \RuntimeException('begin failed');
						$locked = $db->query("SELECT id FROM shifts WHERE id = $id AND closed_at IS NULL FOR UPDATE");
						if (!$locked) throw new \RuntimeException('lock failed');
						if (!$locked->fetch_assoc()) { $db->rollback(); continue; }
						$cash = number_format(\Models\Shifts::getCurrentTimeCash($id), 2, '.', '');
						if (!$db->query("UPDATE shifts SET end_cash = $cash, end_comment = 'automatic close', closed_at = NOW() WHERE id = $id AND closed_at IS NULL")) throw new \RuntimeException('close failed');
						if (!$db->commit()) throw new \RuntimeException('commit failed');
						echo "Закрываем смену {$id}<br>\n";
					} catch (\Throwable $e) {
						$db->rollback();
						error_log('[shift close] ' . $e->getMessage());
						echo "Не удалось закрыть смену {$id}<br>\n";
					}
				}
			}else{
				echo "Нет смен для закрытия";
			}
		}

		if ($_GET['action'] == 'cron_open_not_active_shifts') {
			$warehouses = \Models\Warehouses::getList(0,0);
			foreach ($warehouses as $key => $value) {
				$wh_id = $value["id"];
				$id = \Models\Shifts::getCurrentShiftId($wh_id);
				if(empty($id)) {
					echo "Для склада {$value["name"]} Нет активной смены, открываем новую.<br>";
					$lastCash = \Models\Shifts::getLastEndCash( $wh_id );

					$insert = [
						'warehouse_id' => (($_ENV['ONE_WH_IN_SHIFT'] == true) ? 0 :(int)$wh_id),
						'start_cash'   => (float)$lastCash,
						'start_comment'=> 'automatic open',
						'created_at'   => date('Y-m-d H:i:s')
					];

					$id = \Models\Shifts::insert($insert) ?? 0;
					if ($id > 0) {
						echo "Для склада {$value["name"]} Открыта смена ({$id}).<br>";
					}
				}else{
					echo "Для склада {$value["name"]} уже есть активная смена ({$id}). Новую не открываем.<br>";
				}
			}
		}

    }

	/** WebCRM panel server (webcrm-srv01.soft-pro.com): its crontab calls /tools/cron/ with wget and sends no key. */
	private const CRON_TRUSTED_IPS = ['65.108.11.146'];

	/**
	 * /tools/cron/ needs no login. A call is allowed from the panel server, or with CRON_KEY from .env in the Auth-Key
	 * header or in ?cron_key=; anything else gets 403. Every call is appended to logs/cron_callers.log (last 200 lines),
	 * so a refused scheduled call can be told apart from a cron that did not run.
	 */
	private static function authorizeCronRequest(): void
	{
		$given = trim((string)($_SERVER['HTTP_AUTH_KEY'] ?? ''));
		if ($given === '') {
			$given = trim((string)($_GET['cron_key'] ?? ''));
		}
		$envKey = trim((string)($_ENV['CRON_KEY'] ?? ''));
		$validKey = $envKey !== '' && $given !== '' && hash_equals($envKey, $given);
		$ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
		$trusted = in_array($ip, self::CRON_TRUSTED_IPS, true);
		$allowed = PHP_SAPI === 'cli' || $trusted || $validKey;

		try {
			$path = PATH . '/logs/cron_callers.log';
			$lines = is_file($path) ? (array)@file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : [];
			$lines[] = (string)json_encode([
				'at' => gmdate('Y-m-d\TH:i:s\Z'),
				'action' => mb_substr((string)($_GET['action'] ?? ''), 0, 60),
				'ip' => $ip,
				'agent' => mb_substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 80),
				'key' => $given === '' ? 'none' : ($validKey ? 'valid' : 'invalid'),
				'trusted_ip' => $trusted,
				'allowed' => $allowed,
			], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
			@file_put_contents($path, implode("\n", array_slice($lines, -200)) . "\n", LOCK_EX);
		} catch (\Throwable $e) {
		}

		if ($allowed) {
			return;
		}
		http_response_code(403);
		header('Content-Type: application/json; charset=utf-8');
		echo json_encode(['ok' => false, 'error' => 'Forbidden']);
		exit;
	}

	public function skleikaDublei()
	{
	    // Получаем все товары с category_id и ценой
	    $products = \Models\Products::getList(0,0,['with' => ['category_id', 'price']]);

	    $groups = [];

	    foreach ($products as $product) {
	        $productId   = $product['id'];
	        $name        = trim($product['name']);
	        $categoryId  = $product['category_id'] ?? 0;
	        $price       = $product['price'] ?? 0;

	        // Получаем атрибуты
	        $attributes = \Models\Attributes::getAttributesForProduct($productId);

	        $attrPairs = [];
	        foreach ($attributes as $attr) {
	            $attrPairs[$attr['attribute_name']] = $attr['attribute_value'];
	        }
	        ksort($attrPairs);

	        // Уникальный ключ: название + категория + цена + атрибуты
	        $key = $name . '||CAT:' . $categoryId . '||PRICE:' . $price . '||' . serialize($attrPairs);

	        $groups[$key][] = [
	            'id'         => $productId,
	            'name'       => $name,
	            'category_id'=> $categoryId,
	            'price'      => $price,
	            'attrs'      => $attrPairs,
	        ];
	    }

	    echo "<pre style='font-size:14px; line-height:1.5;'>";
	    echo "НАЙДЕННЫЕ ДУБЛИ ТОВАРОВ (по названию + категории + цене + всем атрибутам):\n\n";

	    $found = false;

	    foreach ($groups as $group) {
	        if (count($group) <= 1) continue;

	        $found = true;

	        $name       = $group[0]['name'];
	        $categoryId = $group[0]['category_id'];
	        $price      = $group[0]['price'];
	        $attrs      = $group[0]['attrs'];

	        echo "Название: <strong>{$name}</strong>\n";
	        echo "Категория ID: {$categoryId}\n";
	        echo "Цена: {$price}\n";
	        echo "Атрибуты:\n";
	        foreach ($attrs as $attrName => $attrValue) {
	            echo "  • {$attrName}: {$attrValue}\n";
	        }

	        echo "Товары-дубли (ID и использование в системе):\n";

	        foreach ($group as $item) {
	            $id = $item['id'];

	            // Проверяем использование в таблицах
	            $inOrders            = \Models\OrderItems::getList(0, 0, ['product_id' => $id]) ? 'Да' : 'Нет';
	            $inSupplierRequests  = \Models\SupplierRequestItems::getList(0, 0, ['product_id' => $id]) ? 'Да' : 'Нет';
	            $inStockTransfers    = \Models\StockTransferItems::getList(0, 0, ['product_id' => $id]) ? 'Да' : 'Нет';

	            $usage = [];
	            if ($inOrders === 'Да')           $usage[] = 'заказы';
	            if ($inSupplierRequests === 'Да') $usage[] = 'заявки поставщикам';
	            if ($inStockTransfers === 'Да')   $usage[] = 'перемещения';

	            $usageText = $usage ? ' (используется в: ' . implode(', ', $usage) . ')' : ' (не используется)';

	            echo "  → ID: <strong>{$id}</strong>{$usageText}\n";
	        }

	        echo "\n";
	        echo "Команда для склейки (оставить первый, заменить остальные на него):\n";
	        echo "<code style='background:#f0f0f0; padding:2px 6px;'>";
	        echo "skleikaDubleiReplace({$group[0]['id']}, [" . implode(', ', array_slice(array_column($group, 'id'), 1)) . "]);";
	        echo "</code>\n";
	        echo str_repeat("=", 80) . "\n\n";
	    }

	    if (!$found) {
	        echo "Дубли не найдены.\n";
	    }

	    echo "</pre>";
	}












}
