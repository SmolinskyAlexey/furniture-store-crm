<?php

namespace Controllers;

class Export extends _Base_
{
	public static $tableSettingsKey = 'export';

	public function list(): void
	{
		$data = [
			'export_driver_options' => \Services\ExportDriverService::getDriverOptionsHtml(),
		];

		\System\Core::$template_obj->loadTemplate('export', $data);
		\System\Core::$template_obj->showHtml();
	}

	public function ajax(): void
	{
		if (!isset($_POST['action'])) {
			\System\Core::exit('error _POST action');
		}

		\System\Response::okJSON(\Services\ExportDriverService::handleAjax($_POST));
	}
}
