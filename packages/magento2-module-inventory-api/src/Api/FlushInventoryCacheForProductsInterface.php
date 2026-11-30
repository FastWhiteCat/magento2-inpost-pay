<?php

declare(strict_types=1);

namespace InPost\InventoryApi\Api;

/**
 * Flushes inventory-related cache entries for the given product IDs.
 *
 * The legacy CatalogInventory implementation clears Magento block/page cache tags for affected products.
 * An MSI-based implementation additionally flushes the MSI inventory cache.
 */
interface FlushInventoryCacheForProductsInterface
{
    /**
     * @param int[] $productIds
     */
    public function execute(array $productIds): void;
}
