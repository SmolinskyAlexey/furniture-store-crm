<?php

namespace Controllers;

class Catalog extends _Base_ {
	
	public static $tableSettingsKey = 'catalog';
	
    protected const MODEL_CLASS = \Models\Products::class;
	protected const PAGE_ID = 'catalogPage';

	protected const COLUMNS = [
		'id'           => 'id',
		'name'         => 'product',
		'source_price' => 'source_price',
		'price'        => 'price',
		'quantity'     => 'quantity',
		'actions'      => 'actions',
	];

	public static function getTableHead(): array
	{
		$head = parent::getTableHead();
		if (empty(\System\Auth::$auth_user['isRootAdmin']) && empty(\System\Auth::$auth_user['isWarehouseAdmin'])) {
			unset($head['actions']);
		}
		return $head;
	}
	
	public function __construct()
	{
		if( !empty(\System\Auth::$auth_user["isRootAdmin"]) || !empty(\System\Auth::$auth_user["isWarehouseAdmin"]) ) {
			\System\Template::$createBtn = true;
		}
	}

	public static function getFilters() {
			
		$filters = array(
			"select-category"	=> array("type" => "select", "title" => \System\Lang::getText('category')),
			"select-warehouse"	=> array("type" => "select", "title" => \System\Lang::getText('warehouse')),
			"in-stock"			=> array("type" => "checkbox", "title" => \System\Lang::getText('in_stock'), "checked"=>true), 
			"show-only-deleted"	=> array("type"	=> "checkbox", "title"=> \System\Lang::getText('only_deleted_ones')),
			"show-only-negative"	=> array("type"	=> "checkbox", "title"=> \System\Lang::getText('only_negative_ones')),
			"search"			=> array("type" => "search-input")
		);
		return self::getFiltersHtml( $filters );
		
	}


