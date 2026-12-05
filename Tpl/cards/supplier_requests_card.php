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
$isEditable = isset($data["deleted_at"]) ? empty($data["deleted_at"]) : true;
?>


<div class="modal fade" id="<?php echo $modal_id; ?>" tabindex="-1" role="dialog" aria-labelledby="refundModalTitle" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form id="refund_form" class="shift-modal modal-content">


            <div class="modal-header">
                <div class="modal-title-and-icon">
                    <i class="fas fa-undo"></i>
                    <h5 class="modal-title">
                        <?php echo \Helpers\Common::getCardHeader("Запрос поставщику", $data, $is_new, $isEditable); ?>
                    </h5>
                </div>
                <button type="button" class="modal-close close" data-dismiss="modal" aria-label="Закрыть" onclick="window.closeUniversalModal()">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>


            <div class="modal-body">
                <div class="content-grid fist-col-large-grid">
                    <div class="column">
                        <!-- Информация о заказе -->
                        <div class="section">

                            <?php if (!empty($data['order_id'])): ?>
                                <div class="section-title">
                                    <i class="fas fa-info-circle"></i> Информация о заказе
                                </div>

                                <div class="info-order-refund-main-label">
                                    Заказ #<?php echo ($data['order_id'] ?? '0'); ?>
                                    - Дата: <?php echo htmlspecialchars(date("d.m.Y", strtotime($data['created_at'])) ?? date('d.m.Y')); ?>
                                </div>
                                <div class="info-order-refund-main-label">
                                    <?php
                                    $manager = \Models\TeamUsers::getFullInfo($data['manager_id']);
                                    ?>
                                    Сотрудник #<?php echo htmlspecialchars($manager['name'] ?? 'Не указан'); ?>
                                </div>

                                <br>
                            <?php endif; ?>


                            <div class="two-columns">
                                <!-- Выбор салона -->

                                <div class="form-group">
                                    <div class="form-label">Выбор салона</div>
                                    <?php
                                    echo \Helpers\Html\Forms::getEditField([
                                        'type' => 'select',
                                        'key' => 'warehouse_dest_id',
                                        'value' => $data['warehouse_dest_id'] ?? '0',
                                        'list' => \Models\Warehouses::getList(),
                                        'can_edit' => $isEditable
                                    ]);
                                    ?>
                                </div>

                                <div class="form-group">    
                                    <div class="form-label">Сотрудник</div>
                                    <?php
                                    echo \Helpers\Html\Forms::getEditField([
                                        'type' => 'select',
                                        'key' => 'manager_id',
                                        'value' => $data['manager_id'] ?? '0',
                                        'list' => \Models\TeamUsers::getList(),
                                        'can_edit' => $isEditable
                                    ]);
                                    ?>
                                </div>



                            </div>


                            <!-- Выбор поставщика -->
                            <div class="form-group">
                                <div class="form-label">Поставщик</div>
                                <?php
                                echo \Helpers\Html\Forms::getEditField([
                                    'type' => 'select',
                                    'key' => 'supplier_id',
                                    'value' => $data['supplier_id'] ?? '0',
                                    'list' => \Models\Contractors::getList(),
                                    'can_edit' => $isEditable,
                                    'required' => true,
                                ]);
                                ?>
                            </div>



                            <div class="flex m-t-10 align-items-c two-columns">

                                <div class="form-group">
                                    <div class="form-label">Дата получения</div>
                                    <?php
                                    echo \Helpers\Html\Forms::getEditField([
                                        'type' => 'date',
                                        'key' => 'received_date',
                                        'value' => $data['received_date'] ?? '',
                                        'can_edit' => $isEditable
                                    ]);
                                    ?>
                                </div>

                                <div class="form-group">
                                    <div class="form-label p-t-15"></div>
                                    <?php
                                    echo \Helpers\Html\Forms::getEditField([
                                        'type' => 'checkbox',
                                        'key' => 'received',
                                        'value' => $data['received'] ?? '0',
                                        'label' => 'Товар получен (от поставщика)',
                                        'can_edit' => $isEditable
                                    ]);
                                    ?>
                                </div>



                            </div>


                            <?php if (!empty($data["order_id"])): ?>
                                <div class="flex m-t-10 align-items-c two-columns">


                                    <div class="form-group">
                                        <div class="form-label">Дата передачи пользователю</div>
                                        <?php
                                        echo \Helpers\Html\Forms::getEditField([
                                            'type' => 'date',
                                            'key' => 'delivered_date',
                                            'value' => $data['delivered_date'] ?? '',
                                            'can_edit' => $isEditable
                                        ]);
                                        ?>
                                    </div>

                                    <div class="form-group">
                                        <div class="form-label p-t-15"></div>
                                        <?php
                                        echo \Helpers\Html\Forms::getEditField([
                                            'type' => 'checkbox',
                                            'key' => 'delivered',
                                            'value' => $data['delivered'] ?? '0',
                                            'label' => 'Товар доставлен клиенту',
                                            'can_edit' => $isEditable
                                        ]);
                                        ?>
                                    </div>

                                </div>
                            <?php endif; ?>





                            <!-- Комментарий -->
                            <div class="form-group">
                                <div class="form-label">Комментарий</div>
                                <?php
                                echo \Helpers\Html\Forms::getEditField([
                                    'type' => 'textarea',
                                    'key' => 'comment',
                                    'value' => $data['comment'] ?? '',
                                    'placeholder' => 'Дополнительные заметки по поставке...',
                                    'can_edit' => $isEditable
                                ]);
                                ?>
                            </div>


                        </div>
                        <!-- Дополнительные услуги -->



                        <div class="section mt-24">
                            <div class="section-title">
                                <i class="fas fa-toolbox"></i> Дополнительные услуги
                            </div>

                            <div class="form-row three-columns">

                                <div class="form-group">
                                    <div class="form-label">Сборка</div>
                                    <?php
                                    echo \Helpers\Html\Forms::getEditField([
                                        'type' => 'number',
                                        'key' => 'serv_assembly',
                                        'value' => (float)($data['serv_assembly'] ?? '0'),
                                        'placeholder' => 'Введите стоимость',
                                        'can_edit' => $isEditable
                                    ]);
                                    ?>

                                </div> 
                                <div class="form-group">
                                    <div class="form-label">Упаковка</div>
                                    <?php
                                    echo \Helpers\Html\Forms::getEditField([
                                        'type' => 'number',
                                        'key' => 'serv_packaging',
                                        'value' => (float)($data['serv_packaging'] ?? '0'),
                                        'placeholder' => 'Введите стоимость',
                                        'can_edit' => $isEditable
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
                                        'can_edit' => $isEditable
                                    ]);
                                    ?>

                                </div>
                            </div>
                            <div class="three-columns">
                                <div class="form-group">
                                    <div class="form-label">Доставка</div>
                                    <?php
                                    echo \Helpers\Html\Forms::getEditField([
                                        'type' => 'number',
                                        'key' => 'serv_delivery',
                                        'value' => (float)($data['serv_delivery'] ?? '0'),
                                        'placeholder' => 'Стоимость',
                                        'can_edit' => $isEditable

                                    ]);
                                    ?>

                                </div>
                            </div>



                        </div>

                        <div class="section mt-24">
                            <div class="section-title">
                                <i class="fas fa-toolbox"></i> Файлы
                            </div>

                            <?php
                            $file_count = intval(($AUTH_USER["file_cnt"] ?? 5));

                            for ($i = 1; $i <= $file_count; $i++) :
                            ?>
                                <div class="row-aic supplier-request-file-input" style="margin-bottom: 8px;">

                                    <?php if ($is_new || empty($data['file' . $i])) : ?>
                                        <div class="input file-input">
                                            <input type="file" name="file<?php echo $i; ?>" accept=".jpg,.jpeg,.png,.pdf,.doc,.docx,.xls,.xlsx,.txt" />
                                        </div>

                                    <?php else : 
                                        $filePath = $data['file' . $i];
                                        $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));

                                        // Эмодзи для типов файлов
                                        switch ($ext) {
                                            case 'pdf':  $emoji = '📕'; break;
                                            case 'doc':
                                            case 'docx': $emoji = '📘'; break;
                                            case 'xls':
                                            case 'xlsx': $emoji = '📗'; break;
                                            case 'jpg':
                                            case 'jpeg':
                                            case 'png':  $emoji = '🖼️'; break;
                                            case 'txt':  $emoji = '📄'; break;
                                            default:     $emoji = '📎'; break;
                                        }

                                        $fileName = basename($filePath);
                                    ?>

                                        <div class="input file-input" style="margin-top: 4px;">
                                            <div>
                                                <a href="<?php echo $filePath; ?>" download style="text-decoration: none;">
                                                    <?php echo $emoji; ?> <?php echo htmlspecialchars($fileName); ?>
                                                </a>
                                            </div>
                                        </div>

                                        <?php if (!$is_new && !empty($data['file' . $i])) : ?>
                                            <div class="file-delete" style="margin-top: 4px;">
                                                <input id="file_delete_<?php echo $i; ?>" type="checkbox" name="file<?php echo $i; ?>_delete" value="1" style="width: 22px;">
                                                <label for="file_delete_<?php echo $i; ?>">Удалить</label>
                                            </div>
                                        <?php endif; ?>

                                    <?php endif; ?>
                                </div>
                            <?php endfor; ?>
                        </div>



                    </div>
                    <div class="column">
                        <!-- Товары -->
                        <div class="products-section">
                            <div class="section-title">
                                <i class="fas fa-couch"></i> Товары в запросе
                            </div>

                            <table class="products-table">
                                <thead>
                                    <tr>
                                        <th>Товар</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!$is_new):
                                        $products_rows_num = isset($data["products"]) ? count($data["products"]) : 0;
                                        foreach ($data["products"] as $k => $pr_row):
                                            $product_id = $pr_row['product_id'] ?? '0';
                                            $order_item_id = ($pr_row['order_item_id'] ?? '0');

                                            $attributesHTML = '';
                                            $attributes = \Models\Attributes::getAttributesForProduct($product_id);
                                            foreach ($attributes as $key_attr => $attr_data) {
                                                if(!empty($attr_data["attribute_value"])){
                                                    $attributesHTML.= '<div class="attr_row"><div class="attr_name">'.$attr_data["attribute_name"].':&nbsp;</div><div class="attr_value">'.$attr_data["attribute_value"].'</div></div>';
                                                }
                                            }
                                    ?>
                                            <tr>
                                                <td>


                                                    <div class="product-card" style="margin-bottom: 10px;" data-id="<?php echo $product_id ?>">
                                                        <input type="hidden" name="products[<?php echo $product_id; ?>][product_id]" value="<?php echo $product_id; ?>" />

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
                                                            <div class="product-attributes" style="display: flex; flex-direction: column;"><?php echo $attributesHTML; ?></div>
                                                        </div>

                                                        <div class="product-card-right-container">
                                                            <div class="product-card-right-container-block">

                                                                <div style="margin-right: 10px;" class="input-source-price">
                                                                    <label class="product-label" style="display: block;">Цена закупки:</label>

                                                                    <?php
                                                                    echo \Helpers\Html\Forms::getEditField([
                                                                        'type' => 'number',
                                                                        'key' => 'products[' . $product_id . '][price]',
                                                                        'value' => $pr_row['price'] ?? '',
                                                                        'placeholder' => 'Введите цену',
                                                                        'class' => 'js-product-price form-input product-price',
                                                                        'data-attrs' => [
                                                                            'onchange' => 'updatePaymentFields()',
                                                                        ],
                                                                        'can_edit' => $isEditable
                                                                    ]);
                                                                    ?>

                                                                </div>
                                                                <?php if (empty($data['received'])): //если товар ещё не принят 
                                                                ?>
                                                                    <div class="product-actions">
                                                                        <div class="">
                                                                            <!--
                                                                            <button type="button" class="quantity-btn" onclick="changeQuantity(<?php echo $product_id ?>, -1)" title="Уменьшить количество">−</button>
                                                                            -->
                                                                            <label class="product-label" style="display: block;">Кол-во:</label>
                                                                            <?php
                                                                            echo \Helpers\Html\Forms::getEditField([
                                                                                'type' => 'number',
                                                                                'key' => 'products[' . $product_id . '][quantity]',
                                                                                'value' => $pr_row['quantity'] ?? '',
                                                                                'placeholder' => 'Дополнительная информация о клиенте',
                                                                                'class' => 'quantity-input m-t-0',
                                                                                'data-attrs' => [
                                                                                    'min' => 0,
                                                                                    'max' => 100,
                                                                                    'onchange' => 'setQuantity(' . $product_id . ', this.value)',
                                                                                ],
                                                                                'can_edit' => $isEditable
                                                                            ]);
                                                                            ?>
                                                                            <!--
                                                                            <button type="button" class="quantity-btn" onclick="changeQuantity(<?php echo $product_id ?>, 1)" title="Увеличить количество">+</button>
                                                                            -->
                                                                        </div>
                                                                    </div>
                                                                <?php else: ?>
                                                                    <div class="product-actions">
                                                                        <div class="quantity-control active">
                                                                            <strong><?php echo $pr_row['quantity']; ?></strong>
                                                                            <input class="quantity-input" type="hidden" class="quantity-input" name="products[<?php echo $product_id; ?>][quantity]" value="<?php echo $pr_row['quantity']; ?>" onchange="" />
                                                                        </div>
                                                                    </div>
                                                                <?php endif; ?>
                                                            </div>
                                                        </div>

                                                    </div>

                                                </td>

                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>

                                </tbody>
                            </table>







                            <details class="quick-product">
                            <summary><i class="fas fa-plus"></i> Завести новый товар</summary>
                            <fieldset>

                                <div class="modal-body modal-body--supplier">
                                    <div class="two-columns first-col-wide">
                                        <div class="form-group">
                                            <div class="form-label">Название</div>
                                            <?php
                                            echo \Helpers\Html\Forms::getEditField([
                                                'type' => 'text',
                                                'key' => 'name',
                                                'value' => '',
                                                'can_edit' => $isEditable
                                            ]);
                                            ?>
                                        </div>
                                        <div class="form-group">
                                            <div class="form-label">Категория</div>
                                            <select id="category_id" name="category_id" class="form-input" data-placeholder="Категория">
                                                <?php echo \Helpers\Common::getCategoryOptions(null, (isset($data['category_id']) ? $data['category_id'] : 0)); ?>
                                            </select>
                                            
                                        </div>
                                    </div>


                                    <div class="">
                                        <div class="three-columns">
                                            <?php 
                                                $Attributes = \Models\Attributes::getList(0, 0, array("show_in_products_list" => 1) ); 
                                            ?>
                                            <?php foreach ($Attributes as $attrKey => $attribute): ?>
                                                <div class="form-group width-100">
                                                    <div class="form-label"><?php echo $attribute["title"];?></div>
                                                    <?php
                                                    echo \Helpers\Html\Forms::getEditField([
                                                        'type' => 'text',
                                                        'key' => 'attributes['.$attribute["id"].']',
                                                        'value' => '',
                                                        'class' => 'autocomplete-attributes',
                                                        'data-attrs'=> array('data-index' => $attribute["id"] ),
                                                        'can_edit' => $isEditable
                                                    ]);
                                                    ?>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                        <div class="three-columns">
                                            <div class="form-group width-100" style="display:none;">
                                                <div class="form-label">Производитель</div>
                                                <?php
                                                echo \Helpers\Html\Forms::getEditField([
                                                    'type' => 'select',
                                                    'key' => 'manufacturer_id',
                                                    'value' => '',
                                                    'list' => \Helpers\Common::getManufacturersOptions((isset($data['manufacturer_id']) ? $data['manufacturer_id'] : '')),
                                                    'can_edit' => $isEditable
                                                ]);
                                                ?>
                                            </div>


                                            <div class="form-group width-100">
                                                <div class="form-label">Цена поставщика</div>
                                                <?php
                                                echo \Helpers\Html\Forms::getEditField([
                                                    'type' => 'number',
                                                    'key' => 'source_price',
                                                    'value' => '',
                                                    'can_edit' => $isEditable
                                                ]);
                                                ?>
                                            </div>


                                                <div class="form-group width-100">
                                                    <div class="form-label">Цена продажи</div>
                                                    <?php
                                                    echo \Helpers\Html\Forms::getEditField([
                                                        'type' => 'number',
                                                        'key' => 'price',
                                                        'value' => '',
                                                        'can_edit' => $isEditable
                                                    ]);
                                                    ?>
                                                </div>
                                            <div class="form-group width-100 m-l-10">
                                                <div class="form-label p-t-15"></div>
                                                <button type="submit" class="btn btn-primary add-product-btn m-l-10 m-t-0" onclick="event.preventDefault(); window.createCatalogProductFast(event, 'add_from_supplier_request')"><i class="fas fa-check"></i> Создать и добавить</button>

                                            </div>
                                        </div>

                                    </div>

                                </div>

                            </fieldset>
                            </details>
                            <!-- Сумма заказа -->
                            <div class="three-columns m-t-10">
                                <div class="">
                                    <button type="button" class="add-product-btn" onclick="window.showProductSelectModal()">
                                        <i class="fas fa-list"></i> Выбрать из витрины
                                    </button>
                                </div>
                                <div></div>
                                <div class="order-summ-block" style="display: block;">
                                    <span>Сумма заказа:</span>
                                    <?php
                                    // Заявки, созданные из заказа, сохраняются без итога — считаем его по позициям и услугам, как при сохранении
                                    $srTotal = $data['total_amount_income'] ?? null;
                                    if ($srTotal === null || $srTotal === '') {
                                        $srTotal = 0;
                                        foreach ((array)($data['products'] ?? []) as $srRow) {
                                            $srTotal += (float)($srRow['price'] ?? 0) * (int)($srRow['quantity'] ?? 0);
                                        }
                                        foreach (['serv_assembly', 'serv_packaging', 'serv_lifting', 'serv_delivery'] as $srKey) {
                                            $srTotal += (float)($data[$srKey] ?? 0);
                                        }
                                    }
                                    ?>
                                    <label class="product-price" name="total_amount_income"> <?php echo number_format((float)$srTotal, 0, '.', ' '); ?>&nbsp;₴</label>
                                </div>
                            </div>
                        </div>
                            <!-- Оплата -->
                        <div class="section mt-24">

                            <div class="section-title">
                                <i class="fas fa-credit-card"></i> Оплата
                            </div>

                            <div class="two-columns second-col-large">
                                <div class="payment-summary">
                                    <div class="three-columns">
                                        <div class="payment-item" style="display:none;">
                                            <span class="flex-shrink">Сумма заказа:</span>
                                            <?php
                                            echo \Helpers\Html\Forms::getEditField([
                                                'type' => 'number',
                                                'key' => 'total_amount_income',
                                                'value' => (float)($data['total_amount_income'] ?? '0'),
                                                'placeholder' => 'Сумма заказа',
                                                'disabled' => true,
                                                'can_edit' => $isEditable
                                            ]);
                                            ?>

                                        </div>
                                        <div class="payment-item">
                                            <span class="flex-shrink" >Предоплата:</span>

                                            <?php
                                            echo \Helpers\Html\Forms::getEditField([
                                                'type' => 'number',
                                                'key' => 'prepay',
                                                'value' => (float)($data['prepay'] ?? '0'),
                                                'placeholder' => 'Введите предоплату',
                                                'can_edit' => $isEditable
                                            ]);
                                            ?>

                                        </div>
                                        
                                        <div class="payment-item">
                                            <span class="flex-shrink" >Доплата при получении:</span>

                                            <?php
                                            echo \Helpers\Html\Forms::getEditField([
                                                'type' => 'number',
                                                'key' => 'postpay',
                                                'value' => (float)($data['postpay'] ?? '0'),
                                                'placeholder' => 'Введите постоплату',
                                                'can_edit' => $isEditable
                                            ]);
                                            ?>

                                        </div>
                                        <div class="payment-item">
                                            <span class="flex-shrink" >Долг:</span>
                                            <?php
                                            echo \Helpers\Html\Forms::getEditField([
                                                'type' => 'number',
                                                'key' => 'total_amount_debt',
                                                'value' => (float)($data['total_amount_debt'] ?? '0'),
                                                'placeholder' => 'total debt',
                                                'can_edit' => $isEditable
                                            ]);
                                            ?>
                                        </div>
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
                                        'can_edit' => $isEditable

                                    ]);
                                    ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>




            <div class="modal-footer row aic jcsb">

                <div class="footer-total">Итого <b data-footer-total><?php echo number_format((float)$srTotal, 0, '.', ' '); ?>&nbsp;₴</b></div>
                <!-- Кнопка Отмена -->
                <button type="button" class="btn btn-danger" onclick="window.closeUniversalModal()">Отмена</button>
                <?php if($isEditable): ?>
                <?php if (!empty($data['id'])): ?><button type="button" id="delete_button" class="btn btn-danger" onclick="window.universalHandleObjectDelete('supplier_requests', <?php echo (int)$data['id']; ?>)">Удалить</button><?php endif; ?>
                <!-- Кнопка Сохранить -->

                <button
                    type="submit"
                    class="btn btn-success"
                    onclick="event.preventDefault(); window.universalHandleObjectCreateOrUpdate('supplier_requests', <?php echo !empty($data['id']) ? $data['id'] : 0; ?>)">
                    Сохранить
                </button>
                <?php endif; ?>

                <input type="hidden" name="order_id" value="<?php echo ($data['order_id'] ?? 0); ?>" />
                <input type="hidden" name="action" value="<?php echo $is_new ? 'add' : 'edit'; ?>" />


            </div>

        </form>
    </div>
</div>