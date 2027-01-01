<div class="modal" id="modal-filters">
    <div class="modal-content">
        <div class="modal-header">
            <h3 class="modal-title"><?php echo \System\Lang::getText('filters'); ?></h3>
            <button class="modal-close" onclick="closeFiltersModal()">
                <svg width="20" height="20" viewBox="0 0 20 20" fill="currentColor">
                    <path d="M15 5L5 15M5 5l10 10" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                </svg>
            </button>
        </div>
        <div class="modal-body">
            <?php echo $data['filters_html']; ?>
        </div>
        <div class="modal-footer row aic jcsb">
            <button type="reset" class="btn btn-danger" onclick="event.preventDefault(); window.resetFilters();"><?php echo \System\Lang::getText('reset'); ?></button>
        </div>
    </div>
</div>
