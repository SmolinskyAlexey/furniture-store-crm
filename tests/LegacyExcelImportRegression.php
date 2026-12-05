<?php
declare(strict_types=1);
// Exercise the same retained PHPExcel loader as Controllers/Import.php, without DB writes.
define('PATH', dirname(__DIR__));
// This checks actual import data; upstream legacy deprecations are independent of duplicate removal.
error_reporting(E_ALL & ~E_DEPRECATED);
$output = $argv[1] ?? (sys_get_temp_dir() . '/furniture-excel-' . bin2hex(random_bytes(6)));
if (file_exists($output)) throw new RuntimeException('Use a new isolated output directory');
mkdir($output, 0775, true);
require PATH . '/php_libs/spreadsheet/Classes/PHPExcel.php';
$zip = new ZipArchive();
$xlsx = $output . '/fixture.xlsx';
if ($zip->open($xlsx, ZipArchive::CREATE) !== true) throw new RuntimeException('Cannot create XLSX fixture');
$parts = [
    '[Content_Types].xml' => '<?xml version="1.0"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/></Types>',
    '_rels/.rels' => '<?xml version="1.0"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>',
    'xl/workbook.xml' => '<?xml version="1.0"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Меблі" sheetId="1" r:id="rId1"/></sheets></workbook>',
    'xl/_rels/workbook.xml.rels' => '<?xml version="1.0"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/></Relationships>',
    'xl/worksheets/sheet1.xml' => '<?xml version="1.0"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData><row r="1"><c r="A1" t="inlineStr"><is><t>Товар</t></is></c><c r="B1"><v>100</v></c></row><row r="2"><c r="A2" t="inlineStr"><is><t>Крісло</t></is></c><c r="B2"><v>23.5</v></c></row></sheetData></worksheet>',
];
foreach ($parts as $name => $xml) $zip->addFromString($name, $xml);
$zip->addFromString('[Content_Types].xml', str_replace('</Types>', '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/><Override PartName="/xl/sharedStrings.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sharedStrings+xml"/></Types>', $parts['[Content_Types].xml']));
$zip->addFromString('xl/_rels/workbook.xml.rels', str_replace('</Relationships>', '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/><Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/sharedStrings" Target="sharedStrings.xml"/></Relationships>', $parts['xl/_rels/workbook.xml.rels']));
$zip->addFromString('xl/sharedStrings.xml', '<?xml version="1.0"?><sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" count="2" uniqueCount="2"><si><t>Товар</t></si><si><t>Крісло</t></si></sst>');
$zip->addFromString('xl/worksheets/sheet1.xml', str_replace(['t="inlineStr"><is><t>Товар</t></is>', 't="inlineStr"><is><t>Крісло</t></is>'], ['t="s"><v>0</v>', 't="s"><v>1</v>'], $parts['xl/worksheets/sheet1.xml']));
$zip->addFromString('xl/styles.xml', '<?xml version="1.0"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><fonts count="1"><font><sz val="11"/><name val="Calibri"/></font></fonts><fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills><borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/></cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>');
$zip->close();
$book = PHPExcel_IOFactory::load($xlsx);
$values = $book->getActiveSheet()->toArray();
if ($values[1][0] !== 'Крісло' || (float)$values[1][1] !== 23.5 || $book->getSheetCount() !== 1) {
    throw new RuntimeException('Actual XLSX import values differ');
}
$xls = $output . '/fixture.xls';
PHPExcel_IOFactory::createWriter($book, 'Excel5')->save($xls);
$legacy = PHPExcel_IOFactory::load($xls)->getActiveSheet()->toArray();
if ($legacy[1][0] !== 'Крісло' || (float)$legacy[1][1] !== 23.5) {
    throw new RuntimeException('Actual XLS import values differ');
}
foreach (get_included_files() as $included) {
    $normalized = str_replace('\\', '/', $included);
    if (str_contains($normalized, '/vendor/PHPExcel-1.8/') || str_contains($normalized, '/vendor/PhpSpreadsheet/')) {
        throw new RuntimeException('Import unexpectedly used an obsolete duplicate library');
    }
}
echo "PASS: actual XLSX and XLS import through retained PHPExcel, Cyrillic and numeric cells; no duplicate vendor library\n";
