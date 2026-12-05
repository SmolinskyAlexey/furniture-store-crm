<?php
?>

<div id="exportPage">
	<div class="card">
		<form action="/ajax/export/" method="POST" class="column">
			<input type="hidden" name="action" value="export_driver_plan">

			<div class="modal-row row row-3-columns">
				<div class="column">
					<div class="form-group">
						<div class="form-label">Драйвер экспорта</div>
						<select name="export_driver" class="form-control" required>
							<?php echo $data['export_driver_options'] ?? \Services\ExportDriverService::getDriverOptionsHtml(); ?>
						</select>
					</div>
				</div>

				<div class="column">
					<div class="form-group">
						<div class="form-label">Размер чанка</div>
						<input type="number" class="form-input" name="chunk_size" min="1" max="<?php echo \Services\ExportDriverService::MAX_CHUNK_SIZE; ?>" value="<?php echo \Services\ExportDriverService::DEFAULT_CHUNK_SIZE; ?>">
					</div>
				</div>
			</div>

			<div class="form-group">
				<button type="submit" class="btn btn-primary">Сформировать план</button>
			</div>
		</form>
	</div>
</div>
