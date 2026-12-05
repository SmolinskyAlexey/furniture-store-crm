<?php

namespace Controllers;

class Index extends _Base_ {
	
	public static $tableSettingsKey = 'index';
	
	
	public function default()
	{
		echo 'default';
		exit;
	}
	

	public function showIndexPage()
	{
		if ( !empty(\System\Core::$template_obj) ) {
			
			// -------------
			$data = [];
			
			
			
			// -------------
			\System\Core::$template_obj->loadTemplate('index', $data);
			\System\Core::$template_obj->showHtml();
			
		}
		
		echo 'showIndexPage error - ';
		
		
	}
	
	
	
	
	public function ajax(): void {
		
		if (!isset($_POST['action'])) {
			\System\Core::exit('error _POST action');
		}
		
		
		
    }
	
	
	
	
	
	
	
	
	
	
	
	
	
	
	
}