<div id="reportsPage">
	<div class="card">
		<div id="stats_cont">
			<?php include 'reports_stats_cont.php'; ?>
		</div>
	</div>
	<?php echo \System\Core::$template_obj->getFiltersModal($data['filters_html'] ?? ''); ?>
</div>
