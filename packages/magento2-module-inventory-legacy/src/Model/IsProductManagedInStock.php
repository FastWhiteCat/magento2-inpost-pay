<?php

declare(strict_types=1);

namespace InPost\InventoryLegacy\Model;

use InPost\InventoryApi\Api\IsProductManagedInStockInterface;
use Magento\CatalogInventory\Api\StockConfigurationInterface;
use Magento\CatalogInventory\Api\StockRegistryInterface;

class IsProductManagedInStock implements IsProductManagedInStockInterface
{
    public function __construct(
        private readonly StockRegistryInterface $stockRegistry,
        private readonly StockConfigurationInterface $stockConfiguration
    ) {
    }

    public function execute(string $sku, int $websiteId): bool
    {
        $stockItem = $this->stockRegistry->getStockItemBySku($sku, $websiteId);

        if ($stockItem->getUseConfigManageStock()) {
            return (bool)$this->stockConfiguration->getManageStock();
        }

        return (bool)$stockItem->getManageStock();
    }
}
