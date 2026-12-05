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
                    <?php echo \Helpers\Common::getCardHeader("Сотрудник", $data, $is_new, true); ?>
                </h5>
                <button type="button" class="modal-close close" data-dismiss="modal" aria-label="Закрыть" onclick="window.closeUniversalModal()">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <div class="modal-body">

                <div id="alert_danger_add" class="alert alert-danger" role="alert" style="display: none;"></div>

                <div class="tabs">



                    <div id="tab1" class="tabs__content active d-block">
                        <div class="modal-row row row-1-columns">

                            <div class="column">

                                <div class="modal-row row row-3-columns">

                                    <div class="form-group">
                                        <div class="form-label">Имя</div>

                                        <?php
                                        echo \Helpers\Html\Forms::getEditField([
                                            'type' => 'text',
                                            'key' => 'name',
                                            'value' => ($data['name'] ?? ''),
                                            'placeholder' => 'Имя'
                                        ]);
                                        ?>
                                    </div>

                                    <div class="form-group">
                                        <div class="form-label">Имя (RU)</div>

                                        <?php
                                        echo \Helpers\Html\Forms::getEditField([
                                            'type' => 'text',
                                            'key' => 'name_ru',
                                            'value' => ($data['name_ru'] ?? ''),
                                            'placeholder' => 'Имя (RU)'
                                        ]);
                                        ?>
                                    </div>

                                    <div class="form-group">
                                        <div class="form-label">Имя (EN)</div>

                                        <?php
                                        echo \Helpers\Html\Forms::getEditField([
                                            'type' => 'text',
                                            'key' => 'name_en',
                                            'value' => ($data['name_en'] ?? ''),
                                            'placeholder' => 'Имя (EN)'
                                        ]);
                                        ?>
                                    </div>

                                    <div class="form-group">
                                        <div class="form-label">Имя (UA)</div>

                                        <?php
                                        echo \Helpers\Html\Forms::getEditField([
                                            'type' => 'text',
                                            'key' => 'name_ua',
                                            'value' => ($data['name_ua'] ?? ''),
                                            'placeholder' => 'Имя (UA)'
                                        ]);
                                        ?>
                                    </div>

                                    <div class="form-group">
                                        <div class="form-label">Номер телефона</div>

                                        <?php
                                        echo \Helpers\Html\Forms::getEditField([
                                            'type' => 'text',
                                            'key' => 'phone',
                                            'value' => ($data['phone'] ?? ''),
                                            'placeholder' => 'Номер телефона'
                                        ]);
                                        ?>
                                    </div>

                                    <!-- <div class="column">
                                        <div class="input">
                                            <input type="text" name="telegram_id" value="<?php echo (isset($data['telegram_id'])) ? $data['telegram_id'] : ''; ?>">
                                            <label class="input__placeholder">Telegram id</label>
                                        </div>
                                    </div> -->

                                    <div class="form-group">
                                        <div class="form-label">Telegram id</div>

                                        <?php
                                        echo \Helpers\Html\Forms::getEditField([
                                            'type' => 'text',
                                            'key' => 'telegram_id',
                                            'value' => ($data['telegram_id'] ?? ''),
                                            'placeholder' => 'Telegram id'
                                        ]);
                                        ?>
                                    </div>
                                </div>

                                <!-- <div class="textarea">
                                    <textarea type="text" rows="3" name="admin_comment"><?php echo (isset($data['admin_comment'])) ? $data['admin_comment'] : ''; ?></textarea>
                                    <label class="textarea__placeholder">Комментарий</label>
                                </div> -->
                                <div class="form-group">
                                    <div class="form-label">Комментарий</div>

                                    <?php
                                    echo \Helpers\Html\Forms::getEditField([
                                        'type' => 'textarea',
                                        'key' => 'admin_comment',
                                        'value' => ($data['admin_comment'] ?? ''),
                                        'placeholder' => 'Комментарий'
                                    ]);
                                    ?>
                                </div>

                            </div>

                        </div>

                    </div>

                </div>

            </div>



            <div class="modal-footer row aic jcsb">
                <?php
                echo ($is_new) ? '<button type="reset" class="btn btn-primary">Очистить</button>' : '<button type="button" id="delete_button" class="btn btn-danger" onclick="window.universalHandleObjectDelete(\'team_users\','.$data['id'].')">Удалить</button>';
                ?>

                <button type="submit" class="btn btn-success" onclick="event.preventDefault(); window.universalHandleObjectCreateOrUpdate('team_users', <?php echo !empty($data['id']) ? $data['id'] : 0; ?>)">Сохранить</button>

                <input type="hidden" name="action" value="<?php echo ($is_new) ? 'add' : 'edit'; ?>">
                <?php
                echo (isset($data['id']) && !$copy_item) ? '<input type="hidden" name="item_id" value="' . $data['id'] . '">' : '';
                ?>
            </div>


        </form>
    </div>
</div>



