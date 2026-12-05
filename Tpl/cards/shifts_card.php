<?php
defined('PATH') or die;

global $AUTH_USER;


if (!isset($copy_item)) {
    $copy_item = false;
}


$is_new = ( empty($data['id']) || ($copy_item === true) );


if ($is_new == true) {
    $modal_id = 'modalAddTop';
}
else {
    $modal_id = 'modalEditTop';
}
?>

<div class="modal fade" id="<?php echo $modal_id; ?>" tabindex="-1" role="dialog" aria-labelledby="exampleModalCenterTitle" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form id="add_item" class="shift-modal modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                	<?php echo \Helpers\Common::getCardHeader("Смена", $data, $is_new, false); ?>
                </h5>
                <button type="button" class="modal-close close" data-dismiss="modal" aria-label="Закрыть" onclick="window.closeUniversalModal()">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <div class="modal-body">

                <div id="alert_danger_add" class="alert alert-danger" role="alert" style="display: none;"></div>

                <div class="tabs">



					<div id="tab1" class="tabs__content active d-block">
						<?php
						$h = static fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
						$money = static fn($v) => number_format((float)$v, 0, '.', ' ') . '&nbsp;₴';
						$autoComments = ['automatic open' => 'Открыта автоматически', 'automatic close' => 'Закрыта автоматически'];
						$comment = static fn($v) => $v === null || trim((string)$v) === '' ? '—' : $h($autoComments[trim((string)$v)] ?? $v);

						// Движения по времени (только порядок вывода)
						$movements = array_values(array_filter((array)($data['cash_movements'] ?? []), static fn($m) => !empty((float)$m['amount'])));
						usort($movements, static fn($a, $b) => strcmp((string)$a['created_at'], (string)$b['created_at']));

						$sumIn = 0.0; $sumOut = 0.0;
						foreach ((array)($data['cash_movements_pay_method'] ?? []) as $row) {
							$sumIn += (float)$row['cash_in'];
							$sumOut += (float)$row['cash_out'];
						}
						$net = $sumIn - $sumOut;
						?>
						<div class="shift-view">
							<div class="shift-kpis">
								<div class="shift-kpi"><span>Приход</span><b class="<?php echo $sumIn > 0 ? 'text-success' : ''; ?>"><?php echo $money($sumIn); ?></b></div>
								<div class="shift-kpi"><span>Расход</span><b class="<?php echo $sumOut > 0 ? 'text-danger' : ''; ?>"><?php echo $money($sumOut); ?></b></div>
								<div class="shift-kpi"><span>Итог смены</span><b class="<?php echo $net < 0 ? 'text-danger' : ''; ?>"><?php echo ($net < 0 ? '−' : '') . $money(abs($net)); ?></b></div>
							</div>

							<dl class="shift-facts">
								<div><dt>Склад</dt><dd><?php echo $h(\Models\Warehouses::getNameById($data['warehouse_id']) ?: 'Все склады'); ?></dd></div>
								<div><dt>Открыта</dt><dd><?php echo date('d.m.Y H:i', strtotime($data['created_at'])); ?></dd></div>
								<div><dt><?php echo !empty($data['closed_at']) ? 'Закрыта' : 'Обновлена'; ?></dt><dd><?php echo date('d.m.Y H:i', strtotime(!empty($data['closed_at']) ? $data['closed_at'] : $data['updated_at'])); ?></dd></div>
								<div><dt>Комментарий при открытии</dt><dd><?php echo $comment($data['start_comment'] ?? ''); ?></dd></div>
								<div><dt>Комментарий при закрытии</dt><dd><?php echo $comment($data['end_comment'] ?? ''); ?></dd></div>
							</dl>

							<h5 class="shift-subtitle">Движения средств <span class="muted"><?php echo count($movements); ?></span></h5>
							<div class="table-scroll">
								<table class="table shift-table">
									<thead>
										<tr>
											<th>Время</th>
											<th class="ta-r">Сумма</th>
											<th>Способ оплаты</th>
											<th>Комментарий</th>
											<th><?php echo \System\Lang::getText('source_document'); ?></th>
										</tr>
									</thead>
									<tbody>
										<?php foreach ($movements as $movement): ?>
											<?php $isIn = $movement['direction'] === 'cash_in'; ?>
											<tr>
												<td class="num"><?php echo date('d.m.Y H:i', strtotime($movement['created_at'])); ?></td>
												<td class="num ta-r <?php echo $isIn ? 'text-success' : 'text-danger'; ?>" title="<?php echo $isIn ? 'Приход' : 'Расход'; ?>"><?php echo ($isIn ? '+' : '−') . $money($movement['amount']); ?></td>
												<td><?php echo $h(\Models\PaymentMethods::getNameById((int)$movement['payment_method'])); ?></td>
												<td><?php echo $comment($movement['comment']); ?></td>
												<td><?php echo \Helpers\Common::getSourceDocumentLink('order', $movement['order_id'] ?? 0); ?></td>
											</tr>
										<?php endforeach; ?>
										<?php if (!$movements): ?>
											<tr><td colspan="5" class="muted">Движений нет</td></tr>
										<?php endif; ?>
									</tbody>
								</table>
							</div>

							<h5 class="shift-subtitle">Итоги по способам оплаты</h5>
							<table class="table shift-table">
								<thead>
									<tr>
										<th>Способ оплаты</th>
										<th class="ta-r">Приход</th>
										<th class="ta-r">Расход</th>
									</tr>
								</thead>
								<tbody>
									<?php foreach ((array)($data['cash_movements_pay_method'] ?? []) as $payMethodId => $row): ?>
										<?php
										$in  = (float)$row['cash_in'];
										$out = (float)$row['cash_out'];
										if (empty($in) && empty($out)) {
											continue;
										}
										?>
										<tr>
											<td><?php echo $h(\Models\PaymentMethods::getNameById((int)$payMethodId)); ?></td>
											<td class="num ta-r text-success"><?php echo $money($in); ?></td>
											<td class="num ta-r text-danger"><?php echo $money($out); ?></td>
										</tr>
									<?php endforeach; ?>
								</tbody>
							</table>
						</div>
					</div>


                </div>

            </div>



            <div class="modal-footer row aic jcsb">

            </div>


        </form>
    </div>
</div>









