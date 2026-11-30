<?php

declare(strict_types=1);

namespace InPost\InventoryApi\Api;

/**
 * Resolves the inventory stock ID for a given website ID.
 *
 * Legacy CatalogInventory has a single default stock (ID = 1); the websiteId is ignored.
 * An MSI-based implementation returns the stock ID configured for the website's sales channel.
 */
interface ResolveStockIdByWebsiteInterface
{
    public function execute(int $websiteId): int;
}
