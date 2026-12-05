<?php

namespace Services\Api;

class CatalogService
{
    public static function search(array $input): array
    {
        $pageSize = self::pageSize($input['page_size'] ?? $input['limit'] ?? 20);
        $pageOffset = max(0, (int)($input['page_offset'] ?? $input['offset'] ?? 0));
        $filters = self::filters($input);
        $directIds = $filters['_direct_ids'] ?? null;
        unset($filters['_direct_ids']);

        $oldWarehouse = $_POST['warehouse_id'] ?? null;
        if (isset($input['warehouse_id']) && $input['warehouse_id'] !== '') {
            $_POST['warehouse_id'] = (int)$input['warehouse_id'];
        }

        if (is_array($directIds)) {
            $rows = self::productsByIds($directIds, $pageOffset, $pageSize);
            $total = count($directIds);
        } else {
            $rows = \Models\Products::getList($pageOffset, $pageSize, $filters);
            $total = \Models\Products::getNumRecords($filters);
        }

        if ($oldWarehouse === null) {
            unset($_POST['warehouse_id']);
        } else {
            $_POST['warehouse_id'] = $oldWarehouse;
        }

        $items = [];
        foreach ((array)$rows as $row) {
            $items[] = self::formatProduct($row, $input);
        }

        return [
            'list' => $items,
            'total_num' => $total,
            'page_size' => $pageSize,
            'page_offset' => $pageOffset,
            'has_more' => ($pageOffset + $pageSize) < $total,
        ];
    }

    public static function get(int $id): array
    {
        $item = \Models\Products::getFullInfo($id, []);
        if (empty($item)) {
            \System\Response::showJSONError('product not found', 404);
        }

        return ['product' => self::formatProduct($item, ['include_description' => 1])];
    }

    public static function stockCheck(array $input): array
    {
        $searchInput = $input;
        $searchInput['page_size'] = $input['page_size'] ?? 10;
        $searchInput['page_offset'] = 0;

        if (!empty($input['product_id']) && empty($input['id'])) {
            $searchInput['id'] = (int)$input['product_id'];
        }

        $result = self::search($searchInput);
        $matches = $result['list'];
        $best = $matches[0] ?? null;

        return [
            'query' => [
                'id' => $input['id'] ?? $input['product_id'] ?? null,
                'sku' => $input['sku'] ?? null,
                'source_sku' => $input['source_sku'] ?? null,
                'barcode' => $input['barcode'] ?? $input['source_barcode'] ?? null,
                'warehouse_id' => $input['warehouse_id'] ?? null,
            ],
            'matches' => $matches,
            'best_match' => $best,
            'available' => !empty($best['available']),
            'available_total' => (int)($best['stock']['available_total'] ?? 0),
            'message' => self::stockMessage($best),
        ];
    }

    private static function filters(array $input): array
    {
        $filters = [];

        foreach (['search', 'category_id'] as $key) {
            if (isset($input[$key]) && $input[$key] !== '') {
                $filters[$key] = $input[$key];
            }
        }

        if (!empty($input['id'])) {
            $filters['_direct_ids'] = [(int)$input['id']];
        }

        if (!empty($input['in_stock'])) {
            $filters['in_stock'] = 1;
        }

        if (!empty($input['show_only_deleted'])) {
            $filters['only_deleted'] = 1;
        }

        if (!empty($input['show_only_negative'])) {
            $filters['only_negative'] = 1;
        }

        $directIds = self::directProductIds($input);
        if ($directIds !== null) {
            $filters['_direct_ids'] = !empty($directIds) ? $directIds : [-1];
        }

        return $filters;
    }

