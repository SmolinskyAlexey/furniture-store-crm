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
                    <?php echo \Helpers\Common::getCardHeader("Категория", $data, $is_new, true); ?>
                </h5>
                <button type="button" class="modal-close close" data-dismiss="modal" aria-label="Закрыть" onclick="window.closeUniversalModal()">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <div class="modal-body">
                <div id="alert_danger_add" class="alert alert-danger" role="alert" style="display: none;">
                </div>
                <div class="modal-row row">
                    <div class="column">


                        <div class="form-group">
                            <?php
                            echo \Helpers\Html\Forms::getEditField([
                                'type' => 'checkbox',
                                'key' => 'in_export',
                                'value' => $data['in_export'] ?? '',
                                'label' => 'Вывод в экспорт',
                            ]);
                            ?>
                        </div>


                        <div class="input">
                            <input type="text" name="name" value="<?php echo (isset($data['name'])) ? $data['name'] : ''; ?>" />
                            <label class="input__placeholder">Название категории</label>
                        </div>


                    </div>
                    <div class="column">
                        <p>Родитель Категории:</p>
                        <div class="select">
                            <select class="form-control" name="parent_id" data-placeholder="Родитель Категории">
                                <?php
                                echo \Helpers\Common::getCategoryOptions((isset($data["id"]) ? $data["id"] : 0), isset($data['parent_id']) ? $data['parent_id'] : 0);
                                ?>

                            </select>
                            <!--                            <label class="input__placeholder">Родитель Категории</label>-->
                        </div>

                    </div>

                    <div class="column">

                        <div class="textarea">
                            <textarea rows="3" type="text" name="attributes_ids"><?php echo (isset($data['attributes_ids']) && !empty($data['attributes_ids']) ? $data['attributes_ids'] : '') ?></textarea>
                            <label class="textarea__placeholder">Атрибуты</label>
                        </div>


                    </div>

                    <div class="column file__items">

                        <fieldset class="product-card-fieldset">
                            <legend>Фотография Категории</legend>

                                <div class="row-aic">
                                    <?php 
                                    $i = '';
                                    if ($is_new || empty($data['img' . $i])) : ?>
                                        <div class="input file-input">
                                            <input type="file" name="img<?php echo $i ?>" accept="image/jpeg" />
                                        </div>
                                    <?php else :
                                        $previewImgPath = \Helpers\Common::getPreviewImage($data['img' . $i]);
                                    ?>
                                        <a class="gallery__button" href="<?php echo $data['img' . $i] ?>" src="<?php echo $data['img' . $i] ?>" data-fancybox="gallery" data-caption="Картинка <?php echo $i ?>">
                                            <img class="preview-img" src="<?php echo $previewImgPath; ?>" alt="<?php echo 'img' . $i; ?>" />
                                        </a>
                                        <div class="input file-input">
                                            <input type="file" name="img<?php echo $i ?>" accept="image/jpeg">
                                            <!--                        <label><i class="fa-solid fa-upload"></i>Выберите файл</label>-->
                                        </div>
                                        <?php if (!$is_new && !empty($data['img' . $i])) : ?>
                                            <div>
                                                <input id="is_delete" type="checkbox" name="img<?php echo $i ?>_delete" value="1" style=" width: 22px;">
                                                <label for="is_delete"> Удалить</label>
                                            </div>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>


                        </fieldset>

                    </div>

                </div>
            </div>


            <div class="modal-footer row aic jcsb">
                <?php
                echo ($is_new) ? '<button type="reset" class="btn btn-primary">Очистить</button>' : '<button type="button" id="delete_button" class="btn btn-danger" onclick="window.universalHandleObjectDelete(\'categories\',' . $data['id'] . ')">Удалить</button>';
                ?>
                <button type="submit" class="btn btn-success" onclick="event.preventDefault(); window.universalHandleObjectCreateOrUpdate('categories', <?php echo !empty($data['id']) ? $data['id'] : 0; ?>)">Сохранить</button>

                <input type="hidden" name="action" value="<?php echo ($is_new) ? 'add' : 'edit'; ?>">
                <?php
                echo (isset($data['id']) && !$copy_item) ? '<input type="hidden" name="item_id" value="' . $data['id'] . '">' : '';
                ?>
            </div>
        </form>
    </div>
</div>