
<?php

//---------------------

?>


<div id="<?php echo isset($data['page-id']) ? $data['page-id'] : 'defaultPage';?>">
	<div class="card">
		<!--
		<div class="card-header">	
		</div>
		-->
        <div class="table__wrapper">
		    <table class="table <?php echo isset($data['table-id']) ? $data['table-id'] : 'default-table';?>">
			    
				<thead>
		            <?php 
					foreach ($data["table_head"] as $col_name => $head_data):
						?>
						<th><?php echo \System\Lang::getText($head_data["name"]); ?></th>
						<?php
					endforeach;
		            ?>
			    </thead>

			    <tbody>
				    <?php
		             echo($data["tbody_html"]);
		            ?>
			    </tbody>
		    </table>
        </div>
        
		<?php echo \System\Core::$template_obj->getListsFooter(); ?>
		

	</div>
	<div class="modal" id="modal-filters" style="display: none;">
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
				<?php 
				if(isset($data["filters_html"]) && !empty($data["filters_html"])){
		 			echo $data["filters_html"];
				}
				?>
            </div>
            <div class="modal-footer row aic jcsb">
				<button type="reset" class="btn btn-danger" onclick="event.preventDefault(); window.resetFilters();"><?php echo \System\Lang::getText('reset'); ?></button>
            </div>
        </div>
    </div>
</div>



<br/>

<br/>

<br/>

<br/>
