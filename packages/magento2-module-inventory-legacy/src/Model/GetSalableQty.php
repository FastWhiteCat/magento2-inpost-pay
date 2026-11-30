<?php

declare(strict_types=1);

namespace InPost\InventoryLegacy\Model;

use InPost\InventoryApi\Api\GetSalableQtyInterface;
use Magento\CatalogInventory\Api\StockRegistryInterface;

class GetSalableQty implements GetSalableQtyInterface
{
    public function __construct(
        private readonly StockRegistryInterface $stockRegistry
    ) {
    }

    public function execute(string $sku, int $websiteId): float
    {
        $stockItem = $this->stockRegistry->getStockItemBySku($sku, $websiteId);

        return max(0.0, (float)$stockItem->getQty());
    }
}
