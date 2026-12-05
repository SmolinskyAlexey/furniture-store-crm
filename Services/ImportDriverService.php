<?php

namespace Services;

class ImportDriverService
{
	public const DEFAULT_DRIVER = 'crm_excel_stock';
	private const PREVIEW_LIMIT = 20;

	private const DRIVERS = [
		self::DEFAULT_DRIVER => [
			'label' => 'CRM Excel stock import',
			'extensions' => ['xlsx', 'xls', 'csv'],
			'mutates' => true,
		],
		'yml' => [
			'label' => 'YML XML (Converter)',
			'extensions' => ['xml', 'yml'],
			'mutates' => false,
		],
		'avito_xml' => [
			'label' => 'Avito XML (Converter)',
			'extensions' => ['xml'],
			'mutates' => false,
		],
		'import_shopify' => [
			'label' => 'Shopify CSV (Converter)',
			'extensions' => ['csv'],
			'mutates' => false,
		],
	];

	public static function getDrivers(): array
	{
		return self::DRIVERS;
	}

	public static function getDriverOptionsHtml(string $selected = self::DEFAULT_DRIVER): string
	{
		$html = '';
		foreach (self::DRIVERS as $key => $driver) {
			$isSelected = $key === $selected ? ' selected' : '';
			$html .= '<option value="' . htmlspecialchars($key) . '"' . $isSelected . '>' . htmlspecialchars($driver['label']) . '</option>';
		}

		return $html;
	}

	public static function isPreviewDriver(string $driver): bool
	{
		return isset(self::DRIVERS[$driver]) && empty(self::DRIVERS[$driver]['mutates']);
	}

