<?php

declare(strict_types=1);

namespace InPost\InventoryLegacy\Model;

use InPost\InventoryApi\Api\GetSalableQtyInterface;
use InPost\InventoryApi\Api\GetSalableQtyWithReservationsInterface;

/**
 * Legacy implementation — delegates to GetSalableQtyInterface.
 * CatalogInventory has no reservation concept; salable qty equals physical stock qty.
 */
class GetSalableQtyWithReservations implements GetSalableQtyWithReservationsInterface
{
    public function __construct(
        private readonly GetSalableQtyInterface $getSalableQty
    ) {
    }

    public function execute(string $sku, int $websiteId): float
    {
        return $this->getSalableQty->execute($sku, $websiteId);
    }
}
