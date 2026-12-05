<?php

namespace System;

class Response
{

	public static function showJSONError(string $error, int $http_code = 200, array $add_fields = [])
	{
		$res = [
			'status'    => 'error',
			'error'     => $error
		];

		if (!empty($add_fields)) {
			$res = array_merge($res, $add_fields);
		}

		$jsonResponse = json_encode($res,JSON_UNESCAPED_UNICODE);

		http_response_code($http_code);

		self::sendJsonResponse($jsonResponse);
	}


	public static function okJSON(array $result = [])
	{
		
		$res = [
			'status' => 'ok',
			'ok'  	 => '1',
			'error'  => '0',
		];
		
		if (!empty($result)) {
			$res = array_merge($res, (array)$result);
		}
		
		
		$jsonResponse = json_encode($res,JSON_UNESCAPED_UNICODE);
		
		if (!$jsonResponse) {

			$jsonResponse = json_encode([
				'status' => 'error',
				'error'  => 'error json_encode objects'
			]);
		}
		
		
		http_response_code(200);
		
		self::sendJsonResponse($jsonResponse);
	}

	public static function sendJsonResponse($jsonData, $noCache=TRUE)
	{

		
		// конвертация массива в строку, если надо
		if (is_array($jsonData)) {
			$jsonData = json_encode($jsonData,JSON_UNESCAPED_UNICODE);
		}
		
		
		
		
		
		
		
		
		
		
		
		
		
		header("Access-Control-Allow-Origin: *");
		header('Content-Type: application/json; charset=utf-8');
		
		
		
		if ($noCache) {
			
			header('Cache-Control: no-cache, no-store, max-age=0, must-revalidate');
			header('Pragma: no-cache');
			
		}
		else {
			
			header_remove('Pragma');
			header('Pragma: public');
			
			header('Expires: '. gmdate("D, d M Y H:i:s", (time() + (365 * 24 * 60 * 60)) ) .' GMT');
			
			header('ETag: '. md5($jsonData) );
			
		}
		
		
		self::echoGzEncodeIfNeeded(self::minifyJSON($jsonData));
		
		Core::exit();
	}



	public static function minifyJSON($jsonStr)
	{

		$jsonStr = self::minifyHTML($jsonStr);


		$jsonStr = json_encode(json_decode($jsonStr), JSON_UNESCAPED_UNICODE);

		return $jsonStr;
	}
	public static function minifyHTML($data)
	{


		$data = preg_replace('/\s+/u',  ' ', $data);
		$data = preg_replace('/\t+/u',  ' ', $data);
		$data = preg_replace('/\t\t+/', ' ', $data);


		return $data;
	}




	public static function echoGzEncodeIfNeeded($data)
	{
		
		if (isset($_SERVER['HTTP_ACCEPT_ENCODING']) && (strpos($_SERVER['HTTP_ACCEPT_ENCODING'], 'gzip') !== false) && (strLen($data) > 60)) {
			
			$compressed = gzEncode($data, 4);

			header('Content-Encoding: gzip');
			header('Content-Length: ' . strlen($compressed));

			echo $compressed;
		}
		else {
			echo $data;
		}
	}




	public static function pageForbidden()
	{
		http_response_code(302);
		// A shared link to the AI assistant page returns there after login (fixed allowlist, no open redirect).
		$return = strtok((string)($_SERVER['REQUEST_URI'] ?? ''), '?') === '/ai-assistant/' ? '?return=ai-assistant' : '';
		header('Location: /login/' . $return);
		exit;
	}

	
	public static function pageNotFound()
	{
		http_response_code(404);

		if (Core::$template_obj) {
			Core::$template_obj->loadTemplate('errors/404');
			Core::$template_obj->showHtml();
		}

		Core::exit();
	}

	
	public static function accessDenied(bool $show_html = true)
	{
		http_response_code(403);

		if ($show_html && Core::$template_obj) {
			Core::$template_obj->loadTemplate('errors/403');
			Core::$template_obj->showHtml();
		}

		Core::exit();
	}
	
	
	
}