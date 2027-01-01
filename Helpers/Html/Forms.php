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
			$tag = isset($params['not_label']) && $params['not_label'] ? 'div' : 'label';

			$html .= '<'. $tag .' class="' . (isset($params['class_label']) ? $params['class_label'] : '') . ' ' . ($params['disabled'] ? 'disabled' : '') . ' checkbox_input">';

				$html .= '<input class="qqq ' . $params['class'] . '" type="checkbox" data-value="' . $params['value'] . '"
					' . $data_attrs . '
						name="' . $params['key'] . '"
						' . ($params['disabled'] ? 'disabled="disabled"' : '') . '
						' . ($params['value'] ? 'checked="checked"' : '') . '>
				<div class="checkbox__check_mark"></div>
				<div class="tit '.$params['label_class'].'">' . $params['label'] . '</div>';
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

				$html .= '<option value="">'. $empty_text .'</option>';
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

						$style = self::getStyleColor($list, $params);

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


	// html_functions.php - get_input_clear_html
	public static function getInputClear($value = '')
	{
		$html = '';
		
		return $html;
	}

    public static function getStyleColor($list, $params = array())
    {
        $style = '';
        if(isset($params['key_color_bg']) && !empty($params['key_color_bg']) && isset($list[$params['key_color_bg']])){
            $style .= 'background: '.$list[$params['key_color_bg']] .';';
        }
        if(isset($params['key_color_text']) && !empty($params['key_color_text']) && isset($list[$params['key_color_text']])){
            $style .= 'color: '.$list[$params['key_color_text']] .';';
        }
        if(isset($params['key_color_bd']) && !empty($params['key_color_bd']) && isset($list[$params['key_color_bd']])){
            $style .= 'border-color: '.$list[$params['key_color_bd']] .';';
        }

        return $style;
    }

	/** Список <option> из справочника вида ключ => ['label' => подпись] */
	public static function optionsHtml(array $items, string $selected): string
	{
		$html = '';
		foreach ($items as $key => $item) {
			$html .= '<option value="' . htmlspecialchars($key) . '"' . ($key === $selected ? ' selected' : '') . '>' . htmlspecialchars($item['label']) . '</option>';
		}
		return $html;
	}

}
