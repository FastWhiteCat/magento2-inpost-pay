<?php

declare(strict_types=1);

namespace InPost\InventoryMSI\Model;

use InPost\InventoryApi\Api\GetSalableQtyInterface;
use InPost\InventoryApi\Api\GetSalableQtyWithReservationsInterface;

/**
 * MSI implementation — delegates to GetSalableQtyInterface.
 * GetProductSalableQtyInterface already subtracts pending reservations and the safety stock threshold,
 * so both InPost qty interfaces resolve to the same MSI service.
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
