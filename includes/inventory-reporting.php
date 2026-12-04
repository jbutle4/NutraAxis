<?php

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/jazz-oms.php';

const INVENTORY_REPORTING_PERMISSION_COLUMN = 'InventoryReporting';

function inventory_reporting_permission_value(): ?string
{
    return auth_permission_value(INVENTORY_REPORTING_PERMISSION_COLUMN);
}

function inventory_reporting_can_read(): bool
{
    return auth_can_read(INVENTORY_REPORTING_PERMISSION_COLUMN);
}

function inventory_reporting_require_read(): void
{
    auth_require_login();
    if (inventory_reporting_can_read()) {
        return;
    }
    auth_render_access_denied('You do not have permission to view Jazz Current Inventory.');
}

/**
 * SKU → ProductName from local SKU Product Master (fallback when Jazz has no description).
 *
 * @return array<string, string>
 */
function inventory_reporting_sku_master_descriptions(): array
{
    static $map = null;
    if ($map !== null) {
        return $map;
    }

    $map = [];
    try {
        $rows = db()->query(
            'SELECT SKUCode, ProductName FROM dbo.SKUMaster WHERE ProductName IS NOT NULL AND LTRIM(RTRIM(ProductName)) <> N\'\''
        )->fetchAll();
        foreach ($rows as $row) {
            $code = trim((string) ($row['SKUCode'] ?? ''));
            $name = trim((string) ($row['ProductName'] ?? ''));
            if ($code !== '' && $name !== '') {
                $map[$code] = $name;
            }
        }
    } catch (Throwable) {
        $map = [];
    }

    return $map;
}

/**
 * Jazz /product/inventory omits description.
 * Prefer Jazz SKU master description; fall back to local SKU Product Master.
 *
 * @param list<array<string, mixed>> $rows
 * @return list<array<string, mixed>>
 */
function inventory_reporting_enrich_descriptions(array $rows): array
{
    if ($rows === []) {
        return $rows;
    }

    $jazzDescriptions = [];
    $skuResult = jazz_oms_list_skus();
    if ($skuResult['ok']) {
        foreach ($skuResult['rows'] as $sku) {
            $code = trim((string) ($sku['sku_code'] ?? ''));
            $description = trim((string) ($sku['description'] ?? ''));
            if ($code === '' || $description === '') {
                continue;
            }
            $jazzDescriptions[$code] = $description;
        }
    }

    $masterDescriptions = inventory_reporting_sku_master_descriptions();

    foreach ($rows as &$row) {
        $code = trim((string) ($row['sku_code'] ?? ''));
        $existing = trim((string) ($row['description'] ?? ''));
        $row['description'] = $existing !== ''
            ? $existing
            : ($jazzDescriptions[$code] ?? $masterDescriptions[$code] ?? '');
    }
    unset($row);

    return $rows;
}
