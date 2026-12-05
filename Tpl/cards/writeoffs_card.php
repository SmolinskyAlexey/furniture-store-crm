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
        <form id="add_item" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <?php echo \Helpers\Common::getCardHeader("Списание", $data, $is_new, true); ?> 
                </h5>
                <button type="button" class="modal-close close" data-dismiss="modal" aria-label="Закрыть" onclick="window.closeUniversalModal()">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <div class="modal-body">

                <div id="alert_danger_add" class="alert alert-danger" role="alert" style="display: none;"></div>

                <div class="tabs">



                    <div id="tab1" class="tabs__content active d-block">
                        <div class="modal-row row row-2-columns first-col-wide">
                            <div class="column">
                                <!-- Товары -->
                                <div class="products-section">
                                    <div class="section-title">
                                        <i class="fas fa-couch"></i> Товары для списания
                                    </div>

                                    <table class="products-table">
                                        <thead>
                                            <tr>
                                                <th>Товар</th>
                                            </tr>
                                        </thead>
                                        <tbody>

                                            <?php 
                                            if(isset($data["product_id"]) && !empty($data["product_id"])):
                                                $productInfo = \Models\Products::getFullInfo($data["product_id"]);
                                                $pr_row = array(
                                                    "order_item_id" => 0,
                                                    "product_id"    => $data["product_id"],
                                                    "quantity"      => $data["quantity"],
                                                    "attributes"    => \Models\Attributes::getAttributesForProduct($data["product_id"])
                                                );
                                                $attributesHTML = "";
                                                foreach ($pr_row["attributes"] as $attr) {
                                                    if(!empty($attr["attribute_value"])){
                                                        $attributesHTML.= "<div class='attribute-in-product-row'><span class='attr_name'>".$attr["attribute_name"]."</span>: <span class='attr_value'>".$attr["attribute_value"]."</span></div>\n";
                                                    }
                                                }
                                                ?>
                                                        <tr>
                                                            <td>

                                                                <?php
                                                                $order_item_id = ($pr_row['order_item_id'] ?? '0');
                                                                ?>


                                                                <div class="product-card" style="margin-bottom: 10px;" data-id="<?php echo $pr_row['product_id'] ?>">

                                                                    <input type="hidden" name="products[<?php echo $order_item_id; ?>][order_item_id]" value="<?php echo $order_item_id; ?>" />
                                                                    <input type="hidden" name="products[<?php echo $order_item_id; ?>][product_id]" value="<?php echo ($pr_row['product_id']    ?? '0'); ?>" />

                                                                    <div class="product-info">
                                                                        <div class="product-name"><?php echo htmlspecialchars($productInfo['name']); ?></div>
                                                                        <div class="product-attributes-in-card"><?php echo $attributesHTML;?></div>
                                                                    </div>

                                                                    <div class="product-card-right-container">
                                                                        <div class="product-card-right-container-block">
                                                                            <div class="product-actions">
                                                                                <div class="quantity-control active">
                                                                                    <input type="number" class="quantity-input" name="products[<?php echo $order_item_id; ?>][quantity]" value="<?php echo $pr_row['quantity']; ?>" onchange="" />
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
                                                <?php 
                                                endif;
                                            ?>




                                        </tbody>
                                    </table>

                                    <?php if( !isset($data["product_id"]) || empty($data["product_id"])): ?>

                                        <button type="button" class="add-product-btn" onclick="window.showProductSelectModal()">
                                            <i class="fas fa-plus"></i> Добавить товар
                                        </button>
                                    <?php endif; ?>

                                </div>
                            </div>
                            <div class="column">
                                
                                <div class="two-columns m-b-10">

                                    <div class="">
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
                                        <div class="info-card-label">Сотрудник</div>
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

                                <div class="column m-b-10">
                                    <div class="input">
                                        <input type="text" name="reason" value="<?php echo (isset($data['reason'])) ? $data['reason'] : ''; ?>">
                                        <label class="input__placeholder">Причина</label>
                                    </div>
                                </div>

                                <div class="textarea">
                                    <textarea type="text" rows="3" name="comment"><?php echo (isset($data['comment'])) ? $data['comment'] : ''; ?></textarea>
                                    <label class="textarea__placeholder">Комментарий</label>
                                </div>


                            </div>

                        </div>

                    </div>

                </div>

            </div>



            <div class="modal-footer row aic jcsb">
                <?php
                echo ($is_new) ? '<button type="reset" class="btn btn-primary">Очистить</button>' : '<button type="button" id="delete_button" class="btn btn-danger" onclick="window.universalHandleObjectDelete(\'write_offs\','.$data['id'].')">Удалить</button>';
                ?>

                <button type="submit" class="btn btn-success" onclick="event.preventDefault(); window.universalHandleObjectCreateOrUpdate('write_offs', <?php echo !empty($data['id']) ? $data['id'] : 0; ?>)">Сохранить</button>

                <input type="hidden" name="action" value="<?php echo ($is_new) ? 'add' : 'edit'; ?>">
                <?php
                echo (isset($data['id']) && !$copy_item) ? '<input type="hidden" name="item_id" value="' . $data['id'] . '">' : '';
                ?>
            </div>


        </form>
    </div>
</div>



