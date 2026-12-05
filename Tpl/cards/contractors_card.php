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
                	<?php echo \Helpers\Common::getCardHeader("Поставщик", $data, $is_new, true); ?>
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
										<!-- <div class="input">
											<input type="text" name="name" value="<?php echo (isset($data['name'])) ? $data['name'] : ''; ?>">
											<label class="input__placeholder">Имя поставщика</label>
										</div> -->

	                                    <div class="form-group">
	                                        <div class="form-label">Имя поставщика</div>
	                                        <?php
	                                        echo \Helpers\Html\Forms::getEditField([
	                                            'type' => 'text',
	                                            'key' => 'name',
	                                            'value' => ($data['name'] ?? ''),
	                                            'placeholder' => 'Имя поставщика'
	                                        ]);
	                                        ?>
	                                    </div>
									</div>

									<div class="column">
										<!--  <div class="input">
											<input type="text" name="phone" value="<?php echo (isset($data['phone'])) ? $data['phone'] : ''; ?>">
											<label class="input__placeholder">Номер телефона</label>
										</div> -->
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
									</div>

									<div class="column">
										 <!-- <div class="input">
											<input type="text" name="email" value="<?php echo (isset($data['email'])) ? $data['email'] : ''; ?>">
											<label class="input__placeholder">E-Mail</label>
										</div> -->
										<div class="form-group">
	                                        <div class="form-label">E-Mail</div>
	                                        <?php
	                                        echo \Helpers\Html\Forms::getEditField([
	                                            'type' => 'text',
	                                            'key' => 'email',
	                                            'value' => ($data['email'] ?? ''),
	                                            'placeholder' => 'E-Mail'
	                                        ]);
	                                        ?>
	                                    </div>
	                                    <div class="form-group">
	                                    	<div class="form-label">Выбор типа</div>
											<select id="select-group" name="group_id" class="form-control">
				                                <option value="all">Выбор типа</option>
				                                <?php 
				                                    $groups = \Models\ContractorsGroups::getList();
				                                    foreach ($groups as $gr):
				                                ?>  
				                                    <option <?php echo isset($data['group_id']) && $data['group_id'] == $gr["id"] ? "selected" : "";?> value="<?php echo $gr["id"];?>"><?php echo $gr["name"];?></option>
				                                <?php endforeach;?>
				                            </select>
				                        </div>
									</div>
								</div>

								<!-- <div class="textarea">
									<textarea type="text" rows="3" name="comment"><?php echo (isset($data['comment'])) ? $data['comment'] : ''; ?></textarea>
									<label class="textarea__placeholder">Комментарий</label>
								</div> -->
								<div class="form-group">
                                    <div class="form-label">Комментарий</div>
                                    <?php
                                    echo \Helpers\Html\Forms::getEditField([
                                        'type' => 'textarea',
                                        'key' => 'comment',
                                        'value' => ($data['comment'] ?? ''),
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
                echo ($is_new) ? '<button type="reset" class="btn btn-primary">Очистить</button>' : '<button type="button" id="delete_button" class="btn btn-danger" onclick="window.universalHandleObjectDelete(\'contractors\','.$data['id'].')">Удалить</button>';
                ?>

                <button type="submit" class="btn btn-success" onclick="event.preventDefault(); window.universalHandleObjectCreateOrUpdate('contractors', <?php echo !empty($data['id']) ? $data['id'] : 0; ?>)">Сохранить</button>

                <input type="hidden" name="action" value="<?php echo ($is_new) ? 'add' : 'edit'; ?>">
                <?php
                echo (isset($data['id']) && !$copy_item) ? '<input type="hidden" name="item_id" value="' . $data['id'] . '">' : '';
                ?>
            </div>


        </form>
    </div>
</div>