    private static function productsByIds(array $ids, int $pageOffset, int $pageSize): array
    {
        global $SQL;

        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (empty($ids)) {
            return [];
        }

        $idsSql = implode(',', $ids);
        return $SQL->getAllResults("
            SELECT p.*
            FROM `" . \Models\Products::$table_name . "` p
            WHERE p.`id` IN (" . $idsSql . ")
            ORDER BY p.`id` ASC
            LIMIT " . $pageOffset . ", " . $pageSize . "
        ");
    }

    private static function directProductIds(array $input): ?array
    {
        global $SQL;

        $map = [
            'sku' => 'sku',
            'source_sku' => 'source_sku',
            'barcode' => 'source_barcode',
            'source_barcode' => 'source_barcode',
            'source_pr_id' => 'source_pr_id',
        ];

        $parts = [];
        foreach ($map as $inputKey => $column) {
            if (!isset($input[$inputKey]) || $input[$inputKey] === '') {
                continue;
            }
            $parts[] = "p.`" . $column . "` = '" . $SQL->escape((string)$input[$inputKey]) . "'";
        }

        if (empty($parts)) {
            return null;
        }

        $rows = $SQL->getAllResults("
            SELECT p.`id`
            FROM `" . \Models\Products::$table_name . "` p
            WHERE " . implode(' OR ', $parts) . "
            LIMIT 100
        ");

        return array_map('intval', array_column((array)$rows, 'id'));
    }

    private static function formatProduct(array $row, array $input = []): array
    {
        $stockByLocation = self::stockByLocation((int)$row['id'], (int)($input['warehouse_id'] ?? 0));
        $availableTotal = array_sum(array_column($stockByLocation, 'qty'));

        $product = [
            'id' => (int)($row['id'] ?? 0),
            'name' => (string)($row['name'] ?? ''),
            'sku' => (string)($row['sku'] ?? ''),
            'source_sku' => (string)($row['source_sku'] ?? ''),
            'barcode' => (string)($row['source_barcode'] ?? ''),
            'source_pr_id' => (string)($row['source_pr_id'] ?? ''),
            'category_id' => (int)($row['category_id'] ?? 0),
            'category' => \Models\Categories::getNameById((int)($row['category_id'] ?? 0)),
            'prices' => [
                'source_price' => (float)($row['source_price'] ?? 0),
                'price' => (float)($row['price'] ?? 0),
            ],
            'stock' => [
                'available_total' => $availableTotal,
                'by_location' => $stockByLocation,
            ],
            'available' => $availableTotal > 0,
            'images' => self::images($row),
            'match_reason' => !empty($input['search']) ? 'search' : 'list',
        ];

        if (!empty($input['include_description'])) {
            $product['description'] = (string)($row['description'] ?? '');
        }

        return $product;
    }

    private static function stockByLocation(int $productId, int $warehouseId = 0): array
    {
        $stock = \Helpers\StockRegister::getBalance($productId, $warehouseId);
        $rows = [];

        if ($warehouseId > 0) {
            $rows[] = [
                'warehouse_id' => $warehouseId,
                'warehouse_name' => \Models\Warehouses::getNameById($warehouseId),
                'qty' => (int)$stock,
            ];
            return $rows;
        }

        foreach ((array)$stock as $item) {
            $whId = (int)($item['warehouse_id'] ?? 0);
            $rows[] = [
                'warehouse_id' => $whId,
                'warehouse_name' => \Models\Warehouses::getNameById($whId),
                'qty' => (int)($item['qty'] ?? 0),
            ];
        }

        return $rows;
    }

    private static function images(array $row): array
    {
        $images = [];
        for ($i = 1; $i <= 5; $i++) {
            $key = 'img' . $i;
            if (!empty($row[$key])) {
                $images[] = (string)$row[$key];
            }
        }
        return $images;
    }

    private static function pageSize($value): int
    {
        $size = (int)$value;
        if ($size <= 0) {
            return 20;
        }
        return min($size, 100);
    }

    private static function stockMessage(?array $best): string
    {
        if (empty($best)) {
            return 'No matching product found.';
        }

        $qty = (int)($best['stock']['available_total'] ?? 0);
        if ($qty > 0) {
            return 'Product is available: ' . $qty . ' total.';
        }

        return 'Product found, but available_total is 0.';
    }
}
