<?php
/**
 * PHPExcel
 *
 * Copyright (c) 2006 - 2015 PHPExcel
 *
 * This library is free software; you can redistribute it and/or
 * modify it under the terms of the GNU Lesser General Public
 * License as published by the Free Software Foundation; either
 * version 2.1 of the License, or (at your option) any later version.
 *
 * This library is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the GNU
 * Lesser General Public License for more details.
 *
 * You should have received a copy of the GNU Lesser General Public
 * License along with this library; if not, write to the Free Software
 * Foundation, Inc., 51 Franklin Street, Fifth Floor, Boston, MA  02110-1301  USA
 *
 * @category   PHPExcel
 * @package    PHPExcel
 * @copyright  Copyright (c) 2006 - 2015 PHPExcel (http://www.codeplex.com/PHPExcel)
 * @license    http://www.gnu.org/licenses/old-licenses/lgpl-2.1.txt	LGPL
 * @version    ##VERSION##, ##DATE##
 */

/** Error reporting */
/*error_reporting(E_ALL);
ini_set('display_errors', TRUE);
ini_set('display_startup_errors', TRUE);*/
date_default_timezone_set('Europe/London');

if (PHP_SAPI == 'cli')
    die('This example should only be run from a Web Browser');



    /** Include PHPExcel */
    require_once $_SERVER['DOCUMENT_ROOT'] . 'php_libs/spreadsheet/Classes/PHPExcel.php';


// Create new PHPExcel object
    $objPHPExcel = new PHPExcel();



    $objPHPExcel->getActiveSheet()->mergeCells('A2:F2');
    $objPHPExcel->getActiveSheet()->setCellValue('A2', 'Коммерческое предложение Дата:'. date('d.m.Y'));
    $objPHPExcel->getActiveSheet()->getStyle("A2")->getFont()->setSize(16);

    $objPHPExcel->getActiveSheet()->getRowDimension(2)->setRowHeight(30);

    $objPHPExcel->setActiveSheetIndex(0)
        ->setCellValue('A3', '№')
        ->setCellValue('B3', 'Внешний вид')
        ->setCellValue('C3', "Производитель /модель")
        ->setCellValue('D3', 'Наименование / характеристика')
        ->setCellValue('E3', 'Кол-во, шт.')
        ->setCellValue('F3', 'Цена в грн');

    $objPHPExcel->getActiveSheet()->getColumnDimension('A')->setWidth(10);
    $objPHPExcel->getActiveSheet()->getColumnDimension('B')->setWidth(30);
    $objPHPExcel->getActiveSheet()->getColumnDimension('C')->setWidth(17);
    $objPHPExcel->getActiveSheet()->getColumnDimension('D')->setWidth(80);
    $objPHPExcel->getActiveSheet()->getColumnDimension('E')->setWidth(10);
    $objPHPExcel->getActiveSheet()->getColumnDimension('F')->setWidth(20);

    $objPHPExcel->getActiveSheet()->getStyle('A1:F999')->getAlignment()->setWrapText(true);
    $objPHPExcel->getActiveSheet()->getStyle('A1:F999')->getAlignment()->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_CENTER);
    $objPHPExcel->getActiveSheet()->getStyle('D2:D999')->getAlignment()->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_LEFT);
    $objPHPExcel->getActiveSheet()->getStyle('A1:F999')->getAlignment()->setVertical(PHPExcel_Style_Alignment::VERTICAL_CENTER);




// Add some data
    $k = 5;
    $i = 1;

    $objPHPExcel->getActiveSheet()->mergeCells('A'.$k.':F'.$k);
    $objPHPExcel->getActiveSheet()->getRowDimension($k)->setRowHeight(150);
    $objRichText = new PHPExcel_RichText();
    $objPayable = $objRichText->createTextRun("*Гарантия на новое оборудования предоставляется в течении 12 мес. \n *Гарантия на не новое оборудование 2 меcяца \n *В стоимость оборудования не включены: \n");
    $objPayable->getFont()->setColor(
        new PHPExcel_Style_Color( PHPExcel_Style_Color::COLOR_RED )
    );
    $objRichText->createText(" - доставка на объект + разгрузочно-погрузочные работы \n - подключение оборудования и пуско-наладочные работы \n - расходные материаллы для подключения оборудования (кабель, шланги, краны и т.п.)");
    $objPHPExcel->getActiveSheet()->getCell('A'.$k)->setValue($objRichText);

    $objPHPExcel->getActiveSheet()->getStyle('A'.$k. ':F'.$k)->getAlignment()->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_LEFT);
    $k++;




// Rename worksheet
    $objPHPExcel->getActiveSheet()->setTitle('buhoreca');


// Set active sheet index to the first sheet, so Excel opens this as the first sheet
    $objPHPExcel->setActiveSheetIndex(0);


// Redirect output to a client’s web browser (Excel2007)
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment;filename="buhoreca.xlsx"');
    header('Cache-Control: max-age=0');
// If you're serving to IE 9, then the following may be needed
    header('Cache-Control: max-age=1');

// If you're serving to IE over SSL, then the following may be needed
    header('Expires: Mon, 26 Jul 1997 05:00:00 GMT'); // Date in the past
    header('Last-Modified: ' . gmdate('D, d M Y H:i:s') . ' GMT'); // always modified
    header('Cache-Control: cache, must-revalidate'); // HTTP/1.1
    header('Pragma: public'); // HTTP/1.0

    $objWriter = PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel2007');
    $objWriter->save('php://output');

exit;
