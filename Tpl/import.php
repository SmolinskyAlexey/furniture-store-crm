
<?php

//---------------------

?>


<div id="importPage">
	<div class="card">

        <form action="/ajax/import/" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="action" value="importFile">
            
            <div class="modal-row row row-3-columns">
                <div class="column">
                    <div class="form-group">
						<div class="form-label">Выбор салона</div>
                        <?php
                        echo \Helpers\Html\Forms::getEditField([
                            'type' => 'select',
                            'key' => 'warehouse_dest_id',
                            'value' => $data['warehouse_dest_id'] ?? '0',
                            'list' => \Models\Warehouses::getList()
                        ]);
                        ?>
                    </div>
                </div>

                <div class="column">
                    <div class="form-group">
                        <div class="form-label">Тип импорта</div>
                        <select name="import_type" class="form-control" required>
                            <option value="" selected disabled>Выберите тип импорта</option>
                            <option value="update">Обновить</option>
                            <option value="add">Добавить</option>
                            <option value="add_update">Добавить и Обновить</option>
                        </select>
                    </div>
                </div>

                <div class="column">
                    <div class="form-group">
                        <div class="form-label">Драйвер импорта</div>
                        <select name="import_driver" class="form-control" required>
                            <?php echo $data['import_driver_options'] ?? \Services\ImportDriverService::getDriverOptionsHtml(); ?>
                        </select>
                    </div>
                </div>

                <div class="column">
                    <div class="form-group">
                        <div class="form-label">Файл для импорта</div>
                        <input type="file" class="form-input" name="import_file" accept=".xlsx,.xls,.csv" required>
                        <div class="form-text">Поддерживаемые форматы: .xlsx, .xls, .csv</div>
                    </div>
                </div>
            </div>

            <div class="form-group">
                <button type="submit" class="btn btn-primary">Импортировать</button>
            </div>
        </form>

	</div>

</div>

<br/>

<br/>
