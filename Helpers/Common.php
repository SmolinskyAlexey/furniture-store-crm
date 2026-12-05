<?php

namespace Helpers;

class Common
{
    
	
	


	public static function getManufacturersOptions($value = '')
	{
		$list = \Models\Manufacturers::getList();
		$html = '';
		$html .= '<option value="" '.( empty($value) ? 'selected="selected"' : '' ).'>--Выбор производителя--</option>';
		foreach ( $list as $item ) {
			$html .= '<option value="'.$item['id'].'" '.( (!empty($value) && $value == $item['id']) ? 'selected="selected"' : '' ).'>'.$item['name'].'</option>';
		}

		return $html;
	}

	public static function getProductsVariationGroupes($value = '')
	{
		$list = \Models\ProductsVariationGroupes::getList();
		$html = '';
		$html .= '<option value="" '.( empty($value) ? 'selected="selected"' : '' ).'>--Выбор VariationGroup --</option>';
		foreach ( $list as $item ) {
			$html .= '<option value="'.$item['id'].'" '.( (!empty($value) && $value == $item['id']) ? 'selected="selected"' : '' ).'>'.$item['name'].'</option>';
		}

		return $html;
	}

	
	public static function getCategoryOptions($id = 0, $value = 0): string {
		
		//----------------------------------
		$optgroups = [];
		
		// optgroup 1 Родительские категории
		//----------------------------------
		$list = \Models\Categories::getList(0, 100000, ['parent_id'=>0]);
		foreach ( $list as $item ) {
			
			if ( empty($item['parent_id'])) {

				$optgroups[$item['id']] = [
					'name'    => $item['name'],
					'options' => [],
				];
				
			}
			
		}
		
		// HTML
		//----------------------------------
		$html = '<option value="0" '.( empty($value) ? 'selected' : '' ).'>Выберите категорию</option>';
		
		foreach ( $optgroups as $optgroupID => $optgroup ) {
			
			// дочерние категории
			//----------------------------------
			$optionsHtmlArr = [];
			//2 уровень
			$list = \Models\Categories::getList(0, 100000, ['parent_id'=>$optgroupID] );
			foreach ( $list as $item ) {
				if ( !empty($item['parent_id'])) {
					$disabled = ($id == $item['id']) ? 'disabled' : '';
					$optionsHtmlArr[ $item['id'] ] = '
						<option value="'. $item['id'] .'" '. ( (!empty($value) && $value == $item['id']) ? 'selected="selected"' : '' ) .' '. $disabled .'>
							'. htmlspecialchars($item['name']) .'
						</option>
					';
					//3 уровень
					$list1 = \Models\Categories::getList(0, 100000, ['parent_id'=>$item['id']] );
					foreach ( $list1 as $item1 ) {
						if ( !empty($item1['parent_id'])) { 
							$disabled = ($id == $item1['id']) ? 'disabled' : '';
							$optionsHtmlArr[ $item1['id'] ] = '
								<option value="'. $item1['id'] .'" '. ( (!empty($value) && $value == $item1['id']) ? 'selected="selected"' : '' ) .' '. $disabled .'>
									&nbsp;&nbsp;&nbsp;'. htmlspecialchars($item1['name']) .'
								</option>
							';	
							$list2 = \Models\Categories::getList(0, 100000, ['parent_id'=>$item1['id']] );
							foreach ( $list2 as $item2 ) {
								if ( !empty($item2['parent_id'])) {
									$disabled = ($id == $item2['id']) ? 'disabled' : '';
									$optionsHtmlArr[ $item2['id'] ] = '
										<option value="'. $item2['id'] .'" '. ( (!empty($value) && $value == $item2['id']) ? 'selected="selected"' : '' ) .' '. $disabled .'>
											&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;'. htmlspecialchars($item2['name']) .'
										</option>
									';	
									$list3 = \Models\Categories::getList(0, 100000, ['parent_id'=>$item2['id']] );
									foreach ( $list3 as $item3 ) {
										if ( !empty($item3['parent_id'])) {
											$disabled = ($id == $item3['id']) ? 'disabled' : '';
											$optionsHtmlArr[ $item3['id'] ] = '
												<option value="'. $item3['id'] .'" '. ( (!empty($value) && $value == $item3['id']) ? 'selected="selected"' : '' ) .' '. $disabled .'>
													&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;'. htmlspecialchars($item3['name']) .'
												</option>
											';	
										}
									}
								}
							}
						}
					}	
				}
			}
			
			if ( !isSet($optgroup['name']) ) {
				continue;  //только для двух уровней
			}
			
			$disabled = ($id == $optgroupID) ? 'disabled' : '';
			$html .= '
				<optgroup label="'. htmlspecialchars($optgroup['name']) .'" >
					<option value="'. $optgroupID .'" '.( (!empty($value) && $value == $optgroupID) ? 'selected' : '' ).' '. $disabled .'>'. htmlspecialchars($optgroup['name']) .'</option>
					'. join('', $optionsHtmlArr) .'
				</optgroup>
			';
			
		}
		
		return $html;
		
	}














	public static function getArrayWithIDs($arr, $separator=',')
	{
		return filter_valuesToInt($arr, $separator, FALSE); //  щоб враховувати нуль додали FALSE
	}



