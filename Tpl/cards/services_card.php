<?php
defined('PATH') or die;

if(!isset($copy_item)){
    $copy_item = false;
}

$is_new = empty($data['id']) || ($copy_item === true);
$modal_id = $is_new ? 'modalAddTop' : 'modalEditTop';
?>
<div class="modal fade" id="<?php echo $modal_id ?>" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form id="services_form" class="modal-content">
            
			
			<div class="modal-header">
                <h5 class="modal-title">
                    <?php echo \Helpers\Common::getCardHeader("Услуга", $data, $is_new, true); ?>
                </h5>
                <button type="button" class="modal-close close" data-dismiss="modal" onclick="window.closeUniversalModal()">
                    <span>&times;</span>
                </button>
            </div>

            <div class="modal-body">
                <div id="alert_danger_add" class="alert alert-danger" style="display: none;"></div>

                <div class="modal-row row">
                    <div class="column">
                        <div class="input">
                            <input type="text" name="service_type" value="<?php echo $data['service_type'] ?? '' ?>" required />
                            <label class="input__placeholder">service_type</label>
                        </div>

                        <div class="input">
                            <input type="text" name="name" value="<?php echo $data['name'] ?? '' ?>" required />
                            <label class="input__placeholder">name</label>
                        </div>

                    </div>
                </div>
            </div>

            <div class="modal-footer row aic jcsb">
                <?php if ($is_new): ?>
                    <button type="reset" class="btn btn-primary">Очистить</button>
                <?php else: ?>
                    <button type="button" class="btn btn-danger" onclick="window.universalHandleObjectDelete('services', <?php echo $data['id'] ?>)">Удалить</button>
                <?php endif; ?>
                <button type="submit" class="btn btn-success" onclick="event.preventDefault(); window.universalHandleObjectCreateOrUpdate('services', <?php echo $data['id'] ?? 0 ?>)">Сохранить</button>
                <input type="hidden" name="action" value="<?php echo $is_new ? 'add' : 'edit' ?>">
                <?php if (!empty($data['id']) && !$copy_item): ?>
                    <input type="hidden" name="item_id" value="<?php echo $data['id'] ?>">
                <?php endif; ?>
            </div>
			
        </form>
		
    </div>
</div>