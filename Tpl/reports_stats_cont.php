









	<div class="stats-metrics-row">
		<div class="metric-box">
			<div class="metric-title">Заказов</div>
			<div class="metric-value" id="metric-orders"><?php echo $data['orders_count']; ?></div>
		</div>
		<div class="metric-box">
			<div class="metric-title">Оборот</div>
			<div class="metric-value" id="metric-turnover"><?php echo number_format( (float)$data['stock_value'], 0, ',', ' '); ?></div>
		</div>
		<div class="metric-box">
			<div class="metric-title">Накл. расходы</div>
			<div class="metric-value" id="metric-overheads"><?php echo \Controllers\OverheadExpenses::formatAmount($data['overheads_value']); ?></div>
		</div>
		<div class="metric-box">
			<div class="metric-title">Прибыль</div>
			<div class="metric-value" id="metric-profit"><?php echo number_format( (float)$data['profit'], 0, ',', ' '); ?></div>
		</div>
		<div class="metric-box">
			<div class="metric-title">Возвраты</div>
			<div class="metric-value" id="metric-returns"><?php echo $data['returns_percent']; ?>%</div>
		</div>
	</div>
	
	
	
	<div class="stats-row">
		<div class="stats-col">
			
			<h4>ТОП-5 Менеджеров</h4>
			<table class="stats-table">
				<thead>
					<tr>
						<th>Менеджер</th>
						<th>Продаж</th>
						<th>Оборот</th>
					</tr>
				</thead>
				<tbody id="top-managers">
					
					<!-- автогенерация -->
					<?php if (!empty($data['top_managers'])): ?>
									
						<?php foreach ($data['top_managers'] as $m): ?>
							<tr>
								<td><?php echo $m['name']; ?></td>
								<td><?php echo $m['orders_count']; ?></td>
								<td><?php echo number_format( (float)$m['orders_sum'], 0, ',', ' '); ?></td>
							</tr>
						<?php endforeach; ?>
						
					<?php else: ?>
						<tr>
							<td><p>Нет данных</p></td>
						</tr>
					<?php endif; ?>
					
				</tbody>
			</table>
			
			
			<h4>ТОП Салоны</h4>
			<table class="stats-table">
				<thead>
					<tr>
						<th>Салон</th>
						<th>Оборот</th>
					</tr>
				</thead>
				<tbody id="top-warehouses">
					
					<!-- автогенерация -->
					
					<?php if (!empty($data['top_warehouses'])): ?>
									
						<?php foreach ($data['top_warehouses'] as $w): ?>
							<tr>
								<td><?php echo $w['name']; ?></td>
								<td><?php echo number_format( (float)$w['Оборот'], 0, ',', ' '); ?></td>
							</tr>
						<?php endforeach; ?>
						
					<?php else: ?>
						<tr>
							<td><p>Нет данных</p></td>
						</tr>
					<?php endif; ?>
					
				</tbody>
			</table>
			
			
		</div>

		<div class="stats-col">
			
			<h4>Остатки на складе</h4>
			<div class="stock-summary">
				<div>Закупочная стоимость: <strong id="stock-cost"><?php echo number_format( (float)$data['stock_cost'], 0, ',', ' '); ?></strong></div>
				<div>Потенциальная выручка: <strong id="stock-revenue"><?php echo number_format( (float)$data['stock_revenue'], 0, ',', ' '); ?></strong></div>
				<div>Потенциальная прибыль: <strong id="stock-profit"><?php echo number_format( (float)$data['stock_profit'], 0, ',', ' '); ?></strong></div>
			</div>
			
			
			<br>
			<br>
			<br>
			
			
			
			<h4>ТОП-5 Товароы</h4>
			<table class="stats-table">
				<thead>
					<tr>
						<th>Товар</th>
						<th>Прибыль</th>
					</tr>
				</thead>
				<tbody id="top-products">
					
					<!-- автогенерация -->
					<?php if (!empty($data['top_products'])): ?>
									
						<?php foreach ($data['top_products'] as $p): ?>
							<tr>
								<td><?php echo $p['name']; ?></td>
								<td><?php echo number_format( (float)$p['profit'], 0, ',', ' '); ?></td>
							</tr>
						<?php endforeach; ?>
						
					<?php else: ?>
						<tr>
							<td><p>Нет данных</p></td>
						</tr>
					<?php endif; ?>
					
				</tbody>
			</table>
			
			
		</div>
	</div>










