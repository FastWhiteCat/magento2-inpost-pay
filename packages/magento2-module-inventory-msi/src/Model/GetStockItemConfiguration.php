<?php

declare(strict_types=1);

namespace InPost\InventoryMSI\Model;

use InPost\InventoryApi\Api\Data\StockItemConfigurationInterface;
use InPost\InventoryApi\Api\GetStockItemConfigurationInterface;
use InPost\InventoryApi\Api\ResolveStockIdByWebsiteInterface;
use InPost\InventoryMSI\Model\Data\StockItemConfiguration;
use Magento\InventoryConfigurationApi\Api\GetStockItemConfigurationInterface as MsiGetStockItemConfigurationInterface;

class GetStockItemConfiguration implements GetStockItemConfigurationInterface
{
    /**
     * Returned as max sale qty when MSI reports 0 (no limit configured).
     * Matches InPost's UNMANAGED_STOCK_QUANTITY convention.
     */
    private const UNLIMITED_SALE_QTY = 9999.0;

    private const DEFAULT_MIN_SALE_QTY = 1.0;

    public function __construct(
        private readonly ResolveStockIdByWebsiteInterface $resolveStockIdByWebsite,
        private readonly MsiGetStockItemConfigurationInterface $msiGetStockItemConfiguration
    ) {
    }

    public function execute(string $sku, int $websiteId): StockItemConfigurationInterface
    {
        $stockId = $this->resolveStockIdByWebsite->execute($websiteId);
        $msiConfig = $this->msiGetStockItemConfiguration->execute($sku, $stockId);

        $minSaleQty = $msiConfig->getMinSaleQty();
        $maxSaleQty = $msiConfig->getMaxSaleQty();

        $minSaleQty = $minSaleQty > 0 ? $minSaleQty : self::DEFAULT_MIN_SALE_QTY;
        $maxSaleQty = $maxSaleQty > 0 ? $maxSaleQty : self::UNLIMITED_SALE_QTY;

        $configuration = new StockItemConfiguration();
        $configuration->setMinSaleQty($minSaleQty);
        $configuration->setMaxSaleQty($maxSaleQty);
        $configuration->setBackorders($msiConfig->getBackorders());
        $configuration->setIsManageStock($msiConfig->isManageStock());

        return $configuration;
    }
}
