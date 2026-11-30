<?php

declare(strict_types=1);

namespace InPost\InventoryApi\Api;

use InPost\InventoryApi\Api\Data\StockItemConfigurationInterface;

/**
 * Returns stock item configuration (min/max sale qty, backorders, manage-stock flag)
 * for a product SKU within the given website context.
 */
interface GetStockItemConfigurationInterface
{
    public function execute(string $sku, int $websiteId): StockItemConfigurationInterface;
}
