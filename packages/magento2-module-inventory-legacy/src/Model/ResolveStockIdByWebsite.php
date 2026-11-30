<?php

declare(strict_types=1);

namespace InPost\InventoryLegacy\Model;

use InPost\InventoryApi\Api\ResolveStockIdByWebsiteInterface;

/**
 * Legacy CatalogInventory uses a single default stock (ID = 1).
 * All websites share one stock; the websiteId argument is accepted but not used.
 */
class ResolveStockIdByWebsite implements ResolveStockIdByWebsiteInterface
{
    private const DEFAULT_STOCK_ID = 1;

    /**
     * @param int $websiteId
     * @return int
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function execute(int $websiteId): int
    {
        return self::DEFAULT_STOCK_ID;
    }
}
