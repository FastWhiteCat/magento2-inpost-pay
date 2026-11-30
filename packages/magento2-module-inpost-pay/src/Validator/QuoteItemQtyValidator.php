<?php

declare(strict_types=1);

namespace InPost\InPostPay\Validator;

use InPost\InPostPay\Exception\QuoteItemOutOfStockException;
use InPost\InPostPay\Service\Product\ProductBackorderService;
use InPost\InventoryApi\Api\GetSalableQtyWithReservationsInterface;
use InPost\InventoryApi\Api\GetStockItemConfigurationInterface;
use InPost\InventoryApi\Api\IsProductManagedInStockInterface;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\Product\Attribute\Source\Status as ProductStatus;
use Magento\Framework\Exception\InputException;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\Item;
use Magento\Quote\Model\Quote\Item\AbstractItem;

/**
 * @SuppressWarnings(PHPMD.CouplingBetweenObjects)
 */
class QuoteItemQtyValidator
{
    public function __construct(
        private readonly ProductRepositoryInterface $productRepository,
        private readonly GetStockItemConfigurationInterface $getStockItemConfiguration,
        private readonly GetSalableQtyWithReservationsInterface $getSalableQtyWithReservations,
        private readonly IsProductManagedInStockInterface $isProductManagedInStock,
        private readonly ProductBackorderService $productBackorderService
    ) {
    }

    public function validate(
        Quote $quote,
        int $productId,
        float $requestedQuantity,
        bool $isQuoteItemId,
        array $quoteItemsQuantity
    ): void {
        $websiteId = (int)$quote->getStore()->getWebsiteId();
        $maxQuantity = 0;
        $name = '';
        if ($isQuoteItemId) {
            $quoteItem = $quote->getItemById($productId);
            if ($quoteItem) {
                $name = $quoteItem->getName();
                $maxQuantity = $this->getBundleQuantity(
                    $quoteItem->getChildren(),
                    (float)$quoteItem->getQty(),
                    $websiteId,
                    $quoteItemsQuantity
                );
            }
        } else {
            $product = $this->productRepository->getById($productId, false, $quote->getStoreId());

            if (!$product instanceof Product) {
                throw new NoSuchEntityException(__('Product ID: %1 not found.', $productId));
            }

            $name = $product->getName();
            $itemQty = $this->getQtyOfItemInCartByProduct($quote, $product);

            $stockItemConfiguration = $this->getStockItemConfiguration->execute($product->getSku(), $websiteId);
            $stockQuantity = $this->getSimpleProductStockQuantity($websiteId, $product, $requestedQuantity);
            $maxQuantity = min([$stockItemConfiguration->getMaxSaleQty(), $stockQuantity]);
            if ($quoteItemsQuantity && isset($quoteItemsQuantity[$product->getId()])) {
                $maxQuantity -= ($quoteItemsQuantity[$product->getId()] - $itemQty);
            }
            $maxQuantity = (float)$maxQuantity;
        }

        if ($requestedQuantity > $maxQuantity) {
            throw new QuoteItemOutOfStockException(
                __(
                    'Item "%1" is no longer available in requested quantity: %2. Currently available: %3',
                    $name,
                    $requestedQuantity,
                    $maxQuantity
                )
            );
        }
    }

    private function getQtyOfItemInCartByProduct(Quote $quote, Product $product): float
    {
        $quoteItem = $quote->getItemByProduct($product);
        $quoteItem = $quoteItem === false ? $this->getItemByProduct($quote, $product) : $quoteItem;
        $itemQty = 0;
        if ($quoteItem instanceof Item) {
            $itemQty = $quoteItem->getQty();

            if ($quoteItem->getParentItemId()) {
                $parentItem = $quote->getItemById($quoteItem->getParentItemId());
                $itemQty = $parentItem ? $parentItem->getQty() : $quoteItem->getQty();
            }
        }

        return (float)$itemQty;
    }

    private function getBundleQuantity(
        array $children,
        float $quantity,
        int $websiteId,
        array $quoteItemsQuantity = []
    ): float {
        $maxBundleQuantity = null;

        foreach ($children as $child) {
            $stockItemConfiguration = $this->getStockItemConfiguration->execute($child->getSku(), $websiteId);
            $childQuantity = (float)$child->getQty();
            if ($childQuantity <= 0) {
                continue;
            }

            $stockQuantity = $this->getSimpleProductStockQuantity($websiteId, $child, $childQuantity);

            $maxQuantity = min([$stockItemConfiguration->getMaxSaleQty(), $stockQuantity]);
            if ($quoteItemsQuantity && isset($quoteItemsQuantity[$child->getProduct()->getId()])) {
                $maxQuantity -= ($quoteItemsQuantity[$child->getProduct()->getId()] - ($childQuantity * $quantity));
            }

            $maxQuantity = (int)($maxQuantity / $childQuantity);
            if ($maxBundleQuantity === null) {
                $maxBundleQuantity = $maxQuantity;
            } else {
                $maxBundleQuantity = min([$maxBundleQuantity, $maxQuantity]);
            }
        }

        return (float)$maxBundleQuantity;
    }

    private function getSimpleProductStockQuantity(
        int $websiteId,
        AbstractItem | Product $product,
        float $quantity,
    ): float {
        try {
            $stockQuantity = $this->getSalableQtyWithReservations->execute($product->getSku(), $websiteId);
        } catch (InputException | LocalizedException $e) {
            $stockQuantity = $quantity;
        }

        $isNotManaged = !$this->isProductManagedInStock->execute($product->getSku(), $websiteId);
        $isBackOrdered = $this->productBackorderService->isProductBackOrdered($product, $websiteId);

        if ($isNotManaged || $isBackOrdered) {
            $stockQuantity = $this->productBackorderService->getBackOrderMaxSalesQty($product, $websiteId);
        }

        return (float)$stockQuantity;
    }

    private function getItemByProduct(Quote $quote, Product $product): ?Item
    {
        /** @phpstan-ignore-next-line */
        $items = $quote->getItemsCollection()->getItemsByColumnValue('product_id', $product->getId());

        foreach ($items as $item) {
            if (!$item->isDeleted()
                && $item->getProduct()
                && $item->getProduct()->getStatus() !== ProductStatus::STATUS_DISABLED
                && $this->representProduct($item, $product)
            ) {
                return $item;
            }
        }

        return null;
    }

    public function representProduct(Item $item, Product $product): bool
    {
        $itemProduct = $item->getProduct();
        if ($itemProduct->getId() != $product->getId()) {
            return false;
        }

        /** @phpstan-ignore-next-line */
        $stickWithinParent = $product->getStickWithinParent();
        if ($stickWithinParent) {
            if ($item->getParentItem() !== $stickWithinParent) {
                return false;
            }
        }

        // Original Option Check (\Magento\Quote\Model\Quote\Item::representProduct) is not being verified
        // because InPost Pay currently does not support products with customized options.
        // Currently, it is impossible to gather the same buyRequest from InPost Pay payload with options.

        return true;
    }
}