	// Заголовок карточки: «Новый товар» или «Товар #871», ниже серой строкой дата создания; удалённая запись — красной меткой.
	public static function getCardHeader($type = 'Заказ', $data = array(), $is_new = 0, $isEditable = 1){
		$newTitles = [
			'Заказ' => 'Новый заказ', 'Товар' => 'Новый товар', 'Клиент' => 'Новый клиент', 'Поставщик' => 'Новый поставщик',
			'Категория' => 'Новая категория', 'Характеристика' => 'Новая характеристика', 'Услуга' => 'Новая услуга',
			'Салон' => 'Новый салон', 'Сотрудник' => 'Новый сотрудник', 'Пользователь' => 'Новый пользователь',
			'Перевод' => 'Новый перевод', 'Списание' => 'Новое списание', 'Возврат товара' => 'Новый возврат',
			'Запрос поставщику' => 'Новый запрос поставщику', 'Движение товаров' => 'Новое перемещение товаров',
			'Накладные расходы' => 'Новые накладные расходы', 'Смена' => 'Новая смена',
		];
		if (!empty($is_new)) {
			return htmlspecialchars($newTitles[$type] ?? "{$type}: новая запись");
		}
		$str = htmlspecialchars($type) . (!empty($data['id']) ? ' #' . (int)$data['id'] : '');
		if (!empty($data['deleted_at'])) {
			$str .= '<span class="card-deleted">Удалён ' . date('d.m.Y H:i', strtotime($data['deleted_at'])) . '</span>';
		}
		$sub = [];
		if (empty($isEditable)) {
			$sub[] = 'Только просмотр';
		}
		if (!empty($data['id']) && !empty($data['created_at'])) {
			$sub[] = 'от ' . date('d.m.Y H:i', strtotime($data['created_at']));
		}
		if ($sub) {
			$str .= '<span class="card-sub">' . implode(' · ', $sub) . '</span>';
		}
		return $str;
	}
	
	
	
	
	

	#################################################################################
    public static function getSourceDocumentMeta(string $sourceType): array
    {
        $sourceType = trim($sourceType);
        $map = [
            'order' => [
                'label' => \System\Lang::getText('order'),
                'modal' => 'orders',
            ],
            'orders' => [
                'label' => \System\Lang::getText('order'),
                'modal' => 'orders',
            ],
            'suppl_receipt' => [
                'label' => \System\Lang::getText('supplier_request'),
                'modal' => 'supplier_requests',
            ],
            'supplier_request' => [
                'label' => \System\Lang::getText('supplier_request'),
                'modal' => 'supplier_requests',
            ],
            'supplier_requests' => [
                'label' => \System\Lang::getText('supplier_request'),
                'modal' => 'supplier_requests',
            ],
            'transfer' => [
                'label' => \System\Lang::getText('stock_transfers'),
                'modal' => 'stock_transfers',
            ],
            'stock_transfer' => [
                'label' => \System\Lang::getText('stock_transfers'),
                'modal' => 'stock_transfers',
            ],
            'stock_transfers' => [
                'label' => \System\Lang::getText('stock_transfers'),
                'modal' => 'stock_transfers',
            ],
            'writeoff' => [
                'label' => \System\Lang::getText('write_offs'),
                'modal' => 'write_offs',
            ],
            'write_off' => [
                'label' => \System\Lang::getText('write_offs'),
                'modal' => 'write_offs',
            ],
            'write_offs' => [
                'label' => \System\Lang::getText('write_offs'),
                'modal' => 'write_offs',
            ],
            'refund' => [
                'label' => \System\Lang::getText('refund_from_order'),
                'modal' => 'refunds',
            ],
            'refunds' => [
                'label' => \System\Lang::getText('refund_from_order'),
                'modal' => 'refunds',
            ],
            'receipt' => [
                'label' => \System\Lang::getText('receipt'),
                'modal' => '',
            ],
        ];

        return $map[$sourceType] ?? [
            'label' => $sourceType ?: \System\Lang::getText('source'),
            'modal' => '',
        ];
    }

    public static function getSourceDocumentLink($sourceType, $sourceId, array $options = []): string
    {
        $id = (int)$sourceId;
        $emptyLabel = (string)($options['empty_label'] ?? '—');

        if ($id < 1) {
            return htmlspecialchars($emptyLabel, ENT_QUOTES, 'UTF-8');
        }

        $meta = self::getSourceDocumentMeta((string)$sourceType);
        $showType = $options['show_type'] ?? true;
        $label = trim((string)($options['label'] ?? $meta['label']));
        $text = ($showType && $label !== '') ? $label . ' #' . $id : '#' . $id;

        if (empty($meta['modal'])) {
            return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
        }

        $class = (string)($options['class'] ?? 'text-primary document-source-link');
        $title = (string)($options['title'] ?? 'Открыть ' . $text);

        return '<a href="#" class="' . htmlspecialchars($class, ENT_QUOTES, 'UTF-8') . '" title="' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '" onclick="window.showUniversalModal(\'' . htmlspecialchars($meta['modal'], ENT_QUOTES, 'UTF-8') . '\', ' . $id . '); return false;">' . htmlspecialchars($text, ENT_QUOTES, 'UTF-8') . '</a>';
    }

	public static function getPreviewImage($origimg){
		
		$AUTH_USER = \System\Auth::$auth_user;
		
		$extImg = 0;
		if(strpos($origimg, "http://") !== false || strpos($origimg, "https://") !== false){
			$extImg = 1;
		}
		$fName = basename($origimg);
		$previewImage = null;
		if(!empty($origimg)){
			if($extImg == 0){
				$fPath = str_replace($fName, "", $origimg);
				$previewImage = $fPath."preview/".$fName;		
			}else{
				$previewDir = "/images/".$AUTH_USER["user_login"]."/preview";
				$previewImage = $previewDir . '/' . $fName;
			}
		}
		
		return $previewImage;
	}

	
	



	



    
	
	
	
	
	
	
	
	



	
	
	
	
	
	
	
	
	
	
	
	
	
	
	




}
