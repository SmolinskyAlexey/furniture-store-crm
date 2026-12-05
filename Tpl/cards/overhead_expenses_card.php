

<?php
defined('PATH') or die;

if(!isset($copy_item)){
    $copy_item = false;
}

$is_new = empty($data['id']) || ($copy_item === true);
$modal_id = $is_new ? 'modalAddTop' : 'modalEditTop';
?>

<div class="modal fade" id="<?php echo $modal_id ?>" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form id="overhead_form" class="modal-content">
            
			
			<div class="modal-header">
                <h5 class="modal-title">
                    <?php echo \Helpers\Common::getCardHeader("Накладные расходы", $data, $is_new, true); ?>
                </h5>
                <button type="button" class="modal-close close" data-dismiss="modal" onclick="window.closeUniversalModal()">
                    <span>&times;</span>
                </button>
            </div>

            <div class="modal-body">
                <div id="alert_danger_add" class="alert alert-danger" style="display: none;"></div>

                <div class="modal-row row">
                    <div class="column">
                        
						<div class="form-group">
                            <div class="form-label">Выбор салона</div>
							<div class="select">
								<select class="form-control" name="warehouse_id" data-placeholder="Выбор салона">
									<option value="0"> - </option>
									<?php
									$tmpRows = \Models\Warehouses::getList();
									foreach ($tmpRows as $tmpRow):
										?>
										<option value="<?php echo $tmpRow["id"];?>" <?php echo (($tmpRow["id"] == ($data['warehouse_id'] ?? '0')) ? 'selected' : ''); ?>>
											<?php echo htmlspecialchars($tmpRow["name"]); ?>
										</option>
									<?php endforeach;?>
								</select>
							</div>
						</div>

                        <div class="form-group">
                            <div class="form-label">Тип расхода</div>
                            <select id="select-service" name="service_id" class="form-control">
                                <option value="0"> - </option>
                                <?php 
                                    $tmpRows = \Models\Services::getList();
                                    foreach ($tmpRows as $tmpRow):
									?>  
                                    <option <?php echo (isset($data['service_id']) && $data['service_id'] == $tmpRow["id"]) ? "selected" : "";?> value="<?php echo $tmpRow["id"];?>">
										<?php echo htmlspecialchars($tmpRow["name"]); ?>
									</option>
                                <?php endforeach;?>
                            </select>
                        </div>

                        <div class="two-columns">
                        <div class="form-group">
                            <div class="form-label">Дата фактического расхода</div>
                            <input type="date" class="form-control" name="actual_expense_date" value="<?php echo htmlspecialchars((string)($data['actual_expense_date'] ?? (!empty($data['created_at']) ? substr($data['created_at'], 0, 10) : date('Y-m-d'))), ENT_QUOTES, 'UTF-8'); ?>" required>
                            <input type="hidden" name="date" value="<?php echo htmlspecialchars((string)($data['date'] ?? date('Y-m-d')), ENT_QUOTES, 'UTF-8'); ?>">
                        </div>
                        <div class="form-group">
                            <div class="form-label">Сумма</div>

                            <?php
                            echo \Helpers\Html\Forms::getEditField([
                                'type' => 'number',
                                'key' => 'amount',
                                'data-attrs' => ['step' => '0.01', 'min' => '0'],
                                'value' => ($data['amount'] ?? ''),
                                'placeholder' => 'Введите сумму'
                            ]);
                            ?>
                        </div>
                        </div>

                        <div class="form-group">
                            <input type="hidden" name="cash_form_version" value="1">
                            <input type="hidden" name="cash_version" value="<?php echo (int)($data['cash_version'] ?? 0); ?>">
                            <label class="form-label" for="overhead-cash-method">Списать с вида оплаты</label>
                            <select id="overhead-cash-method" name="cash_payment_method_id" class="form-control">
                                <option value="0">Без списания из кассы</option>
                                <?php foreach (\Models\PaymentMethods::getList() as $method): ?>
                                    <option value="<?php echo (int)$method['id']; ?>" <?php echo ((int)$method['id'] === (int)($data['cash_payment_method_id'] ?? 0)) ? 'selected' : ''; ?>><?php echo htmlspecialchars($method['name'], ENT_QUOTES, 'UTF-8'); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <small>При выборе вида оплаты списание проводится в текущей открытой смене.</small>
                            <?php if (!$is_new && empty($data['cash_payment_method_id'])): ?>
                                <small style="display:block">Для этой записи списание не связано с кассой. Перед включением проверьте, не внесён ли расход вручную.</small>
                            <?php endif; ?>
                        </div>

                        <div class="form-group">
                            <div class="form-label">Комментарий</div>

                            <?php
                            echo \Helpers\Html\Forms::getEditField([
                                'type' => 'textarea',
                                'key' => 'comment',
                                'value' => (string)($data['comment'] ?? ''),
                                'placeholder' => 'Введите комментарий'
                            ]);
                            ?>
                        </div>
						
                    </div>
                </div>
            </div>

            <div class="modal-footer row aic jcsb">
                <?php if ($is_new): ?>
                    <button type="reset" class="btn btn-primary">Очистить</button>
                <?php else: ?>
                    <button type="button" class="btn btn-danger" onclick="window.universalHandleObjectDelete('overhead_expenses', <?php echo $data['id'] ?>)">Удалить</button>
                <?php endif; ?>
                <button type="submit" class="btn btn-success" onclick="event.preventDefault(); window.universalHandleObjectCreateOrUpdate('overhead_expenses', <?php echo $data['id'] ?? 0 ?>)">Сохранить</button>
                <input type="hidden" name="action" value="<?php echo $is_new ? 'add' : 'edit' ?>">
                <?php if (!empty($data['id']) && !$copy_item): ?>
                    <input type="hidden" name="item_id" value="<?php echo $data['id'] ?>">
                <?php endif; ?>
            </div>
			
        </form>
		
    </div>
</div>








