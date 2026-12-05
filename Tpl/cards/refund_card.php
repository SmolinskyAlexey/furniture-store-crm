<?php
defined('PATH') or die;


if (!isset($data)) {
    $data = [];
}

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




<div class="modal fade" id="<?php echo $modal_id; ?>" tabindex="-1" role="dialog" aria-labelledby="refundModalTitle" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form id="refund_form" class="shift-modal modal-content">
            
			
			<div class="modal-header">
                <div class="modal-title-and-icon">
                    <i class="fas fa-undo"></i>
                    <h5 class="modal-title"><?php echo \Helpers\Common::getCardHeader("Возврат товара", $data, $is_new, true); ?></h5>
                </div>
                <button type="button" class="modal-close close" data-dismiss="modal" aria-label="Закрыть" onclick="window.closeUniversalModal()">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <div class="modal-body">
                <div class="content-grid">
                    
					<!-- Информация о заказе -->
                    <div class="section-full">
                        
					    <div class="section-title">
                            <i class="fas fa-info-circle"></i> <?php echo \System\Lang::getText('refund_order_info'); ?>
                        </div>
						
                        <div class="info-order-refund-main-label">
                            Заказ #<?php echo ($data['order']['id'] ?? '*'); ?>
                            - <?php echo htmlspecialchars($data['order']['client_name'] ?? ' '); ?>,
                            <?php echo ($data['order']['created_at'] ?? date('d.m.Y')); ?>
                        </div>
                        <div class="info-order-refund-label">
                            Продавец: <?php echo htmlspecialchars($data['order']['manager_name'] ?? '-'); ?>
                        </div>
                        <div class="info-order-refund-label">
                            Салон: <?php echo htmlspecialchars($data['order']['warehouse_name'] ?? '-'); ?>
                        </div>
                        <div class="info-order-refund-label">
                            Статус: <?php echo htmlspecialchars($data['order']['status'] ?? '-'); ?>
                        </div>
                        <div class="info-order-refund-label">
                            Сумма заказа: <?php echo number_format((float)($data['order']['total_amount_income'] ?? 0), 0, ',', '&nbsp;'); ?>&nbsp;₴
                        </div>


                    </div>

                    <!-- Список товаров для возврата -->
                    <div class="products-section">
                        
						<div class="section-title">
                            <i class="fas fa-boxes"></i> <?php echo \System\Lang::getText('refund_products'); ?>
                        </div>
						
                        <table class="products-table">
                            <thead>
								<tr>
									<th><?php echo \System\Lang::getText('product'); ?></th>
									<th><?php echo \System\Lang::getText('in_order'); ?></th>
									<th><?php echo \System\Lang::getText('return_quantity'); ?></th>
								</tr>
                            </thead>
                            <tbody>
                            <?php if (!empty($data["products"])): ?>
                                <?php foreach ($data["products"] as $index => $product): ?>
                                    <tr>
									
									
										<?php
						 $refund_item_id = ($product['refund_item_id'] ?? '0');
										?>
										
									
									
                                        <td>
                                            <div class="product-card" data-id="<?php echo $product['product_id'] ?? ''; ?>">
												
												<input type="hidden" name="products[<?php echo $index; ?>][refund_item_id]" value="<?php echo $refund_item_id; ?>" />
												<input type="hidden" name="products[<?php echo $index; ?>][product_id]"    value="<?php echo ($product['product_id'] ?? '0'); ?>" />
												
												
                                                <div class="product-image">
                                                    <?php
                                                    $rawImages = $product['images'] ?? [];
                                                    $images = is_array($rawImages) ? array_values($rawImages) : [];
                                                    foreach ($images as $image):
                                                        $src = $image['preview'] ?? ($image['full'] ?? '');
                                                        if (!$src) continue;
                                                        ?>
                                                        <img class="img-product-order" src="<?php echo htmlspecialchars($src); ?>">
                                                    <?php endforeach; ?>
                                                </div>
                                                <div class="product-info">
                                                    <div class="product-name"><?php  echo htmlspecialchars($product['name']  ?? '---');  ?></div>
                                                    <div class="product-price"><?php echo number_format((float)($product['price'] ?? 0), 0, ',', '&nbsp;'); ?>&nbsp;₴</div>
													
													<input type="hidden" name="products[<?php echo $index; ?>][product_price]" value="<?php echo ($product['price'] ?? '0'); ?>" />
													
                                                </div>
                                            </div>
                                        </td>
										
                                        <td>
											<div class="quantity-display">
												<strong><?php echo ($product['quantity'] ?? '1'); ?> <?php echo \System\Lang::getText('pieces_short'); ?></strong>
											</div>
                                        </td>
										
										
                                        <td>
                                            <div class="quantity-control">
                                                <input type="number"
                                                       class="refund-quantity" min="0" step="1" max="<?php echo max(1, (int)($product['quantity'] ?? 1)); ?>"
                                                       oninput="if (+this.value > +this.max) this.value = this.max; if (+this.value < 0) this.value = 0;"
                                                       name="products[<?php echo $index; ?>][refund_quantity]"
                                                       value="<?php echo max(0, (int)($product['refund_quantity'] ?? 0)); ?>"
                                                       data-index="<?php echo $index; ?>" />
                                            </div>
                                        </td>
										
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" class="text-center"><?php echo \System\Lang::getText('order_products_not_found'); ?></td>
                                </tr>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
					
                    <!-- Детали возврата -->
                    <div class="section-full">
					
                        <div class="section-title">
                            <i class="fas fa-clipboard-list"></i> <?php echo \System\Lang::getText('refund_details'); ?>
                        </div>

                        <div class="form-row">


							<?php
							// Типы возврата
							$refundTypes = [
								'1' => \System\Lang::getText('refund_money'),
								'2' => \System\Lang::getText('exchange'),
								'3' => \System\Lang::getText('to_warehouse')
							];
							// В БД enum('money','exchange','warehouse'), форма шлёт его номер 1/2/3
							$currentRefundType = (string)array_search($data['type'] ?? '', ['1' => 'money', '2' => 'exchange', '3' => 'warehouse'], true);
							?>

                            <div class="form-group">
                                <label class="form-label"><?php echo \System\Lang::getText('refund_type'); ?> *</label>
                                <select class="form-input" name="refund_type" required>
                                    <option value="0"><?php echo \System\Lang::getText('select_type'); ?></option>
                                    <?php foreach ($refundTypes as $value => $label): ?>
                                        <option value="<?php echo $value; ?>"<?php echo ($currentRefundType === (string)$value) ? ' selected' : ''; ?>>
											<?php echo htmlspecialchars($label); ?>
										</option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
							
							<div class="form-group">
                                <div class="flex-shrink"><?php echo \System\Lang::getText('refund_cash_desk'); ?></div>
                                <?php
                                echo \Helpers\Html\Forms::getEditField([
                                    'type' => 'select',
                                    'key' => 'payment_method_id',
                                    'value' => $data['payment_method_id'] ?? 0,
                                    'list' => \Models\PaymentMethods::getList(),
                                    'can_edit' => true
                                ]);
                                ?>
                            </div>
							
							<div class="form-group">
								<div class="refund-summary">
									<div class="summary-item">
										<span><?php echo \System\Lang::getText('refund_amount'); ?>:</span>
										<input id="refund-amount" type="number" inputmode="decimal" min="0" step="0.01" name="total_refund_amount" class="summary-value" value="<?php echo (float)($data['total_refund_amount']?? '0'); ?>"/><span class="sum-suffix">₴</span>
									</div>
								</div>
							</div>
							
                        </div>

						

						
						

