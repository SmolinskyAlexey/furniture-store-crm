<?php

namespace Controllers;

class Import extends _Base_ {

	public static $tableSettingsKey = 'import';
	
	
	public function list(): void {
		
		$data = array_merge(
		);
		$data['import_driver_options'] = \Services\ImportDriverService::getDriverOptionsHtml();
		
		\System\Core::$template_obj->loadTemplate('import', $data);
		\System\Core::$template_obj->showHtml();
		
	}
	
	
    public function ajax(): void {
		
		//-----------------------
		if (!isset($_POST['action'])) {
            \System\Core::exit('error _POST action');
		}
		else if ($_POST['action'] == "importFile") {
			error_reporting(E_ALL);
			ini_set('display_errors', 1);

			$importDriver = (string)($_POST['import_driver'] ?? \Services\ImportDriverService::DEFAULT_DRIVER);
			if (\Services\ImportDriverService::isPreviewDriver($importDriver)) {
				\System\Response::okJSON(\Services\ImportDriverService::handleUploadedPreview($_POST, $_FILES));
			}

			require_once $_SERVER['DOCUMENT_ROOT'].'/php_libs/spreadsheet/Classes/PHPExcel.php';
		    $uploadToWh = $_POST['warehouse_dest_id'] ?? 0;
		    $import_type = $_POST['import_type'] ?? 'add_update';
		    // Проверяем, загружен ли файл
		    $logData = array();
		    if (isset($_FILES['import_file']) && $_FILES['import_file']['error'] == UPLOAD_ERR_OK) {
		        $fileTmpPath = $_FILES['import_file']['tmp_name'];

		        try {
		            // Загружаем Excel-файл
		            $objPHPExcel = \PHPExcel_IOFactory::load($fileTmpPath);
		            $warehouses = []; // Массив для хранения данных по складам

		            // Получаем все листы
		            $sheetNames = $objPHPExcel->getSheetNames();
		            foreach ($objPHPExcel->getAllSheets() as $index => $sheet) {
		                $warehouseName = $sheetNames[$index]; // Название листа = название склада
		                $rows = $sheet->toArray(); // Преобразуем лист в массив
		                $items = []; // Массив для подсчета товаров

		                // Пропускаем первую строку (заголовки)
		                array_shift($rows);

		                // Обрабатываем строки
		                foreach ($rows as $row) {
		                    $itemName = !empty($row[1]) ? trim($row[1]) : ""; // Наименование (колонка 2, индекс 1)
		                    if(!empty($row[3])){
		                    	$itemName .= " ".trim($row[3]);
		                    }
		                    if(!empty($row[4])){
		                    	$itemName .= " ".trim($row[4]);
		                    }
		                    if(!empty($row[5])){
		                    	$itemName .= " ".trim($row[5]);
		                    }

		                    // Проверяем, что наименование не пустое
		                    if (!empty($itemName)) {
		                        $priceData = $this->parsePrice($row[7]); // Колонка "Цена на витрине" (индекс 7)
		                        if (!isset($items[$itemName])) {
		                            $items[$itemName] = [
		                                'count' => 1,
		                                'name' => !empty($row[1]) ? trim($row[1]) : "",
		                                'details' => [
		                                    [
		                                        'number'    => $row[0], // №
		                                        'supplier'  => $row[2], // Поставщик
		                                        'tree'      => $row[3], // Дерево
		                                        'form'      => $row[4], // Форма
		                                        'fabric'    => $row[5], // Ткань
		                                        'purchase_price' => $row[6] ?? 0, // Закупка
		                                        'display_price' => $priceData['main_price'], // Цена на витрине
		                                        'sold_price' => $row[8], // Продали (грн)
		                                        'sale_date' => $row[9], // Дата продажи   
		                                        'seller' => $row[10], // Продавец   
		                                        'note' => $row[11], // Примечание
		                                    ]
		                                ] 
		                            ]; 
		                        } else {
		                            // Увеличиваем счетчик и добавляем детали
		                            $items[$itemName]['count']++;
		                            $items[$itemName]['details'][] = [
		                                'number'    => $row[0], // №
		                                'supplier'  => $row[2], // Поставщик
		                                'tree'      => $row[3], // Дерево
		                                'form'      => $row[4], // Форма
		                                'fabric'    => $row[5], // Ткань
		                                'purchase_price' => $row[6] ?? 0, // Закупка
		                                'display_price' => $row[7], // Цена на витрине
		                                'sold_price' => $row[8], // Продали (грн)
		                                'sale_date' => $row[9], // Дата продажи
		                                'seller' => $row[10], // Продавец
		                                'note' => $row[11], // Примечание
		                            ];
		                        }
		                    }
		                }

		                // Сохраняем данные по складу
		                $warehouses[$warehouseName] = $items;
		            }
		            if(empty($uploadToWh)){//если склад не выбран
		                $logData[] = "Склад не выбран. Товары будут загружены в склады где имя листа должно соответствовать имени склада.<br>\n";
		            }else{
		                if(count($warehouses) > 1){
		                    \System\Core::exit("Выбран определённый склад, но в документе > 1 листа. Импорт остановлен<br>\n");
		                }
		            }


		            $attributes_import_list = array(
		                1 => "tree",
		                2 => "form",
		                3 => "fabric"
		            );
		            $supplierRequests = array();

		            foreach ($warehouses as $warehouseName => $items) {
		            	$wh_id = null;
		            	if(!empty($uploadToWh)){
		            		$wh_id = $uploadToWh;
		            	}else{
		                	$wh_check = \Models\Warehouses::getFullInfoCustom(["name"=>$warehouseName]);
		                	$wh_id = isset($wh_check["id"]) ? $wh_check["id"] : null;
		                }
		                if(empty($wh_id)){
		                    $logData[]= "При импорте обнаружено название листа ($warehouseName) не соответствующее наименованию склада.<br>\n";
		                    continue;
		                }else{
		                	$logData[] =  "<br>\n<b>Импортируем товары на склад $warehouseName {$wh_id}:</b><br>\n";
		                    foreach ($items as $itemNameSkleika => $itemDataGlobal) {
		                    	$itemName = $itemDataGlobal["name"];

		                    	$attributesforFind = array();
		                    	$firstDetails = $itemDataGlobal["details"][0];
		                    	foreach ($attributes_import_list as $attr_id => $itemAttrKey) {
		                    		if(!empty($firstDetails[$itemAttrKey])){
		                    			$attributesforFind[$attr_id] = $firstDetails[$itemAttrKey];
		                    		}
		                    	}

		                        $check = \Models\Products::findProductsByNameAndAttributesSQL($itemName, $attributesforFind);

		                        $item_id = isset($check["id"]) ? $check["id"] : null;
		                        $item_insert_count = isset($itemDataGlobal["count"]) ? $itemDataGlobal["count"] : 1;

		                        if(isset($itemDataGlobal["details"]) && is_array($itemDataGlobal["details"])){
			                        foreach ($itemDataGlobal["details"] as $key => $itemData) {
		                        		$supplier_name = !empty($itemData["supplier"]) ? $itemData["supplier"] : "empty";
		                        		$resFindContractor = \Models\Contractors::getFullInfoCustom(["name"=>$supplier_name]);
		                        		$supplier_id = 0;
		                        		if(isset($resFindContractor["id"])){
		                        			$supplier_id = $resFindContractor["id"];
		                        		}else {
		                        			$logData[] =  "<br>\n<b>Не найден поставщик. Устанавливаем значение 'неизвестный'. Для: {$supplier_name}</b><br>\n";
		                        			$supplier_id = 2;
		                        		}

		                        		if( !isset($supplierRequests[$supplier_name]) ){
		                        			$supplierRequests[$supplier_name] = [
												'order_id'	=> 0,
												'manager_id'	=> 0,
												'warehouse_dest_id'	=> $wh_id,
												'supplier_id'	=> $supplier_id, // 1 - мягкая линия 2 - неизвестный поставщик
												'received_date'		=> date("Y-m-d"),
												'delivered_date'	=> date("Y-m-d"),
												'status'	=> 'received',
												'received'	=> 1,
												'delivered'	=> 0,
												'serv_packaging'    => 0,
												'serv_assembly'     => 0,
												'serv_lifting'      => 0,
												'serv_delivery'     => 0,
												'payment_method_id' => 0,
												'comment'           => '',

												'total_amount_income' => 0,       // (сумма всех товаров + доп услуги)
												'prepay'              => 0,
												'postpay'             => 0,
												'total_amount_debt'   => 0,              //Долг клиента

												'products'	=> array()
											];
		                        		}

				                        if($check == false){
				                            if($import_type == "update") continue; //пропускаем добавление, если выбран тип - обновление
				                            $insertProduct = array(
				                                'variations_group_id'   =>  0,    
				                                'source_pr_id'  =>  NULL,   
				                                'source_sku'    =>  '', 
				                                'source_barcode'    =>  NULL, 
				                                'name'  =>  $itemName,   
				                                'source_price'  =>  !empty($itemData["purchase_price"]) ? (float)$itemData["purchase_price"] : 0,   
				                                'category_id'   =>  0,    
				                                'sku'   =>  '',    
				                                'description'   =>  $itemData["note"],    
				                                'price' =>  !empty($itemData["display_price"]) ? (float)$itemData["display_price"] : 0,  
				                                'manufacturer_id'   =>  ($supplier_name == "Мягкая линия" ? 1 : 0),    
				                                'is_used'   =>  0,    
				                                'in_export' =>  1,  
				                                'model' =>  '',  
				                            );


				                            $supplierRequests[$supplier_name]["total_amount_income"] += $insertProduct["source_price"];
				                            $supplierRequests[$supplier_name]["postpay"] += $insertProduct["source_price"];
				                            if( !isset($supplierRequests[$supplier_name]["products"][$item_id]) ){
					                            $supplierRequests[$supplier_name]["products"][$item_id] = array(
													'supplier_request_id'	=> null,
													'product_id'	=> (int)$item_id,
													'quantity'	=> 1,
													'price'		=> (float)$insertProduct["source_price"],
													'note'		=> '', //подпись из поля для ввода
												);
					                        }else{
					                        	$supplierRequests[$supplier_name]["products"][$item_id]["quantity"]++;
					                        }

				                            $logData[] = "Добавлен товар с ID {$item_id}<br>\n";
				                        }else{
				                            if($import_type == "add") continue; //пропускаем обновление, если выбран тип - добавление
				                            $updateProduct = array(
				                                'source_price'  =>  !empty($itemData["purchase_price"]) ? (float)$itemData["purchase_price"] : 0,   
				                                'price' => !empty($itemData["display_price"]) ? (float)$itemData["display_price"] : 0
				                            );
				                            $supplierRequests[$supplier_name]["total_amount_income"] += $updateProduct["source_price"];
				                            $supplierRequests[$supplier_name]["postpay"] += $updateProduct["source_price"];
				                            if( !isset($supplierRequests[$supplier_name]["products"][$item_id]) ){
					                            $supplierRequests[$supplier_name]["products"][$item_id] = array(
													'supplier_request_id'	=> null,
													'product_id'	=> (int)$item_id,
													'quantity'	=> 1,
													'price'		=> (float)$updateProduct["source_price"],
													'note'		=> '', //подпись из поля для ввода
												);
					                        }else{
					                        	$supplierRequests[$supplier_name]["products"][$item_id]["quantity"]++;
					                        }

				                            $logData[] = "Обновлён товар с ID {$item_id}<br>\n";
				                        }
				                        break;//смотрим товар только в 1-й вариации
				                    }
				                }

		                    }
		                }
		            }
							

		        } catch (Exception $e) {
		            $logData[] = "Ошибка при обработке файла: " . $e->getMessage();
		        }
		    } else {
		        $logData[] = "Ошибка загрузки файла.";
		    }

		    \System\Response::okJSON(['logData' => $logData]);
		}
		
		
		//-----------------------
		
		
	}
	
	private function parsePrice($priceString) {
	    // Удаляем пробелы
	    $priceString = !empty($priceString) ? trim($priceString) : "";
	    $mainPrice = null;
	    $discountPrice = null;

	    // Регулярное выражение для формата "число(число)" или просто "число"
	    if (preg_match('/^(\d+)(?:\s*\((\d+)\))?$/', $priceString, $matches)) {
	        $mainPrice = (int)$matches[1]; // Основная цена
	        $discountPrice = isset($matches[2]) ? (int)$matches[2] : null; // Цена в скобках, если есть
	    }

	    return [
	        'main_price' => $mainPrice,
	        'discount_price' => $discountPrice
	    ];
	}
	
		
		
		
		

}
