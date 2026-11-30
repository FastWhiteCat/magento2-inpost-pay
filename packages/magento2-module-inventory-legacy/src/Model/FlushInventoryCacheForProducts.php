<?php

declare(strict_types=1);

namespace InPost\InventoryLegacy\Model;

use InPost\InventoryApi\Api\FlushInventoryCacheForProductsInterface;
use Magento\Catalog\Model\Product;
use Magento\Framework\App\CacheInterface;

/**
 * Legacy implementation — clears Magento block/page cache tags for affected products.
 * There is no MSI inventory cache in a CatalogInventory-only installation.
 */
class FlushInventoryCacheForProducts implements FlushInventoryCacheForProductsInterface
{
    public function __construct(
        private readonly CacheInterface $cache
    ) {
    }

    public function execute(array $productIds): void
    {
        if (empty($productIds)) {
            return;
        }

        $tags = array_map(
            static fn(int $id): string => Product::CACHE_TAG . '_' . $id,
            array_map('intval', $productIds)
        );

        $this->cache->clean($tags);
    }
}
