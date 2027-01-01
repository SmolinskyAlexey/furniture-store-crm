<?php
declare(strict_types=1);

$tests = [
    'ClosedCashPeriodRegression.php',
    'DbMigrationsRegression.php',
    'FurnitureBusinessRegression.php',
    'OrderPaymentDatesRegression.php',
    'OverheadExpensesRegression.php',
    'AttributesValuesRegression.php',
    'BaseModelEscapingRegression.php',
    'BaseModelGettersRegression.php',
    'StockBalancesUpdateRegression.php',
    'BaseModelFiltersRegression.php',
    'ReportsStockAndPeriodRegression.php',
    'ShiftsCashDatesRegression.php',
    'StockRegisterRollbackRegression.php',
    'RouterRolesRegression.php',
    'LoginLogRegression.php',
    'AiAssistantPageRegression.php',
    'ClientPhoneRegression.php',
    'ClientSegmentsRegression.php',
    'TemplateRenderRegression.php',
    'CardDisplayRegression.php',
    'ImportDriversRegression.php',
    'LegacyExcelImportRegression.php',
    'ExportDriversRegression.php',
    'PdfFontConfigurationRegression.php',
    'PdfGenerationRegression.php',
    'ImageUploadSecurityRegression.php',
    'AssetBundleRegression.php',
];

$failures = 0;
foreach ($tests as $test) {
    $path = __DIR__ . '/' . $test;
    echo "\n== {$test} ==\n";
    $command = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($path);
    if (isset($argv[1]) && in_array($test, ['PdfGenerationRegression.php', 'AssetBundleRegression.php', 'LegacyExcelImportRegression.php'], true)) {
        $output = rtrim($argv[1], '/\\') . '/' . pathinfo($test, PATHINFO_FILENAME) . '-' . bin2hex(random_bytes(4));
        $command .= ' ' . escapeshellarg($output);
    }
    passthru($command, $exitCode);
    $failures += $exitCode === 0 ? 0 : 1;
}

exit($failures > 0 ? 1 : 0);
