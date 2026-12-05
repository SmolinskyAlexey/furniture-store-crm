<?php
defined('PATH') or die;


if (!isset($copy_item)) {
    $copy_item = false;
}


$is_new = (empty($data['id']) || ($copy_item === true));


if ($is_new == true) {
    $modal_id = 'modalAddTop';
} else {
    $modal_id = 'modalEditTop';
}

$isEditable = true;

?>




<div class="modal fade" id="<?php echo $modal_id; ?>" tabindex="-1" role="dialog" aria-labelledby="exampleModalCenterTitle" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form id="stock_transfers_card" class="shift-modal modal-content">


            <div class="modal-header">
                <div class="modal-title-and-icon">
                    <i class="fas fa-shopping-cart"></i>
                    <h5 class="modal-title">
                        <?php echo \Helpers\Common::getCardHeader("Движение товаров", $data, $is_new, $isEditable); ?>
                    </h5>
                </div>
                <button type="button" class="modal-close close" data-dismiss="modal" aria-label="Закрыть" onclick="window.closeUniversalModal()">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>




            <div class="modal-body">
                <div class="content-grid">

                    <!-- Информация о клиенте -->
                    <div class="section">
                        <div class="form-row">


                            <div class="form-group width-100">
                                <div class="form-label">Склад (откуда)</div>
                                <?php
                                $warehouses = \Models\Warehouses::getList();
                                echo \Helpers\Html\Forms::getEditField([
                                    'type' => 'select',
                                    'key' => 'from_warehouse_id',
                                    'value' => $data['from_warehouse_id'] ?? 0,
                                    'list' => $warehouses,

                                ]);
                                ?>
                            </div>
                            <div class="form-group width-100 m-l-10">
                                <div class="form-label">Склад (куда)</div>
                                <?php
                                echo \Helpers\Html\Forms::getEditField([
                                    'type' => 'select',
                                    'key' => 'to_warehouse_id',
                                    'value' => $data['to_warehouse_id'] ?? 0,
                                    'list' => $warehouses,

                                ]);
                                ?>
                            </div>

                        </div>
                        <div class="form-row">


                            <div class="form-group width-100">
                                <div class="form-label">Сотрудник</div>
                                <?php
                                echo \Helpers\Html\Forms::getEditField([
                                    'type' => 'select',
                                    'key' => 'manager_id',
                                    'value' => $data['manager_id'] ?? 0,
                                    'list' => \Models\TeamUsers::getList()

                                ]);
                                ?>
                            </div>

                            <div class="form-group width-100 m-l-10">
                                <div class="form-label">Перевозчик</div>
                                <?php
                                echo \Helpers\Html\Forms::getEditField([
                                    'type' => 'select',
                                    'key' => 'carrier_id',
                                    'value' => $data['carrier_id'] ?? 0,
                                    'list' => \Models\Contractors::getList(0, 0, ["group_id" => 2])

                                ]);
                                ?>
                            </div>
                            
                        </div>


                    </div>

                    <!-- Оплата -->

                    <div class="section">

                        <div class="section-title">
                            <i class="fas fa-credit-card"></i> Оплата
                        </div>


                        <div class="payment-summary">
                            <div class="payment-item">
                                <span class="flex-shrink" style="width: 150px;">Сумма заказа:</span>
                                <?php
                                echo \Helpers\Html\Forms::getEditField([
                                    'type' => 'number',
                                    'key' => 'total_amount_income',
                                    'value' => (float)($data['total_amount_income'] ?? '0'),
                                    'placeholder' => 'Введите постоплату',
                                    'disabled' => true
                                ]);
                                ?>

                            </div>

                            <div class="payment-item">
                                <span class="flex-shrink" style="width: 150px;">Предоплата:</span>

                                <?php
                                echo \Helpers\Html\Forms::getEditField([
                                    'type' => 'number',
                                    'key' => 'prepay',
                                    'value' => (float)($data['prepay'] ?? '0'),
                                    'placeholder' => 'Введите предоплату'
                                ]);
                                ?>

                            </div>
                            <div class="payment-item">
                                <span class="flex-shrink" style="width: 150px;">Доплата при получении:</span>

                                <?php
                                echo \Helpers\Html\Forms::getEditField([
                                    'type' => 'number',
                                    'key' => 'postpay',
                                    'value' => (float)($data['postpay'] ?? '0'),
                                    'placeholder' => 'Введите постоплату'
                                ]);
                                ?>

                            </div>
                            <div class="payment-item">
                                <span class="flex-shrink" style="width: 150px;">Долг:</span>


                                <?php
                                echo \Helpers\Html\Forms::getEditField([
                                    'type' => 'number',
                                    'key' => 'total_amount_debt',
                                    'value' => (float)($data['total_amount_debt'] ?? '0'),
                                    'placeholder' => 'total debt'
                                ]);
                                ?>
                            </div>
                        </div>


                        <div class="form-group width-100">
                            <div class="form-label">Способ оплаты</div>
                            <?php
                            echo \Helpers\Html\Forms::getEditField([
                                'type' => 'select',
                                'key' => 'payment_method_id',
                                'value' => $data['payment_method_id'] ?? 0,
                                'list' => \Models\PaymentMethods::getList(),

                            ]);
                            ?>
                        </div>

                    </div>

                    <!-- Дополнительные услуги -->
                    <div class="section">
                        <div class="section-title">
                            <i class="fas fa-toolbox"></i> Дополнительные услуги
                        </div>

                        <div class="form-row">

                            <div class="form-group">
                                <div class="form-label">Разборка</div>

                                <?php
                                echo \Helpers\Html\Forms::getEditField([
                                    'type' => 'number',
                                    'key' => 'serv_dismantling',
                                    'value' => (float)($data['serv_dismantling'] ?? '0'),
                                    'placeholder' => 'Введите стоимость',
                                ]);
                                ?>
                            </div>
                            <div class="form-group">
                                <div class="form-label">Сборка</div>
                                <?php
                                echo \Helpers\Html\Forms::getEditField([
                                    'type' => 'number',
                                    'key' => 'serv_assembly',
                                    'value' => (float)($data['serv_assembly'] ?? '0'),
                                    'placeholder' => 'Введите стоимость',
                                ]);
                                ?>

                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <div class="form-label">Упаковка</div>
                                <?php
                                echo \Helpers\Html\Forms::getEditField([
                                    'type' => 'number',
                                    'key' => 'serv_packaging',
                                    'value' => (float)($data['serv_packaging'] ?? '0'),
                                    'placeholder' => 'Введите стоимость',
                                ]);
                                ?>

                            </div>
                            <div class="form-group">
                                <div class="form-label">Занос</div>
                                <?php
                                echo \Helpers\Html\Forms::getEditField([
                                    'type' => 'number',
                                    'key' => 'serv_lifting',
                                    'value' => (float)($data['serv_lifting'] ?? '0'),
                                    'placeholder' => 'Введите стоимость',
                                ]);
                                ?>

                            </div>
                        </div>

                        <div class="form-group">
                            <div class="form-label">Стоимость доставки</div>
                            <?php
                            echo \Helpers\Html\Forms::getEditField([
                                'type' => 'number',
                                'key' => 'serv_delivery',
                                'value' => (float)($data['serv_delivery'] ?? '0'),
                                'placeholder' => 'Введите стоимость',

                            ]);
                            ?>

                        </div>


                    </div>

                    <!-- Информация о движении -->
                    <div class="section">

                        <div class="section-title">
                            <i class="fas fa-info-circle"></i>
                            Информация о движении
                        </div>

                        <div class="info-grid m-b-15">
                            <div class="info-card">
                                <div class="info-card-label">Дата создания</div>
                                <div class="info-card-value"><?php echo isset($data["created_at"]) ? date("d.m.Y", strtotime($data["created_at"])) : '-'; ?></div>
                            </div>
                            <div class="info-card">
                                <div class="info-card-label">Статус</div>

                                <?php
                                $statuses = array(
                                    array(
                                        "id" => 0,
                                        "name" => "В работе"
                                    ),
                                    array(
                                        "id" => 1,
                                        "name" => "Завершено"
                                    ),
                                );
                                echo \Helpers\Html\Forms::getEditField([
                                    'type' => 'select',
                                    'key' => 'status',
                                    'value' => $data['status'] ?? 0,
                                    'list' => $statuses,

                                ]);
                                ?>


                            </div>
                        </div>


                        <div class="form-group">
                            <div class="form-label">Комментарий</div>
                            <?php
                            echo \Helpers\Html\Forms::getEditField([
                                'type' => 'textarea',
                                'key' => 'comment',
                                'value' => ($data['comment'] ?? ''),
                                'placeholder' => 'Комментарий',

                            ]);
                            ?>

                        </div>


                    </div>

                    <!-- Товары -->
                    <div class="products-section">
                        <div class="section-title">
                            <i class="fas fa-couch"></i> Товары в накладной
                        </div>

                        <table class="products-table">
                            <thead>
                                <tr>
                                    <th>Товар</th>
                                </tr>
                            </thead>
                            <tbody>

                                <?php if (isset($data["products"])):
                                    foreach ($data["products"] as $pr_row): ?>
                                        <tr>
                                            <td>

                                                <?php
                                                $order_item_id = ($pr_row['order_item_id'] ?? '0');
                                                $attributesHTML = "";
                                                foreach ($pr_row["attributes"] as $attr) {
                                                    if(!empty($attr["attribute_value"])){
                                                        $attributesHTML.= "<div class='attribute-in-product-row'><span class='attr_name'>".$attr["attribute_name"]."</span>: <span class='attr_value'>".$attr["attribute_value"]."</span></div>\n";
                                                    }
                                                }
                                                ?>


                                                <div class="product-card" style="margin-bottom: 10px;" data-id="<?php echo $pr_row['product_id'] ?>">

                                                    <input type="hidden" name="products[<?php echo $order_item_id; ?>][order_item_id]" value="<?php echo $order_item_id; ?>" />
                                                    <input type="hidden" name="products[<?php echo $order_item_id; ?>][product_id]" value="<?php echo ($pr_row['product_id']    ?? '0'); ?>" />

                                                    <div class="product-image">
                                                        <?php
                                                        $rawImages = ($pr_row['images'] ?? []);

                                                        $images = (is_array($rawImages) ? (array_values($rawImages)) : []);

                                                        foreach ($images as $image):
                                                            $src = $image['preview'] ?? ($image['full'] ?? '');
                                                            if (!$src) {
                                                                continue;
                                                            } // пропускаем пустые
                                                        ?>
                                                            <img class="img-product-order" src="<?php echo htmlspecialchars($src); ?>" />
                                                        <?php endforeach; ?>
                                                    </div>

                                                    <div class="product-info">
                                                        <div class="product-name"><?php echo htmlspecialchars($pr_row['name']); ?></div>
                                                        <div class="product-attributes-in-card"><?php echo $attributesHTML;?></div>
                                                    </div>

                                                    <div class="product-card-right-container">
                                                        <div class="product-card-right-container-block">
                                                            <div class="product-actions">
                                                                <div class="quantity-control active">
                                                                    <button type="button" class="quantity-btn" onclick="" title="Уменьшить количество">−</button>
                                                                    <input type="number" class="quantity-input" name="products[<?php echo $order_item_id; ?>][quantity]" value="<?php echo $pr_row['quantity']; ?>" onchange="" />
                                                                    <button type="button" class="quantity-btn" onclick="" title="Увеличить количество">+</button>
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <?php
                                                        $balanceStock = \Helpers\StockRegister::getBalance($pr_row['product_id'], \System\Auth::$auth_user['warehouse_id']);
                                                        $stocksting = '';
                                                        if (is_array($balanceStock)) {
                                                            $stocksting = "<br>\n";
                                                            foreach ($balanceStock as $whBalance) {
                                                                $stocksting .= \Models\Warehouses::getWarehouseById($whBalance["warehouse_id"]) . " - {$whBalance["qty"]} шт<br>\n";
                                                            }
                                                        } else {
                                                            $stocksting = $balanceStock . " шт";
                                                        }
                                                        ?>
                                                        <div class="product-details">В наличии: <?php echo $stocksting; ?></div>
                                                    </div>

                                                </div>

                                            </td>


                                        </tr>
                                <?php endforeach;
                                endif;
                                ?>




                            </tbody>
                        </table>



                        <button type="button" class="add-product-btn" onclick="window.showProductSelectModal()">
                            <i class="fas fa-plus"></i> Добавить товар
                        </button>

                    </div>


                </div>
            </div>





            <div class="modal-footer row aic jcsb">

                <?php
                // Кнопка Удалить — только если это не новая запись и запись редактируемая
                if (!$is_new && !empty($isEditable)) {
                    echo '<button type="button" id="delete_button" class="btn btn-danger" onclick="window.universalHandleObjectDelete(\'stock_transfers\',' . (int)$data['id'] . ')">Удалить</button>';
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
									onclick="event.preventDefault(); window.universalHandleObjectCreateOrUpdate(\'stock_transfers\', ' . ((int)($data['id'] ?? 0)) . ')">
									Сохранить
								</button>
							';
                    }
                    ?>

                    <?php if (!$is_new): ?>
                    </div>
                <?php endif; ?>

                <input type="hidden" name="action" value="<?php echo $is_new ? 'add' : 'edit'; ?>" />

                <?php
                echo (isset($data['id']) && !$copy_item) ? '<input type="hidden" name="item_id" value="' . (int)$data['id'] . '">' : '';
                ?>

            </div>



        </form>
    </div>
</div>