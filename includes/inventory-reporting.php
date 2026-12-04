<?php

require_once __DIR__ . '/auth.php';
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
 * Jazz /product/inventory rows omit description — join Jazz SKU master by sku_code.
 *
 * @param list<array<string, mixed>> $rows
 * @return list<array<string, mixed>>
 */
function inventory_reporting_enrich_descriptions(array $rows): array
{
    if ($rows === []) {
        return $rows;
    }

    $descriptions = [];
    $skuResult = jazz_oms_list_skus();
    if ($skuResult['ok']) {
        foreach ($skuResult['rows'] as $sku) {
            $code = trim((string) ($sku['sku_code'] ?? ''));
            if ($code === '') {
                continue;
            }
            $descriptions[$code] = trim((string) ($sku['description'] ?? ''));
        }
    }

    foreach ($rows as &$row) {
        $code = trim((string) ($row['sku_code'] ?? ''));
        $row['description'] = $descriptions[$code] ?? trim((string) ($row['description'] ?? ''));
    }
    unset($row);

    return $rows;
}
