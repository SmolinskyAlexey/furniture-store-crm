<?php
namespace Helpers\Html;

class Forms
{

	// html_functions.php - get_edit_field
	public static function getEditField($params)
	{
		$html = '';

		if (!isSet($params['type'])) {
			$params['type'] = 'text';
		}
		if (!isSet($params['class'])) {
			$params['class'] = 'form-input';
		} else{
			$params['class'] = 'form-input ' . $params['class'];
		}
		if (!isSet($params['placeholder'])) {
			$params['placeholder'] = '';
		}
		if (!isSet($params['disabled'])) {
			$params['disabled'] = '';
		}
		if (!isSet($params['key'])) {
			$params['key'] = '';
		}
		if (!isSet($params['value'])) {
			$params['value'] = '';
		}
		if (!isSet($params['can_edit'])) {
			$params['can_edit'] = 1;
		}
		$can_edit = $params['can_edit'] == 1 || $params['can_edit'] == true;

		if (!isSet($params['label_class'])) {
			$params['label_class'] = '';
		}

		if ($params['type'] == 'date') {
			$params['value'] = \Helpers\Processing\Dates::formatDateFromDb($params['value'], 'Y-m-d');
		}
		if ($params['type'] == 'datetime') {
			$timestamp = strtotime((string)$params['value']);
			$params['value'] = $timestamp ? date('Y-m-d\\TH:i', $timestamp) : '';
			$params['input_type'] = 'datetime-local';
		}
		if (!isset($params['input_type'])) $params['input_type'] = $params['type'];

		if ($params['value'] === 0 || $params['value'] === '0000-00-00 00:00:00' || $params['value'] === '0000-00-00') {
			$params['value'] = '';
		}

		$data_attrs = '';

		if (isSet($params['data-attrs']) && is_array($params['data-attrs'])) {
			forEach ($params['data-attrs'] as $key => $attr) {
				if ($key != 'value' && !$attr) {
					$attr = '';
				}
				$data_attrs .= ' ' . $key . '="' . $attr . '"';
			}
		}
		

		if (!isSet($params['placeholder']) || empty($params['placeholder'])) {
			if ($params['type'] == 'date') {
				$params['placeholder'] = 'd.m.Y';
			}
			else if ($params['type'] == 'datetime') {
				$params['placeholder'] = '';
			}
			else {
				$params['placeholder'] = '...';
			}
		}

		if(isset($params['is_periodic_fields']) && $params['is_periodic_fields']){
			$html .= '<div class="periodic_fields_block flex align-items-c">';
		} else{
			$params['is_periodic_fields'] = false;
		}


		
		if (in_array($params['type'], ['text', 'number', 'password', 'date', 'datetime'])) {
			
			if ($can_edit){
				$html .= '<input autocomplete="off" type="'. $params['input_type'] .'" '. ($params['disabled'] ? 'disabled="disabled"' : '') . ' ' . $data_attrs . ' value=\'' . $params['value'] . '\' class="' . $params['class'] . '" placeholder="' . $params['placeholder'] . '" name="' . $params['key'] . '">' . self::getInputClear($params['value']);
			}
			else{
				$html .= ( 
					!isSet($params['value']) || 
					(
						is_string($params['value']) && 
						empty($params['value'])
					) || 
					( 
						!is_int($params['value']) && 
						!is_float($params['value']) && 
						!is_string($params['value']) 
					) ? '-' 
					: $params['value']
				);
			}
			
		}
		else if ($params['type'] == 'checkbox') {
			if(!$can_edit){
				$params['disabled'] = 1;
			}
			if (!isSet($params['label'])) {
				$params['label'] = '';
			}
			$style = '';
			if($params['value'] && $params['class'] == 'checkbox_red_js'){
				$style = 'color: red; font-weight: 700;';
			}
			$tag = isset($params['not_label']) && $params['not_label'] ? 'div' : 'label';

			$html .= '<'. $tag .' class="' . (isset($params['class_label']) ? $params['class_label'] : '') . ' ' . ($params['disabled'] ? 'disabled' : '') . ' checkbox_input" style="'. $style .'">';

				$html .= '<input class="qqq ' . $params['class'] . '" type="checkbox" data-value="' . $params['value'] . '"
					' . $data_attrs . '
						name="' . $params['key'] . '"
						' . ($params['disabled'] ? 'disabled="disabled"' : '') . '
						' . ($params['value'] ? 'checked="checked"' : '') . '>
				<div class="checkbox__check_mark"></div>
				<div class="tit '.$params['label_class'].'" style="flex:1">' . $params['label'] . '</div>';
			$html .= '</'. $tag .'>';
		}
		else if ($params['type'] == 'textarea') {
			if($can_edit){
				$html .= '<textarea '. (isset( $params['id_element']) ?  'id="'. $params['id_element'] .'"' : '') .' placeholder="' . $params['placeholder'] . '" name="' . $params['key'] . '" '. ($params['disabled'] ? 'disabled="disabled"' : '') . ' class="' . $params['class'] . '">' . $params['value'] . '</textarea>';
			}
			else{
				$html .= (!isSet($params['value']) || !is_string($params['value']) || empty($params['value']) ? '-' : $params['value']);
			}
		}
		else if ($params['type'] == 'file') {
			$html .= '<input type="file" '. $data_attrs .' name="' . $params['key'] . '" class="' . $params['class'] . '" value="' . $params['value'] . '" ' . (isSet($params['multiple']) && $params['multiple'] ? 'multiple' : '') . '>';
		}
		else if ($params['type'] == 'select') {
			if($can_edit){

				if(isSet($params['isSelect']) && empty($params['isSelect'])){
					$params['class'] .= ' empty_item_hide';
				}
				$html .= '<select placeholder="' . $params['placeholder'] . '" ' . $data_attrs . ' class="' . $params['class'] . '" name="' . $params['key'] . '"' . ($params['disabled'] ? ' disabled="disabled"' : '') . '>';

				$empty_text = isSet($params['isSelect']) && !empty($params['isSelect']) ? $params['isSelect'] :  'Не выбрано';

				$html .= '<option style="color:#000" value="">'. $empty_text .'</option>';
				if (isSet($params['list']) && !empty($params['list']) && is_array($params['list'])) {

					$i = 0;
					forEach ($params['list'] as $list) {
						$i++;
						$list_attrs = '';

						if (isSet($params['list_attrs']) && !empty($params['list_attrs'])) {
							forEach ($params['list_attrs'] as $list_attr) {
								$list_attrs .= ' data-' . $list_attr . '="' . (isSet($list[$list_attr]) ? $list[$list_attr] : '') . '"';
							}
						}
						if (isSet($params['title']) && !empty($params['title'])) {
								$list_attrs .= ' title="' . (isSet($list[$params['title']]) ? $list[$params['title']] : '') . '"';
						}

						$style = \Helpers\Html\Tables::getStyleColor($list, $params);

						if(is_array($list)){
							if($i == 1 && isSet($params['isSelect']) && empty($params['isSelect']) && $params['value'] == ''){ // если убираем первый элемент списка и пустое value то ставим выбор на второй элемент списка
								$params['value'] = $list['id'];
							}
							$html .= '<option style="'. $style .'" ' . $list_attrs . ($list['id'] == $params['value'] ? ' selected="selected"' : '') . ' value="' . $list['id'] . '">' . (isset($params['key_name_option']) ? $list[$params['key_name_option']] : $list['name']) . '</option>';
						} else{
							if($i == 1 && isSet($params['isSelect']) && empty($params['isSelect']) && $params['value'] == ''){ // если убираем первый элемент списка и пустое value то ставим выбор на второй элемент списка
								$params['value'] = $list;
							}
							$html .= '<option style="'. $style .'" ' . $list_attrs . ($list == $params['value'] ? ' selected="selected"' : '') . ' value="' . $list . '">' . $list . '</option>';
						}
					}
				}
				$html .= '</select>';
			} else{
				if (isSet($params['list']) && !empty($params['list']) && is_array($params['list'])) {
					if(isset($params['list'][0]) && is_array($params['list'][0])){
						$names = array_column($params['list'], 'name', 'id');
						$html .= (isset($names[$params['value']]) ? $names[$params['value']] : '-');
					} else{
						$html .= $params['value'];
					}
				} else{
					$html .= (empty($params['select_name']) ? '-' : $params['select_name']);
				}
			}
		}
		else if ($params['type'] == 'radio') {
			if($can_edit){
				if (!isSet($params['radio_type'])) {
					$params['radio_type'] = 'horizontal';
				}

				if(empty($params['value'])){
					$params['value'] = 0;
				}

				$html .= '<div class="custom_radio_wrapper ' . $params['radio_type'] . '">';

				forEach ($params['list'] as $list) {
					$html .= '<label class="m-b-5">
						<input value="' . $list['id'] . '" ' . ($params['disabled'] ? 'disabled="disabled"' : '') . ' name="' . $params['key'] . '" ' . ($params['value'] == $list['id'] ? 'checked="checked"' : '') . ' type="radio">
						<div class="custom_radio_wrapper__mark"></div>
						<span>' . (isset($list['name']) ? $list['name'] : '') . '</span>
					</label>';
				}
				$html .= '</div>';
			} else{
				if (isSet($params['list']) && !empty($params['list']) && is_array($params['list'])) {
					$names = array_column($params['list'], 'name', 'id');
					$html .= (isset($names[$params['value']]) ? $names[$params['value']] : '-');
				} else{
					$html .= (empty($params['select_name']) ? '-' : $params['select_name']);
				}
			}
		}

		else if ($params['type'] == 'custom') {
			$html .= $params['html'];
		}
		else if ($params['type'] == 'hidden') {
			$html .= '<input autocomplete="off" type="hidden" ' . $data_attrs . ' value="' . $params['value'] . '" name="' . $params['key'] . '">';
		}


		if($params['is_periodic_fields']){
			$html .= '<a href="#"
				href="#" 
				data-owner_type="' . (isset($params['owner_type']) ? $params['owner_type'] : '') . '" 
				data-owner_id="' . (isset($params['owner_id']) ? $params['owner_id'] : 0) . '"
				data-target_field="' . (isset($params['key']) ? $params['key'] : '') . '"
				data-action="detail_owner"
				data-url="/ajax/periodic_fields_values/"
			 	class="m-l-10 flex-shrink open__big_popup-js">
			<i class="icon icon-periodic flex-shrink"></i></a></div>';
		}
		
		return $html;
	}

