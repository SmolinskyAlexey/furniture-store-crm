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

$isEditable = ($data['isEditable'] == 1 || $data['isEditable'] == true);
if(!empty($data['deleted_at'])){
    $isEditable = false;
}
?>




<style>
#modalContainer .payment-date-invalid { border:2px solid #b91c1c !important; background:#fef2f2; }
#modalContainer .payment-date-error { color:#b91c1c; font-weight:700; margin-top:4px; }
</style>
<div class="modal fade" id="<?php echo $modal_id; ?>" tabindex="-1" role="dialog" aria-labelledby="exampleModalCenterTitle" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form id="add_item" class="modal-content">
            <?php if ($is_new): ?>
            <input type="hidden" name="order_request_token" value="<?php echo bin2hex(random_bytes(16)); ?>">
            <?php endif; ?>


            <div class="modal-header">
                <div class="modal-title-and-icon">
                    <i class="fas fa-shopping-cart"></i>
                    <h5 class="modal-title">
                        <?php echo \Helpers\Common::getCardHeader("Заказ", $data, $is_new, $isEditable); ?>
                    </h5>
                </div>

                <button type="button" class="modal-close close" data-dismiss="modal" aria-label="Закрыть" onclick="window.closeUniversalModal()">
                    <span aria-hidden="true">&times;</span>
                </button>

            </div>




            <div class="modal-body">
                <div class="content-grid fist-col-large-grid">
                    <div class="column">
                        <!-- Информация о клиенте -->
                        <div class="section section-full-row">

                            <div class="section-title">
                                <i class="fas fa-user"></i> <?php echo \System\Lang::getText('client_info_heading'); ?>
                            </div>


                            <div class="<?php if(empty($data['client_id'])): ?> two-columns <?php endif;?>">
                                <!-- Заглушка для client_id -->
                                <?php if(empty($data['client_id'])): ?>
                                <div class="form-group w-30">
                                    <div class="form-label">Имя клиента</div>
                                    <?php
                                    echo \Helpers\Html\Forms::getEditField([
                                        'type' => 'text',
                                        'key' => 'client_name',
                                        'value' => $data['client_name'] ?? '',
                                        'placeholder' => '...',
                                        'disabled' => !empty($data['client_id']) ? true : false,
                                        'can_edit' => $isEditable
                                    ]);
                                    ?>

                                </div>
                                <?php endif; ?>
                                <div class="form-group w-30">
                                    <div class="form-label">Телефон / контакт</div>
                                    <?php
                                    echo \Helpers\Html\Forms::getEditField([
                                        'type' => 'text',
                                        'key' => 'client_info',
                                        'value' => $data['client_info'] ?? '',
                                        'placeholder' => '...',
                                        'can_edit' => $isEditable
                                    ]);
                                    ?>
                                </div>

                            </div>
                            <div class="column">
                                <div class="form-group w-30">
                                    <div class="form-label">Источник клиента</div>
                                    <?php
                                    // Where the client came from; a client without a source gets this one when the order is saved
                                    $sourceOptions = array_map(static fn($o) => ['id' => $o['id'], 'name' => htmlspecialchars($o['name'], ENT_QUOTES, 'UTF-8')], \Models\ClientSources::options((int)($data['client_source_id'] ?? 0)));
                                    echo \Helpers\Html\Forms::getEditField([
                                        'type' => 'select',
                                        'key' => 'client_source_id',
                                        'value' => $data['client_source_id'] ?? '',
                                        'list' => $sourceOptions,
                                        'isSelect' => 'Не указан',
                                        'can_edit' => $isEditable
                                    ]);
                                    ?>
                                </div>
                                <div class="form-group w-30">
                                    <div class="form-label">Комментарий </div>
                                    <?php
                                    echo \Helpers\Html\Forms::getEditField([
                                        'type' => 'textarea',
                                        'key' => 'comment_for_client',
                                        'value' => $data['comment_for_client'] ?? '',
                                        'placeholder' => '...',
                                        'can_edit' => $isEditable
                                    ]);
                                    ?>
                                </div>
                            </div>

                        </div>
                        <!-- Информация о заказе -->
                        <div class="section mt-24">

                            <div class="section-title">
                                <i class="fas fa-info-circle"></i>
                                <?php echo \System\Lang::getText('order_info_heading'); ?>
                            </div>

                            <div class="info-grid">
                                <div class="two-columns">
                                    
                                    <div class="" style="">
                                        <div class="info-card-label"><?php echo \System\Lang::getText('created_date'); ?></div>
                                        <!--<div class="info-card-value"><?php echo date("d.m.Y", strtotime($data["created_at"])); ?></div>-->
                                        <?php
                                        echo \Helpers\Html\Forms::getEditField([
                                            'type' => 'datetime',
                                            'key' => 'created_at',
                                            // Полная дата со временем: при одной дате форма подставляла текущее время и сохранение затирало время заказа
                                            'value' => date("Y-m-d H:i:s", strtotime($data["created_at"] ?? 'now') ?: time()),
                                            'can_edit' => $isEditable
                                        ]);
                                        ?>
                                    </div>
                                    <div class="">
                                        <div class="info-card-label">Статус</div>

                                        <?php
                                        echo \Helpers\Html\Forms::getEditField([
                                            'type' => 'select',
                                            'key' => 'status_id',
                                            'value' => $data["status_id"] ?? '',
                                            'list' => \Models\OrderStatuses::getList(),
                                            'can_edit' => $isEditable
                                        ]);
                                        ?>

                                    </div>
                                </div>
                                <div class="two-columns">

                                    <div class=""> 
                                        <!---
                                        <div class="info-card-label">Салон</div>
                                        <div class="info-card-value"><?php echo ($data["warehouse_name"] ?? ''); ?> </div>
                                        <input type="hidden" name="warehouse_id" value="<?php echo ($data["warehouse_id"] ?? 0); ?>">
                                        -->
                                        <div class="info-card-label">Салон</div>
                                        <?php
                                        echo \Helpers\Html\Forms::getEditField([
                                            'type' => 'select',
                                            'key' => 'warehouse_id',
                                            'value' => $data["warehouse_id"] ?? '',
                                            'list' => \Models\Warehouses::getList(),
                                            'can_edit' => true,
                                        ]);
                                        ?>
                                    </div>
                                    <div>
                                        <div class="info-card-label">Продавец</div>
                                        <?php
                                        $wh_list = \Models\TeamUsers::getListWithWh();
                                        ?>
                                        <select placeholder="..." class="form-input" name="manager_id">
                                            <option value="">...</option>
                                            <?php foreach ($wh_list as $name => $valueWh) {
                                                ?>
                                                <optgroup label="<?php echo $valueWh["name"];?>">
                                                    <?php
                                                    foreach ($valueWh["items"] as $userKey => $whuser) {
                                                        ?><option <?php echo ((isset($data["manager_id"]) && $data["manager_id"] == $whuser["id"]) ? "selected" : "");?> value="<?php echo $whuser["id"];?>"><?php echo $whuser["name"];?></option><?php 
                                                    }
                                                    ?>
                                                </optgroup>
                                                <?php
                                            }?>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="form-group" style="margin-top: 16px;">
                                <div class="form-label">Общий комментарий к заказу</div>

                                <?php
                                echo \Helpers\Html\Forms::getEditField([
                                    'type' => 'textarea',
                                    'key' => 'comment',
                                    'value' => $data["comment"] ?? '',
                                    'placeholder' => '...',
                                    'can_edit' => $isEditable
                                ]);
                                ?>
                            </div>

                        </div>

                        <!-- Дополнительные услуги -->
                        <div class="section mt-24 gap-12">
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
                                        'placeholder' => '...',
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
                                        'placeholder' => '...',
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
                                        'placeholder' => '...',
                                        'can_edit' => $isEditable
                                    ]);
                                    ?>

                                </div>
                            </div>


                            <div class="form-group">
                                <div class="form-label">Тип доставки</div>
                                <div class="delivery-options">
                                    <div class="delivery-option active" data-value="delivery">
                                        <i class="fas fa-shipping-fast"></i> Доставка
                                    </div>
                                    <div class="delivery-option" data-value="pickup">
                                        <i class="fas fa-store"></i> Самовывоз
                                    </div>
                                </div>
                            </div>
                            <div class="delivery-option-block gap-12">
                                <div class="two-columns">
                                    <div class="form-group">
                                        <div class="form-label">Дата доставки с</div>
                                        <?php
                                        echo \Helpers\Html\Forms::getEditField([
                                            'type' => 'date',
                                            'key' => 'date_of_delivery',
                                            'value' => (!empty($data['date_of_delivery']) && isset($data['date_of_delivery'])) ? $data['date_of_delivery'] : '',
                                            'can_edit' => $isEditable
                                        ]);
                                        ?>
                                    </div>
                                    <div class="form-group">
                                        <div class="form-label">Дата доставки по</div>
                                        <?php
                                        echo \Helpers\Html\Forms::getEditField([
                                            'type' => 'date',
                                            'key' => 'date_of_delivery_by',
                                            'value' => (!empty($data['date_of_delivery_by']) && isset($data['date_of_delivery_by'])) ? $data['date_of_delivery_by'] : '',
                                            'can_edit' => $isEditable
                                        ]);
                                        ?>
                                    </div>
                                    <div class="form-group">
                                        <div class="form-label">Стоимость доставки</div>
                                        <?php
                                        echo \Helpers\Html\Forms::getEditField([
                                            'type' => 'number',
                                            'key' => 'serv_delivery',
                                            'value' => (float)($data['serv_delivery'] ?? '0'),
                                            'placeholder' => '...',
                                            'can_edit' => $isEditable
                                        ]);
                                        ?>

                                    </div>
                                </div>

                                <div class="form-group">
                                    <div class="form-label">Адрес доставки</div>
                                    <?php
                                    echo \Helpers\Html\Forms::getEditField([
                                        'type' => 'textarea',
                                        'key' => 'delivery_adress',
                                        'value' => $data['delivery_adress'] ?? '',
                                        'placeholder' => '...',
                                        'can_edit' => $isEditable
                                    ]);
                                    ?>
                                </div>
                                <div class="form-group">
                                    <div class="form-label">Комментарий к доставке</div>
                                    <?php
                                    echo \Helpers\Html\Forms::getEditField([
                                        'type' => 'textarea',
                                        'key' => 'delivery_comment',
                                        'value' => $data['delivery_comment'] ?? '',
                                        'placeholder' => '...',
                                        'can_edit' => $isEditable
                                    ]);
                                    ?>
                                </div>
                            </div>
                        </div>

                    </div>
                    <div class="column">
                        <!-- Товары -->
                        <div class="products-section">
                            <div class="section-title">
                                <i class="fas fa-couch"></i> Товары в заказе
                            </div>

                            <table class="products-table">
                                <thead>
                                    <tr>
                                        <th>Товар</th>
                                        <th>Комментарий</th>
                                    </tr>
                                </thead>
                                <tbody>

                                    <?php foreach ($data["products"] as $pr_row):

                                        $product_id = $pr_row['product_id'] ?? '0';
                                        $order_item_id = $pr_row['order_item_id'] ?? 0;
                                        $attributesHTML = "";
                                        foreach ($pr_row["attributes"] as $attr) {
                                            if(!empty($attr["attribute_value"])){
                                                $attributesHTML.= "<div class='attribute-in-product-row'><span class='attr_name'>".$attr["attribute_name"]."</span>: <span class='attr_value'>".$attr["attribute_value"]."</span></div>\n";
                                            }
                                        }
                                    ?>
                                        <tr id="product-row-<?php echo $product_id; ?>">
                                            <td>

                                                <div class="product-card" style="margin-bottom: 10px;" data-id="<?php echo $product_id ?>">

                                                    <input type="hidden" name="products[<?php echo $order_item_id; ?>][order_item_id]" value="<?php echo $order_item_id; ?>" />
                                                    <input type="hidden" name="products[<?php echo $order_item_id; ?>][product_id]" value="<?php echo $product_id; ?>" />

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
                                                            <div class="product-price">
                                                                <span class="price-cap">Цена</span>
                                                                <?php
                                                                    echo \Helpers\Html\Forms::getEditField([
                                                                        'type' => 'text',
                                                                        'class' => 'product-sale-price',
                                                                        'key' => 'products['.$order_item_id.'][price]',
                                                                        'value' => number_format((float)$pr_row['price'], 0, ",", " "),
                                                                        'can_edit' => $isEditable
                                                                    ]);
                                                                ?>
                                                                <?php if(!empty((int)$pr_row["source_price"])): ?>
                                                                    <span class="price-cap">Закупка</span>
                                                                    <?php
                                                                        echo \Helpers\Html\Forms::getEditField([
                                                                            'type' => 'text',
                                                                            'class' => 'product-source-price',
                                                                            'key' => 'products['.$order_item_id.'][source_price]',
                                                                            'value' => number_format((float)$pr_row['source_price'], 0, ",", " "),
                                                                            'can_edit' => $isEditable
                                                                        ]);
                                                                    ?>
                                                                <?php endif;?>
                                                            </div>
                                                            <div class="product-actions">
                                                                <div class="select-warehouse">
                                                                    Склад реализации
                                                                    <?php
                                                                    $wh_list = \Models\Warehouses::getList(0,500);
                                                                    ?>
                                                                    <select name='products[<?php echo $order_item_id; ?>][warehouse_id]' class="dropdown-filter new-row-whSelect">
                                                                        <option value="all">Выберите склад</option>
                                                                        <?php foreach($wh_list as $k_wh_lst => $wh_item):?>
                                                                            <option value="<?php echo $wh_item["id"]; ?>" <?php echo ((int)$wh_item["id"] == (int)$pr_row["warehouse_id"] ? "selected" : ""); ?> ><?php echo $wh_item["name"]; ?></option>
                                                                        <?php endforeach; ?>
                                                                    </select>
                                                                </div>
                                                                <div class="quantity-control active">
                                                                    <?php if ($isEditable && false) { ?>
                                                                        <button type="button" class="quantity-btn" onclick="changeQuantity(<?php echo $order_item_id ?>, -1, 1)" title="Уменьшить количество">−</button>
                                                                    <?php } ?>
                                                                    <?php
                                                                    echo \Helpers\Html\Forms::getEditField([
                                                                        'type' => 'number',
                                                                        'key' => 'products[' . $order_item_id . '][quantity]',
                                                                        'value' => $pr_row['quantity'] ?? '',
                                                                        'placeholder' => '...',
                                                                        'class' => 'quantity-input m-t-0',
                                                                        'can_edit' => $isEditable,
                                                                        'data-attrs' => [
                                                                            'min' => 0,
                                                                            'max' => 100,
                                                                            'onchange' => 'setQuantity(' . $order_item_id . ', this.value, 1)',
                                                                        ]
                                                                    ]);
                                                                    ?>
                                                                    <?php if ($isEditable && false) { ?>
                                                                        <button type="button" class="quantity-btn" onclick="changeQuantity(<?php echo $order_item_id ?>, 1, 1)" title="Увеличить количество">+</button>
                                                                    <?php } ?>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>

                                                </div>

                                            </td>

                                            <td>
                                                <?php
                                                $supplierRequestsItems = array();
                                                if (isset($data["supplier_req_id"]) && !empty($data["supplier_req_id"])) {
                                                    $supplierRequestsItemsList = \Models\SupplierRequestItems::getList(0, 0, ["supplier_request_id" => $data["supplier_req_id"]]);
                                                    foreach ($supplierRequestsItemsList as $key => $sri) {
                                                        $supplierRequestsItems[] = $sri["product_id"];
                                                    }
                                                    $supplierReqInfo = \Models\SupplierRequests::getFullInfo($data["supplier_req_id"]);
                                                }
                                                ?>
                                                <?php if (in_array($product_id, $supplierRequestsItems)): ?>
                                                    <a class="" href="#" style="color: #059669; cursor: pointer; text-decoration: underline;" onclick="window.showUniversalModal('supplier_requests',<?php echo $data['supplier_req_id']; ?>); return false;">Заказ у поставщика</a><br>
                                                    Принят на складе: <?php echo !empty($supplierReqInfo["received"]) ? date("d.m.Y",strtotime($supplierReqInfo["received_date"])) : "-"; ?><br>
                                                    Передан заказчику: <?php echo !empty($supplierReqInfo["delivered"]) ? date("d.m.Y",strtotime($supplierReqInfo["delivered_date"])) : "-"; ?>
                                                <?php else: ?>
                                                    <div class="checkbox-group">
                                                        <input type="hidden" name="orders_from_supplier[<?php echo $order_item_id; ?>][product_id]" value="<?php echo $product_id; ?>" />

                                                        <div class="form-group">
                                                            <?php
                                                            echo \Helpers\Html\Forms::getEditField([
                                                                'type' => 'checkbox',
                                                                'key' => 'orders_from_supplier[' . $order_item_id . '][is_orders_from_supplier]',
                                                                'value' => $pr_row['is_orders_from_supplier'] ?? '',
                                                                'class' => 'green',
                                                                'label' => 'Заказать у поставщика',
                                                                'can_edit' => $isEditable
                                                            ]);
                                                            ?>
                                                        </div>

                                                    </div>

                                                    <div class="form-group">
                                                        <?php
                                                        echo \Helpers\Html\Forms::getEditField([
                                                            'type' => 'textarea',
                                                            'key' => 'orders_from_supplier[' . $order_item_id . '][note]',
                                                            'value' => $pr_row['note'] ?? '',
                                                            'placeholder' => 'Введите комментарий',
                                                            'can_edit' => $isEditable
                                                        ]);
                                                        ?>
                                                    </div>
                                                <?php endif; ?>
                                                <div class="form-group">
                                                    <?php
                                                    echo \Helpers\Html\Forms::getEditField([
                                                        'type' => 'checkbox',
                                                        'key' => 'products[' . $order_item_id . '][through_warehouse]',
                                                        'value' => $pr_row['through_warehouse'] ?? '',
                                                        'class' => 'green',
                                                        'label' => 'Провести через гараж',
                                                        'can_edit' => $isEditable
                                                    ]);
                                                    ?>
                                                </div>
                                            </td>

                                        </tr>
                                    <?php endforeach; ?>




                                </tbody>
                            </table>





                            <?php if ($isEditable) { ?>

                                <details class="quick-product">
                                <summary><i class="fas fa-plus"></i> Завести новый товар</summary>
                                <fieldset>

                                    <div class="modal-body gap-12">
                                        <div class="two-columns first-col-wide">
                                            <div class="form-group">
                                                <div class="form-label">Название</div> 
                                                <?php
                                                echo \Helpers\Html\Forms::getEditField([
                                                    'type' => 'text',    
                                                    'key' => 'name',
                                                    'value' => '',
                                                    'placeholder' => '...',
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
                                            <div class="form-group"> 
                                                <div class="form-label">Склад реализации</div>
                                                <?php
                                                echo \Helpers\Html\Forms::getEditField([
                                                    'type' => 'select',
                                                    'key' => 'new_prod_warehouse_id',
                                                    'value' => $data["warehouse_id"] ?? '',
                                                    'list' => \Models\Warehouses::getList(),
                                                    'can_edit' => true,
                                                ]);
                                                ?>
                                            </div>
                                        </div>

                                        <div class="gap-12">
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
                                                            'can_edit' => $isEditable,
                                                            'class' => 'autocomplete-attributes',
                                                            'data-attrs'=> array('data-index' => $attribute["id"] ),
                                                        ]);
                                                        ?>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>

                                            <div class="three-columns">
                                                <div class="form-group width-100">
                                                    <div class="form-label">Поставщик</div>
                                                    <?php
                                                    echo \Helpers\Html\Forms::getEditField([
                                                        'type' => 'select',
                                                        'key' => 'supplier_id',
                                                        'value' => null,
                                                        'list' => \Models\Contractors::getList()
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
                                            </div>




                                            <div class="form-group width-100">
                                                <div class="form-label p-t-15"></div>
                                                <button type="submit" class="btn btn-primary add-product-btn m-t-0" onclick="event.preventDefault(); window.createCatalogProductFast(event)"><i class="fas fa-check"></i> Создать и добавить</button>
                                            </div>
                                        </div>
                                    </div>

                                </fieldset>
                                </details>

                            <?php } ?>
                            <div class="three-columns m-t-10">
                                <div>
                                    <button type="button" class="add-product-btn" onclick="window.showProductSelectModal()">
                                        <i class="fas fa-list"></i> Выбрать из витрины
                                    </button>
                                </div>
                                <div>
                                </div>
                                <!-- Сумма заказа -->
                                <div class="order-summ-block" style="display: block;">
                                    <span>Сумма заказа:</span>
                                    <label class="product-price" name="total_amount_income"> <?php echo number_format((float)($data['total_amount_income'] ?? 0), 0, '.', ' '); ?>&nbsp;₴</label>
                                </div>
                            </div>


                        </div>
                        <?php foreach (\Helpers\OrderPayments::errors($data) as $paymentError): ?>
                            <div role="alert" class="payment-date-error payment-date-summary"><?= htmlspecialchars($paymentError, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?></div>
                        <?php endforeach; ?>
                        <!-- Оплата -->
                        <div class="section mt-24">

                            <div class="section-title">
                                <i class="fas fa-credit-card"></i> Оплата
                            </div>
                            <?php
                            // Плитки «Сумма / Оплачено / Долг» — только отображение тех же полей; пересчёт при вводе — setFooterTotal()
                            $tileTotal = (float)($data['total_amount_income'] ?? 0);
                            $tilePaid = (float)($data['prepay'] ?? 0) + (float)($data['prepay_2'] ?? 0) + (float)($data['postpay'] ?? 0) + (float)($data['postpay2'] ?? 0);
                            $tileDiscount = (float)($data['discount'] ?? 0);
                            $tileDebt = (float)($data['total_amount_debt'] ?? 0);
                            $tileMoney = static fn($v) => number_format(abs($v), 0, '.', ' ') . '&nbsp;₴';
                            $tilePct = $tileTotal > 0 ? max(0, min(100, round(($tilePaid + $tileDiscount) / $tileTotal * 100))) : 0;
                            $tileState = $tileDebt > 0 ? 'is-debt' : ($tileDebt < 0 ? 'is-over' : ($tileTotal > 0 ? 'is-ok' : ''));
                            $tileLabel = $tileDebt > 0 ? 'Долг клиента' : ($tileDebt < 0 ? 'Переплата' : ($tileTotal > 0 ? 'Оплачен полностью' : 'Долг клиента'));
                            ?>
                            <div class="pay-tiles" data-pay-tiles>
                                <div class="pay-tile"><small>Сумма заказа</small><b data-pay-total><?php echo $tileMoney($tileTotal); ?></b></div>
                                <div class="pay-tile"><small data-pay-paid-label>Оплачено<?php echo $tileDiscount > 0 ? ' · скидка ' . $tileMoney($tileDiscount) : ''; ?></small><b data-pay-paid><?php echo $tileMoney($tilePaid); ?></b><div class="pay-bar"><span data-pay-bar style="width:<?php echo $tilePct; ?>%"></span></div></div>
                                <div class="pay-tile <?php echo $tileState; ?>" data-pay-debt-tile><small data-pay-debt-label><?php echo $tileLabel; ?></small><b data-pay-debt><?php echo $tileMoney($tileDebt); ?></b></div>
                            </div>
                            <div class=""><!-- two-columns second-col-large --->
                                <div class="payment-summary">
                                    <div class="three-columns">
                                        <div class="column">
                                            <div class="payment-item" style="display:none;">
                                                <span class="flex-shrink" >Сумма заказа:</span>
                                                <?php
                                                echo \Helpers\Html\Forms::getEditField([
                                                    'type' => 'number',
                                                    'key' => 'total_amount_income',
                                                    'value' => (float)($data['total_amount_income'] ?? '0'),
                                                    'placeholder' => '...',
                                                    'disabled' => true
                                                ]);
                                                ?>

                                            </div>
                                            <div class="payment-item">
                                                <span class="flex-shrink">Предоплата:</span>
                                                <div class="two-columns small-input-padding">
                                                    <div class="column">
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
                                                    <div class="column">
                                                        <?php
                                                        echo \Helpers\Html\Forms::getEditField([
                                                            'type' => 'date',
                                                            'key' => 'prepay_date',
                                                            'value' => (!empty($data['prepay_date']) && isset($data['prepay_date'])) ? $data['prepay_date'] : '',
                                                            'can_edit' => $isEditable
                                                        ]);
                                                        ?>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="payment-item">
                                                <span class="flex-shrink">Предоплата 2:</span>
                                                <div class="two-columns small-input-padding">
                                                    <div class="column">
                                                        <?php
                                                        echo \Helpers\Html\Forms::getEditField([
                                                            'type' => 'number',
                                                            'key' => 'prepay_2',
                                                            'value' => (float)($data['prepay_2'] ?? '0'),
                                                            'placeholder' => 'Введите предоплату',
                                                            'can_edit' => $isEditable
                                                        ]);
                                                        ?>
                                                    </div>
                                                    <div class="column">
                                                        <?php
                                                        echo \Helpers\Html\Forms::getEditField([
                                                            'type' => 'date',
                                                            'key' => 'prepay_2_date',
                                                            'value' => (!empty($data['prepay_2_date']) && isset($data['prepay_2_date'])) ? $data['prepay_2_date'] : '',
                                                            'can_edit' => $isEditable
                                                        ]);
                                                        ?>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="payment-item">
                                                <span class="flex-shrink" >Доплата при получении:</span>
                                                <div class="two-columns small-input-padding">
                                                    <div class="column">
                                                        <?php
                                                        echo \Helpers\Html\Forms::getEditField([
                                                            'type' => 'number',
                                                            'key' => 'postpay',
                                                            'value' => (float)($data['postpay'] ?? '0'),
                                                            'placeholder' => '...',
                                                            'can_edit' => $isEditable
                                                        ]);
                                                        ?>
                                                    </div>
                                                    <div class="column">
                                                        <?php
                                                        echo \Helpers\Html\Forms::getEditField([
                                                            'type' => 'date',
                                                            'key' => 'postpay_date',
                                                            'value' => (!empty($data['postpay_date']) && isset($data['postpay_date'])) ? $data['postpay_date'] : '',
                                                            'can_edit' => $isEditable
                                                        ]);
                                                        ?>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="payment-item">
                                                <span class="flex-shrink" >Доплата при получении 2:</span>
                                                <div class="two-columns small-input-padding">
                                                    <div class="column">
                                                        <?php
                                                        echo \Helpers\Html\Forms::getEditField([
                                                            'type' => 'number',
                                                            'key' => 'postpay2',
                                                            'value' => (float)($data['postpay2'] ?? '0'),
                                                            'placeholder' => '...',
                                                            'can_edit' => $isEditable
                                                        ]);
                                                        ?>
                                                    </div>
                                                    <div class="column">
                                                        <?php
                                                        echo \Helpers\Html\Forms::getEditField([
                                                            'type' => 'date',
                                                            'key' => 'postpay2_date',
                                                            'value' => (!empty($data['postpay2_date']) && isset($data['postpay2_date'])) ? $data['postpay2_date'] : '',
                                                            'can_edit' => $isEditable
                                                        ]);
                                                        ?>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="payment-item">
                                                <span class="flex-shrink" >Оплата услуг доставки:</span>
                                                <div class="two-columns small-input-padding">
                                                    <div class="column">
                                                        <?php
                                                        echo \Helpers\Html\Forms::getEditField([
                                                            'type' => 'number',
                                                            'key' => 'services_pay',
                                                            'value' => (float)($data['services_pay'] ?? '0'),
                                                            'placeholder' => '...',
                                                            'can_edit' => $isEditable
                                                        ]);
                                                        ?>
                                                    </div>
                                                    <div class="column">
                                                        <?php
                                                        echo \Helpers\Html\Forms::getEditField([
                                                            'type' => 'date',
                                                            'key' => 'services_pay_date',
                                                            'value' => (!empty($data['services_pay_date']) && isset($data['services_pay_date'])) ? $data['services_pay_date'] : '',
                                                            'can_edit' => $isEditable
                                                        ]);
                                                        ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="column">
                                            <div class="payment-item">
                                                <div class="form-group width-100">
                                                    <div class="flex-shrink">Способ предоплаты</div>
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
                                            <div class="payment-item">
                                                <div class="form-group width-100">
                                                    <div class="flex-shrink">Способ предоплаты 2</div>
                                                    <?php
                                                    echo \Helpers\Html\Forms::getEditField([
                                                        'type' => 'select',
                                                        'key' => 'payment_method_2_id',
                                                        'value' => $data['payment_method_2_id'] ?? 0,
                                                        'list' => \Models\PaymentMethods::getList(),
                                                        'can_edit' => $isEditable
                                                    ]);
                                                    ?>
                                                </div>
                                            </div>   
                                            <div class="payment-item">
                                                <div class="form-group width-100">
                                                    <div class="flex-shrink">Способ доплаты</div>
                                                    <?php
                                                    echo \Helpers\Html\Forms::getEditField([
                                                        'type' => 'select',
                                                        'key' => 'payment_method_postpay_id',
                                                        'value' => $data['payment_method_postpay_id'] ?? 0,
                                                        'list' => \Models\PaymentMethods::getList(),
                                                        'can_edit' => $isEditable
                                                    ]);
                                                    ?>
                                                </div>
                                            </div>
                                            <div class="payment-item">
                                                <div class="form-group width-100">
                                                    <div class="flex-shrink">Способ доплаты 2</div>
                                                    <?php
                                                    echo \Helpers\Html\Forms::getEditField([
                                                        'type' => 'select',
                                                        'key' => 'payment_method_postpay2_id',
                                                        'value' => $data['payment_method_postpay2_id'] ?? 0,
                                                        'list' => \Models\PaymentMethods::getList(),
                                                        'can_edit' => $isEditable
                                                    ]);
                                                    ?>
                                                </div>
                                            </div>
                                            <div class="payment-item">
                                                <div class="form-group width-100">
                                                    <div class="flex-shrink">Способ оплаты</div>
                                                    <?php
                                                    echo \Helpers\Html\Forms::getEditField([
                                                        'type' => 'select',
                                                        'key' => 'payment_method_services_id',
                                                        'value' => $data['payment_method_services_id'] ?? 0,
                                                        'list' => \Models\PaymentMethods::getList(),
                                                        'can_edit' => $isEditable
                                                    ]);
                                                    ?>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="column">
                                            <div class="two-columns">
                                                <div class="payment-item">
                                                    <span class="flex-shrink" >Скидка:</span>

                                                    <?php
                                                    echo \Helpers\Html\Forms::getEditField([
                                                        'type' => 'number',
                                                        'key' => 'discount',
                                                        'value' => (float)($data['discount'] ?? '0'),
                                                        'placeholder' => '...',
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
                                                        'placeholder' => '...',
                                                        'can_edit' => $isEditable
                                                    ]);
                                                    ?>
                                                </div>
                                            </div>
                                            <div class="column">
                                                <div class="form-group width-100">
                                                    <div class="flex-shrink">Комментарий к оплате</div>
                                                    <?php
                                                    echo \Helpers\Html\Forms::getEditField([
                                                        'type' => 'textarea',
                                                        'key' => 'payment_comment',
                                                        'value' => $data["payment_comment"] ?? '',
                                                        'placeholder' => '...',
                                                        'can_edit' => $isEditable
                                                    ]);
                                                    ?>
                                                </div>
                                            </div>
                                        </div>

                                    </div>
                                </div>

                                

                            </div>

                        </div>
                    </div>
                   




                </div>
            </div>





            <div class="modal-footer row aic jcsb">

                <?php
                // Кнопка Удалить — только если это не новая запись и запись редактируемая
                if (!$is_new && !empty($isEditable)) {
                    echo '<button type="button" id="delete_button" class="btn btn-danger" onclick="window.universalHandleObjectDelete(\'orders\',' . (int)$data['id'] . ')">Удалить</button>';
                    echo '<button type="button" id="refunds_button" class="btn btn-danger" onclick="window.showUniversalModal(\'refunds\',0 ,' . (int)$data['id'] . ')">Возврат</button>';
                }
                $footerDebt = (float)($data['total_amount_debt'] ?? 0);
                ?>
                <div class="footer-total">Итого <b data-footer-total><?php echo number_format((float)($data['total_amount_income'] ?? 0), 0, '.', ' '); ?>&nbsp;₴</b><span class="footer-total__debt"<?php echo $footerDebt > 0 ? '' : ' hidden'; ?>>долг <b data-footer-debt><?php echo number_format($footerDebt, 0, '.', ' '); ?>&nbsp;₴</b></span></div>

                <?php if (!$is_new): ?>
                    <div style="display: flex; gap: 12px;">
                    <?php endif; ?>

                    <?php
                    // Кнопка Печать накладной — только если не новая запись
                    if (!$is_new) {
                        echo '
								<button class="btn btn-outline" type="button" onclick="window.generateUniversalPDF(\'orders\', ' . ((int)($data['id'] ?? 0)) . ')">
									<i class="fas fa-print"></i> Печать накладной
								</button>
							';
                    }

                    // Кнопка Отмена — всегда
                    echo '<button type="button" class="btn btn-danger" onclick="window.closeUniversalModal()">Отмена</button>';

                    // Кнопка Сохранить — если новая запись или редактируемая
                    if ($is_new || !empty($isEditable)) {
                        echo '
								<button 
									type="submit" 
									class="btn btn-success" 
									onclick="event.preventDefault(); if (this.dataset.saving) return; this.dataset.saving = \'1\'; const button = this; Promise.resolve(window.universalHandleObjectCreateOrUpdate(\'orders\', ' . ((int)($data['id'] ?? 0)) . ', event)).finally(() => { delete button.dataset.saving; });">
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
