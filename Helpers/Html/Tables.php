<?php

namespace Helpers\Html;

class Tables
{

    // html_functions.php - get_table_head_hidden_inputs
    public static function getHeadHiddenInputs($key, $head, $i, $params = array())
    {
        if (!isset($head['column_type']) || !$head['column_type']) {
            $head['column_type'] = 'text';
        }
        if (!isset($head['filter_name']) || !$head['filter_name']) {
            $head['filter_name'] = $key;
        }
        if (!isset($head['disable_filter'])) {
            $head['disable_filter'] = false;
        }

        $column_type = $head['column_type'];

        if (isset($_GET['f'][$head['filter_name']]) && !is_array($_GET['f'][$head['filter_name']])) {
            $value = $_GET['f'][$head['filter_name']];
        } elseif (isset($params['filters']['f'][$head['filter_name']]) && !is_array($params['filters']['f'][$head['filter_name']])) {
            $value = $params['filters']['f'][$head['filter_name']];
        } elseif (isset($params['f'][$head['filter_name']]) && !is_array($params['f'][$head['filter_name']])) {
            $value = $params['f'][$head['filter_name']];
        } else {
            $value = '';
        }
        $data_name = '';
        if ($value && $head['column_type'] == 'autocomplete') {
            if (in_array($head['filter_name'], array('poo_id', 'pol_id', 'pod_id', 'fd_id', 'addressCity', 'city_id'))) {
                $item = \Models\Cities::getFullInfo($value);
            } else if ($head['filter_name'] == 'org_id') {
                $item = \Models\Organizations::getShortInfo($value);
            } else if ($head['filter_name'] == 'legal_entity_id') {
                $item = \Models\LegalEntity::getShortInfo($value);
            } else if ($head['filter_name'] == 'box_id') {
                $item = \Models\Boxes::getShortInfo($value);
            } else if ($head['filter_name'] == 'container_type_id') {
                $item = \Models\ContainerTypes::getShortInfo($value);
            } else if (in_array($head['filter_name'], array('atp_id', 'contractor_id'))) {
                $item = \Models\Contractors::getShortInfo($value);
            } else if ($head['filter_name'] == 'truck_id') {
                $item = \Models\Transport\Trucks::getShortInfo($value);
            } else if ($head['filter_name'] == 'trailer_id') {
                $item = \Models\Transport\Trailers::getShortInfo($value);
            } else if ($head['filter_name'] == 'driver_id') {
                $item = \Models\Transport\Drivers::getShortInfo($value);
            } else {
                $item = array();
            }

            if ($item) {
                $data_name = $item['name'];
            }
        }


        $html = '';
        if (!$head['disable_filter']) {
            $html .= '<div class="hidden">';
            if ($column_type == 'text' || $column_type == 'autocomplete') {
                $html .= '<input  type="text" placeholder="" data-custom-id="' . ('1000' . $i) . '" class="filter_serialize " data-title="' . ($head['name'] ?? '') . '" data-name="' . $data_name . '" name="f[' . $head['filter_name'] . ']" value="' . $value . '">';
            }
            $html .= '</div>';
        }
        $html .= '<input class="order" type="hidden" value="' . $i . '" name="column[' . $key . '][order]">';

        $html .= \Helpers\Html\Forms::getEditField([
            'value' => (isset($head['show_column']) && $head['show_column']) || (!isset($head['show_column'])) ? 1 : 0,
            'key'   => 'column[' . $key . '][show_column]',
            'type'  => 'checkbox',
            'class_label' => 'width-100',
            'label' => $head['name'] ?? '',
        ]);


        $html .= '<input class="width" type="hidden" name="column[' . $key . '][width]" value="' . ((isset($head['width']) && $head['width']) ? $head['width'] : '') . '">';
        return $html;
    }

    public static function get_group_actions_html($data){

        $html = '
        <td class="group_actions">
            <div class="column_wrapper">'.
                \Helpers\Html\Forms::getEditField([
                    'value' => 0,
                    'key'   => '',
                    'type'  => 'checkbox',
                    'class'    => 'group_actions_input',
                ]).
                // <input type="checkbox" class="group_actions_input" />
            '</div>
            <div class="group_actions_menu hide">
                <div class="flex-shrink">Выбрано записей: <span class="number"></span>.</div>';

                
                $lest_primary = [];

                $html .= '<div class="group_actions_menu_select">
                    <div>
                        <select class="select" data-table_name="'. (isset($data[0]['table_name']) ? $data[0]['table_name'] : 'none') .'">
                            <option value="">'. ('choose_an_action') .'</option>';
                            foreach($data as $item){
                                $is_primary = isset($item['is_priority']) && $item['is_priority'] == 1;
                                $html .= '<option class="'. ($is_primary ? 'hidden' : '') .'" data-tech="'. $item['id'] .'" value="'. $item['id'] .'">'. $item['name'] .'</option>';
                                if($is_primary){
                                    $lest_primary[] = $item;
                                }
                            }
                        $html .= '</select>
                    </div>';
                    if(!empty($lest_primary)){

                        $html .= '<div class="group_actions_menu_select__btn" data-table_name="'. (isset($data[0]['table_name']) ? $data[0]['table_name'] : 'none') .'">';
                            foreach($lest_primary as $item){
                                if(isset($item['filter_template'])){
                                    $html .= '<div class="input-wrapper autocomplete-wrapper autocomplete_btn_style group_actions_menu_input">
                                        <div class="input-container" style="width:auto">
                                        
                                            <input data-action="" data-id="" class="autocomplete select_template--js hidden" placeholder="..." type="text" autocomplete="off" value="">
                                            
                                            <input class="autocomplete_hidden" value="" data-value="" data-custom-id="" data-name="" name="" type="hidden">
                                                
                                            <div class="input-actions">
                                                <span data-base_type="'. $item['filter_template'] .'" class="input-more universal  " data-search="" data-page="1" data-list_for_containers="1" data-list="universal_templates">
                                                    <i class="icon icon-template"></i>'. $item['name'] .'
                                                </span>
                                            </div>
                                        </div>
                                    </div>';
            
                                } else{
                                    $html .= '<a href="#" data-tech="'. $item['id'] .'" value="'. $item['id'] .'">'. $item['name'] .'</a>';
                                }
                            }
                        $html .= '</div>';
                    } 
                $html .= '</div>';
                


            $html .= '</div>
        </td>';

        return $html;

    }

    // html_functions.php - get_table_head
    public static function getHead($thead_th, $params = array(), $actions_select = array())
    {
        if (isset($params['filters']) && isset($params['filters']['s'])) {
            $params['s'] = $params['filters']['s'];
        }
        if (!isset($params['s']) && isset($_GET['s'])) {
            $params['s'] = $_GET['s'];
        }


        $sort = $params['s'] ?? array();
        if ($sort) {
            $sort_keys = array_keys($sort);
        }
        $sort_key = $sort_keys[0] ?? '';

        $i = 0;

        $html = '<tr class="'. (isset($params['f']['disabled_sortable']) && $params['f']['disabled_sortable'] ? '' : 'sortable_tr') .'">';

        if (isset($actions_select) && !empty($actions_select)){
            $html .= self::get_group_actions_html($actions_select);
        }

        foreach ($thead_th as $key => $value) {
            if (isset($value['default_sort']) && $value['default_sort'] && !$sort) {
                $sort_key = $key;
                $sort[$sort_key] = $value['default_sort'];
            }

            if (isset($value['disabled_sort']) && $value['disabled_sort']) {
                $disabled_sort = true;
            } else {
                $disabled_sort = false;
            }


            $html .= '
			<td 
				class="drag_td ' . ($key == $sort_key ? ' active ' : '') . ($disabled_sort ? ' disabled_sort ' : '') . '" '
                . (isset($value['default_sort']) && $value['default_sort'] ? ' data-default_sort="' . $value['default_sort'] . '"' : '')
                . ' data-name="' . $key . '" 
                data-sort="' . ($key == $sort_key && isset($sort[$sort_key]) ? $sort[$sort_key] : '') . '" ' . (isset($value['width']) ? ' 
				style="width: ' . $value['width'] . 'px"' : '') . '
			>
                <div class="column_wrapper">
                    <div class="column_span">' . ($value['name'] ?? '') . '
                        <div class="arrow_container">
                            <div class="arrow arrow_up"></div>
                            <div class="arrow arrow_down"></div>
                        </div>
                    </div>
                </div>
                <span class="drag"></span>'
                . self::getHeadHiddenInputs($key, $value, $i, $params) .
                '</td>';
            $i++;
        }

        $html .= '</tr>';

        return str_replace(array("\n","\r","\t"),'',$html);
    }




