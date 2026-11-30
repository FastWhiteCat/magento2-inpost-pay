<?php

declare(strict_types=1);

namespace InPost\InventoryApi\Api;

/**
 * Returns the salable quantity for a product SKU accounting for pending reservations where supported.
 *
 * In legacy CatalogInventory (no reservations) this returns the same value as GetSalableQtyInterface.
 * An MSI-based implementation subtracts open reservation quantities from the result.
 */
interface GetSalableQtyWithReservationsInterface
{
    public function execute(string $sku, int $websiteId): float;
}
