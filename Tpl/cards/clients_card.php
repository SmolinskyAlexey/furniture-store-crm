<?php
defined('PATH') or die;

if (!isset($copy_item)) {
    $copy_item = false;
}

$is_new   = (empty($data['id']) || ($copy_item === true));
$modal_id = $is_new ? 'modalAddTop' : 'modalEditTop';

$e = static fn($value): string => htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8', false);
// Kopecks are shown when there are any: a debt of 0.30 must not look like 0
$money = static function ($value): string {
    $sum = round((float)$value, 2);
    return number_format($sum, fmod($sum, 1.0) != 0.0 ? 2 : 0, ',', ' ') . ' ₴';
};

$summary = (array)($data['summary'] ?? []);
$orders  = (array)($data['orders'] ?? []);
$sources = (array)($data['sources'] ?? []);
$sourceId = (int)($data['source_id'] ?? 0);
?>

<div class="modal fade" id="<?php echo $modal_id; ?>" tabindex="-1" role="dialog" aria-labelledby="exampleModalCenterTitle" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form id="add_item" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                	<?php echo \Helpers\Common::getCardHeader("Клиент", $data, $is_new, true); ?>
                </h5>
                <button type="button" class="modal-close close" data-dismiss="modal" aria-label="Закрыть" onclick="window.closeUniversalModal()">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <div class="modal-body">

                <div id="alert_danger_add" class="alert alert-danger" role="alert" style="display: none;"></div>

                <?php if (!$is_new && !empty($summary)): ?>
                <div class="client-summary">
                    <span class="client-status" style="background: <?php echo $e($summary['segment_color'] ?? ''); ?>" title="<?php echo $e($summary['segment_hint'] ?? ''); ?>"><?php echo $e($summary['segment_name'] ?? ''); ?></span>
                    <span>Заказов: <b><?php echo (int)$summary['orders_count']; ?></b></span>
                    <span>Куплено на: <b><?php echo $money($summary['orders_sum'] ?? 0); ?></b></span>
                    <span>Долг: <b class="<?php echo ((float)($summary['debt'] ?? 0) > 0) ? 'client-debt' : ''; ?>"><?php echo $money($summary['debt'] ?? 0); ?></b></span>
                    <?php if (!empty($summary['last_order'])): ?><span>Последний заказ: <b><?php echo $e($summary['last_order']); ?></b></span><?php endif; ?>
                </div>
                <?php endif; ?>

                <div class="tabs">
                    <?php if (!$is_new): ?>
                    <div class="client-tabs" role="tablist">
                        <button type="button" class="client-tab active" role="tab" onclick="window.clientCardTab(this, 'client-tab-data')">Данные</button>
                        <button type="button" class="client-tab" role="tab" onclick="window.clientCardTab(this, 'client-tab-orders')">Заказы (<?php echo count($orders); ?>)</button>
                    </div>
                    <?php endif; ?>

                    <div id="client-tab-data" class="tabs__content active d-block">
						<div class="modal-row row row-1-columns">

							<div class="column">

								<div class="modal-row row row-3-columns">
									<div class="column m-b-10">
										<div class="input">
											<input type="text" name="name" value="<?php echo $e($data['name'] ?? ''); ?>">
											<label class="input__placeholder">Имя клиента</label>
										</div>
									</div>

									<div class="column m-b-10">
										 <div class="input">
											<input type="text" name="phone" value="<?php echo $e($data['phone'] ?? ''); ?>">
											<label class="input__placeholder">Номер телефона</label>
										</div>
									</div>

									<div class="column m-b-10">
										 <div class="input">
											<input type="text" name="email" value="<?php echo $e($data['email'] ?? ''); ?>">
											<label class="input__placeholder">E-Mail</label>
										</div>
									</div>
								</div>

								<div class="modal-row row row-3-columns">
									<div class="column m-b-10">
										<div class="form-label">Источник клиента</div>
										<select name="source_id" class="client-source-select">
											<option value="">Не указан</option>
											<?php foreach ($sources as $source): ?>
											<option value="<?php echo (int)$source['id']; ?>"<?php echo ((int)$source['id'] === $sourceId) ? ' selected' : ''; ?>><?php echo $e($source['name']); ?></option>
											<?php endforeach; ?>
										</select>
									</div>
								</div>

								<div class="textarea">
									<textarea type="text" rows="3" name="comment"><?php echo $e($data['comment'] ?? ''); ?></textarea>
									<label class="textarea__placeholder">Комментарий</label>
								</div>

							</div>

						</div>

                    </div>

                    <?php if (!$is_new): ?>
                    <div id="client-tab-orders" class="tabs__content" hidden>
                        <?php if (empty($orders)): ?>
                            <p class="muted">Заказов пока нет.</p>
                        <?php else: ?>
                        <div class="table__wrapper">
                        <table class="table client-orders-table">
                            <thead>
                                <tr><th>№</th><th>Дата</th><th>Статус</th><th>Салон</th><th>Сумма</th><th>Оплачено</th><th>Долг</th><th></th></tr>
                            </thead>
                            <tbody>
                            <?php foreach ($orders as $order):
                                $cancelled = ($order['status_tech'] ?? '') === 'canceled'; ?>
                                <tr class="<?php echo $cancelled ? 'client-order-cancelled' : ''; ?>">
                                    <td><b>#<?php echo $e(($order['order_number'] ?? '') !== '' ? $order['order_number'] : $order['id']); ?></b></td>
                                    <td><?php echo !empty($order['created_at']) ? $e(date('d.m.Y', strtotime($order['created_at']))) : '—'; ?></td>
                                    <td><?php echo $e($order['status_name'] ?? '—'); ?></td>
                                    <td><?php echo $e($order['warehouse_name'] ?? '—'); ?></td>
                                    <td><?php echo $money($order['total'] ?? 0); ?></td>
                                    <td><?php echo $money($order['paid'] ?? 0); ?></td>
                                    <td class="<?php echo (!$cancelled && (float)$order['debt'] > 0) ? 'client-debt' : ''; ?>"><?php echo $cancelled ? '—' : $money($order['debt'] ?? 0); ?></td>
                                    <td><button type="button" class="btn btn-icon btn-secondary" title="Открыть заказ" onclick="window.showUniversalModal('orders', <?php echo (int)$order['id']; ?>)">↗</button></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                        </div>
                        <?php if (count($orders) >= \Models\Clients::ORDERS_TAB_LIMIT): ?>
                        <p class="muted client-orders-note">Показаны последние <?php echo \Models\Clients::ORDERS_TAB_LIMIT; ?> заказов; сумма и долг вверху посчитаны по всем.</p>
                        <?php endif; ?>
                        <p class="muted client-orders-note">Отменённые заказы показаны серым и не входят в сумму и долг.</p>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>

                </div>

            </div>



            <div class="modal-footer row aic jcsb">
                <?php
                echo ($is_new) ? '<button type="reset" class="btn btn-primary">Очистить</button>' : '<button type="button" id="delete_button" class="btn btn-danger" onclick="window.universalHandleObjectDelete(\'clients\','.(int)$data['id'].')">Удалить</button>';
                ?>

                <button type="submit" class="btn btn-success" onclick="event.preventDefault(); window.universalHandleObjectCreateOrUpdate('clients', <?php echo !empty($data['id']) ? (int)$data['id'] : 0; ?>)">Сохранить</button>

                <input type="hidden" name="action" value="<?php echo ($is_new) ? 'add' : 'edit'; ?>">
                <?php
                echo (isset($data['id']) && !$copy_item) ? '<input type="hidden" name="item_id" value="' . (int)$data['id'] . '">' : '';
                ?>
            </div>


        </form>
    </div>
</div>
