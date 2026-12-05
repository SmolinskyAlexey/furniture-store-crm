<?php
defined('PATH') or die;

if (!isset($copy_item)) {
    $copy_item = false;
}

$is_new   = empty($data['id']) || ($copy_item === true);
$modal_id = $is_new ? 'modalAddTop' : 'modalEditTop';
$e = static fn($value): string => htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8', false);
$isActive = $is_new || !empty($data['is_active']);
?>
<div class="modal fade" id="<?php echo $modal_id ?>" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form id="client_sources_form" class="modal-content">

            <div class="modal-header">
                <h5 class="modal-title">
                    <?php echo \Helpers\Common::getCardHeader("Источник клиента", $data, $is_new, true); ?>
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
                            <input type="text" name="name" maxlength="100" value="<?php echo $e($data['name'] ?? '') ?>" required />
                            <label class="input__placeholder">Название (например, Instagram)</label>
                        </div>

                        <div class="input">
                            <input type="number" name="sorting_order" min="0" step="10" value="<?php echo (int)($data['sorting_order'] ?? 100) ?>" />
                            <label class="input__placeholder">Порядок в списке (меньше — выше)</label>
                        </div>

                        <label class="client-source-active">
                            <input type="checkbox" name="is_active" value="1"<?php echo $isActive ? ' checked' : '' ?>>
                            Активен — показывать в выборе в заказе и у клиента
                        </label>
                    </div>
                </div>
            </div>

            <div class="modal-footer row aic jcsb">
                <?php if ($is_new): ?>
                    <button type="reset" class="btn btn-primary">Очистить</button>
                <?php else: ?>
                    <button type="button" class="btn btn-danger" onclick="window.universalHandleObjectDelete('client_sources', <?php echo (int)$data['id'] ?>)">Удалить</button>
                <?php endif; ?>
                <button type="submit" class="btn btn-success" onclick="event.preventDefault(); window.universalHandleObjectCreateOrUpdate('client_sources', <?php echo (int)($data['id'] ?? 0) ?>)">Сохранить</button>
                <input type="hidden" name="action" value="<?php echo $is_new ? 'add' : 'edit' ?>">
                <?php if (!empty($data['id']) && !$copy_item): ?>
                    <input type="hidden" name="item_id" value="<?php echo (int)$data['id'] ?>">
                <?php endif; ?>
            </div>

        </form>
    </div>
</div>
