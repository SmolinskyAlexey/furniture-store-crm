<?php
	
namespace Controllers;

use System\Core;

class Categories extends _Base_ {

	public static $tableSettingsKey = 'categories';
	
    protected const MODEL_CLASS = \Models\Categories::class;
	
	public function __construct()
	{
		\System\Template::$createBtn = true;
	}
	
	public static function getTableHead($only_values = false, $show_all = false, $filters = [])
	{
		
		$table_head = array();
		$table_head['id'] = array(
			'name' => 'id',
			'column_td' => 'id'
		);
		$table_head['name'] = array(
			'name' => 'name',
			'column_td' => 'name'
		);
		$table_head['parent_id'] = array(
			'name' => 'parent_category',
			'column_td' => 'parent_id'
		);
		$table_head['prefix'] = array(
			'name' => 'prefix',
			'column_td' => 'prefix'
		);
		$table_head['attributes_ids'] = array(
			'name' => 'attributes_ids',
			'column_td' => 'attributes_ids'
		);


		$table_head['actions'] = array(
			'name' => 'actions',
			'column_td' => 'actions'
		);

		return self::getTableHeadHtml($table_head, $only_values, $show_all);	
	}

	public function list(): void {
		
		$data = self::getDataForTemplate_List();
		$data['is_big_popup'] = true;
		
		$data['page-id'] = 'categories-page';
		
		Core::$template_obj->loadTemplate('_default_', $data);
		Core::$template_obj->showHtml();
		
	}
	
	
    public function ajax(): void {
		
		if (!isset($_POST['action'])) {
            \System\Core::exit('error _POST action');
		}
		
		
		
		
		if ($_POST['action'] == 'get_list') {
			
            $offset = (isset($_POST['offset']) ? $_POST['offset'] : 0);
			$limit  = (isset($_POST['limit'])  ? $_POST['limit']  : 5);
			$resp = \Models\Categories::getList($offset, $limit, $_POST);
			
			$list = array();
			foreach ($resp as $key => $value) {

				foreach ($value as $col_name => $cell_value) {

	                if($col_name == "parent_id"){
	                	$cell_value = self::MODEL_CLASS::getNameById((int)$cell_value);
	                }
					if ($col_name === 'name') {
						if(!empty($value["img"])){

							$previewPath =$value["img"]; 
			        		if(strpos($value["img"], "http") !== 0){//если текст не начинается с http
				        		$preview_path = "/assets/categoriesImages/{$value["id"]}/preview/".basename($value["img"]);
				        	}
				        	

							$cell_value = "<img src='{$previewPath}' height='50px'> ".$cell_value;
						}
					}
					$value[$col_name] = $cell_value;
				}

				$list[] = $value;
			}
			
			
			\System\Response::okJSON([
				'list'      => $list,
				'total_num' => \Models\Categories::getNumRecords($_POST),
			]);
			

			
		}
		
		
		
		
	
	
		//-----------------------
		if ($_POST['action'] == 'add') {
			
			$insert = [
				'parent_id'         => (int)$_POST['parent_id'],
				'name'	=> (string)$_POST['name'],
				'attributes_ids'	=> (string)$_POST['attributes_ids'],
				'in_export'         => (!empty($_POST['in_export']) ? 1 : 0), 
			];
			
			$id = self::MODEL_CLASS::insert($insert);
				
			// Создаем директорию для продукта
		    $basePath = $_SERVER['DOCUMENT_ROOT'] . "/assets/categoriesImages/{$id}/";
		    $previewPath = $basePath . "preview/";
		    
		    if (!file_exists($basePath)) {
		        mkdir($basePath, 0755, true);
		        mkdir($previewPath, 0755, true);
		    }
		    
		    // Массив для обновления путей к изображениям
		    $update = [];
		    
		    // Обрабатываем каждое изображение
		    $i = "";
	        $fileKey = "img{$i}";
	        if (isset($_FILES[$fileKey]) && $_FILES[$fileKey]['error'] === UPLOAD_ERR_OK) {
		        try {
		            $filename = \Helpers\ImageUpload::store($_FILES[$fileKey], $basePath, "img{$i}_");
		            $originalDest = $basePath . $filename;
		            $previewDest = $previewPath . $filename;

		            if (self::createPreview($originalDest, $previewDest)) {
		                $update[$fileKey] = "/assets/categoriesImages/{$id}/{$filename}";
		            } else {
		                @unlink($originalDest);
		                $update[$fileKey] = '';
		            }
		        } catch (\RuntimeException $exception) {
		            error_log('Category image upload rejected: ' . $exception->getMessage());
		            $update[$fileKey] = '';
		        }
	        } else {
	            $update[$fileKey] = '';
	        }
		    
		    // Обновляем запись с путями к изображениям
		    if (!empty($update)) {
		        self::MODEL_CLASS::update($id, $update);
		    }

			\System\Response::okJSON(['id' => $id]);
			
		}
		
		else if ($_POST['action'] == 'edit') {
			
			$id = (int) $_POST['item_id'];
			if ($id > 0) {
				
				$check = self::MODEL_CLASS::checkItemByID($id);
				if (empty($check)) {
					\System\Core::exit('error');
				}
				
				$update = [
					'parent_id'         => (int)$_POST['parent_id'],
					'name'	=> (string)$_POST['name'],
					'attributes_ids'	=> (string)$_POST['attributes_ids'],
					'in_export'         => (!empty($_POST['in_export']) ? 1 : 0), 
				];
				
				// Обрабатываем изображения для обновления
			    $basePath = $_SERVER['DOCUMENT_ROOT'] . "/assets/categoriesImages/{$id}/";
			    $previewPath = $basePath . "preview/";
			    
			    if (!file_exists($basePath)) {
		        mkdir($basePath, 0755, true);
		        mkdir($previewPath, 0755, true);
			    }
			    function delImage($check, $fileKey){
			    	if( isset($check[$fileKey]) && !empty($check[$fileKey]) ){
	        			$bn = basename($check[$fileKey]);
	        			if(file_exists($_SERVER['DOCUMENT_ROOT']."/assets/categoriesImages/{$check["id"]}/$bn")){
	        				unlink( ($_SERVER['DOCUMENT_ROOT'])."/assets/categoriesImages/{$check["id"]}/$bn" );
	        			} 
	        			if(file_exists($_SERVER['DOCUMENT_ROOT']."/assets/categoriesImages/{$check["id"]}/preview/$bn")){
	        				unlink( ($_SERVER['DOCUMENT_ROOT'])."/assets/categoriesImages/{$check["id"]}/preview/$bn" );
	        			}
	        			return true;
	        		}
	        		return false;
			    }
			    $i = "";
		        $fileKey = "img{$i}";
		        if (isset($_FILES[$fileKey]) && $_FILES[$fileKey]['error'] === UPLOAD_ERR_OK) {
		            try {
		                $filename = \Helpers\ImageUpload::store($_FILES[$fileKey], $basePath, "img{$i}_");
		                $originalDest = $basePath . $filename;
		                $previewDest = $previewPath . $filename;

		                if (self::createPreview($originalDest, $previewDest)) {
		                    delImage($check, $fileKey);
		                    $update[$fileKey] = "/assets/categoriesImages/{$id}/{$filename}";
		                } else {
		                    @unlink($originalDest);
		                }
		            } catch (\RuntimeException $exception) {
		                error_log('Category image upload rejected: ' . $exception->getMessage());
		            }
		        } else {
		            // Если изображение не передано, сохраняем текущее значение
		        	if(isset($_POST[$fileKey.'_delete']) && !empty($_POST[$fileKey.'_delete'])){ // если попросили удалить
		        		$res_del = delImage($check, $fileKey);
		        		if($res_del){
		                	$update[$fileKey] = '';
		                }
		        	}
		        }

				self::MODEL_CLASS::update($id, $update);
				
				
				\System\Response::okJSON();
				
				
			}
			\System\Response::showJSONError('Не передан id');
		
		}
		
		
		
		
		//TODO отвязать товары/категории перед удалением
		
		//-----------------------
		self::ajaxActionsCommon();
		
		
		
		
		
    }






