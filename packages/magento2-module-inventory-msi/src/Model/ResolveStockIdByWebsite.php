<?php

declare(strict_types=1);

namespace InPost\InventoryMSI\Model;

use InPost\InventoryApi\Api\ResolveStockIdByWebsiteInterface;
use Magento\InventorySalesApi\Model\StockByWebsiteIdResolverInterface;

class ResolveStockIdByWebsite implements ResolveStockIdByWebsiteInterface
{
    public function __construct(
        private readonly StockByWebsiteIdResolverInterface $stockByWebsiteIdResolver
    ) {
    }

    public function execute(int $websiteId): int
    {
        return (int)$this->stockByWebsiteIdResolver->execute($websiteId)->getStockId();
    }
}
