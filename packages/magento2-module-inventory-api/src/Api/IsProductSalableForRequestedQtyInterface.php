<?php

declare(strict_types=1);

namespace InPost\InventoryApi\Api;

/**
 * Returns true when the requested quantity of a product can be fulfilled.
 *
 * Implementations must honour:
 * - manage_stock: products with stock management disabled are always considered salable.
 * - backorders: products that allow backorders are always considered salable.
 * - available qty vs. requested qty for managed products without backorders.
 *
 * In legacy CatalogInventory there are no reservations; availability equals qty >= requestedQty.
 */
interface IsProductSalableForRequestedQtyInterface
{
    public function execute(string $sku, int $websiteId, float $requestedQty): bool;
}