	public static function getAutocomplete($data)
	{

		$keys = [
			'is_hidden',
			'class',
			'info',
			'placeholder',
			
			'attr_id',
			'input_text_name',
			'input_custom_name',
			'input_hidden_class',
			'hide_info',
			'universal_list',
			'action',
			'old_info',
			'is_filter',
			'disabled'
		];
		$data['list'] = $data['list'] ?? '';

		if(!is_string($data['list'])) {
			$data['list'] = '';
		}

		if (!isSet($data['can_edit'])) {
			$data['can_edit'] = 1;
		}
		if (!isSet($data['id'])) {
			$data['id'] = 0;
		}

		forEach ($keys as $key) {
			if (!isSet($data[$key])) {
				$data[$key] = '';
			}
		}

		if (!$data['info']) {
			if ($data['list'] == 'cities') {
				$data['info'] = 'city';
			}
			else {
				$data['info'] = substr($data['list'], 0, -1);
			}
		}
		
		
		$html = '';

		if(isset($data['is_periodic_fields']) && $data['is_periodic_fields']){
			$html .= '<div class="periodic_fields_block flex align-items-c">';
		} else{
			$data['is_periodic_fields'] = false;
		}

		if ($data['can_edit'] == 1) {
			
			$data_attrs = '';
			if (isSet($data['data-attrs'])) {
				forEach ($data['data-attrs'] as $key => $attr) {
					if (!$attr) {
						$attr = '';
					}
					$data_attrs .= ' '. $key .'="'. htmlspecialchars($attr) .'"';
				}
			}

			if ($data['is_filter']) {
				$data['input_hidden_class'] .= ' filter_serialize';
				$data_attrs .= ' data-title="' . $data['title'] . '" data-name="' . $data['name'] . '"';
				$data_custom_id = $data['filter_id'];
			}
			else {
				$data_custom_id = $data['id'];
			}

			if ($data['list'] == 'cities' || ($data['list'] == 'countries' && isSet($data['country_code']))) {
				$html .= '<div class="flex" style="align-items:center">';
			}

			$html .= '
			<div class="input-wrapper autocomplete-wrapper ' . ($data['hide_info'] ? ' autocomplete-hide-info ' : '') . ($data['is_hidden'] ? 'hidden' : '') . '" >
			<div class="input-container">
			
				<input 
					'. ($data['disabled'] ? ' disabled '                      : '') .' 
					'. ($data['attr_id']  ? ' id="' . $data['attr_id'] . '" ' : '') .'
					 
					'. $data_attrs .' 
					data-action="'. $data['action'] .'"
					data-id="'. $data['id'] .'" 
					'. ($data['input_custom_name'] ? 'data-custom_name="'. $data['input_custom_name'] .'"' : '') .' 
					'. ($data['input_text_name'] ? 'name="'. $data['input_text_name'] .'"' : '') .' 
					class="autocomplete '. $data['class'] . (!$data['hide_info'] ? ' show_info ' : '') .' " 
					placeholder="'. (isSet($data['placeholder']) && !empty($data['placeholder']) ? $data['placeholder'] : '...') .'" 
					type="text"
					autocomplete="off" 
					value="'. (isset($data['name']) ? $data['name'] : '') .'" 
				 />
				
				<input 
					class="autocomplete_hidden '. $data['input_hidden_class'] .'" 
					'. $data_attrs .'  
					value="'. $data['id'] .'" 
					data-value="'. $data['id'] .'" 
					data-custom-id="'. $data_custom_id .'" 
					data-name="'. (isset($data['name']) ? $data['name'] : '') .'" 
					name="'. ($data['input_name'] ?? '') .'" 
					type="hidden" 
				 />
					
				<div class="input-actions">
				
					<span href="#" class="input-clear '. (!$data['id'] ? ' hidden' : '') .'"><i class="clear-icon"></i></span>
				
					<span 
						href="#" 
						'. $data_attrs .' 
						class="input-more '. $data['class'] . ($data['disabled']       ? ' disabled '  : '') . ($data['universal_list'] ? ' universal ' : '') .' " 
						data-search="" 
						data-page="1" 
						data-list="'. (isset($data['list']) ? $data['list'] : '') .'"
						>
					</span>
			';
			
			if (!$data['hide_info']) {
				
				
				$input_search_class = ' input-search ' . ($data['universal_list'] && !$data['old_info'] ? 'universal ' : '');
				
				if (isSet($data['input_search_class'])) {
					if ($data['input_search_class'] == 'link-popup open_detail_button') {
						$input_search_class = $data['input_search_class'];
					}
					else {
						$input_search_class .= $data['input_search_class'];
					}
				}

				if (isSet($data['hide_showInfo']) && $data['hide_showInfo']) {
					//***
				}
				else {
					
					$info_link = '';
					if (in_array($data['list'], ['clients', 'cities', 'countries', 'quotes', 'orders', 'contractors', 'departments', 'organizations', 'universal_templates', 'mail_boxes', 'users'])) {
						$info_link .= '/'. $data['list'] .'/';
					}
					else if ($data['list'] == 'managers') {
						$info_link .= '/team_users/';
					}
					
					
					$html .= '
						<a
							data-id="'. $data['id'] .'"
							data-url="/ajax'. $info_link .'"
							data-link="'. $info_link .'" 
							data-info="'. $data['info'] .'" 
							href="'. (empty($info_link) ? '#' : ($info_link . $data['id'])) .'" 
							class="'. $input_search_class . (!$data['id'] ? ' hidden' : '') .'"
						></a>
					';
				}
			
			}
			
			
			$html .= '
			
				</div>
			</div>
			</div>
			';


			if ($data['list'] == 'cities' || ($data['list'] == 'countries' && isSet($data['country_code']))) {
				
				if (isSet($data['country_code']) && !empty($data['country_code'])) {
					$html .= '<div class="flag flag-autocomplete">' . $data['country_code'] . '<img src="/assets/img/flags/' . mb_strtolower($data['country_code']) . '.svg" alt="flag" class="mCS_img_loaded"></div>';
				}
				else if (isSet($data['country_code']) && empty($data['country_code'])) {
					$html .= '<div class="flag flag-autocomplete"></div>';
				}
				
				$html .= '</div>';
				
			}

			//create new input
			$arr = array('driver_id', 'driver_id2', 'trailer_id', 'trailer_id2', 'truck_id', 'truck_id2', 'ship_id', 'cargo_id');
			forEach ($arr as $item) {
				if (!empty($data['input_name']) && $item == $data['input_name']) {
					$html .= '<input type="hidden" class="hidden new-value" value="" name="' . $data['input_name'] . '_new" />';
				}
			}
			
		}
		else {
			$html .= (empty($data['name']) ? '-' : $data['name']);
		}

		if($data['is_periodic_fields']){
			$html .= '<a href="#"
				href="#" 
				data-owner_type="' . (isset($data['owner_type']) ? $data['owner_type'] : '') . '" 
				data-owner_id="' . (isset($data['owner_id']) ? $data['owner_id'] : 0) . '"
				data-target_field="' . (isset($data['input_name']) ? $data['input_name'] : '') . '"
				data-action="detail_owner"
				data-url="/ajax/periodic_fields_values/"
			 	class="m-l-10 flex-shrink open__big_popup-js">
			<i class="icon icon-periodic flex-shrink"></i></a></div>';
		}
		
		return $html;
	}





