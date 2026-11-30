<?php

declare(strict_types=1);

namespace InPost\InventoryLegacy\Model;

use InPost\InventoryApi\Api\GetSalableQtyInterface;
use InPost\InventoryApi\Api\GetStockItemConfigurationInterface;
use InPost\InventoryApi\Api\IsProductManagedInStockInterface;
use InPost\InventoryApi\Api\IsProductSalableForRequestedQtyInterface;

/**
 * Legacy CatalogInventory implementation — no reservations.
 * A product is salable when: stock is not managed, backorders are allowed, or qty >= requestedQty.
 */
class IsProductSalableForRequestedQty implements IsProductSalableForRequestedQtyInterface
{
    public function __construct(
        private readonly IsProductManagedInStockInterface $isProductManagedInStock,
        private readonly GetStockItemConfigurationInterface $getStockItemConfiguration,
        private readonly GetSalableQtyInterface $getSalableQty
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

        return $this->getSalableQty->execute($sku, $websiteId) >= $requestedQty;
    }
}
