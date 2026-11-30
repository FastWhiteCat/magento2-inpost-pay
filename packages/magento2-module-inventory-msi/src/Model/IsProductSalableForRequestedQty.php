<?php

declare(strict_types=1);

namespace InPost\InventoryMSI\Model;

use InPost\InventoryApi\Api\GetSalableQtyWithReservationsInterface;
use InPost\InventoryApi\Api\GetStockItemConfigurationInterface;
use InPost\InventoryApi\Api\IsProductManagedInStockInterface;
use InPost\InventoryApi\Api\IsProductSalableForRequestedQtyInterface;

/**
 * MSI implementation — mirrors the original InPost order validation logic:
 *   1. unmanaged stock → always salable
 *   2. backorders enabled → always salable
 *   3. salable qty (reservations subtracted) >= requestedQty
 */
class IsProductSalableForRequestedQty implements IsProductSalableForRequestedQtyInterface
{
    public function __construct(
        private readonly IsProductManagedInStockInterface $isProductManagedInStock,
        private readonly GetStockItemConfigurationInterface $getStockItemConfiguration,
        private readonly GetSalableQtyWithReservationsInterface $getSalableQtyWithReservations
    ) {
    }

    public function execute(string $sku, int $websiteId, float $requestedQty): bool
    {
        if (!$this->isProductManagedInStock->execute($sku, $websiteId)) {
            return true;
        }

        $configuration = $this->getStockItemConfiguration->execute($sku, $websiteId);
        if ($configuration->getBackorders() > 0) {
            return true;
        }

        return $this->getSalableQtyWithReservations->execute($sku, $websiteId) >= $requestedQty;
    }
}