    public function ajax(): void {
		
		if (!isset($_POST['action'])) {
            \System\Core::exit('error _POST action');
		}
		
		
		//-----------------------
		if ($_POST['action'] == 'get_list') {

			if (isset($_POST['category_id']) && $_POST["category_id"] == 'all') {
				unset($_POST['category_id']); 
			}
			
			$offset = (isset($_POST['offset']) ? $_POST['offset'] : 0);
			$limit  = (isset($_POST['limit'])  ? $_POST['limit']  : 5);  
			$resp   = \Models\Products::getList($offset, $limit, $_POST);  
			
			
			$wh_id = (int)($_POST['warehouse_id'] ?? 0);
			
			$list = array();
			foreach ($resp as $key => $value) { 
				
				$attributes = \Models\Attributes::getAttributesForProduct($value["id"]);

				$list[$key] = array(
					"id"	    => $value["id"],
					"name"	    => $value["name"],
					
					"category"  => \Models\Categories::getNameById((int)$value["category_id"]),

					"source_price"	    => (float)$value["source_price"],
					"price"	    => (float)$value["price"],
					
					"image"	    => $value["img1"],
					"image1"	=> $value["img2"],
					"image2"	=> $value["img3"],
					"image3"	=> $value["img4"],
					"image4"	=> $value["img5"],
					"images"	=> array(),
					"attributes"=> $attributes,
				);
				
				if ( empty($list[$key]["name"]) ) {
					$list[$key]["name"] = '??';
				}
				if ( empty($list[$key]["category"]) ) {
					$list[$key]["category"] = '??';
				}
				
				if ( !empty($wh_id) ) {
					$list[$key]["stock"] = \Helpers\StockRegister::getBalance($value["id"], $wh_id);
				}
				else {
					
					$balanceStock = \Helpers\StockRegister::getBalance($value["id"], $wh_id); 
					
					$list[$key]["stock"] = '';
					foreach ($balanceStock as $whBalance) { 
						if( isset($_POST['in_stock']) && !empty($_POST['in_stock']) && empty($whBalance["qty"])){
							continue;
						}
						$list[$key]["stock"] .= \Models\Warehouses::getWarehouseById($whBalance["warehouse_id"]).": <b>{$whBalance["qty"]}</b><br>\n";
					}
					
					$list[$key]["stock"] = '<div>'.$list[$key]["stock"].'</div>';
					
					$list[$key]["stock_data"] = $balanceStock;
					
				}
				
				
				// фото
				for ($i=0; $i < 5; $i++) {    
		        	$ti = $i;
		        	if($ti == 0){$ti = "";}
		        	$img_key = "image{$ti}"; 
        			$list[$key]["images"][$i] = [];
		        	if(isset($list[$key][$img_key]) ){ 
			        	if(!empty($list[$key][$img_key])){
			        		if(strpos($list[$key][$img_key], "http") !== 0){//если текст не начинается с http
				        		$preview_path = "/assets/productImages/{$list[$key]["id"]}/preview/".basename($list[$key][$img_key]);
				        		$list[$key]["images"][$i]["preview"] = $preview_path;
				        	}
			        		$list[$key]["images"][$i]["full"] = $list[$key][$img_key];
			        	}
			        	unset($list[$key][$img_key]); 
			        } 
		        }
				
			}
            
			
			\System\Response::okJSON([
				'allow_edit'=> (int)((\System\Auth::$auth_user["isRootAdmin"] || \System\Auth::$auth_user["isWarehouseAdmin"])??0),
				'list'      => $list,
				'total_num' => \Models\Products::getNumRecords($_POST),
			]);
			
		}


		//-----------------------
		else if ($_POST['action'] == 'load_card') {
	        
			if ( !isset($_POST['id']) ) {
				\System\Core::exit(\System\Lang::getText('error_parametrs'));
	        }
			
			$id = (int)($_POST['id']??0);
			$item_info = (array)\Models\Products::getFullInfo($id);
			
			if ( ($id > 0) && empty($item_info) ) {
				\System\Core::exit(\System\Lang::getText('error_parametrs'));
			}
			
			$wh_id = \System\Auth::$auth_user['warehouse_id'];

			$balanceStock = \Helpers\StockRegister::getBalance($id, $wh_id);
			if( is_array($balanceStock) ){
				$item_info["stock"] = '';
				foreach ($balanceStock as $whBalance) { 
					$item_info["stock"] .= \Models\Warehouses::getWarehouseById($whBalance["warehouse_id"])." - {$whBalance["qty"]}<br>\n";
				}
				$item_info["stock_data"] = $balanceStock;
			}
			else{
				$item_info["stock"] = $balanceStock;
			}
			
			echo \System\Core::$template_obj->loadTemplatePart('cards/products_card', $item_info);
			\System\Core::exit();
			
	    }
		
		
		//-----------------------
		else if ($_POST['action'] == 'add' || $_POST['action'] == 'add_from_supplier_request') {
			
			global $AUTH_USER;
			global $SQL;
			if(!isset($_POST["name"]) || empty($_POST["name"]) || !isset($_POST["source_price"])){
				\System\Response::showJSONError(\System\Lang::getText('error_insert_row_in_table')." empty name");
			}
			$attributes = isset($_POST['attributes']) ? (array)$_POST['attributes'] : array();
			foreach ($attributes as $valueAttr) {
				if (!\Models\AttributesValues::isValidValue($valueAttr)) {
					\System\Response::showJSONError('Некорректное значение атрибута');
				}
			}
			$checkIsset = self::MODEL_CLASS::findProductsByNameAndAttributesSQL($_POST["name"], $attributes);
			if($checkIsset === false || empty($checkIsset)){
				// Основной код обработки вставки
				$insert = [
				    'source_sku' => $_POST["source_sku"] ?? '',
				    'name' => $_POST["name"] ?? '',
				    'source_price' => (float)($_POST["source_price"] ?? 0),
				    'source_price_last' => (float)($_POST["source_price"] ?? 0),
				    'category_id' => (int)($_POST["category_id"] ?? 0),
				    'sku' => $_POST["sku"] ?? '',
				    'description' => $_POST["description"] ?? '',
				    'img1' => '',
				    'img2' => '',
				    'img3' => '',
				    'img4' => '',
				    'img5' => '',
				    'price' => (float)($_POST["price"] ?? 0),
				    'price_last' => (float)($_POST["price"] ?? 0),
				    'manufacturer_id' => (int)($_POST["manufacturer_id"] ?? 0),
				    'model' => $_POST["model"] ?? '',
				];
				$id = null;
				try {
				    // Сначала вставляем запись без изображений
				    $id = self::MODEL_CLASS::insert($insert);
				    
				    $update = [];
				    for ($i = 1; $i <= 5; $i++) {
				        $update["img{$i}"] = \Helpers\ImageUpload::receive("img{$i}", 'productImages', (int)$id) ?? '';
				    }

				    self::MODEL_CLASS::update($id, $update);

				   	if(!empty($attributes)){
					   	foreach ($attributes as $attr_id => $valueAttr) {
					   		\Models\AttributesValues::insertOrUpdate( $id, $attr_id, $valueAttr);
					   	}
				   	}

				    if(isset($_POST['received']) && !empty($_POST['received']) && !empty($id)){
				    	//если принят от поставщика, задним числом создаём заявку поставщику и ставим её статус как выполненная
				    	$sourcePrice = $insert['source_price'] ?? 0;
				    	$auth_user = \System\Auth::$auth_user;
				    	$productQnt = $_POST['source_qnt'] ?? 1;
				    	$wh_id = isset($_POST['warehouse_dest_id']) && !empty($_POST['warehouse_dest_id']) ? (int)$_POST['warehouse_dest_id'] : 0;
				    	$insertSupplierReqest = [
							'order_id'	=> 0,
							'manager_id'	=> $auth_user['id'] ?? 0,
							'warehouse_dest_id'	=> $wh_id,
							'supplier_id'	=> isset($_POST['supplier_id']) && !empty($_POST['supplier_id']) ? $_POST['supplier_id'] : 0,
							'received_date'		=>	date("Y-m-d"),
							'delivered_date'	=>	date("Y-m-d"), 
							'status'	=> 'received',
							'received'	=> 1,
							'delivered'	=> 1,
							'serv_packaging'    => 0,
							'serv_assembly'     => 0,
							'serv_lifting'      => 0,
							'serv_delivery'     => 0,
							'payment_method_id' => 0,
							'comment'           => '',

							'total_amount_income' => $sourcePrice*$productQnt,       // (сумма всех товаров + доп услуги)
							'prepay'              => 0,
							'postpay'             => $sourcePrice*$productQnt,
							'total_amount_debt'   => 0,              //Долг клиента
						];   


						$suplReqId = \Models\SupplierRequests::insert($insertSupplierReqest);

						if (!empty($suplReqId)) {
							$insertSupplierRequestItems = array(
								'supplier_request_id'	=> $suplReqId,
								'product_id'	=> (int)$id,
								'quantity'	=> $productQnt,
								'price'		=> (float)$sourcePrice,
								'note'		=> '', //подпись из поля для ввода
							);
							\Models\SupplierRequestItems::insert($insertSupplierRequestItems);

							//заносим товар на склад
							\Helpers\StockRegister::recordMovement('suppl_receipt', $suplReqId, $wh_id, (int)$id, +abs($productQnt));
						}
				    }
				} catch (\Exception $e) {
				    \System\Response::showJSONError(\System\Lang::getText('error_insert_row_in_table')." Products: " . $e->getMessage());
				}

				$item_info = (array)\Models\Products::getFullInfo($id);
				
				\System\Response::okJSON( $item_info );
			}else{
				if( isset($_POST["source_price"]) && !empty($_POST["source_price"]) || isset($_POST["price"]) && !empty($_POST["price"])){
					$updateProductInfo = array(
					    'source_price_last' => (float)($_POST["source_price"] ?? 0),
					    'price_last' => (float)($_POST["price"] ?? 0)
					);
					if($_POST['action'] == 'add_from_supplier_request'){
						$updateProductInfo['source_price'] = (float)($_POST["source_price"] ?? 0);
						$updateProductInfo['price'] = (float)($_POST["price"] ?? 0);
					}
					self::MODEL_CLASS::update($checkIsset["id"], $updateProductInfo);
					$checkIsset = (array)\Models\Products::getFullInfo($checkIsset["id"]); 
				}
				\System\Response::okJSON( $checkIsset );
			}
			
		}
		else if ($_POST['action'] == 'edit') {
			
			global $AUTH_USER;

			foreach ((array)($_POST['attributes'] ?? []) as $valueAttr) {
				if (!\Models\AttributesValues::isValidValue($valueAttr)) {
					\System\Response::showJSONError('Некорректное значение атрибута');
				}
			}

			$id = (int) $_POST['item_id'];
			if ($id > 0) {
				
				$check = self::MODEL_CLASS::getFullInfo($id);
				if (empty($check)) {
					exit('error');
				}
				
				// Для обновления существующей записи
			    $update = [
			        'source_sku' => $_POST["source_sku"] ?? '',
			        'name' => $_POST["name"] ?? '',
			        'source_price' => (float)($_POST["source_price"] ?? 0),
			        'category_id' => (int)($_POST["category_id"] ?? 0),
			        'sku' => $_POST["sku"] ?? '',
			        'description' => $_POST["description"] ?? '',
			        'price' => (float)($_POST["price"] ?? 0),
			        'manufacturer_id' => (int)($_POST["manufacturer_id"] ?? 0),
			        'model' => $_POST["model"] ?? '',
			    ];
			    
			    for ($i = 1; $i <= 5; $i++) {
			        $fileKey = "img{$i}";
					$url = \Helpers\ImageUpload::replace($fileKey, 'productImages', $id, $check[$fileKey] ?? null);
					if ($url !== null) {
						$update[$fileKey] = $url;
					}
			    }

			    
			    try {
			        self::MODEL_CLASS::update($id, $update);
			    } catch (\Exception $e) {
			        \System\Response::showJSONError(\System\Lang::getText('error_update_in_table')." products: " . $e->getMessage());
			    }

				$attributes = isset($_POST['attributes']) ? (array)$_POST['attributes'] : array();
			   	if(!empty($attributes)){
				   	foreach ($attributes as $attr_id => $valueAttr) {
				   		\Models\AttributesValues::insertOrUpdate( $id, $attr_id, $valueAttr);
				   	}
			   	}

				\System\Response::okJSON();
				
			}
			\System\Response::showJSONError(\System\Lang::getText('error_parametrs'));
			
		}
		
		//размещаем удаление товаров перед ajax
		if ($_POST['action'] == 'delete') {
			// TODO проверить права юзера
			$id = (int)$_POST['item_id'];
			if ($id > 0){
				$whereSelect = ["product_id" => $id];
				$includeOrderItems = \Models\OrderItems::getNumRecords($whereSelect);
				$includeProductWriteOffs = \Models\ProductWriteOffs::getNumRecords($whereSelect);

				if($includeOrderItems > 0 || $includeProductWriteOffs > 0){
					if( empty(\System\Auth::$auth_user["isRootAdmin"]) && empty(\System\Auth::$auth_user["isDeveloper"]) ) {
						\System\Core::exit('Perimission Denied');		
					}
				}
				$dir = $_SERVER["DOCUMENT_ROOT"]."/assets/productImages/{$id}";
				// Удаляем картинки товаров
				if(is_dir($dir)){
					self::removeDirectory($dir);
				}				
				\Models\AttributesValues::delete( ['product_id' => $id] );//чистим аттрибуты
				static::MODEL_CLASS::update( $id, ['deleted_at' => date("Y-m-d H:i:s")] );
				\System\Response::okJSON();
			}
			\System\Core::exit('error');
		}


		//-----------------------
		self::ajaxActionsCommon();


    }


	/** Рекурсивно удаляет папку картинок товара. */
	private static function removeDirectory($dir) {
		foreach ((array)glob($dir . "/*") as $obj) {
			is_dir($obj) ? self::removeDirectory($obj) : unlink($obj);
		}
		return rmdir($dir);
	}
}
