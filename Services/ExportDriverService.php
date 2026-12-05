<?php

namespace Services;

class ExportDriverService
{
	public const DEFAULT_DRIVER = 'yml';
	public const DEFAULT_CHUNK_SIZE = 500;
	public const MAX_CHUNK_SIZE = 5000;
	private const PREVIEW_LIMIT = 20;

	private const DRIVERS = [
		'avito' => [
			'label' => 'Avito XML (Converter)',
			'format' => 'xml',
			'filename' => 'avito.xml',
			'filters' => ['only_with_price' => 1],
		],
		'yml' => [
			'label' => 'YML XML (Converter)',
			'format' => 'xml',
			'filename' => 'yml.xml',
			'filters' => ['only_with_price' => 1],
		],
		'yml_light' => [
			'label' => 'YML Light XML (Converter)',
			'format' => 'xml',
			'filename' => 'yml_light.xml',
			'filters' => ['only_with_price' => 1],
		],
		'shopify_csv' => [
			'label' => 'Shopify Products CSV (Converter)',
			'format' => 'csv',
			'filename' => 'shopify_export.csv',
			'filters' => ['only_with_price' => 1],
		],
		'shopify_inventory_csv' => [
			'label' => 'Shopify Inventory CSV (Converter)',
			'format' => 'csv',
			'filename' => 'shopify_inventory_export.csv',
			'filters' => [],
		],
		'shopify_export_prices' => [
			'label' => 'Shopify Prices CSV (Converter)',
			'format' => 'csv',
			'filename' => 'shopify_prices_export.csv',
			'filters' => ['only_with_price' => 1],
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

	public static function handleAjax(array $request): array
	{
		$action = (string)($request['action'] ?? '');
		if ($action === 'export_driver_plan') {
			return self::buildPlan($request);
		}
		if ($action === 'export_driver_preview') {
			return self::buildPreview($request);
		}
		if ($action === 'export_driver_run') {
			return [
				'ok' => false,
				'error' => 'Export drivers are preview-only in CRM at this stage',
			];
		}

		return [
			'ok' => false,
			'error' => 'Unsupported export action',
		];
	}

	public static function buildPlan(array $request): array
	{
		$driverKey = self::normalizeDriverKey((string)($request['export_driver'] ?? self::DEFAULT_DRIVER));
		$filters = self::buildProductFilters($driverKey, $request);
		$productIds = \Models\Products::getListIds($filters);
		$total = count($productIds);
		$chunkSize = self::normalizeChunkSize($request['chunk_size'] ?? null);

		return [
			'ok' => true,
			'driver' => $driverKey,
			'driver_info' => self::DRIVERS[$driverKey],
			'total' => $total,
			'chunk_size' => $chunkSize,
			'chunks' => self::countChunks($total, $chunkSize),
			'dry_run' => true,
		];
	}

	public static function buildPreview(array $request): array
	{
		$driverKey = self::normalizeDriverKey((string)($request['export_driver'] ?? self::DEFAULT_DRIVER));
		$filters = self::buildProductFilters($driverKey, $request);
		$chunkSize = min(self::PREVIEW_LIMIT, self::normalizeChunkSize($request['chunk_size'] ?? self::PREVIEW_LIMIT));
		$products = \Models\Products::getList(0, $chunkSize, $filters);
		$rows = [];

		foreach ($products as $product) {
			$rows[] = self::normalizeProductRow($driverKey, $product);
		}

		return [
			'ok' => true,
			'driver' => $driverKey,
			'rows_preview' => $rows,
			'preview_limit' => self::PREVIEW_LIMIT,
			'dry_run' => true,
		];
	}

	public static function buildProductFilters(string $driverKey, array $request = []): array
	{
		$driverKey = self::normalizeDriverKey($driverKey);
		$filters = self::DRIVERS[$driverKey]['filters'];

		if (isset($request['category_id']) && (int)$request['category_id'] > 0) {
			$filters['category_id'] = (int)$request['category_id'];
		}
		if (isset($request['ids'])) {
			$filters['ids'] = is_array($request['ids']) ? $request['ids'] : [$request['ids']];
		}

		return $filters;
	}

	public static function normalizeChunkSize($value): int
	{
		$chunkSize = (int)$value;
		if ($chunkSize <= 0) {
			return self::DEFAULT_CHUNK_SIZE;
		}

		return min($chunkSize, self::MAX_CHUNK_SIZE);
	}

	public static function countChunks(int $total, int $chunkSize): int
	{
		if ($total <= 0) {
			return 0;
		}

		return (int)ceil($total / max(1, $chunkSize));
	}

	public static function normalizeProductRow(string $driverKey, array $product): array
	{
		$driverKey = self::normalizeDriverKey($driverKey);
		$row = [
			'id' => (int)($product['id'] ?? 0),
			'sku' => (string)($product['source_sku'] ?? $product['sku'] ?? ''),
			'name' => (string)($product['source_name'] ?? $product['name'] ?? ''),
			'price' => (float)($product['price'] ?? $product['source_price'] ?? 0),
			'quantity' => (int)($product['source_qnt'] ?? 0),
			'category_id' => (int)($product['category_id'] ?? 0),
		];

		if ($driverKey === 'avito') {
			$row['title'] = $row['name'] . ($row['sku'] !== '' ? ' | ' . $row['sku'] : '');
			$row['availability'] = $row['quantity'] > 0 ? 'В наличии' : 'Под заказ';
		} elseif (strpos($driverKey, 'shopify') === 0) {
			$row['handle'] = $row['id'] > 0 ? 'id-' . $row['id'] : '';
			$row['status'] = 'active';
		}

		return array_filter($row, static function ($value): bool {
			return $value !== null && $value !== '';
		});
	}

	private static function normalizeDriverKey(string $driverKey): string
	{
		return isset(self::DRIVERS[$driverKey]) ? $driverKey : self::DEFAULT_DRIVER;
	}
}
