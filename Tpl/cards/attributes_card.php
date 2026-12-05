<?php
defined('PATH') or die;

global $AUTH_USER;

if (!isset($data)) {
    $data = [];
}
if (!isset($copy_item)) {
    $copy_item = false;
}

$is_new = (empty($data['id']) || ($copy_item === true));

if ($is_new == true) {
    $modal_id = 'modalAddTop';
} else {
    $modal_id = 'modalEditTop';
}
?>


<div class="modal fade" id="<?php echo $modal_id; ?>" tabindex="-1" role="dialog" aria-labelledby="exampleModalCenterTitle" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form id="add_item" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <?php echo \Helpers\Common::getCardHeader("Характеристика", $data, $is_new, true); ?>
                </h5>
                <button type="button" class="modal-close close" data-dismiss="modal" aria-label="Закрыть" onclick="window.closeUniversalModal()">
                    <span aria-hidden="true">&times;</span>
                </button>

            </div>
            <div class="modal-body">
                <div id="alert_danger_add" class="alert alert-danger" role="alert" style="display: none;"></div>
                <div class="modal-row row">
                    <div class="column">
                        <div class="textarea">
                            <textarea rows="3" type="text" name="title"><?php echo (isset($data['title']) && !empty($data['title']) ? $data['title'] : '') ?></textarea>
                            <label class="textarea__placeholder">Наименование</label>
                        </div>
                    </div>
                    <br>

                    <div class="form-group">
                        <?php
                        echo \Helpers\Html\Forms::getEditField([
                            'type' => 'checkbox',
                            'key' => 'in_search',
                            'value' => $data['in_search'] ?? '',
                            'label' => 'Включить в поиск',
                        ]);
                        ?>
                    </div>
                    <div class="form-group">
                        <?php
                        echo \Helpers\Html\Forms::getEditField([
                            'type' => 'checkbox',
                            'key' => 'show_in_products_list',
                            'value' => $data['show_in_products_list'] ?? '',
                            'label' => 'Показывать на странице товаров',
                        ]);
                        ?>
                    </div>
                    <div class="form-group">
                        <?php
                        echo \Helpers\Html\Forms::getEditField([
                            'type' => 'checkbox',
                            'key' => 'in_catalog',
                            'value' => $data['in_catalog'] ?? '',
                            'label' => 'Выводить в онлайн каталог',
                        ]);
                        ?>
                    </div>
                </div>
            </div>
            <div class="modal-footer row aic jcsb">
                <?php
                echo ($is_new) ? '<button type="reset" class="btn btn-primary">Очистить</button>' : '<button type="button" id="delete_button" class="btn btn-danger">Удалить</button>';
                ?>
                <button type="submit" class="btn btn-success" onclick="event.preventDefault(); window.universalHandleObjectCreateOrUpdate('attributes', <?php echo isset($data['id']) ? $data['id'] : 0;?>)">Сохранить</button>

                <input type="hidden" name="action" value="<?php echo ($is_new) ? 'add' : 'edit'; ?>">
                <?php
                echo (isset($data['id']) && !$copy_item) ? '<input type="hidden" name="item_id" value="' . $data['id'] . '">' : '';
                ?>
            </div>
        </form>
    </div>
</div>