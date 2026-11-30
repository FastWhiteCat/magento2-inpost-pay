<?php

declare(strict_types=1);

namespace InPost\InventoryMSI\Model;

use InPost\InventoryApi\Api\AddStockStatusToProductCollectionInterface;
use InPost\InventoryApi\Api\ResolveStockIdByWebsiteInterface;
use Magento\Catalog\Model\ResourceModel\Product\Collection;
use Magento\InventoryIndexer\Model\StockIndexTableNameResolverInterface;
use Magento\Store\Model\StoreManagerInterface;

class AddStockStatusToProductCollection implements AddStockStatusToProductCollectionInterface
{
    private const IS_SALABLE_FIELD = 'is_salable';
    private const STOCK_TABLE_ALIAS = 'stock_status_index';

    public function __construct(
        private readonly StoreManagerInterface $storeManager,
        private readonly ResolveStockIdByWebsiteInterface $resolveStockIdByWebsite,
        private readonly StockIndexTableNameResolverInterface $stockIndexTableNameResolver
    ) {
    }

    public function execute(Collection $collection, bool $isFilterEnabled): void
    {
        $storeId = (int)$collection->getStoreId();
        $store = $storeId
            ? $this->storeManager->getStore($storeId)
            : $this->storeManager->getStore();

        $websiteId = (int)$store->getWebsiteId();
        $stockId = $this->resolveStockIdByWebsite->execute($websiteId);
        $stockIndexTable = $this->stockIndexTableNameResolver->execute($stockId);

        $select = $collection->getSelect();
        $select->join(
            [self::STOCK_TABLE_ALIAS => $stockIndexTable],
            self::STOCK_TABLE_ALIAS . '.sku = e.sku',
            []
        );

        if ($isFilterEnabled) {
            $select->where(self::STOCK_TABLE_ALIAS . '.' . self::IS_SALABLE_FIELD . ' = ?', 1);
        }

        $collection->setFlag('has_stock_status_filter', true);
    }
}