	public static function handleUploadedPreview(array $post, array $files): array
	{
		$driver = (string)($post['import_driver'] ?? '');
		if (!self::isPreviewDriver($driver)) {
			return [
				'ok' => false,
				'error' => 'Unsupported import driver',
			];
		}

		if (!isset($files['import_file']) || ($files['import_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
			return [
				'ok' => false,
				'error' => 'Upload error',
			];
		}

		$extension = strtolower(pathinfo((string)$files['import_file']['name'], PATHINFO_EXTENSION));
		if (!in_array($extension, self::DRIVERS[$driver]['extensions'], true)) {
			return [
				'ok' => false,
				'error' => 'Wrong file extension ' . $extension,
			];
		}

		$parsed = self::parseFile($driver, (string)$files['import_file']['tmp_name']);
		$parsed['ok'] = true;
		$parsed['driver'] = $driver;
		$parsed['driver_label'] = self::DRIVERS[$driver]['label'];
		$parsed['dry_run'] = true;
		$parsed['message'] = 'Preview only: products were parsed but not written to CRM yet.';

		return $parsed;
	}

	private static function parseFile(string $driver, string $path): array
	{
		if ($driver === 'yml') {
			return self::parseYml($path);
		}
		if ($driver === 'avito_xml') {
			return self::parseAvitoXml($path);
		}
		if ($driver === 'import_shopify') {
			return self::parseShopifyCsv($path);
		}

		return [
			'rows_all' => 0,
			'rows_preview' => [],
			'errors' => ['Unsupported import driver'],
		];
	}

	private static function parseYml(string $path): array
	{
		$xml = self::loadXml($path);
		if (!$xml || empty($xml->shop)) {
			return self::parseError('Invalid YML XML: shop node missing');
		}

		$categories = [];
		foreach ($xml->shop->categories->category ?? [] as $category) {
			$categories[(string)$category['id']] = trim((string)$category);
		}

		$rows = [];
		$rowsAll = 0;
		foreach ($xml->shop->offers->offer ?? [] as $offer) {
			$rowsAll++;
			if (count($rows) >= self::PREVIEW_LIMIT) {
				continue;
			}

			$categoryId = (string)$offer->categoryId;
			$rows[] = self::compactRow([
				'source' => 'yml',
				'source_pr_id' => (string)$offer['id'],
				'source_sku' => (string)($offer->vendorCode ?? ''),
				'source_name' => (string)($offer->name ?? $offer->model ?? ''),
				'source_price' => (float)($offer->price ?? 0),
				'source_qnt' => (int)($offer->quantity ?? $offer->stock_quantity ?? 0),
				'category_source_id' => $categoryId,
				'category_name' => $categories[$categoryId] ?? '',
				'description' => (string)($offer->description ?? ''),
				'manufacturer' => (string)($offer->vendor ?? ''),
				'images' => self::xmlValuesToArray($offer->picture ?? []),
			]);
		}

		return self::previewResult($rowsAll, $rows);
	}

	private static function parseAvitoXml(string $path): array
	{
		$xml = self::loadXml($path);
		if (!$xml) {
			return self::parseError('Invalid Avito XML');
		}

		$ads = [];
		if (isset($xml->Ad)) {
			$ads = $xml->Ad;
		} elseif (isset($xml->Ads->Ad)) {
			$ads = $xml->Ads->Ad;
		}

		$rows = [];
		$rowsAll = 0;
		foreach ($ads as $ad) {
			$rowsAll++;
			if (count($rows) >= self::PREVIEW_LIMIT) {
				continue;
			}

			$rows[] = self::compactRow([
				'source' => 'avito_xml',
				'source_pr_id' => (string)($ad->Id ?? $ad->AvitoId ?? ''),
				'source_sku' => (string)($ad->Id ?? ''),
				'source_name' => (string)($ad->Title ?? ''),
				'source_price' => (float)($ad->Price ?? 0),
				'category_name' => (string)($ad->Category ?? ''),
				'description' => (string)($ad->Description ?? ''),
				'manufacturer' => (string)($ad->Brand ?? ''),
				'model' => (string)($ad->Model ?? ''),
				'images' => self::avitoImagesToArray($ad),
			]);
		}

		return self::previewResult($rowsAll, $rows);
	}

	private static function parseShopifyCsv(string $path): array
	{
		$handle = fopen($path, 'rb');
		if (!$handle) {
			return self::parseError('Unable to read Shopify CSV');
		}

		$headers = fgetcsv($handle, null, ',', '"', '\\');
		if (!is_array($headers)) {
			fclose($handle);
			return self::parseError('Empty Shopify CSV');
		}

		$headerMap = [];
		foreach ($headers as $index => $header) {
			$headerMap[trim((string)$header)] = $index;
		}

		$required = ['Handle', 'Variant SKU'];
		foreach ($required as $field) {
			if (!isset($headerMap[$field])) {
				fclose($handle);
				return self::parseError("Required column '$field' not found in CSV");
			}
		}

		$rows = [];
		$rowsAll = 0;
		while (($row = fgetcsv($handle, null, ',', '"', '\\')) !== false) {
			$rowsAll++;
			if (count($rows) >= self::PREVIEW_LIMIT) {
				continue;
			}

			$rows[] = self::compactRow([
				'source' => 'shopify_csv',
				'source_pr_id' => self::csvValue($row, $headerMap, 'Handle'),
				'source_sku' => self::csvValue($row, $headerMap, 'Variant SKU'),
				'source_barcode' => self::csvValue($row, $headerMap, 'Variant Barcode'),
				'source_name' => self::csvValue($row, $headerMap, 'Title'),
				'source_price' => (float)self::csvValue($row, $headerMap, 'Variant Price'),
				'description' => self::csvValue($row, $headerMap, 'Body (HTML)'),
				'publication_status' => strtolower(self::csvValue($row, $headerMap, 'Status')) === 'active' ? 'active' : 'draft',
				'images' => array_values(array_filter([self::csvValue($row, $headerMap, 'Image Src')])),
			]);
		}
		fclose($handle);

		return self::previewResult($rowsAll, $rows);
	}

	private static function loadXml(string $path): ?\SimpleXMLElement
	{
		$content = file_get_contents($path);
		if ($content === false || trim($content) === '') {
			return null;
		}

		$xml = simplexml_load_string($content);
		return $xml instanceof \SimpleXMLElement ? $xml : null;
	}

	private static function previewResult(int $rowsAll, array $rows): array
	{
		return [
			'rows_all' => $rowsAll,
			'rows_preview' => $rows,
			'preview_limit' => self::PREVIEW_LIMIT,
			'errors' => [],
		];
	}

	private static function parseError(string $error): array
	{
		return [
			'rows_all' => 0,
			'rows_preview' => [],
			'preview_limit' => self::PREVIEW_LIMIT,
			'errors' => [$error],
		];
	}

	private static function compactRow(array $row): array
	{
		return array_filter($row, static function ($value): bool {
			return $value !== null && $value !== '' && $value !== [];
		});
	}

	private static function xmlValuesToArray($values): array
	{
		$result = [];
		foreach ($values as $value) {
			$result[] = (string)$value;
		}

		return $result;
	}

	private static function avitoImagesToArray(\SimpleXMLElement $ad): array
	{
		$images = [];
		foreach ($ad->Images->Image ?? [] as $image) {
			$url = (string)($image['url'] ?? '');
			if ($url !== '') {
				$images[] = $url;
			}
		}

		return $images;
	}

	private static function csvValue(array $row, array $headerMap, string $key): string
	{
		if (!isset($headerMap[$key])) {
			return '';
		}

		return trim((string)($row[$headerMap[$key]] ?? ''));
	}
}