    // html_functions.php - get_table_rows
    public static function getRows($params, $columns, $columns_params)
    {

        $html = '';
        if (!isset($params['mode'])) {
            $params['mode'] = 'single_row';
        }

        if (!isset($params['class'])) {
            $params['class'] = '';
        }
        if (!isset($params['can_edit'])) {
            $params['can_edit'] = '';
        }
        if (!isset($params['data_action'])) {
            $params['data_action'] = '';
        }
		
		
		
        $date_keys     = (array)($params['date_keys']??[]);
        $datetime_keys = (array)($params['datetime_keys']??[]);
        $checkbox_keys = (array)($params['checkbox_keys']??[]);
        
		
		
		
        $bg_color = '';
        if (isset($params['tr_bg-color']) && !empty($params['tr_bg-color'])) {
            $bg_color = 'style = "' . $params['tr_bg-color'] . '"';
        }

        $tr_attrs = '';
        $fixed_column = 0;
        if (isset($params['tr_attrs'])) {
            foreach ($params['tr_attrs'] as $key => $tr_attr) {
                if ($key == 'data-fixed_column'){
                    $fixed_column = $tr_attr;
                }
                $tr_attrs .= ' ' . $key . '="' . $tr_attr . '"';
            }
        }
        $clean_columns = $params['clean_columns'] ?? $columns;

        if ($params['mode'] == 'single_row') {

            $html .= '<tr ' . $bg_color . ' ' . $tr_attrs . ' data-action="' . $params['data_action'] . '" class="' . $params['class'] . ' ' . ($params['can_edit'] ? 'tr-edit edit-in-list' : '') . '" data-item="' . ($params['data_item'] ?? '') . '">';


            if (isset($params['actions_select']) && $params['actions_select']){
                $style_td = '';
                if(isset($params['color_fixed_td']) && !empty($params['color_fixed_td'])){
                    if(isset($columns[$params['color_fixed_td']['colorBG']]) && isset($columns[$params['color_fixed_td']['colorText']])){
                        $style_td .= 'background:'. $columns[$params['color_fixed_td']['colorBG']] .' !important;color:' .$columns[$params['color_fixed_td']['colorText']]. ';';
                    }
                }
                $html .= '
                    <td style="'. $style_td .'" class="group_actions '. ($fixed_column > 0 ? 'fixed_column' : '') .' group_actions--simple">
                         <div class="column_wrapper">'.
                            \Helpers\Html\Forms::getEditField([
                                'value' => 0,
                                'key'   => '',
                                'type'  => 'checkbox',
                                'class'    => 'group_actions_input',
                            ]).
                            // <input type="checkbox" class="group_actions_input" />
                        '</div>
                    </td>
				';
            }
			
            $i = 0;
            foreach ($columns_params as $key => $column_params) {
                
				$i++;
				
				
				
                if (!isset($columns[$key]) || !$columns[$key] || $columns[$key] == '0000-00-00 00:00:00' || $columns[$key] == '0000-00-00') {
                    $columns[$key] = '';
                }
                if (!isset($column_params['class_td'])) {
                    $column_params['class_td'] = '';
                }

                if (isset($params['autofill_columns'])) {
                    
					$no_edit_keys = ($params['no_edit_keys']??[]);

                    $edit_html = '';

					
					if (in_array($key, $datetime_keys)) {
						$columns[$key] = \Helpers\Processing\Dates::formatDateFromDb($columns[$key], DATETIME_FORMAT);
					}
					else if (in_array($key, $date_keys)) 
                    {
                        $columns[$key] = \Helpers\Processing\Dates::formatDateFromDb($columns[$key], DATE_FORMAT);
					}
					else if (in_array($key, $checkbox_keys)) {
						if ($columns[$key] && ($columns[$key] != EMPTY_COLUMN)) {
							$columns[$key] = CHECKBOX_ICON;
						}
					}
					
                    if (isset($params['edit_field']) && $params['edit_field'] && $params['can_edit']) {
                        
						$edit_field = isset($params['edit_field'][$key]) ? $params['edit_field'][$key] : $columns[$key];
	
                        //edit_html
                        $edit_html .= '<div class="edit">';
                        $edit_html .= $edit_field;
                        $edit_html .= '</div>';
                    }
					else {
                        $no_edit_keys[] = $key;
                    }
					
                    $td_value = $columns[$key];
					
                    $td_value = '<div class="select-style '. ($params['can_edit'] ? 'hidden' : '') .' ' . (in_array($key, $no_edit_keys) ? 'no-edit' : '') . '">' . (!$td_value ? EMPTY_COLUMN : $td_value) . '</div>' . $edit_html;
                }
				else {
                    $td_value = (!$columns[$key] ? EMPTY_COLUMN : $columns[$key]);
                }
				
				

				
                if (isset($column_params['disable_filter_menu']) && $column_params['disable_filter_menu']) {
                    $column_params['class_td'] .= ' disable_filter_menu';
                }
                if ($fixed_column >= $i){
                    $column_params['class_td'] .= ' fixed_column';
                    if ($fixed_column == $i){
                        $column_params['class_td'] .= ' fixed_column--last';
                    }
                }

                $data_value = '';
                if (isset($column_params['td_value'], $clean_columns[$column_params['td_value']])) {
                    //po0_id
                    $data_value = $clean_columns[$column_params['td_value']];
                }
				else {
                    if (isset($clean_columns[$key])) {
                        $data_value = trim(strip_tags($clean_columns[$key]));
                    }
                }
				
				
				
				
                $data_value_name = '';
                if (isset($column_params['td_value_name'], $clean_columns[$column_params['td_value_name']])) {
                    $data_value_name = strip_tags($clean_columns[$column_params['td_value_name']]);
                }
				
                $style_td = isset($column_params['width']) ? ('width:' . $column_params['width'] . 'px; min-width: ' . $column_params['width'] . 'px;') : '';

                if ($fixed_column >= $i && isset($params['color_fixed_td']) && !empty($params['color_fixed_td'])){
                    if(isset($columns[$params['color_fixed_td']['colorBG']]) && isset($columns[$params['color_fixed_td']['colorText']])){
                        $style_td .= 'background:'. $columns[$params['color_fixed_td']['colorBG']] .' !important;color:' .$columns[$params['color_fixed_td']['colorText']]. ';';
                    }
                }
				else if(isset($column_params['color_td']) && !empty($column_params['color_td'])){
                    if(isset($columns[$column_params['color_td']['colorBG']]) && isset($columns[$column_params['color_td']['colorText']])){
                        $style_td .= 'background:'. $columns[$column_params['color_td']['colorBG']] .';color:' .$columns[$column_params['color_td']['colorText']]. ';';
                    }
                }
				
				
                $html .= '
					<td 
					   data-name="' . $key . '" 
                       '. (isset($column_params['column_type']) && !empty($column_params['column_type']) ? 'data-type="' . $column_params['column_type'] . '"' : '' ) .'
                       '. (!empty($data_value_name) ? 'data-value_name="' . $data_value_name . '"' : '' ) .'
                       '. (!empty($data_value) ? 'data-value="' . $data_value . '"' : '' ) .'
					   data-filter_name="' . ($column_params['filter_name'] ?? $key) . '" 
					   data-filter_name_dual="' . ($column_params['filter_name_dual'] ?? $key) . '"
					   class="' . $column_params['class_td'] . '"
					   style="' . $style_td . '" 
					>'. $td_value .'
				    </td>
				';
				
            }

            $html .= '</tr>';
        }

        return str_replace(array("\n","\r","\t"),'',$html);
    }







