<?php

namespace Helpers;

class Html2Pdf
{


	public static function createPDF($htmlContent = '', array $params = [])
	{
		global $AUTH_EMPLOYEE;
		if (empty($htmlContent)) {
			return FALSE;
		}

		// ---------------------------------------------------------
		require_once PATH .'/php_libs/Mpdf/Mpdf.php';

		
		$defaultFontVariables = (new \Mpdf\Config\FontVariables())->getDefaults();
		
		$params = array_merge([
			'mode'   => 'utf-8',
			'format' => 'A4',
			'fontdata' => array_merge($defaultFontVariables['fontdata'], [
				'montserrat' => [
					'R' => 'Montserrat-Regular.ttf',
					'I' => 'Montserrat-Italic.ttf',
					'B' => 'Montserrat-Bold.ttf',
				],
			]),
		], $params);

		
		$pdf = new \Mpdf($params);
		
		$pdf->SetCreator('Soft-Pro WebCRM');
		$pdf->SetAuthor($AUTH_EMPLOYEE['name'] ?? '-');
		$pdf->SetTitle($params['doc_title'] ?? '---');
		
		if (isSet($params['background'])) {
			$pdf->SetDefaultBodyCSS('background', $params['background']);
		}

		
		
		$htmlContent = html_entity_decode($htmlContent);
		$htmlContent = str_replace('<p><!-- pagebreak --></p>', '<pagebreak/>',  $htmlContent );
		$htmlContent = str_replace('<!-- pagebreak -->',  		'<pagebreak/>',  $htmlContent );
		$pdf->WriteHTML($htmlContent);

		return $pdf;
	}





	public static function createAndForceDownload($htmlContent = '', array $params = [])
	{

		// ---------------------------------------------------------
		$pdf = self::createPDF($htmlContent, $params);

		if (empty($pdf)) {
			\System\Response::showJSONError('error pdf');
		}



		// ----------------------
		$file_name = uniqid() . '.pdf';

		if (isset($params['file_name']) && !empty($params['file_name'])) {

			$file_name = \Helpers\Processing\StringData::prepareFileName(strToLower($params['file_name']));
			$file_name = str_replace('/',  '-',  $file_name);
		}


		// output PDF document
		// ----------------------
		$pdf->Output($file_name, 'I');
	}
 
	
}