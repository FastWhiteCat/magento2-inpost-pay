<?php

declare(strict_types=1);

namespace InPost\InventoryMSI\Model;

use InPost\InventoryApi\Api\FlushInventoryCacheForProductsInterface;
use Magento\InventoryCache\Model\FlushCacheByProductIds;

class FlushInventoryCacheForProducts implements FlushInventoryCacheForProductsInterface
{
    public function __construct(
        private readonly FlushCacheByProductIds $flushCacheByProductIds
    ) {
    }

    public function execute(array $productIds): void
    {
        if (empty($productIds)) {
            return;
        }

        $this->flushCacheByProductIds->execute($productIds);
    }
}
