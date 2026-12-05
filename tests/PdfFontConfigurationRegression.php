<?php
declare(strict_types=1);

define('PATH', dirname(__DIR__));

function check(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$fontDirectory = PATH . '/php_libs/Mpdf/data/fonts';
$expectedFonts = [
    'DejaVuSansCondensed.ttf',
    'DejaVuSansCondensed-Bold.ttf',
    'DejaVuSansCondensed-Oblique.ttf',
    'DejaVuSansCondensed-BoldOblique.ttf',
    'DejaVuSerifCondensed.ttf',
    'DejaVuSerifCondensed-Bold.ttf',
    'DejaVuSerifCondensed-Italic.ttf',
    'DejaVuSerifCondensed-BoldItalic.ttf',
    'DejaVuSansMono.ttf',
    'Montserrat-Regular.ttf',
    'Montserrat-Italic.ttf',
    'Montserrat-Bold.ttf',
];

foreach ($expectedFonts as $font) {
    check(is_file($fontDirectory . '/' . $font), 'Missing mPDF font: ' . $font);
}

$fpdi = PATH . '/php_libs/setasign/Fpdi/FpdiTrait.php';
check(is_file($fpdi), 'mPDF directly requires the FPDI trait');
check(strpos((string)file_get_contents($fpdi), 'trait FpdiTrait') !== false, 'FPDI must contain PHP source, not an LFS pointer');

$config = file_get_contents(PATH . '/php_libs/Mpdf/Config/ConfigVariables.php');
check(strpos((string)$config, "PATH.'/php_libs/Mpdf/data/fonts'") !== false, 'mPDF must use its own font directory');
check(stripos((string)$config, 'TCPDF') === false, 'mPDF configuration must not reference TCPDF');

$helper = file_get_contents(PATH . '/Helpers/Html2Pdf.php');
check(strpos((string)$helper, "'R' => 'Montserrat-Regular.ttf'") !== false, 'mPDF custom regular font missing');
check(strpos((string)$helper, "'B' => 'Montserrat-Bold.ttf'") !== false, 'mPDF custom bold font missing');

echo "PASS: mPDF owns all configured CRM PDF fonts\n";
