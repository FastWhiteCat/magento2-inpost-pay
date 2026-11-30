<?php

declare(strict_types=1);

namespace InPost\InventoryLegacy\Model;

use InPost\InventoryApi\Api\Data\StockItemConfigurationInterface;
use InPost\InventoryApi\Api\GetStockItemConfigurationInterface;
use InPost\InventoryLegacy\Model\Data\StockItemConfiguration;
use Magento\CatalogInventory\Api\StockConfigurationInterface;
use Magento\CatalogInventory\Api\StockRegistryInterface;

class GetStockItemConfiguration implements GetStockItemConfigurationInterface
{
    /**
     * Value returned as max sale qty when no limit is configured (0 in CatalogInventory).
     * Chosen to match InPost's UNMANAGED_STOCK_QUANTITY convention.
     */
    private const UNLIMITED_SALE_QTY = 9999.0;

    private const DEFAULT_MIN_SALE_QTY = 1.0;

    public function __construct(
        private readonly StockRegistryInterface $stockRegistry,
        private readonly StockConfigurationInterface $stockConfiguration
    ) {
    }

    public function execute(string $sku, int $websiteId): StockItemConfigurationInterface
    {
        $stockItem = $this->stockRegistry->getStockItemBySku($sku, $websiteId);

        $minSaleQty = $stockItem->getUseConfigMinSaleQty()
            ? (float)$this->stockConfiguration->getMinSaleQty()
            : (float)$stockItem->getMinSaleQty();

        $maxSaleQty = $stockItem->getUseConfigMaxSaleQty()
            ? (float)$this->stockConfiguration->getMaxSaleQty()
            : (float)$stockItem->getMaxSaleQty();

        $backorders = $stockItem->getUseConfigBackorders()
            ? (int)$this->stockConfiguration->getBackorders()
            : (int)$stockItem->getBackorders();

        $manageStock = $stockItem->getUseConfigManageStock()
            ? (bool)$this->stockConfiguration->getManageStock()
            : (bool)$stockItem->getManageStock();

        $minSaleQty = $minSaleQty > 0 ? $minSaleQty : self::DEFAULT_MIN_SALE_QTY;
        $maxSaleQty = $maxSaleQty > 0 ? $maxSaleQty : self::UNLIMITED_SALE_QTY;

        $configuration = new StockItemConfiguration();
        $configuration->setMinSaleQty($minSaleQty);
        $configuration->setMaxSaleQty($maxSaleQty);
        $configuration->setBackorders($backorders);
        $configuration->setIsManageStock($manageStock);

        return $configuration;
    }
}
