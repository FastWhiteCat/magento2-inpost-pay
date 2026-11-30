<?php

declare(strict_types=1);

namespace InPost\InventoryMSI\Model;

use InPost\InventoryApi\Api\GetSalableQtyInterface;
use InPost\InventoryApi\Api\ResolveStockIdByWebsiteInterface;
use Magento\InventorySalesApi\Api\GetProductSalableQtyInterface;

class GetSalableQty implements GetSalableQtyInterface
{
    public function __construct(
        private readonly ResolveStockIdByWebsiteInterface $resolveStockIdByWebsite,
        private readonly GetProductSalableQtyInterface $getProductSalableQty
    ) {
    }

    public function execute(string $sku, int $websiteId): float
    {
        $stockId = $this->resolveStockIdByWebsite->execute($websiteId);

        return max(0.0, $this->getProductSalableQty->execute($sku, $stockId));
    }
}
