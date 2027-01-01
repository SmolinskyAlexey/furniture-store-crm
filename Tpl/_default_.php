<div id="<?php echo $data['page-id']; ?>">
	<div class="card">
        <div class="table__wrapper">
		    <table class="table <?php echo $data['table-id']; ?>">
			    
				<thead>
					<?php foreach ($data['table_head'] as $key => $head): ?>
						<th data-key="<?php echo $key; ?>"><?php echo \System\Lang::getText($head['name']); ?></th>
					<?php endforeach; ?>
			    </thead>

			    <tbody><?php echo $data['tbody_html']; ?></tbody>
		    </table>
        </div>
        
		<?php echo \System\Core::$template_obj->getListsFooter(); ?>
		

	</div>
	<?php echo \System\Core::$template_obj->getFiltersModal($data['filters_html']); ?>
</div>


<br/>

<br/>

<br/>

<br/>
