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
                    <?php echo \Helpers\Common::getCardHeader("Пользователь", $data, $is_new, true); ?>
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
                                    <div class="column">
                                        <div class="input">
                                            <input type="text" name="user_login" autocomplete="off" value="<?php echo isset($data['user_login']) ? htmlspecialchars($data['user_login']) : ''; ?>">
                                            <label class="input__placeholder">Логин</label>
                                        </div>
                                    </div>
                                    <br>
                                    <div class="column">
                                        <div class="input">
                                            <input type="password" name="user_pass" autocomplete="new-password" value=""> 
                                            <label class="input__placeholder">Пароль</label>
                                        </div>
                                    </div>
                                    <br>
                                    <div class="column">
                                        <div class="input">
                                            <input type="text" name="display_name" value="<?php echo isset($data['display_name']) ? htmlspecialchars($data['display_name']) : ''; ?>">
                                            <label class="input__placeholder">Отображаемое имя</label>
                                        </div>
                                    </div>
                                    <br>
                                </div>
                                <div class="modal-row row row-3-columns">
                                    <div class="column">
                                        <div class="input">
                                            <label class="form-label">Админ</label>
                                            <select name="isRootAdmin" class="form-control">
                                                <option value="0" <?php echo (isset($data['isRootAdmin']) && $data['isRootAdmin'] == 0) ? 'selected' : ''; ?>>Нет</option>
                                                <option value="1" <?php echo (isset($data['isRootAdmin']) && $data['isRootAdmin'] == 1) ? 'selected' : ''; ?>>Да</option>
                                            </select>
                                        </div>
                                    </div>
                                    <br>
                                    <div class="column">
                                        <div class="input">
                                            <label class="form-label">Админ склада</label>
                                            <select name="isWarehouseAdmin" class="form-control">
                                                <option value="0" <?php echo (isset($data['isWarehouseAdmin']) && $data['isWarehouseAdmin'] == 0) ? 'selected' : ''; ?>>Нет</option>
                                                <option value="1" <?php echo (isset($data['isWarehouseAdmin']) && $data['isWarehouseAdmin'] == 1) ? 'selected' : ''; ?>>Да</option>
                                            </select>
                                        </div>
                                    </div>
                                    <br>
                                    <div class="column">
                                        <div class="input">
                                            <label class="form-label" >Салон</label>
                                            <select id="select-warehouse-from" name="warehouse_id" class="form-control">
                                                <option value="all">Выбор салона</option>
                                                <?php 
                                                    $warehouses = \Models\Warehouses::getList();
                                                    foreach ($warehouses as $wh):
                                                ?>  
                                                    <option <?php echo isset($data['warehouse_id']) && $data['warehouse_id'] == $wh["id"] ? "selected" : "";?> value="<?php echo $wh["id"];?>"><?php echo $wh["name"];?></option>
                                                <?php endforeach;?>
                                            </select>
                                        </div>
                                    </div>
                                    <br>
                                </div>
                                <div class="modal-row row row-3-columns">
                                    <div class="column">
                                        <div class="input">
                                            <label class="form-label">Язык</label>
                                            <select name="settings_lang" class="form-control">
                                                <option value="RU" <?php echo (isset($data['settings_lang']) && $data['settings_lang'] == 'RU') ? 'selected' : ''; ?>>Русский</option>
                                                <option value="EN" <?php echo (isset($data['settings_lang']) && $data['settings_lang'] == 'EN') ? 'selected' : ''; ?>>English</option>
                                                <option value="UA" <?php echo (isset($data['settings_lang']) && $data['settings_lang'] == 'UA') ? 'selected' : ''; ?>>Украинский</option>

                                            </select>
                                        </div>
                                    </div>
                                    <br>
                                    <div class="column">
                                        <div class="input">
                                            <textarea name="admin_comment"><?php echo isset($data['admin_comment']) ? htmlspecialchars($data['admin_comment']) : ''; ?></textarea>
                                            <label class="input__placeholder">Комментарий админа</label>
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
                echo ($is_new) ? '<button type="reset" class="btn btn-primary">Очистить</button>' : '<button type="button" id="delete_button" class="btn btn-danger" onclick="window.universalHandleObjectDelete(\''.\System\Router::$current_controller_obj::$tableSettingsKey.'\','.$data['id'].')">Удалить</button>';
                ?>
                <button type="submit" class="btn btn-success" onclick="event.preventDefault(); window.universalHandleObjectCreateOrUpdate('<?php echo \System\Router::$current_controller_obj::$tableSettingsKey; ?>', <?php echo !empty($data['id']) ? $data['id'] : 0; ?>)">Сохранить</button>
                <input type="hidden" name="action" value="<?php echo ($is_new) ? 'add' : 'edit'; ?>">
                <?php
                echo (isset($data['id']) && !$copy_item) ? '<input type="hidden" name="item_id" value="' . $data['id'] . '">' : '';
                ?>
            </div>
        </form>
    </div>
</div>