    // html_functions.php - create_fast_filters
    public static function getFastFilters($fast_filters)
    {
        $html = '';
        foreach ($fast_filters as $fast_filter) {
            $html .= '<li class="' . (isset($fast_filter['class']) ? $fast_filter['class'] : '') . '" data-fast_filter_name="' . ($fast_filter['fast_filter_name'] ?? $fast_filter['target']) . '" data-target="' . $fast_filter['target'] . '">' . $fast_filter['name'] . ' <span></span></li>';
        }
        return $html;
    }

    // html_functions.php - create_filter_html_new
    public static function getFiltersBlock(array $filters_data, $active_filters, $is_scroll = true)
    {
        $html = '';

        if (isset($active_filters['f'])) {
            $active_filters = $active_filters['f'];
        }


        if (!empty($filters_data)) {

            $html = ' <div class="filters-cont '. ($is_scroll ? 'overlayscrollbars_y' : '' ) .'">';

            $filter_id = 1;
			
            foreach ($filters_data as $filter_data) {

                $filter_name = (isset($filter_data['filter_name']) ? $filter_data['filter_name'] : '-');
                $title       = (isset($filter_data['title'])       ? $filter_data['title']       : '-');
                $filter_type = (isset($filter_data['filter_type']) ? $filter_data['filter_type'] : '-');
                $placeholder = (isset($filter_data['placeholder']) ? $filter_data['placeholder'] : '...');


                if (!isset($filter_data['action'])) {
                    $filter_data['action'] = '';
                }
                if (!isset($filter_data['hidden'])) {
                    $filter_data['hidden'] = '';
                }
                if (!isset($filter_data['info'])) {
                    $filter_data['info'] = '';
                }
                $input_class = isset($filter_data['input_class']) ? $filter_data['input_class'] : '';

                $additional_title = '';
                if (isset($filter_data['columns'])) {
                    if ($filter_data['columns'] == 3){
                        if ($filter_data['column'] == 1) {
                            $html .= '<div class="row justify-content-end">';
                        }
                    }
					else{
                        if ($filter_data['column'] == 1) {
                            $html .= '<div class="big_filter_row">';
                        }
                    }
                }
				
				
				//-----------------------------------------------
				// filter_type
				//-----------------------------------------------
                if ($filter_type == 'checkbox') {

                    $filters = isset($filter_data['options']) && !empty($filter_data['options']) ? $filter_data['options'] : [];

                    if (isset($filters[0]) && isset($filters[0]['id'])) {
                        $filters = \Helpers\Processing\Arrays::setIdAsKey($filters);
                    }

                    if (($filter_name != '-') && isset($active_filters[$filter_name]) && \Helpers\Processing\Variables::notEmpty($active_filters[$filter_name])) {

                        $active_filters[$filter_name] = \Helpers\Processing\Arrays::getArrayWithIDs($active_filters[$filter_name]);
						
                        $i = 0;
                        foreach ($active_filters[$filter_name] as $active_filter_id) {
                            if (isset($filters[$active_filter_id])) {
                                
								if ($i > 2) {
                                    $additional_title .= ' ...';
                                    break;
                                }
								
                                if ($additional_title) {
                                    $additional_title .= ', ' . (isset($filters[$active_filter_id]['name']) ? $filters[$active_filter_id]['name'] : $filters[$active_filter_id]);
                                }
								else {
                                    
									if ( !empty($placeholder) && ($placeholder != '...') ) {
										$additional_title .= ': ';
									}
									$additional_title .= (isset($filters[$active_filter_id]['name']) ? $filters[$active_filter_id]['name'] : $filters[$active_filter_id]);
									
                                }
								
                                $i++;
								
                            }
                        }
                    }
					else {
                        $active_filters[$filter_name] = [];
                    }

  
                    $html .= '<div class="filter-row my-checkbox-row filter-row__flex append-clear ' . (isset($active_filters[$filter_name]) && !empty($active_filters[$filter_name]) ? 'active' : '') . ' ' . $input_class . '">';
                    
					if (!empty($title)) {
						$html .= '<div class="select_list__title">'. $title .'</div>';
					}
					
                    $html .= '<div class="my-checkbox-cont">';
                    $html .= '<div class="filter-label" data-type="select"><span class="label"  data-title="' . $title . '" >' . $placeholder . $additional_title . '</span> <div class="arrow"></div></div>';

                    $html .= '<div class="my-checkboxes '. $filter_name .' ' . (isset($filter_data['opened']) && $filter_data['opened'] ? 'active' : '') . '">';

                    if (count($filters) > 15){
                        $html .= '<div class="data_select_checkbox_search">' . \Helpers\Html\Forms::getEditField([
                            'value' => '',
                            'type'  => 'text',
                            'placeholder' => ('search'),
                            'class' => 'search_checkbox'
                        ]) . '</div>';
                    }
                    $html .= '<div class="overlayscrollbars_y">';

                    $html .= '<div class="' . (isset($filter_data['hide_all_checkbox']) && $filter_data['hide_all_checkbox'] ? 'hidden' : '') . '">'.
                        \Helpers\Html\Forms::getEditField([
                            'value' => 0,
                            'key'   => '',
                            'type'  => 'checkbox',
                            'class'    => 'check-all',
                            'label' => ('choose_all'),
                        ]).
                        // <label><input class="check-all"  type="checkbox" ' . ' value=""><span>' . ('choose_all') . '</span></label>
                        '</div>';
                    $i = 1;
 
                    foreach ($filters as $key => $filter) {
                        $filter_id++;
                        $html .= '
                        <div class="checkbox__block">'.
                         \Helpers\Html\Forms::getEditField([
                            'value' =>  isset($active_filters[$filter_name]) && 
                                        in_array(
                                            isset($filter['id']) ? 
                                                $filter['id'] : 
                                                $key, 
                                            $active_filters[$filter_name]
                                        ) ? 1 : 0,
                            'key'   => 'f[' . $filter_name . '][]',
                            'type'  => 'checkbox',
                            'class'    => 'filter_serialize checkbox-input',
                            'label' => (isset($filter['name']) ? $filter['name'] : (is_array($filter) ? '-' : $filter)),
                            'data-attrs' => [
                                'data-custom-id' => $filter_id,
                                'data-title' => $title,
                                'data-name' => (isset($filter['name']) ? $filter['name'] : (is_array($filter) ? '0' : $filter)),
                                'value' => isset($filter['id']) ? $filter['id'] : $key
                            ]
                        ]).
                        '</div>';
                        $i++;
                    }
                    $html .= '</div>';
                    $html .= '</div>';
                    $html .= '</div>';
                    $html .= '</div>';
                }
				
				else if ($filter_type == 'checkbox_multilevel_for_options') {
                    
					$filters = $filter_data['options'];

                    if ( isset($active_filters[$filter_name]) && ( is_string($active_filters[$filter_name]) || is_int($active_filters[$filter_name]) ) ){
                        $active_filters[$filter_name] = explode(',', $active_filters[$filter_name]);
                    }
          
                    $additional_title .= $title;
                    if (($filter_name != '-') && isset($active_filters[$filter_name]) && \Helpers\Processing\Variables::notEmpty($active_filters[$filter_name])) {

                        $active_filters[$filter_name] = \Helpers\Processing\Arrays::getArrayWithIDs($active_filters[$filter_name]);
						

                        
                   
                        $i = 0;
                        $additional_title .= ': ';
                        foreach ($active_filters[$filter_name] as $active_filter_id) {
                            $name = self::findNameById($filters, $active_filter_id);
                            if(!is_null($name)){
                                if ($i > 2) {
                                    $additional_title .= ' ...';
                                    break;
                                }
                                if($i > 0){
                                    $additional_title .= ', ';
                                }
                                $additional_title .= $name;
                                $i++;
                            }
                        }
                    }
					else {
                        $active_filters[$filter_name] = [];
                    }



                    $html .= '<div class="filter-row my-checkbox-row filter-row__flex append-clear ' . (isset($active_filters[$filter_name]) ? 'active' : '') . ' ' . $input_class . '">';
                    
					if (!empty($title)) {
						$html .= '<div class="select_list__title">'. $title .'</div>';
					}
					
                    $html .= '<div class="my-checkbox-cont">';
                    $html .= '<div class="filter-label" data-type="select"><span class="label"  data-title="' . $title . '" >'. $additional_title .'</span> <div class="arrow"></div></div>';

                    $html .= '<div class="my-checkboxes ' . (isset($filter_data['opened']) && $filter_data['opened'] ? 'active' : '') . '">';



                    $html .= '<div class="' . (isset($filter_data['hide_all_checkbox']) && $filter_data['hide_all_checkbox'] ? 'hidden' : '') . '">'.
                        \Helpers\Html\Forms::getEditField([
                            'value' => 0,
                            'key'   => '',
                            'type'  => 'checkbox',
                            'class'    => 'check-all',
                            'label' => ('choose_all'),
                        ]).
                        // <label><input class="check-all"  type="checkbox" ' . ' value=""><span>' . ('choose_all') . '</span></label>
                    '</div>';

                    $without_title_name = '';
                    if(isset($filter_data['without_title_name'])){
                        $without_title_name = $filter_data['without_title_name'];
                    } else{
                        $without_title_name = ('without'). ' ' . $title . ( \System\Lang::getCurrentLang() == 'ru' ? 'а' : '' );
                    }
                    $html .= '
							<div class="checkbox__block">'.
                                \Helpers\Html\Forms::getEditField([
                                    'value' => isset($active_filters[$filter_name]) && in_array(0, $active_filters[$filter_name]) ? 1 : 0,
                                    'key'   => 'f[' . $filter_name . '][]',
                                    'type'  => 'checkbox',
                                    'class'    => 'filter_serialize checkbox-input',
                                    'label' => $without_title_name,
                                    'data-attrs' => [
                                        'data-custom-id' => 1,
                                        'data-title' => $title,
                                        'data-name' => $without_title_name,
                                        'value' => 0
                                    ]
                                ]).
							'</div>
						';

            



                    foreach ($filters as $key => $item) {
                        
                        $html .= '
						<div class="m-t-5">'.
                            \Helpers\Html\Forms::getEditField([
                                'value' => isset($active_filters[$filter_name]) && in_array(isset($item['id']) ? $item['id'] : $key, $active_filters[$filter_name]) ? 1 : 0,
                                'key'   => 'f[' . $filter_name . '][]',
                                'type'  => 'checkbox',
                                'class'    => 'filter_serialize checkbox-input check-group',
                                'class_label' => (isset($item['options']) && !empty($item['options']) ? 'checkbox_multilevel_for_options--js fw-bold' : ''),
                                'label' => (isset($item['name']) ? $item['name'] : $item),
                                'data-attrs' => [
                                    'data-custom-id' => $filter_id,
                                    'data-title' => $title,
                                    'data-name' => (isset($item['name']) ? $item['name'] : $item),
                                    'value' => isset($item['id']) ? $item['id'] : 0
                                ]
                            ]);


                        if (isset($item['options']) && !empty($item['options'])){
                            foreach ($item['options'] as $key => $filter)
                            {
                                $filter_id++;

                                $class_name = '';
                                if ((isset($filter['archive']) && (int) $filter['archive'] == 1) && (isset($active_filters['show_archive']) && (int) $active_filters['show_archive'] < 1)){
                                    $class_name = 'hidden';
                                }

                                $html .= '
								
									<div data-archive="' . (isset($filter['archive']) ? $filter['archive'] : '') . '" class="checkbox__block checkbox__block--left ' . $class_name . '">'.
                                        \Helpers\Html\Forms::getEditField([
                                            'value' => isset($active_filters[$filter_name]) && in_array(isset($filter['id']) ? $filter['id'] : $key, $active_filters[$filter_name]) ? 1 : 0,
                                            'key'   => 'f[' . $filter_name . '][]',
                                            'type'  => 'checkbox',
                                            'class'    => 'filter_serialize checkbox-input',
                                            'label' => (isset($filter['name']) ? $filter['name'] : $filter),
                                            'data-attrs' => [
                                                'data-custom-id' => $filter_id,
                                                'data-title' => $title,
                                                'data-name' => (isset($filter['name']) ? $filter['name'] : $filter),
                                                'value' => isset($filter['id']) ? $filter['id'] : 0
                                            ]
                                        ]).
									'</div>
									
                                ';
                            }
                        }

                        $html .= '</div>';
                    }

                    $html .= '</div>';
                    $html .= '</div>';
                    $html .= '</div>';
                }

                else if ($filter_type == 'checkbox_multilevel') {

                    $filters = $filter_data['options'];

                    if (($filter_name != '-') && isset($active_filters[$filter_name]) && \Helpers\Processing\Variables::notEmpty($active_filters[$filter_name])) {
						
                        $active_filters[$filter_name] = \Helpers\Processing\Arrays::getArrayWithIDs($active_filters[$filter_name]);
						
                        $i = 0;
						


						$with_departments = \System\Config::isPortalTechName('itl');


                        foreach ($active_filters[$filter_name] as $active_filter_id) {
                            
							if ($filter_name == 'team_user') {
								
								// options
								// options_checkbox
							}
							
							
							
							foreach ($filters as $managers) {
								
                                foreach ($managers as $manager) {
                                    if ($manager['id'] == $active_filter_id) {
                                        
										if ($i > 2) {
                                            $additional_title .= ' ...';
                                            break;
                                        }
										
                                        if ($additional_title) {
                                            $additional_title .= ', ' . $manager['name'];
                                        }
										else {
                                            $additional_title .= ': ' . $manager['name'];
                                        }
										
                                        $i++;
                                    }
                                }
								
                            }
                        }
                    }


                    $html .= '<div class="filter-row my-checkbox-row filter-row__flex append-clear ' . (isset($active_filters[$filter_name]) ? 'active' : '') . ' ' . $input_class . '">';
                    $html .= '<div class="select_list__title">'. $title .'</div>';
                    $html .= '<div class="my-checkbox-cont">';
                    $html .= '<div class="filter-label" data-type="select"><span class="label"  data-title="' . $title . '" >' . $title . $additional_title . '</span> <div class="arrow"></div></div>';

                    $html .= '<div class="my-checkboxes ' . (isset($filter_data['opened']) && $filter_data['opened'] ? 'active' : '') . '">';

                    $num = 0;
                    foreach ($filters as $key => $manager) {
                        $num = $num + count($manager);
                    }
                    if ($num > 15){
                        $html .= '<div class="data_select_checkbox_search">' . \Helpers\Html\Forms::getEditField([
                            'value' => '',
                            'type'  => 'text',
                            'placeholder' => ('search'),
                        ]) . '</div>';
                    }
                    unset($num);


                    $html .= '<div class="' . (isset($filter_data['hide_all_checkbox']) && $filter_data['hide_all_checkbox'] ? 'hidden' : '') . '">'.
                        \Helpers\Html\Forms::getEditField([
                            'value' => 0,
                            'key'   => '',
                            'type'  => 'checkbox',
                            'class'    => 'check-all',
                            'label' => ('choose_all'),
                        ]).
                        // <label><input class="check-all"  type="checkbox" ' . ' value=""><span>' . ('choose_all') . '</span></label>
                    '</div>';

                    $title_not_owner = isset($filter_data['title_not_owner']) ? $filter_data['title_not_owner'] : $title;
                    $html .= '
							<div class="checkbox__block">'.
                            \Helpers\Html\Forms::getEditField([
                                'value' => isset($active_filters[$filter_name]) && in_array(0, $active_filters[$filter_name]) ? 1 : 0,
                                'key'   => 'f[' . $filter_name . '][]',
                                'type'  => 'checkbox',
                                'class'    => 'filter_serialize checkbox-input',
                                'label' => $title_not_owner,
                                'data-attrs' => [
                                    'data-custom-id' => 1,
                                    'data-title' => $title,
                                    'data-name' => $title_not_owner,
                                    'value' => 0
                                ]
                            ]).
							'</div>
						';


                    foreach ($filters as $key => $manager) {
                        $html .= '
						<div class="checkbox__multilevel">'.
                            \Helpers\Html\Forms::getEditField([
                                'value' => 0,
                                'key'   => '',
                                'type'  => 'checkbox',
                                'class'    => 'check-group',
                                'class_label' => 'checkbox__multilevel_head checkbox_multilevel_for_options--js fw-bold',
                                'label' => $key,
                            ]);


                        foreach ($manager as $filter) {

                            $filter_id++;

                            $class_name = '';
                            if ((isset($filter['archive']) && (int)$filter['archive'] == 1) && (isset($active_filters['show_archive']) && (int)$active_filters['show_archive'] < 1)) {
                                $class_name = 'hidden';
                            }


                            $html .= '
									<div data-archive="' . (isset($filter['archive']) ? $filter['archive'] : '') . '" class="checkbox__block ' . $class_name . '">'.
                                        \Helpers\Html\Forms::getEditField([
                                            'value' => isset($active_filters[$filter_name]) && in_array($filter['id'], $active_filters[$filter_name]) ? 1 : 0,
                                            'key'   => 'f[' . $filter_name . '][]',
                                            'type'  => 'checkbox',
                                            'class'    => 'filter_serialize checkbox-input',
                                            'label' => (isset($filter['name']) ? $filter['name'] : $filter),
                                            'data-attrs' => [
                                                'data-custom-id' => $filter_id,
                                                'data-title' => $title,
                                                'data-name' => (isset($filter['name']) ? $filter['name'] : $filter),
                                                'value' => isset($filter['id']) ? $filter['id'] : 0
                                            ]
                                        ]).
									'</div>
								';
                        }

                        $html .= '</div>';
                    }
                    
					$html .= '</div>';
                    $html .= '</div>';
                    $html .= '</div>';
                }
				
				else if ($filter_type == 'simple_checkbox') {
                    $filter_id++;
                    $html .= '<div class="filter-row ' . (isset($filter_data['class']) ? $filter_data['class'] : '') . ' ' . (isset($filter_data['active-filters']) && $filter_data['active-filters'] ? '' : 'is-active') . '" style="'. (isset($filter_data['columns']) && ($filter_data['column'] == 2 || $filter_data['column'] == 3) ? 'margin-left:10px' : '') .'">';
                    $html .= \Helpers\Html\Forms::getEditField([
                        'value' => isset($active_filters[$filter_name]) && $active_filters[$filter_name] ? 1 : 0,
                        'key'   => 'f[' . $filter_name . ']',
                        'type'  => 'checkbox',
                        'class'    => 'filter_serialize simple_checkbox',
                        'label' => $title,
                        'data-attrs' => [
                            'data-custom-id' => $filter_id,
                            'data-title' => $title,
                            'data-name' => isset($filter_data['name']) ? $filter_data['name'] : 'fast_filter',
                            'value' => 1
                        ]
                    ]);
                    $html .= '</div>';
                }
				
				else if ($filter_type == 'text') {
                    $html .= '<div class="filter-row append-clear filter-row__flex ' . (isset($active_filters[$filter_name]) && $active_filters[$filter_name] ? 'active' : '') . '">';
                    if (!empty($title)) {
						$html .= '<div class="select_list__title">'. $title .'</div>';
					}
                    $html .= '  <input data-voice="on" placeholder="' . $placeholder . '" type="text" data-custom-id="' . $filter_id . '" class="filter_serialize ' . $input_class . '" data-title="' . $title . '" data-name="" name="f[' . $filter_name . ']" value="' . (isset($active_filters[$filter_name]) ? $active_filters[$filter_name] : '') . '">';
                    $html .= '</div>';
                }
                
				else if ($filter_type == 'custom_html') {
                    $html .= '<div class="filter-row append-clear filter-row__flex>';
                    $html .= '<div class="select_list__title">' . (isset($filter_data['custom_html']) ? $filter_data['custom_html'] : '') . '</div>';
                    $html .= '</div>';
                }
				
				else if ($filter_type == 'hidden') {
                    
                    
                    if(isset($filter_data['filter_name_key'])){
                        $filter_name_hidden = 'f[' . $filter_data['filter_name_group'] . '][' . $filter_data['filter_name_key'] . ']';
                        $value_hidden = (isset($active_filters[$filter_data['filter_name_group']][$filter_data['filter_name_key']]) ? $active_filters[$filter_data['filter_name_group']][$filter_data['filter_name_key']] : '');
                    } else{
                        $filter_name_hidden = 'f[' . $filter_name . ']';
                        $value_hidden = (isset($active_filters[$filter_name]) ? $active_filters[$filter_name] : '');
                    }
                    
                    $html .= '
						<div>
							<input 
								type="hidden" 
								' . (isset($filter_data['data-pair']) ? 'data-pair="f[' . $filter_data['data-pair'] . ']"' : '') . ' 
								placeholder="' . $title . '" 
								data-custom-id="' . $filter_id . '" 
								class="' . (isset($filter_data['hide_tab']) && $filter_data['hide_tab'] ? '' : 'filter_serialize') . ' ' . $filter_name . '" 
								data-title="' . $title . '" 
								data-name="' . (isset($filter_data['fast_filter']) && $filter_data['fast_filter'] ? 'fast_filter' : '') . '" 
								name="' . $filter_name_hidden . '" 
								value="' . $value_hidden . '"
							 />
						</div>
						';
                }
				
				else if ($filter_type == 'data_select_date') {

                    $date1 = '';
                    $date2 = '';
                    $dateFin = '';

                    $select = (array)($filter_data['options']??[]);
                    if ($select) {
                        $select = \Helpers\Processing\Arrays::setIdAsKey($select);
                    }

                    if (isset($active_filters)) {
                        foreach ($active_filters as $key => $item) {
                            foreach ($select as $option) {
                                if (mb_substr($key, 0, mb_strrpos($key, '_')) == $option['id']) {
                                    $filter_name = mb_substr($key, 0, mb_strrpos($key, '_'));
                                    $filter_data['title_from'] = ($option['name'] . ' ' . $filter_data['title_from_single']);
                                    if (substr($key, strrpos($key, '_') + 1) == 'from') {
                                        $date1 = $item;
                                    } else if (substr($key, strrpos($key, '_') + 1) == 'to') {
                                        $date2 = $item;
                                    }
                                }
                            }
                        }
                    }

                    
                    if (!empty($date1) && empty($date2)) {
                        $date2 = $date1;
                    }
					else if (!empty($date1) && !empty($date2)) 
                    {
                        $dateFin = \Helpers\Processing\Dates::formatDateFromDb($date1, 'd.m.Y') . '-' . \Helpers\Processing\Dates::formatDateFromDb($date2, 'd.m.Y');
                    }


                    //html
                    $html .= '<div class="filter-row select_list filter-row__flex ' . (isset($filter_data['class']) ? $filter_data['class'] : '') . ' '. (isset($select) && count($select) < 2 ? 'select_type_none' : '') .' select_list--date ' . (empty($dateFin) ? '' : 'active') . '">';

                    //label
                    if (!empty($title)) {
						$html .= '<div class="select_list__title">'. $title .'</div>';
					}
					
                    //select
                    $html .= '<select class="filters_select_dual" data-title="' . (isset($filter_data['title_from_single']) ? $filter_data['title_from_single'] : '') . '">';
                    foreach ($select as $option) {
                        $html .= '<option ' . (isset($filter_name) && $filter_name == $option['id'] ? 'selected="selected"' : '') . ' data-title="' . (isset($option['title']) ? $option['title'] : '') . '" value="' . $option['id'] . '">' . $option['name'] . '</option>';
                    }
                    $html .= '</select>';

                    
                    //input
                    $html .= '
						<div class="data-container">
							<div style="width:100%" class="append-clear">
								<input type="text" placeholder="d.m.Y" value="' . $dateFin . '" class="air-datepicker-range" autocomplete="off" />
							</div>
							<div class="filters_select_dual__inputHidden hidden">
                                <input class="filter_serialize" data-custom-id="' . $filter_id . '" data-pair="f[' . $filter_name . '_to]" data-title="' . $filter_data['title_from'] . '" type="text" name="f[' . $filter_name . '_from]" value="' . $date1 . '" />
                                <input class="filter_serialize" data-custom-id="' . $filter_id . '" data-pair="true" data-title="' . $filter_data['title_to'] . '" type="text" name="f[' . $filter_name . '_to]" value="' . $date2 . '" />
                            </div>
                        </div>
						';

                    //filter-row END
                    $html .= '</div>';
                }
                
                else if ($filter_type == 'data_select_list') {

                    $select = $filter_data['options'];
                    if ($select) {
                        $select = \Helpers\Processing\Arrays::setIdAsKey($select);
                    }

                    if (isset($active_filters)) {
                        foreach ($active_filters as $key => $item) {
                            foreach ($select as $option) {
                                if ($key == $option['id']) {
                                    $filter_name = $key;
                                    if (!isset($option['title'])) {
                                        $filter_data['title'] = $option['name'];
                                    }
                                }
                            }
                        }
                    }

                    foreach ($select as $option) {
                        if ($filter_name == $option['id'] && !isset($option['title'])) {
                            $filter_data['title'] = $option['name'];
                        }
                    }

                    //data
                    if (!isset($filter_data['universal_list'])) {
                        $filter_data['universal_list'] = false;
                    }

                    $id = (isset($active_filters[$filter_name]) && $active_filters[$filter_name] ? $active_filters[$filter_name] : '');
                    $list = '';

                    if ($id) {

                        $id = (int)$id;

                        if ($filter_data['list'] == 'countries') {
                            $list = \Models\Countries::getObjectName($id);
                        } else if ($filter_data['list'] == 'clients') {
                            $list = \Models\Clients::getObjectName($id);
                        } else if ($filter_data['list'] == 'cities') {
                            $list = \Models\Cities::getObjectName($id);
                        } else if ($filter_data['list'] == 'managers') {
                            $list = \Models\TeamUsers::getObjectName($id);
                        } else if ($filter_data['list'] == 'lines') {
                            $list = \Models\Lines::getObjectName($id);
                        } else if ($filter_data['list'] == 'drivers') {
                            $list = \Models\Transport\Drivers::getObjectName($id);
                        } else if ($filter_data['list'] == 'contractors') {
                            $list = \Models\Contractors::getObjectName($id);
                        } else if ($filter_data['list'] == 'orders_types') {
                            $list = \Models\OrderTypes::getObjectName($id);
                        } else if ($filter_data['list'] == 'partners') {
                            $list = \adam_eva\Models\Partners::getObjectName($id);
                        } else if ($filter_data['list'] == 'form_types') {
                            $list = \Models\Utm\FormTypes::getObjectName($id);
                        }
                    }


                    //html
                    $html .= '<div class="filter-row select_list filter-row__flex ' . (isset($list) && $list ? 'active' : '') . '">';

                    //label
					if (!empty($title)) {
						$html .= '<div class="select_list__title">'. $title .'</div>';
					}

                    //select
                    $html .= '<select class="filters_select_dual">';
                    foreach ($select as $option) {
                        $html .= '<option ' . (isset($filter_name) && $filter_name == $option['id'] ? 'selected="selected"' : '') . ' data-title="' . (isset($option['title']) ? $option['title'] : '') . '" value="' . $option['id'] . '">' . $option['name'] . '</option>';
                    }
                    $html .= '</select>';

                    //input
                    $html .= Forms::getAutocomplete(
                        array_merge($filter_data, array('id' => $id, 'name' => (isset($list) && $list ? $list : ''), 'placeholder' => $title, 'input_name' => 'f[' . $filter_name . ']', 'is_filter' => true, 'filter_id' => $filter_id))
                    );

                    $html .= '</div>';
                }
				
				else if ($filter_type == 'data_select_checkbox') {

                    $select = $filter_data['options'];
                    if ($select) {
                        $select = \Helpers\Processing\Arrays::setIdAsKey($select);
                    }
                    
                    if (isset($active_filters)) {
                        foreach ($active_filters as $key => $item) {
                            foreach ($select as $option) {
                                if ($key == $option['id']) {
                                    $filter_name = $key;
                                    if (!isset($option['title'])) {
                                        $filter_data['title'] = $option['name'];
                                    }
                                }
                            }
                        }
                    }

                    foreach ($select as $option) {
                        if ($filter_name == $option['id'] && !isset($option['title'])) {
                            $filter_data['title'] = $option['name'];
                        }
                    }
                    unset($option);

                    //html
                    $html .= '<div class="filter-row my-checkbox-row select_list select_list--checkbox '. $input_class .' filter-row__flex ' . (isset($active_filters[$filter_name]) ? 'active' : '') . '">';

                    //label
                    if (!empty($title)) {
						$html .= '<div class="select_list__title">'. $title .'</div>';
					}

                    //select
                    $html .= '<select class="filters_select_dual">';
                    foreach ($select as $option) {
                        $html .= '<option ' . (isset($filter_name) && $filter_name == $option['id'] ? 'selected="selected"' : '') . ' data-title="' . (isset($option['title']) ? $option['title'] : '') . '" value="' . $option['id'] . '">' . $option['name'] . '</option>';
                    }
                    unset($option);
                    $html .= '</select>';






                    //input
                    $filters = (array)($filter_data['options_checkbox']??[]);

                    if (isset($filters[0]) && isset($filters[0]['id'])) {
                        $filters = \Helpers\Processing\Arrays::setIdAsKey($filters);
                    }

                    if (($filter_name != '-') && isset($active_filters[$filter_name]) && \Helpers\Processing\Variables::notEmpty($active_filters[$filter_name])) {
                        $active_filters[$filter_name] = \Helpers\Processing\Arrays::getArrayWithIDs($active_filters[$filter_name]);
                    }
                    $html .= '<div class="my-checkbox-cont my-checkbox-cont--select">';
                    $html .= '<div class="filter-label" data-type="select"><span class="label"  data-title="' . $title . '" >' . $title . '</span> <div class="arrow"></div></div>';
                    $html .= '<div class="my-checkboxes ' . (isset($filter_data['opened']) && $filter_data['opened'] ? 'active' : '') . '">';

                    if (count($filters) > 15){
                        $html .= '<div class="data_select_checkbox_search">' . \Helpers\Html\Forms::getEditField([
                            'value' => '',
                            'type'  => 'text',
                            'placeholder' => ('search'),
                        ]) . '</div>';
                    }

                    $html .= '<div class="all_checkbox ' . (isset($filter_data['hide_all_checkbox']) && $filter_data['hide_all_checkbox'] ? 'hidden' : '') . '">'.
                        \Helpers\Html\Forms::getEditField([
                            'value' => 0,
                            'key'   => '',
                            'type'  => 'checkbox',
                            'class'    => 'check-all',
                            'class_label' => 'm-b-5',
                            'label' => ('choose_all'),
                            'data-attrs' => [
                                'value' => ''
                            ]
                        ]).

                    '</div>';


          
                    foreach ($filters as $key => $filter) {
                        $filter_id++;
                        if(!isset($filter['id'])){
                            $html .= '
                            <div class="checkbox__multilevel">'.
                                \Helpers\Html\Forms::getEditField([
                                    'value' => 0,
                                    'key'   => '',
                                    'type'  => 'checkbox',
                                    'class'    => 'check-group',
                                    'class_label' => 'checkbox__multilevel_head checkbox_multilevel_for_options--js fw-bold',
                                    'label' => $key,
                                ]);
                                
                            foreach($filter as $filter_secondary){
                                $class_name = '';
                                if ((isset($filter['archive']) && (int)$filter['archive'] == 1) && (isset($active_filters['show_archive']) && (int)$active_filters['show_archive'] < 1)) {
                                    $class_name = 'hidden';
                                }
                                
                                $html .= '<div data-archive="' . (isset($filter_secondary['archive']) ? $filter_secondary['archive'] : '') . '" class="checkbox__block ' . $class_name . '">'. \Helpers\Html\Forms::getEditField([
                                    'value' => isset($active_filters[$filter_name]) && in_array($filter_secondary['id'], $active_filters[$filter_name]) ? 1 : 0,
                                    'key'   => 'f[' . $filter_name . '][]',
                                    'type'  => 'checkbox',
                                    'class'    => 'filter_serialize checkbox-input',
                                    'label' => (isset($filter_secondary['name']) ? $filter_secondary['name'] : $filter_secondary),
                                    'data-attrs' => [
                                        'data-custom-id' => $filter_id,
                                        'data-title' => $title,
                                        'data-name' => (isset($filter_secondary['name']) ? $filter_secondary['name'] : $filter_secondary),
                                        'value' => isset($filter_secondary['id']) ? $filter_secondary['id'] : 0
                                    ]
                                ]) . '</div>';
                            }
                            $html .= '</div>';
                        } else{
                            $html .= \Helpers\Html\Forms::getEditField([
                                'value' => isset($active_filters[$filter_name]) && in_array($key, $active_filters[$filter_name]) ? 1 : 0,
                                'key'   => 'f[' . $filter_name . '][]',
                                'type'  => 'checkbox',
                                'class'    => 'filter_serialize checkbox-input',
                                'class_label' => 'm-b-5',
                                'label' => (isset($filter['name']) ? $filter['name'] : $filter),
                                'data-attrs' => [
                                    'data-custom-id' => $filter_id,
                                    'data-title' => $title,
                                    'data-name' => (isset($filter['name']) ? $filter['name'] : $filter),
                                    'value' => isset($filter['id']) ? $filter['id'] : ''
                                ]
                            ]);
                        }
                    }
                    $html .= '</div>';
                    $html .= '</div>';







                    $html .= '</div>';
                }
				
				else if ($filter_type == 'data_list') {

                    if (!isset($filter_data['universal_list'])) {
                        $filter_data['universal_list'] = false;
                    }

                    $id = (isset($active_filters[$filter_name]) && $active_filters[$filter_name] ? $active_filters[$filter_name] : '');
                    $list = '';

                    if ($id) {

                        $id = (int)$id;

                        if ($filter_data['list'] == 'countries') {
                            $list = \Models\Countries::getObjectName($id);
                        } else if ($filter_data['list'] == 'cities') {
                            $list = \Models\Cities::getObjectName($id);
                        } else if ($filter_data['list'] == 'clients') {
                            $list = \Models\Clients::getObjectName($id);
                        } else if ($filter_data['list'] == 'managers') {
                            $list = \Models\TeamUsers::getObjectName($id);
                        } else if ($filter_data['list'] == 'lines') {
                            $list = \Models\Lines::getObjectName($id);
                        } else if ($filter_data['list'] == 'drivers') {
                            $list = \Models\Transport\Drivers::getObjectName($id);
                        } else if ($filter_data['list'] == 'contractors') {
                            $list = \Models\Contractors::getObjectName($id);
                        } else if ($filter_data['list'] == 'orders_types') {
                            $list = \Models\OrderTypes::getObjectName($id);
                        } else if ($filter_data['list'] == 'partners') {
                            $list = \adam_eva\Models\Partners::getObjectName($id);
                        } else if ($filter_data['list'] == 'form_types') {
                            $list = \Models\Utm\FormTypes::getObjectName($id);
                        }else if ($filter_data['list'] == 'contracts') {
                            $list = \Models\Contracts::getObjectName($id);
                        }else if ($filter_data['list'] == 'cargoes') {
                            $list = \Models\Cargoes::getObjectName($id);
                        }else if ($filter_data['list'] == 'payment_types') {
                            $list = \Models\PaymentTypes::getObjectName($id);
                        }else if ($filter_data['list'] == 'warehouses') {
                            $list = \CoreExt\ECommerce\Models\Warehouses::getObjectName($id);
                        }else if ($filter_data['list'] == 'taxation_system') {
                            $list = \Models\TaxationSystem::getObjectName($id);
                        }else if ($filter_data['list'] == 'container_types') {
                            $list = \Models\ContainerTypes::getObjectName($id);
                        }else if ($filter_data['list'] == 'areas') {
                            $list = \Models\Locations\Areas::getObjectName($id);
                        }
                    
					}


                    if (isset($filter_data['rowList']) && $filter_data['rowList'] == 1) {
                        $html .= '<div class="data-container ">';
                    }
                    
                    $html .= '<div class="filter-row '. ($filter_data['filter_row_class']??'') .' filter-row__flex '. (isset($filter_data['hidden_class']) && $filter_data['hidden_class'] ? 'hidden' : '') .' ' . (isset($list) && $list ? 'active' : '') . '">';

                    if (!empty($title)) {
						$html .= '<div class="select_list__title">'. $title .'</div>';
					}

                    $html .= Forms::getAutocomplete(
                        array_merge($filter_data, array('id' => $id, 'name' => (isset($list) && $list ? $list : ''), 'input_name' => 'f[' . $filter_name . ']', 'is_filter' => true, 'placeholder' => $placeholder, 'filter_id' => $filter_id))
                    );


                    $html .= '</div>';
                    if (isset($filter_data['rowList']) && $filter_data['rowList'] == 2) {
                        $html .= '</div>';
                    }
                }
				
				else if ($filter_type == 'select') {

                    $select = $filter_data['options'];
                    if ($select) {
                        $select = \Helpers\Processing\Arrays::setIdAsKey($select);
                    }

                    $html .= '<div class="filter-row append-clear filter-row__flex '. (isset($filter_data['class']) ? $filter_data['class'] : '') .' ' . (isset($active_filters[$filter_name]) && $active_filters[$filter_name] ? 'active' : '') . '">';
                    if (!empty($title)) {
						$html .= '<div class="select_list__title">'. $title .'</div>';
					}


                    $html .= '<select name="f[' . $filter_name . ']" data-custom-id="' . $filter_id . '" data-title="' . $title . '" data-name="' . (isset($active_filters[$filter_name]) && isset($select[$active_filters[$filter_name]]) ? $select[$active_filters[$filter_name]]['name'] : '') . '" class="filter_serialize">';

                    if (isset($filter_data['option_empty']) && $filter_data['option_empty']) {
                        //**
                    }
					else {
                        $html .= '<option value="">' . $title . ': '.('lower_not_chosen').'</option>';
                    }

                    foreach ($select as $option) {
                        $html .= '<option ' . (isset($active_filters[$filter_name]) && $active_filters[$filter_name] == $option['id'] ? 'selected="selected"' : '') . ' value="' . $option['id'] . '">' . $option['name'] . '</option>';
                    }
                    $html .= '</select>';


                    $html .= '</div>';
                }
				
				else if ($filter_type == 'data-pair') {

                    $html .= '<div class="filter-row filter-row__flex input-wrapper ' . ($filter_data['hidden'] ? 'hidden' : '') . '">';
                    
					if (!empty($title) && ($title != '-')) {
						$html .= '<div class="select_list__title">'. $title .'</div>';
					}
					
                    $html .= '<div class="data-container">';
                    $html .= '<div class="data-wrapper append-clear ' . (isset($active_filters[$filter_data['filter_name_from']]) && $active_filters[$filter_data['filter_name_from']] ? 'active' : '') . ' ">';

                    $html .= '<div><input type="text" data-pair="f[' . $filter_data['filter_name_to'] . ']" placeholder="' . $filter_data['title_from'] . '" data-custom-id="' . $filter_id . '"
                        class="filter_serialize my-date ' . $filter_data['filter_name_from'] . '" autocomplete="off" data-title="' . $filter_data['title_from'] . '" data-name=""
                        name="f[' . $filter_data['filter_name_from'] . ']" value="' . (isset($active_filters[$filter_data['filter_name_from']]) && $active_filters[$filter_data['filter_name_from']] ? $active_filters[$filter_data['filter_name_from']] : '') . '">
                        </div>
                        <a class="input-clear"><i class="clear-icon"></i></a>
                        </div>';

                    $filter_id++;

                    $html .= '<div class="data-wrapper append-clear ' . (isset($active_filters[$filter_data['filter_name_to']]) && $active_filters[$filter_data['filter_name_to']] ? 'active' : '') . '">
                        
						<div><input type="text" data-paired="1" placeholder="' . $filter_data['title_to'] . '" autocomplete="off" data-custom-id="' . $filter_id . '"
                        class="filter_serialize my-date ' . $filter_data['filter_name_to'] . '" readonly="" data-title="' . $filter_data['title_to_single'] . '" data-name=""
                        name="f[' . $filter_data['filter_name_to'] . ']" value="' . (isset($active_filters[$filter_data['filter_name_to']]) && $active_filters[$filter_data['filter_name_to']] ? $active_filters[$filter_data['filter_name_to']] : '') . '">
                        </div>
                        <a class="input-clear"><i class="clear-icon"></i></a>';

                    $html .= '</div>';
                    $html .= '</div>';
                    $html .= '</div>';
                }
				
				else if ($filter_type == 'radio_button') {
                    $select = $filter_data['options'];

                    $html .= '<div data-count="' . count($select) . '" class="filter-row radio_button_row ' . (isset($filter_data['class']) ? $filter_data['class'] : '') . ' ' . (isset($active_filters[$filter_name]) && $active_filters[$filter_name] ? 'active' : '') . '">';
                    
					
					
					if ( !empty($title) ) {
						$html .= '<div class="title">'. $title .'</div>';
					}
					
                    $html .= '<div class="radios" style="justify-content: flex-end">';

                    foreach ($select as $option) {
                        $html .= '<label class="' . ((isset($active_filters[$filter_name]) && $active_filters[$filter_name] == $option['id']) || (!isset($active_filters[$filter_name]) && $option['id'] == '') ? 'active' : '') . '"><input class="filter_serialize ' . (isset($option['default']) && $option['default'] ? 'default' : '') . '" name="f[' . $filter_name . ']" data-title="' . $title . '"  data-name="' . $option['name'] . '" data-custom-id="' . $filter_id . '" ' . (isset($active_filters[$filter_name]) && $active_filters[$filter_name] == $option['id'] ? 'checked="checked"' : '') . ' value="' . $option['id'] . '" type="radio">' . $option['name'] . '</label>';
                    }
                    $html .= '</div>';


                    $html .= '</div>';
                }
				
				else if ($filter_type == 'switch') {
                    $html .= '
						<div class="switch_wrapper filter-row ">
							<label class="switch">
								<input type="checkbox" class="no_styler" checked />
								<span class="slider round"></span>
							</label>
						</div>
					';
                }



                if (isset($filter_data['columns'])) {
                    if ($filter_data['columns'] == 3){
                        if ($filter_data['column'] == 3) {
                            $html .= '</div>';
                        }
                    } else{
                        if ($filter_data['column'] == 2) {
                            $html .= '</div>';
                        }
                    }
                }
				
				
                $filter_id++;
				
				
            }

            $html .= '</div>';
        }

        return $html;
    }



