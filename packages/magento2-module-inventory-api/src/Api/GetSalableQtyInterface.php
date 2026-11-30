<?php

declare(strict_types=1);

namespace InPost\InventoryApi\Api;

/**
 * Returns the physical salable quantity for a product SKU within the given website context.
 * Does not account for pending reservations; use GetSalableQtyWithReservationsInterface for that.
 */
interface GetSalableQtyInterface
{
    public function execute(string $sku, int $websiteId): float;
}
