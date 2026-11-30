<?php

declare(strict_types=1);

namespace InPost\InventoryApi\Api;

use Magento\Catalog\Model\ResourceModel\Product\Collection;

/**
 * Adds stock status data to a product collection and marks it as stock-filtered.
 * When $isFilterEnabled is true, only in-stock products are included.
 */
interface AddStockStatusToProductCollectionInterface
{
    public function execute(Collection $collection, bool $isFilterEnabled): void;
}
