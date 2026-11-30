<?php

declare(strict_types=1);

namespace InPost\InventoryLegacy\Model;

use InPost\InventoryApi\Api\AddStockStatusToProductCollectionInterface;
use Magento\Catalog\Model\ResourceModel\Product\Collection;
use Magento\CatalogInventory\Model\ResourceModel\Stock\StatusFactory;

class AddStockStatusToProductCollection implements AddStockStatusToProductCollectionInterface
{
    public function __construct(
        private readonly StatusFactory $stockStatusFactory
    ) {
    }

    public function execute(Collection $collection, bool $isFilterEnabled): void
    {
        $stockStatus = $this->stockStatusFactory->create();
        $stockStatus->addStockDataToCollection($collection, $isFilterEnabled);
        $collection->setFlag('has_stock_status_filter', true);
    }
}
