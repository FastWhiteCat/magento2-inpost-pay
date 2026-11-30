<?php

declare(strict_types=1);

namespace InPost\InPostPay\Service\Product;

use Exception;
use InPost\InPostPay\Service\DataTransfer\ProductToInPostProduct\ProductToInPostProductDataTransfer;
use InPost\InventoryApi\Api\GetStockItemConfigurationInterface;
use Magento\Catalog\Model\Product;
use Magento\Quote\Model\Quote\Item\AbstractItem;
use Psr\Log\LoggerInterface;

class ProductBackorderService
{
    public function __construct(
        private readonly GetStockItemConfigurationInterface $getStockItemConfiguration,
        private readonly LoggerInterface $logger
    ) {
    }

    public function isProductBackOrdered(AbstractItem|Product $product, int $websiteId): bool
    {
        try {
            $stockItemConfiguration = $this->getStockItemConfiguration->execute($product->getSku(), $websiteId);

            return $stockItemConfiguration->getBackorders() > 0;
        } catch (Exception $e) {
            $this->logger->error($e->getMessage());
        }

        return false;
    }

    public function getBackOrderMaxSalesQty(AbstractItem|Product $product, int $websiteId): int
    {
        try {
            $stockItemConfiguration = $this->getStockItemConfiguration->execute($product->getSku(), $websiteId);

            return (int)$stockItemConfiguration->getMaxSaleQty();
        } catch (Exception $e) {
            $this->logger->error($e->getMessage());
        }

        return ProductToInPostProductDataTransfer::UNMANAGED_STOCK_QUANTITY;
    }
}
