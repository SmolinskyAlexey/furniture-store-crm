
<?php

//---------------------

?>


<div id="reportsPage">
	<div class="card">
		
		<div id="stats_cont">
			<?php
			 include 'reports_stats_cont.php';
			?>
		</div>

		
		<br/>

	</div>

	<div class="modal" id="modal-filters" style="display: none;">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Фильтры</h3>
                <button class="modal-close" onclick="closeFiltersModal()">  
                <svg width="20" height="20" viewBox="0 0 20 20" fill="currentColor">
                    <path d="M15 5L5 15M5 5l10 10" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                </svg>
                </button>
            </div>

            <div class="modal-body">
				<?php 
				if(isset($data["filters_html"]) && !empty($data["filters_html"])){
		 			echo $data["filters_html"];
				}
				?>
            </div>
            <div class="modal-footer row aic jcsb">
				<button type="reset" class="btn btn-danger" onclick="event.preventDefault(); window.resetFilters();">Сбросить</button>
            </div>
        </div>
    </div>
    
</div>



<script>

	function loadStats() {
		const data = {
			date_from: document.querySelector('#filter_date_from').value,
			date_to: document.querySelector('#filter_date_to').value,
			warehouse_id: document.querySelector('#filter_warehouse_id').value,
			manager_id: document.querySelector('#filter_manager_id').value,
		};

		fetch('/ajax/reports_stats_cont.php', {
			method: 'POST',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
			body: new URLSearchParams(data)
		})
		.then(response => response.text())
		.then(html => {
			document.querySelector('#statsContainer').innerHTML = html;
		});
	}


</script>




<br/>

<br/>
