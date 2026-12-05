<?php

defined('PATH') or die;

$AUTH_USER = \System\Auth::$auth_user;

if (!isset($copy_item)) {
	$copy_item = false;
}


$is_new = (empty($data['id']) || ($copy_item === true));


if ($is_new == true) {
	$modal_id = 'modalAddTop';
} else {
	$modal_id = 'modalEditTop';
}

$isEditable = true;
if( isset($data['deleted_at']) && !empty($data['deleted_at']) ){
    $isEditable = false;
}
?>

<div class="modal fade" id="<?php echo $modal_id; ?>" tabindex="-1" role="dialog" aria-labelledby="exampleModalCenterTitle" aria-hidden="true">
	<div class="modal-dialog" role="document">
		<form id="add_item" class="modal-content">

			<div class="modal-header">

				<h5 class="modal-title">
					<?php echo \Helpers\Common::getCardHeader("Товар", $data, $is_new, true); ?>
				</h5>

				<button type="button" class="modal-close close" data-dismiss="modal" aria-label="Закрыть" onclick="window.closeUniversalModal()">
					<span aria-hidden="true">&times;</span>
				</button>

			</div>


			<div class="modal-body">


				<div id="alert_danger_add" class="alert alert-danger" role="alert" style="display: none;"></div>


				<div class="tabs">


					<div id="tab1" class="tabs__content active">

						<div class="modal-row row three-columns">

							<div class="column">
								<fieldset class="product-card-fieldset">
									<legend>Основное</legend>


									<div class="categories__select select">
										<select id="category_id" name="category_id" class="form-control" data-placeholder="Категория" required>
											<?php echo \Helpers\Common::getCategoryOptions(null, (isset($data['category_id']) ? $data['category_id'] : 0)); ?>
										</select>
									</div>


									<div class="textarea">
										<textarea type="text" rows="3" name="name" required><?php echo (isset($data['name'])) ? $data['name'] : ''; ?></textarea>
										<label class="textarea__placeholder">Название</label>
									</div>




									<div class="modal-row">
										<div class="column" style="display: none;">

											<div class="select">
												<select name="manufacturer_id" class="form-control" data-placeholder="Производитель">
													<?php echo \Helpers\Common::getManufacturersOptions((isset($data['manufacturer_id']) ? $data['manufacturer_id'] : '')); ?>
												</select>
											</div>

										</div>

										<div class="column">

											<div class="input has-value">
												<label class="input__placeholder">Модель</label>
												<input type="text" name="model" value="<?php echo (isset($data['model'])) ? $data['model'] : ''; ?>" />
											</div>

										</div>
									</div>





									<div class="column" style="display: none;"> 
										<div class="input has-value">
											<input type="text" name="sku" <?php echo (empty($AUTH_USER['autogen_sku']) ? "required" : ""); ?> value="<?php echo ($data['sku'] ?? ''); ?>" />
											<label class="input__placeholder">Наш артикул</label>
										</div>
									</div>





									<div class="modal-row  ">
										<div class="textarea editor-container1">
											<label>Доп. описание</label>
											<textarea name="description" rows="8"><?php echo (isset($data['description'])) ? $data['description'] : ''; ?></textarea>
										</div>
									</div>

								</fieldset>
							</div>






							<div class="column">

								<fieldset class="product-card-fieldset">
									<legend>Цены</legend>

									<div class="modal-row">

										<div class="column">

											<div class="input has-value">
												<input type="number" step="1" name="price" value="<?php echo (isset($data['price'])) ? $data['price'] : ''; ?>" required/>
												<label class="input__placeholder">Цена продажи (розница), ₴</label>
											</div>


										</div>

									</div>

								</fieldset>

								<fieldset class="product-card-fieldset"> 
									<legend>Информация от поставщика</legend>
									<div class="input has-value">
										<div class="form-label p-t-15"></div>
		                                <?php
		                                echo \Helpers\Html\Forms::getEditField([
		                                    'type' => 'checkbox',
		                                    'key' => 'received',
		                                    'value' => $data['received'] ?? '0',
		                                    'label' => 'Добавление товара на витрину',
		                                    'can_edit' => $isEditable,
		                                ]);
		                                ?>
									</div>
									<div class="recived-supplier-block">
										<div class="form-group">
			                                <div class="form-label">Выбор салона</div>
			                                <?php
			                                echo \Helpers\Html\Forms::getEditField([
			                                    'type' => 'select',
			                                    'key' => 'warehouse_dest_id',
			                                    'value' => $data['warehouse_dest_id'] ?? '0',
			                                    'list' => \Models\Warehouses::getList(),
			                                	'can_edit' => $isEditable,
			                                ]);
			                                ?>
			                            </div>
										<div class="form-group">
				                            <div class="form-label">Поставщик</div>
				                            <?php
				                            echo \Helpers\Html\Forms::getEditField([
				                                'type' => 'select',
				                                'key' => 'supplier_id',
				                                'value' => $data['supplier_id'] ?? '0',
				                                'list' => \Models\Contractors::getList(),
				                                'can_edit' => $isEditable,
				                            ]);
				                            ?>
				                        </div>
				                        <div class="input has-value">
											<input type="text" name="source_qnt" value="<?php echo (isset($data['source_qnt'])) ? $data['source_qnt'] : ''; ?>" />
											<label class="input__placeholder">Кол-во товара принято (шт.)</label>
										</div>
									</div> 
									<div class="input has-value">
										<input type="number" name="source_price" value="<?php echo (isset($data['source_price'])) ? $data['source_price'] : ''; ?>" />
										<label class="input__placeholder">Цена поставщика</label>
									</div>
								</fieldset>


								<div class="modal-row row">

									<?php
									if (!empty($AUTH_USER['use_variations_group'])) { ?>
										<div class="column">


											<fieldset class="product-card-fieldset">
												<legend>Группа вариаций</legend>

												<div class="select">
													<select name="variations_group_id" data-placeholder="VariationGroup">
														<?php echo \Helpers\Common::getProductsVariationGroupes((isset($data['variations_group_id']) ? $data['variations_group_id'] : '')); ?>
													</select>
												</div>

												<br>

												<div class="modal-row row two-columns">
													<div class="column">
														<label class="checkbox">
															<input class="checkbox__input" name="update_variations_group" type="checkbox" value="1">
															<span class="checkbox__check"></span> Обновить группу вариаций
														</label>
													</div>
													<div class="column">
														<div class="input update_variations_group_cont">
															<input type="text" name="update_variations_group_id" value="<?php echo (isset($data['update_variations_group_id'])) ? $data['update_variations_group_id'] : ''; ?>" />
															<label class="input__placeholder">ID новой группы</label>
														</div>
													</div>
												</div>

												<div class="input has-value">
													<input type="text" name="update_variations_group_name" value="<?php echo (isset($data['update_variations_group_name'])) ? $data['update_variations_group_name'] : ''; ?>" />
													<label class="input__placeholder">Название группы</label>
												</div>


											</fieldset>


										</div>
									<?php } ?>





									<?php
									//-------------------------------------------

										$Attributes = \Models\Attributes::getList(0, 0 ); 
									?>
									<div class="column">

										<fieldset class="product-card-fieldset">
											<legend>Характеристики</legend>
												<?php
												$attribute_value = '';
												foreach ($Attributes as $attr_key => $attribute) {
													?>
													<div class="form-group width-100">
		                                                <div class="form-label"><?php echo $attribute["title"];?></div>
		                                                <?php
														if(!empty($data["id"])){
															$attribute_value = \Models\AttributesValues::getValueByProduct($data["id"], $attribute["id"], 'val');
														}
			                                            echo \Helpers\Html\Forms::getEditField([
			                                                'type' => 'text',
			                                                'key' => 'attributes['.$attribute["id"].']',
			                                                'value' => $attribute_value,
			                                                'can_edit' => $isEditable,
			                                                'class'	=> 'autocomplete-attributes',
			                                                'data-attrs'=> array('data-index' => $attribute["id"] ),
			                                            ]);
		                                            ?>
		                                            </div>
		                                            <?php
												}
											?>

										</fieldset>

									</div>

								</div>
							</div>








							<div class="column file__items">

								<fieldset class="product-card-fieldset">
									<legend>Фотографии товара</legend>

									<div class="photo-tiles">
									<?php for ($i = 1; $i <= intval(($AUTH_USER["photo_cnt"] ?? 5)); $i++) :
										$hasImg = !$is_new && !empty($data['img' . $i]);
										$imgPath = $hasImg ? htmlspecialchars($data['img' . $i]) : '';
									?>
										<div class="photo-tile<?php echo $hasImg ? ' has-img' : ''; ?>">
											<span class="photo-tile__num"><?php echo $i; ?></span>
											<?php if ($hasImg) : ?>
												<a class="gallery__button photo-tile__img" href="<?php echo $imgPath; ?>" data-fancybox="gallery" data-caption="Фото <?php echo $i; ?>">
													<img class="preview-img" src="<?php echo htmlspecialchars(\Helpers\Common::getPreviewImage($data['img' . $i])); ?>" alt="Фото <?php echo $i; ?>" />
												</a>
											<?php endif; ?>
											<label class="photo-tile__pick">
												<input type="file" name="img<?php echo $i; ?>" accept="image/jpeg" />
												<span><?php echo $hasImg ? 'Заменить' : 'Добавить фото'; ?></span>
											</label>
											<?php if ($hasImg) : ?>
												<label class="photo-tile__del">
													<input type="checkbox" name="img<?php echo $i; ?>_delete" value="1"> Удалить
												</label>
											<?php endif; ?>
										</div>
									<?php endfor; ?>
									</div>



								</fieldset>
								
								<fieldset class="product-card-fieldset">
								    <legend><?php echo \System\Lang::getText('prod_mov_history'); ?></legend>
								    <div class="table-responsive">
								        <table class="table table-sm table-hover">
								            <thead>
								                <tr>
								                    <th><?php echo \System\Lang::getText('date'); ?></th>
                                                    <th><?php echo \System\Lang::getText('source_document'); ?></th>
								                    <th><?php echo \System\Lang::getText('warehouse'); ?></th>
								                    <th class="text-right"><?php echo \System\Lang::getText('quantity'); ?></th>
								                </tr>
								            </thead>
								            <tbody>
								                <?php 
								                if(isset($data["id"])):
								                $movementsHistory = \Models\StockMovements::getByProduct($data["id"]);
								                if (!empty($movementsHistory)): 
								                    foreach ($movementsHistory as $move): 
								                        // Определяем цвет и знак для дельты
								                        $isPositive = $move['delta'] > 0;
								                        $badgeClass = $isPositive ? 'text-success' : 'text-danger';
								                        $prefix = $isPositive ? '+' : '';
								                        
                                                        $sourceLink = \Helpers\Common::getSourceDocumentLink($move['source_type'], $move['source_id']);
								                ?>
								                    <tr>
								                        <td class="text-muted" style="font-size: 0.9em;">
								                            <?php echo date('d.m.Y H:i', strtotime($move['created_at'])); ?>
								                        </td>
                                                        <td><?php echo $sourceLink; ?></td>
								                        <td><?php echo \Models\Warehouses::getNameById($move['warehouse_id']); ?></td>
								                        <td class="text-right font-weight-bold <?php echo $badgeClass; ?>">
								                            <?php echo $prefix . $move['delta']; ?>
								                        </td>
								                    </tr>
								                <?php 
								                    endforeach; 
								                else: 
								                ?>
								                    <tr>
								                        <td colspan="4" class="text-center text-muted">История перемещений пуста</td>
								                    </tr>
								                <?php endif; endif;?>
								            </tbody>
								        </table>
								    </div>
								</fieldset>


							</div>

						</div>




						




					</div>






				</div>

			</div>



			<div class="modal-footer row aic jcsb">

				<?php
				if($isEditable):
					echo ($is_new)
						? '<button type="reset" class="btn btn-primary">Очистить</button>'
						: '<button type="button" id="delete_button" class="btn btn-danger" onclick="window.universalHandleObjectDelete(\'catalog\',' . $data['id'] . ')">Удалить</button>';
					?>

					<!--                <button type="button" id="copy_button" class="btn btn-warning" onclick="event.preventDefault(); window.assignModalIdAndCopy(this)">Создать копию</button>';-->

					<button type="submit" class="btn btn-success" onclick="event.preventDefault(); window.universalHandleObjectCreateOrUpdate('catalog', <?php echo !empty($data['id']) ? $data['id'] : 0; ?>)">Сохранить</button>


					<input type="hidden" name="action" value="<?php echo ($is_new) ? 'add' : 'edit'; ?>" />

				<?php
				endif;
				echo (isset($data['id']) && !$copy_item) ? '<input type="hidden" name="item_id" value="' . $data['id'] . '" />' : '';
				?>
			</div>


		</form>
	</div>
</div>