    public static function createPreview($sourcePath, $previewPath, $maxSize = 200) {// Функция для создания превью изображения
	
	    $image = null;
	    $imageInfo = getimagesize($sourcePath);
	    $mime = $imageInfo['mime'];
	    
	    switch ($mime) {
	        case 'image/jpeg':
	            $image = imagecreatefromjpeg($sourcePath);
	            break;
	        case 'image/png':
	            $image = imagecreatefrompng($sourcePath);
	            break;
	        case 'image/gif':
	            $image = imagecreatefromgif($sourcePath);
	            break;
	        default:
	            return false;
	    }
	    
	    $width = imagesx($image);
	    $height = imagesy($image);
	    
	    // Вычисляем новое соотношение сторон
	    $ratio = min($maxSize / $width, $maxSize / $height);
	    $newWidth = round($width * $ratio);
	    $newHeight = round($height * $ratio);
	    
	    $preview = imagecreatetruecolor($newWidth, $newHeight);
	    
	    // Для PNG сохраняем прозрачность
	    if ($mime === 'image/png') {
	        imagealphablending($preview, false);
	        imagesavealpha($preview, true);
	    }
	    
	    imagecopyresampled($preview, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
	    
	    // Сохраняем превью
	    switch ($mime) {
	        case 'image/jpeg':
	            imagejpeg($preview, $previewPath, 80);
	            break;
	        case 'image/png':
	            imagepng($preview, $previewPath, 8);
	            break;
	        case 'image/gif':
	            imagegif($preview, $previewPath);
	            break;
	    }
	    
	    imagedestroy($image);
	    imagedestroy($preview);
	    return true;
	}












}
