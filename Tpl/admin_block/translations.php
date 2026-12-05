<?php
defined('PATH') or die;

$can_edit = false;
$is_new = 0;

if (isset($data['is_new']) && $data['is_new']) {
    $is_new = 1;
    $data['id'] = 0;
}

if (isset($data['can_edit']) && $data['can_edit']) {
    $can_edit = true;
}

?>


<div data-table="admin-block/translations" data-id="<?php echo $is_new ? 0 : $data['id']; ?>" data-add_hist='1' class="universal_popup_save popup big-popup" style="width:500px;">

    <input type="hidden" name="is_new" value="<?php echo $is_new ?>">


    <form autocomplete="off" class="tabs_main_container">

        <div class="info-header-wrapper">
            <div class="info-header">
                <p>
                    <span class="number">
                        <?php
                        if ($is_new) {
                            echo 'add new';
                        } else {
                            echo 'edit';
                        }
                        ?>
                    </span>
                </p>
                <div class="header_actions">
                    <a class="close box-modal_close"> <i class="close"></i> </a>
                </div>
            </div>
        </div>

        <div class="p-15">

            <!-- key -->
            <div class="block_field m-b-10 width-100">
                <div class="titles width-100">Key</div>
                <div class="data">
                    <?php
                    echo \Helpers\Html\Forms::getEditField(array(
                        'value' => (isset($data['key']) ? $data['key'] : ''),
                        'key' => 'key',
                        'type' => 'text',
                        'can_edit' => $can_edit
                    ));
                    ?>
                </div>
            </div>
            <div class="row">
                <!-- ru -->
                <div class="block_field m-b-10 width-100">
                    <div class="titles width-100"><?php echo \System\Lang::getText('ru'); ?></div>
                    <div class="data">
                        <?php
                        echo \Helpers\Html\Forms::getEditField(array(
                            'value' => (isset($data['value_ru']) ? $data['value_ru'] : ''),
                            'key' => 'value_ru',
                            'type' => 'text',
                            'can_edit' => $can_edit
                        ));
                        ?>
                    </div>
                </div>
                <!-- ua -->
                <div class="block_field m-b-10 width-100">
                    <div class="titles width-100"><?php echo \System\Lang::getText('ua'); ?></div>
                    <div class="data">
                        <?php
                        echo \Helpers\Html\Forms::getEditField(array(
                            'value' => (isset($data['value_uk']) ? $data['value_uk'] : ''),
                            'key' => 'value_uk',
                            'type' => 'text',
                            'can_edit' => $can_edit
                        ));
                        ?>
                    </div>
                </div>
                <!-- en -->
                <div class="block_field m-b-10 width-100">
                    <div class="titles width-100"><?php echo \System\Lang::getText('en'); ?></div>
                    <div class="data">
                        <?php
                        echo \Helpers\Html\Forms::getEditField(array(
                            'value' => (isset($data['value_en']) ? $data['value_en'] : ''),
                            'key' => 'value_en',
                            'type' => 'text',
                            'can_edit' => $can_edit
                        ));
                        ?>
                    </div>
                </div>
            </div>

        </div>
    </form>


    <?php

    $modal_params = [
        'is_new' => $is_new,
    ];

    echo \Helpers\Html\ModalsFooter::getModalFooter($data['id'], $can_edit, $modal_params);
    ?>

</div>