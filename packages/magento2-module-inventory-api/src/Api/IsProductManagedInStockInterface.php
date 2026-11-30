<?php

declare(strict_types=1);

namespace InPost\InventoryApi\Api;

/**
 * Returns true when stock management is enabled for the given product SKU on the given website.
 * When stock is not managed the product is treated as always available.
 */
interface IsProductManagedInStockInterface
{
    public function execute(string $sku, int $websiteId): bool;
}