	// html_functions.php - get_contacts_html
	public static function getContacts($client_id, $data2, $load_only_contacts_html = '', $owner_type = 'client', $contact_person_id = 0)
	{
		if ($client_id > 0) {

			if ($contact_person_id > 0) {
				$contacts = array(\Models\Contacts::getContactsByContactPersonId($contact_person_id));

				if ($owner_type == 'client')
				{
					$tmp_contacts = \Models\Contacts::getContactsByContactPersonId(0, [ 'owner_type' => $owner_type, 'owner_id' => $client_id ]);
					array_unshift($tmp_contacts, ['name' => ('additional_contact_info')]);
					$contacts[] = $tmp_contacts;
					unset($tmp_contacts);
				}

				$load_only_contacts_html = true;
				$client_has_contacts = true;
			}
			else {
				
				// int $client_id, $type = NULL, string $owner_type = NULL, $limit = NULL, $onlyMailingOn = false, $hideMarkedForDeletion = true
				
				$contacts = \Helpers\Models::getContacts($client_id, $owner_type, FALSE);
				$client_has_contacts = false;
			}


			$can_edit_client = \System\Roles::userCan('edit', $owner_type, false, $client_id);

			if (\System\Roles::userCan('view', $owner_type, false, $client_id)) {

				if (!$load_only_contacts_html) { ?>
					<div class="header content-info">

							<?php
											echo (($owner_type == 'client' ? 'contact_info' : 'managers')); ?>

							<?php
											if (isSet($client_id) && $can_edit_client && $owner_type != 'client') { ?>
							<div class="content-info"><a href="#" data-owner_type="<?php echo $owner_type; ?>" class="add-contact"
											data-info="addContact" data-item="<?php echo $client_id; ?>"><i
													class="add-contact-icon"></i><?php echo ('add_contact_person'); ?></a></div>
							<?php
											}
											?>

					</div>

					<?php if ( 1==2 &&  \System\Config::$domain == 'crm-formag.soft-pro.biz') {  //временно отключил! ?>
						<div class="content_item">
								<div class="left">
										<h4>Телефоны:</h4>
								</div>
								<div class="right">
										<?php
														if (\System\Roles::userCan('edit', 'client', false, $client_id)) {
														?>
										<input name="phones" type="tel" data-value="<?php echo $data2['phones']; ?>"
												value="<?php echo $data2['phones']; ?>" autocomplete="off">
										<?php
														} else {
															echo '<div class="text">' . $data2['phones'] . '</div>';
														}
														?>
								</div>
						</div>
						<div class="content_item" style="margin-bottom: 20px">
								<div class="left">
										<h4>E-mails:</h4>
								</div>
								<div class="right">
										<?php
														if (\System\Roles::userCan('edit', 'client', false, $client_id)) {
														?>
										<input name="mails" type="email" data-value="<?php echo $data2['mails']; ?>"
												value="<?php echo $data2['mails']; ?>" autocomplete="off">
										<?php
														} else {
															echo '<div class="text">' . $data2['mails'] . '</div>';
														}
														?>
								</div>
						</div>
					<?php } ?>

					<div class="content-info client_contacts" data-client_id="<?php echo $client_id; ?>" data-type="<?php echo $owner_type; ?>">
							<?php
									}
									forEach ($contacts as $contact) {
										if (isSet($contact[0]) && isSet($contact[0]['contPers_id']) && ($contact[0]['contPers_id'] == 0)) {
											$client_has_contacts = true;
											break;
										}
									}


									if (!$client_has_contacts) {
										?>
							<div class="contact-item">
									<div class="phones"></div>
									<div class="phones_group"></div>
									<?php
												if ($can_edit_client) {
												?>
									<a href="#" data-owner_type="<?php echo $owner_type; ?>" class="add-contacts-info "
											title="<?php echo ('add_contact_info'); ?>" data-id="0">+</a>
									<?php
												}
												?>
							</div>
							<?php
										}
										if ($contacts) {

											$data['image'] = '';

											forEach ($contacts as $contact) {
												$person_image = \Models\ChatBotsAccounts::getContactPersonImageLink(isSet($contact[0]['contPers_id']) ? $contact[0]['contPers_id'] : 0);
											?>

							<div class="contact-item <?php if (\System\Config::isPortalTechName('rio')) {
																										echo 'rio-contact-item';
																									} ?>">

									<?php if (isSet($contact[0]) && isSet($contact[0]['name']) && $contact[0]['name']) { ?>
									<div class="name">

											<img <?php echo (empty($person_image)) ? '' : ' class="chat_img__block"'; ?>
													src="<?php echo (empty($person_image)) ? '/assets/img/man-chat.jpg' : $person_image; ?>" alt="" />

											<div class="name-inner">

													<div class="contact-name">
															<h3><?php echo $contact[0]['name']; ?>
																	<?php
																		if ($can_edit_client && ($contact[0]['contPers_id'] ?? 0)) {
																		?>
																	<a href="#" class="contact_actions_btn editContact" data-item="<?php echo $client_id; ?>"
																			data-id="<?php echo $contact[0]['contPers_id']; ?>" title="Редактировать"
																			data-info="editContact"><i class="edit"></i></a>&nbsp;
																	<a href="#" class="contact_actions_btn" title="<?php echo ('delete'); ?>"
																			data-item="<?php echo $client_id; ?>" data-id="<?php echo $contact[0]['contPers_id']; ?>"
																			onclick="if (confirm('Действительно хотите удалить?')) { deleteContactPerson(<?php echo $contact[0]['contPers_id']; ?>, this); }"><i
																					class="delete"></i></a>
																	<?php } ?>
																	<?php if (!empty($contact[0]['contPerson_position'])) {
																			echo ' <span>(' . $contact[0]['contPerson_position'] . ')</span>';
																		} ?>
															</h3>

													</div>


													<?php
																//---------------------------------------------------------
																$chatbots_links = '';


																$platforms = \Models\ChatBotsBots::getClientPlatformsByContactPerson($contact[0]['contPers_id']??0);
																if (!empty($platforms)) {

																	forEach ($platforms as $platform) {

																		$icon = \Helpers\Html\Items::getSocialLogoTag($platform) . ' ' . $platform;

																		if (!empty($icon)) {
																			$chatbots_links .= '
																			<a class="platform-' . $platform . '" href="/console/bots/?open_chat=' . $contact[0]['contPers_id'] . '" target="_blank">' . $icon . '</a>
																		';
																		}
																		unset($icon);
																	}
																	unset($platform);
																}
																unset($platforms);
																//---------------------------------------------------------


																//---------------------------------------------------------
																if (!empty($chatbots_links)) {

																	echo '
																<div class="contact-messengers">
																	' . $chatbots_links . '
																</div>
															';
																}
																//---------------------------------------------------------
																?>

											</div>
									</div>

									<?php } ?>


									<div class="phones">

											<?php
											$phones_arr = [];
											$emails_arr = [];
											$skypes_arr = [];
											$other_arr = [];
											$fax_arr = [];
											$bank_card_arr = [];
											$facebook_arr = [];
											$instagram_arr = [];
											forEach ($contact as $key => $item) {
												if (isSet($item['tech_name'])) {
													$dat_key = 'tech_name';
												} else {
													$dat_key = 'type';
												}

												if (isSet($item['val'])) {
													if (isSet($item[$dat_key]) && $item[$dat_key] == 'phone') {
														$phones_arr[] = $item;
													} else if (isSet($item[$dat_key]) && $item[$dat_key] == 'fax') {
														$fax_arr[] = $item;
													} else if (isSet($item[$dat_key]) && $item[$dat_key] == 'email') {
														$emails_arr[] = $item;
													} else if (isSet($item[$dat_key]) && $item[$dat_key] == 'skype') {
														$skypes_arr[] = $item;
													} else if (isSet($item[$dat_key]) && $item[$dat_key] == 'bank_card') {
														$bank_card_arr[] = $item;
													} else if (isSet($item[$dat_key]) && $item[$dat_key] == 'facebook') {
														$facebook_arr[] = $item;
													} else if (isSet($item[$dat_key]) && $item[$dat_key] == 'instagram') {
														$instagram_arr[] = $item;
													} else {
														$item[$dat_key] = 'other';
														$other_arr[] = $item;
													}
												}
											}

											$contact = array_merge($phones_arr, $emails_arr, $skypes_arr, $other_arr, $fax_arr, $instagram_arr, $facebook_arr, $bank_card_arr);

											forEach ($contact as $item) {
												
												if (isSet($item['tech_name'])) {
													$dat_key = 'tech_name';
												}
												else {
													$dat_key = 'type';
												}
												
												if (isSet($item[$dat_key])) {
													
													$isMarkedForDeletion = ( isSet($item['isMarkedForDeletion']) && !empty($item['isMarkedForDeletion']) );
													
													
											?>
											<div class="phones_item">

												<span class="<?php echo \System\Config::isDomain(['crm.fosdyke.eu']) ? 'hidden' : ''?> phones_title">
													<?php echo ('contact_type_' . $item[$dat_key]); ?>
												</span>
												
												<div style="min-width:0">
													<div class="row">
													
														<span class="phones_wrapper <?php echo ( $isMarkedForDeletion ? 'isMarkedForDeletion' : '' ); ?>">
															
															<i class="icon <?php if ($item[$dat_key] == 'phone') {
																												echo ' phone';
																											} elseif ($item[$dat_key] == 'email') {
																												echo ' envelope';
																											} else {
																												echo $item[$dat_key];
																											} ?>"></i>
																<?php
																if ($item[$dat_key] == 'other') {
																	echo '<span class="fake_link">' . $item['val'] . '</span>';
																}
																else {
																	if(\System\Config::flagEnabled('show_telephony_panel')){
																		if ($item[$dat_key] == 'phone' || $item[$dat_key] == 'fax') { ?>
																			<a data-phone="<?php echo $item['val'] ?>" data-list="telephony_confirm" class="input-more universal" href="<?php echo $item['val'] ?>" data-page="1" data-search=""><?php echo $item['value_formated']; ?></a>
																		<?php 

																		} else{ ?>
																		<a href="<?php if ($item[$dat_key] == 'email') {
																								echo 'mailto:' . $item['val'];
																							} else {
																								echo '#';
																							} ?>"><?php echo $item['val']; ?></a>
																							<?php

																		}
																	} else{
																?>
																<a href="<?php if ($item[$dat_key] == 'phone' || $item[$dat_key] == 'fax') {
																							echo 'tel:' . $item['val'];
																						} else if ($item[$dat_key] == 'email') {
																							echo 'mailto:' . $item['val'];
																						} else {
																							echo '#';
																						} ?>"><?php echo $item['value_formated']; ?></a>
																<?php } ?>
																<?php if ($item[$dat_key] == 'phone') {

																?>
																<div style="<?php echo $item['isMessengerTelegram'] == 0 ? 'display:none;' : '' ?>"
																		class="icon-telegram icon-person"></div>
																<div style="<?php echo $item['isMessengerWhatsApp'] == 0 ? 'display:none;' : '' ?>"
																		class="icon-whatsapp icon-person"></div>
																<div style="<?php echo $item['isMessengerViber']    == 0 ? 'display:none;' : '' ?>"
																		class="icon-viber icon-person"></div>
																<?php } ?>
																<?php
																}
															?>
															
														</span>

														<?php
														if ($can_edit_client) {
															?>
															<div class="phones_buttons">
																	<a href="#" class="contact_actions_btn editContactInfo" title="Редактировать"
																			data-info="editContactInfo" data-owner_type="<?php echo $owner_type; ?>"
																			data-id="<?php echo $item['contact_id']; ?>"><i class="edit"></i></a>
																	
																	<?php
																	
																	if (!$isMarkedForDeletion) {
																		?>
																		&nbsp;
																		<a href="#" class="contact_actions_btn" title="Удалить"
																			onclick="if (confirm('Действительно хотите удалить?')) {deleteContactInfo(<?php echo $item['contact_id']; ?>, this);} ;"
																			data-id="<?php echo $item['contact_id']; ?>"><i class="delete"></i></a>
																		
																		<?php
																	}
																	
																	?>
																
															</div>
															<?php
															}
														?>
													</div>
													
													<?php if(!empty($item['comment'])){ ?>
														<span style="font-style:italic;"><?php echo $item['comment'] ?></span>
													<?php } ?>
													
												</div>
											</div>
											<?php
											}
										}
									?>
									</div>
									
									<div class="phones_group"></div>
									<?php
										if ($can_edit_client) {
										?>
										<a href="#" data-owner_type="<?php echo $owner_type; ?>" class="add-contacts-info"
											title="<?php echo ('add_contact_info'); ?>"
											data-id="<?php echo $item['contPers_id']??0; ?>">+</a>
										<?php
										}
									?>
							</div>

							<?php
											}
										}

										if (!$load_only_contacts_html) { ?>

					</div>

					<?php
						if (isSet($client_id) && $can_edit_client && $owner_type == 'client') {
					?>
					<div class="content-info"><a href="#" data-owner_type="<?php echo $owner_type; ?>" class="add-contact" data-info="addContact"
        		data-item="<?php echo $client_id; ?>"><i
            class="add-contact-icon"></i><?php echo ('add_contact_person'); ?></a></div>
					<?php
					}
				}
			}
		}
	}


	// html_functions.php - get_input_clear_html
	public static function getInputClear($value = '')
	{
		$html = '';
		
		return $html;
	}






}