<!--                        <div class="form-group">-->
<!--                            <label class="form-label">Тип возврата</label>-->
<!--                            <div class="refund-options">-->
<!--                                --><?php //foreach ($refundTypes as $value => $label): ?>
<!--                                    <div class="refund-option" data-value="--><?php //echo htmlspecialchars($value); ?><!--">-->
<!--                                        <i class="fas fa-store"></i> --><?php //echo htmlspecialchars($label); ?>
<!--                                    </div>-->
<!--                                --><?php //endforeach; ?>
<!--                            </div>-->
<!--                        </div>-->
						
						
						
						
						
                        <div class="form-group">
                            <label class="form-label"><?php echo \System\Lang::getText('refund_reason_comment'); ?></label>
                            <textarea class="form-input"
                                      name="refund_comment"
                                      rows="3"
                                      placeholder="<?php echo htmlspecialchars(\System\Lang::getText('refund_reason_placeholder'), ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($data['comment'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea>
                        </div>
						
						
                    </div>
                </div>
            </div>
			
			
			
			
            <div class="modal-footer row aic jcsb">
			
				<?php
				// Кнопка Удалить — только если это не новая запись и запись редактируемая
				if (!$is_new && !empty($isEditable)) {
					echo '<button type="button" id="delete_button" class="btn btn-danger" onclick="window.universalHandleObjectDelete(\'refunds\',' . (int)$data['id'] . ')">Удалить</button>';
				}
				?>
				
				
				
				<?php if (!$is_new): ?>
					<div style="display: flex; gap: 12px;">
				<?php endif; ?>

					<?php
					// Кнопка Отмена — всегда
					echo '<button type="button" class="btn btn-danger" onclick="window.closeUniversalModal()">Отмена</button>';

					// Кнопка Сохранить — если новая запись или редактируемая
					if ($is_new || !empty($isEditable)) {
						echo '
							<button 
								type="submit" 
								class="btn btn-success" 
								onclick="event.preventDefault(); window.universalHandleObjectCreateOrUpdate(\'refunds\', ' . ((int)($data['id'] ?? 0)) . ')">
								Сохранить
							</button>
						';
					}
					?>

				<?php if (!$is_new): ?>
					</div>
				<?php endif; ?>

				

                <input type="hidden" name="order_id" value="<?php echo ($data['order_id']??0); ?>"    />
                <input type="hidden" name="action"   value="<?php echo $is_new ? 'add' : 'edit'; ?>"  />
				
				<?php
					echo (isset($data['id']) && !$copy_item) ? '<input type="hidden" name="item_id" value="' . (int)$data['id'] . '">' : '';
				?>
				
            </div>
        
		</form>
    </div>
</div>



















