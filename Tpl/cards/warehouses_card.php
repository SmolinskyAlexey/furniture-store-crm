<?php
defined('PATH') or die;

global $AUTH_USER;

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


<div class="modal fade" id="<?php echo $modal_id; ?>" tabindex="-1" role="dialog" aria-labelledby="exampleModalCenterTitle" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form id="add_item" class="modal-content">

            <div class="modal-header">
                <h5 class="modal-title">
                    <?php echo \Helpers\Common::getCardHeader("Салон", $data, $is_new, true); ?>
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

                                <div class="modal-row row row-3-columns gap-12">
                                    <div class="column">
                                        <div class="input">
                                            <input type="text" name="name" value="<?php echo (isset($data['name'])) ? $data['name'] : ''; ?>">
                                            <label class="input__placeholder">Имя</label>
                                        </div>
                                    </div>

                                    <div class="column">
                                        <div class="input">
                                            <input type="text" name="name_ru" value="<?php echo (isset($data['name_ru'])) ? $data['name_ru'] : ''; ?>">
                                            <label class="input__placeholder">Имя (RU)</label>
                                        </div>
                                    </div>

                                    <div class="column">
                                        <div class="input">
                                            <input type="text" name="name_en" value="<?php echo (isset($data['name_en'])) ? $data['name_en'] : ''; ?>">
                                            <label class="input__placeholder">Имя (EN)</label>
                                        </div>
                                    </div>

                                    <div class="column">
                                        <div class="input">
                                            <input type="text" name="name_ua" value="<?php echo (isset($data['name_ua'])) ? $data['name_ua'] : ''; ?>">
                                            <label class="input__placeholder">Имя (UA)</label>
                                        </div>
                                    </div>

                                    <div class="column">
                                        <div class="input">
                                            <input type="text" name="phone" value="<?php echo (isset($data['phone'])) ? $data['phone'] : ''; ?>">
                                            <label class="input__placeholder">Номер телефона</label>
                                        </div>
                                    </div>

                                    <div class="textarea">
                                        <textarea type="text" rows="3" name="addressFull"><?php echo (isset($data['addressFull'])) ? $data['addressFull'] : ''; ?></textarea>
                                        <label class="textarea__placeholder">Адрес</label>
                                    </div>

                                </div>

                                <div class="column">
                                    <div class="input">
                                        <input type="text" name="team_users_ids" value="<?php echo (isset($data['team_users_ids'])) ? $data['team_users_ids'] : ''; ?>">
                                        <label class="input__placeholder">id Сотрудников</label>
                                    </div>
                                </div>

                            </div>

                        </div>

                    </div>

                </div>

            </div>



            <div class="modal-footer row aic jcsb">
                <?php
                echo ($is_new) ? '<button type="reset" class="btn btn-primary">Очистить</button>' : '<button type="button" id="delete_button" class="btn btn-danger" onclick="window.universalHandleObjectDelete(\'warehouses\','.$data['id'].')">Удалить</button>';
                ?>

                <button type="submit" class="btn btn-success" onclick="event.preventDefault(); window.universalHandleObjectCreateOrUpdate('warehouses', <?php echo !empty($data['id']) ? $data['id'] : 0; ?>)">Сохранить</button>


                <input type="hidden" name="action" value="<?php echo ($is_new) ? 'add' : 'edit'; ?>">
                <?php
                echo (isset($data['id']) && !$copy_item) ? '<input type="hidden" name="item_id" value="' . $data['id'] . '">' : '';
                ?>
            </div>


        </form>
    </div>
</div>