    // html_functions.php - get_html_pagination
    public static function getPagination($num_records, $params = array())
    {

        $html = '';

        $html .= '<div class="pagination-box">';

        $html .= '<div class="info"><span>' . ('showing_1_to_xxx_of') . ' ' . $num_records . '</span></div>';  //Показано 1 до 20 из

        //pagination-wrap
        $html .= '<div class="pagination-wrap">';


        //select on_page
        $html .= '<select id="on_page" name="onpage">';

        if (isset($_GET['onpage']) && !in_array($_GET['onpage'], array(20, 50, 100)) && is_numeric($_GET['onpage'])) {
            $html .= '<option value="' . $_GET['onpage'] . '" selected>' . $_GET['onpage'] . '</option>';
        }

        $selected_val = (int) ($_GET['onpage'] ?? 0);

        $html .= '<option value="20"' . ($selected_val == 20 ? ' selected' : '') . '>20</option>';
        $html .= '<option value="50"' . ($selected_val == 50 ? ' selected' : '') . '>50</option>';
        $html .= '<option value="100"' . ($selected_val == 100 ? ' selected' : '') . '>100</option>';
        $html .= '</select>'; //select on_page


        //pagination
        $html .= '<div id="pagination" class="pagination">';
        $html .= '<ul>';
        $html .= '<li><a href="#" class="disabled">' . ('previous_page') . '</a></li>';
        $html .= '<li><a href="#" class="current">1</a></li>';
        $html .= '<li><a href="#">2</a></li>';
        $html .= '<li><a href="#">3</a></li>';
        $html .= '<li>...</li>';
        $html .= '<li><a href="#">15</a></li>';
        $html .= '<li><a href="#">' . ('next_page') . '</a></li>';
        $html .= '</ul>';
        $html .= '</div>'; //pagination


        $html .= '</div>'; //pagination-wrap

        $html .= '</div>';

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

    /** my_functions.php - get_custom_settings **/
    public static function getCustomSettings($table_title, $settings, $show_all = false)
    {
        if (empty(\System\Auth::$auth_user['id'])) {
			return $settings; // без пользователя — настройки по умолчанию (раньше var_dump + exit)
		}
		
		$user_id = \System\Auth::$auth_user['id'];
        foreach ($settings as &$setting) {
            if (!isset($setting['width'])) {
                $setting['width'] = 150;
            }
        }

        $current_table_settings = (array)\Models\TableSettings::get_user_table_settings($table_title);

        if (isset($current_table_settings['settings'])) {
            $user_settings = json_decode($current_table_settings['settings'], true);
            if ($user_settings) {


                $new_settings = array();
                uasort($user_settings, function ($item1, $item2) {
                    return $item1['order'] <=> $item2['order'];
                });

                foreach ($user_settings as $key => $user_setting) {
                    if (isset($settings[$key]['name'])) {
                        if ((!$show_all && $user_setting['show_column']) || $show_all) {
                            $new_settings[$key] = $settings[$key];
                            $new_settings[$key]['show_column'] = $user_setting['show_column'];
                            $new_settings[$key]['width'] = (isset($user_setting['width']) && !empty($user_setting['width']) ? preg_replace('/px$/', '', $user_setting['width']) : $settings[$key]['width']);
                        }
                        unset($settings[$key]);
                    }
                }


                $new_settings = array_merge($new_settings, $settings);
                return $new_settings;
            } else {
                return $settings;
            }
        } else {
            return $settings;
        }
    }
	
	
	

    /** Имя по id в дереве опций фильтра (раньше — вложенная функция: второй фильтр давал «Cannot redeclare»). */
    private static function findNameById($dataArray, $id) {
        foreach ((array)$dataArray as $item) {
            if (isset($item['id']) && $item['id'] == $id) {
                return $item['name'];
            }
            if (isset($item['options'])) {
                $result = self::findNameById($item['options'], $id);
                if ($result !== null) {
                    return $result;
                }
            }
        }
        return null;
    }
}