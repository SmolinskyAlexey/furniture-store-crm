
<?php
//---------------------
?>




<?php
$current_shift_orders_count = 0;

$current_shift_id = \Models\Shifts::getCurrentShiftId( (int)(\System\Auth::$auth_user['warehouse_id']??0) );
$kassa_cash = 0;
if ($current_shift_id) {
	$current_shift_orders_count = \Models\Orders::getNumRecords(['shift_id' => $current_shift_id]);
	$info = \Models\Shifts::getFullInfo( $current_shift_id );
}
?>




<!-- Главная страница -->
<div id="homePage">
	<?php if(isset(\System\Auth::$auth_user["isRootAdmin"]) && (int)\System\Auth::$auth_user["isRootAdmin"] != 1):?>
		<!-- Статус смены: переносится в верхнюю панель рядом с заголовком -->
		<?php
		$shiftOpenedAt = !empty($info['created_at']) ? strtotime((string)$info['created_at']) : false;
		$shiftHow = trim((string)($info['start_comment'] ?? '')) === 'automatic open' ? ' · автоматически' : '';
		?>
		<div class="shift-pill <?php echo $current_shift_id == 0 ? "shift-closed" : "shift-open";?>" id="shiftPill">
			<span class="shift-dot"></span>
			<b><?php echo $current_shift_id == 0 ? \System\Lang::getText('shift_closed') : \System\Lang::getText('shift_opened');?></b>
			<?php if ($current_shift_id && $shiftOpenedAt): ?>
				<span class="shift-sub">с <?php echo date('H:i', $shiftOpenedAt); ?>, <?php echo date('d.m', $shiftOpenedAt); ?><?php echo $shiftHow; ?></span>
			<?php elseif (!$current_shift_id): ?>
				<span class="shift-sub">откройте смену, чтобы принимать заказы</span>
			<?php endif; ?>
		</div>
		<script>(function () { var pill = document.getElementById('shiftPill'), bar = document.querySelector('.top-bar .top-actions'); if (pill && bar) bar.prepend(pill); })();</script>

		<!-- Быстрые действия: смена и касса — плашки с двумя кнопками («Новый заказ» есть в меню слева) -->
		<div class="quick-actions">
			<div class="quick-action qa-group" data-kind="shift">
				<div class="quick-action-icon"></div>
				<div class="quick-action-title"><?php echo \System\Lang::getText('shift'); ?></div>
				<div class="qa-buttons">
					<button type="button" class="btn btn-secondary" onclick="window.showShift('show')" title="<?php echo \System\Lang::getText('shift_see'); ?>"><i class="fa-solid fa-eye"></i>Просмотр</button>
					<button type="button" class="btn btn-secondary" onclick="window.showShift('edit')" title="<?php echo \System\Lang::getText('shift_control'); ?>"><i class="fa-regular fa-clock"></i><?php echo $current_shift_id ? 'Управление' : \System\Lang::getText('open') . ' / ' . \System\Lang::getText('close'); ?></button>
				</div>
			</div>
			<?php if($current_shift_id): ?>
				<a href="#" class="quick-action" onclick="window.showUniversalModal('supplier_requests',0);">
					<div class="quick-action-icon">📋</div>
					<div class="quick-action-title"><?php echo \System\Lang::getText('supplier_request'); ?></div>
					<div class="quick-action-desc"><?php echo \System\Lang::getText('create_supplier_request'); ?></div>
				</a>

				<div class="quick-action qa-group" data-kind="cash">
					<div class="quick-action-icon"></div>
					<div class="quick-action-title">Касса</div>
					<div class="qa-buttons">
						<button type="button" class="btn btn-secondary qa-in" onclick="addCash()" title="<?php echo \System\Lang::getText('cashbox_add_money'); ?>"><i class="fa-solid fa-plus"></i>Приход</button>
						<button type="button" class="btn btn-secondary qa-out" onclick="removeCash()" title="<?php echo \System\Lang::getText('cashbox_remove_money'); ?>"><i class="fa-solid fa-minus"></i>Расход</button>
					</div>
				</div>
			<?php endif;?>
				<a href="#" class="quick-action" onclick="window.openShiftHistoryModal()">
					<div class="quick-action-icon">🕐</div>
					<div class="quick-action-title"><?php echo \System\Lang::getText('shift_history'); ?></div>
					<div class="quick-action-desc"><?php echo \System\Lang::getText('shift_history'); ?></div>
				</a>
		</div>
	
	<?php else: ?>
		<?php
		$todayShifts = \Models\Shifts::getAllShiftsToday();
		$current_shifts_id = array();
		foreach ($todayShifts as $key => $value) {
		 	$current_shifts_id[] = $value['id'];
	 	} 
		$current_shift_orders_count = 0;
		if(!empty($current_shifts_id)){
			$current_shift_orders_count = \Models\Orders::getNumRecords(["shift_id"=>["operator"=>'in', "value" => $current_shifts_id]]);
		}
		?>
		<div class="card">
		
			<div class="card-header">
				<h3 class="card-title"><?php echo \System\Lang::getText('all_shifts_today'); ?>:</h3>
			</div>
			<table class="table today-shifts-table">
				<thead>
					<tr><th><?php echo \System\Lang::getText('warehouse'); ?></th><th><?php echo \System\Lang::getText('shift_start_date'); ?></th><th><?php echo \System\Lang::getText('shift_money_start'); ?></th><th><?php echo \System\Lang::getText('start_comment'); ?></th><th><?php echo \System\Lang::getText('cashbox_remains_current'); ?></th><th><?php echo \System\Lang::getText('actions'); ?></th></tr>
				</thead>
				<tbody>
					<?php foreach ($todayShifts as $key => $shift): ?>
						<tr>
							<td><?php echo $shift["warehouse_name"] ?? ''; ?></td>
							<td class="num"><?php echo date("d.m.Y H:i", strtotime($shift["created_at"])); ?></td>
							<td class="num ta-r"><?php echo number_format((float)$shift["start_cash"], 0, ',', ' '); ?>&nbsp;₴</td>
							<td><?php echo htmlspecialchars(["automatic open" => "Открыта автоматически"][trim((string)($shift["start_comment"] ?? ""))] ?? (string)($shift["start_comment"] ?? "")); ?></td>
							<td class="num ta-r"><?php echo number_format((float)$shift["currentTimeCash"], 0, ',', ' '); ?>&nbsp;₴</td>
							<td class="actions-cell">
				                <div class="actions-wrapper">
				                  	<button class="btn btn-icon btn-secondary" onclick="window.showUniversalModal('shifts',<?php echo $shift["id"]; ?>)" title="<?php echo \System\Lang::getText('see'); ?>"><i class="fas fa-eye"></i></button>
				                </div>
				            </td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<br>
		<br>
		<br>
	<?php endif;?>
	<div class="home-kpis" id="home_kpis" hidden></div>
	<div class="card">
	<?php if($current_shift_id): ?>
		<!-- <?php echo \System\Lang::getText('cashbox'); ?>: <?php echo number_format($kassa_cash);?> uah -->
		<?php
		$balances = \Models\DailyCashBalance::getCurrentBalancesGroupedByPaymentMethod();

		// Суммы без копеек, если их нет; нули приглушены
		// $flow: 'in' — приход «+» зелёным, 'out' — расход «−» красным; ноль в движении — прочерк
		$cashFmt = static function ($v, $strong = false, $flow = '') {
			$v = (float)$v;
			$num = number_format(abs($v), fmod($v, 1.0) == 0.0 ? 0 : 2, ',', ' ') . '&nbsp;₴';
			if ($flow !== '' && $v == 0.0) {
				return '<td class="num ta-r muted">—</td>';
			}
			$sign = $flow === 'in' ? '+' : ($flow === 'out' || $v < 0 ? '−' : '');
			$class = 'num ta-r' . ($v == 0.0 ? ' muted' : ($flow === 'in' ? ' cash-in' : ($flow === 'out' ? ' cash-out' : ($v < 0 ? ' text-danger' : '')))) . ($strong ? ' cash-now' : '');
			return '<td class="' . $class . '">' . $sign . $num . '</td>';
		};

		$html = "<div class='card-header'><h3 class='card-title'>Касса по способам оплаты</h3></div>";
		$html .= "<div class='table__wrapper'><table class='table cash-balances'>";
		$html .= "<thead>
		    <tr>
		        <th>Способ оплаты</th>
		        <th class='ta-r'>Остаток на вчера</th>
		        <th class='ta-r'>Приход сегодня</th>
		        <th class='ta-r'>Расход сегодня</th>
		        <th class='ta-r cash-now'>Остаток сейчас</th>
		    </tr>
		</thead><tbody>";

		$idleCashes = [];
		foreach ($balances as $row) {
		    // Кассы без остатка и без движения сегодня — одной строкой внизу
		    if ((float)$row['opening_balance'] == 0.0 && (float)$row['cash_in_today'] == 0.0 && (float)$row['cash_out_today'] == 0.0 && (float)$row['current_balance'] == 0.0) {
		        $idleCashes[] = htmlspecialchars($row['payment_name']);
		        continue;
		    }
		    $html .= "<tr>";
		    $html .= "<td>" . htmlspecialchars($row['payment_name']) . "</td>";
		    $html .= $cashFmt($row['opening_balance']);
		    $html .= $cashFmt($row['cash_in_today'], false, 'in');
		    $html .= $cashFmt($row['cash_out_today'], false, 'out');
		    $html .= $cashFmt($row['current_balance'], true);
		    $html .= "</tr>";
		}
		if ($idleCashes) {
		    $html .= "<tr class='cash-idle'><td colspan='5'>Без остатка и движения: " . implode(', ', $idleCashes) . "</td></tr>";
		}

		$html .= "</tbody></table></div>";

		echo $html;
		?>
	<?php endif; ?>
	</div>
	<br/>
	<br/>
	<br/>
	<!-- Последние заказы -->
	<div class="card">
		
		<div class="card-header">
			<h3 class="card-title" id="current_shift_orders_count"><?php echo \System\Lang::getText('current_shift_orders'); ?> (<?php echo $current_shift_orders_count; ?>)</h3>
			<?php if (true): ?>
	            <div class="dropdown-filter-wrapper">
	                <select id="select-warehouse" class="dropdown-filter">
	                    <option value="all"><?php echo \System\Lang::getText('select_warehouse'); ?></option>
	                    <?php 
	                        $warehouses = \Models\Warehouses::getList();
	                        foreach ($warehouses as $wh):
	                    ?>  
	                        <option value="<?php echo $wh["id"];?>"><?php echo $wh["name"];?></option>
	                    <?php endforeach;?>
	                </select>
	            </div>
			<?php endif; ?>
			<button class="btn btn-secondary" onclick="loadCurrentShiftOrders();"><?php echo \System\Lang::getText('refresh'); ?></button>
		</div>

        <div class="table__wrapper">
		    <table class="table" id="current_shift_orders_table">
			    <thead>
				    <tr>
					    <th><?php echo \System\Lang::getText('order_time'); ?></th>
					    <th><?php echo \System\Lang::getText('client'); ?></th>
					    <th><?php echo \System\Lang::getText('products'); ?></th>
                        <th><?php echo \System\Lang::getText('prepay'); ?></th>
                        <th><?php echo \System\Lang::getText('postpay'); ?></th>
                        <th><?php echo \System\Lang::getText('comment'); ?></th>
					    <th><?php echo \System\Lang::getText('summ_status'); ?></th>
						    <th><?php echo \System\Lang::getText('warehouse'); ?></th>
					    <th><?php echo \System\Lang::getText('actions'); ?></th>
				    </tr>
			    </thead>
			    <tbody>

			    </tbody>
		    </table>
        </div>
	</div>

</div>





<br/>
<br/>
<br/>
<br/>
