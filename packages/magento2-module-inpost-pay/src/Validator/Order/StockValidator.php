<?php

declare(strict_types=1);

namespace InPost\InPostPay\Validator\Order;

use InPost\InPostPay\Api\Data\InPostPayQuoteInterface;
use InPost\InPostPay\Api\Data\Merchant\OrderInterface;
use InPost\InPostPay\Api\Validator\OrderValidatorInterface;
use InPost\InPostPay\Exception\QuoteItemOutOfStockException;
use InPost\InventoryApi\Api\GetSalableQtyWithReservationsInterface;
use InPost\InventoryApi\Api\IsProductSalableForRequestedQtyInterface;
use Magento\Catalog\Model\Product\Type;
use Magento\Framework\Exception\InputException;
use Magento\Framework\Exception\LocalizedException;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\Item;
use Magento\Quote\Model\Quote\Item\AbstractItem;
use Psr\Log\LoggerInterface;

class StockValidator implements OrderValidatorInterface
{
    public function __construct(
        private readonly IsProductSalableForRequestedQtyInterface $isProductSalableForRequestedQty,
        private readonly GetSalableQtyWithReservationsInterface $getSalableQtyWithReservations,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * @param Quote $quote
     * @param InPostPayQuoteInterface $inPostPayQuote
     * @param OrderInterface $inPostOrder
     * @return void
     * @throws QuoteItemOutOfStockException
     * @throws InputException
     * @throws LocalizedException
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function validate(Quote $quote, InPostPayQuoteInterface $inPostPayQuote, OrderInterface $inPostOrder): void
    {
        $websiteId = (int)$quote->getStore()->getWebsiteId();
        foreach ($quote->getAllVisibleItems() as $item) {
            if ($item->getProductType() === Type::TYPE_BUNDLE) {
                foreach ($item->getChildren() as $child) {
                    $this->checkProductIsSalable($child, $websiteId);
                }
            } else {
                $this->checkProductIsSalable($item, $websiteId);
            }
        }
    }

    /**
     * @throws InputException
     * @throws LocalizedException
     * @throws QuoteItemOutOfStockException
     */
    private function checkProductIsSalable(Item | AbstractItem $item, int $websiteId): void
    {
        $name = (string)$item->getName();
        $sku = (string)$item->getSku();
        $qty = (float)$item->getQty();

        if ($this->isProductSalableForRequestedQty->execute($sku, $websiteId, $qty)) {
            return;
        }

        $availableQty = max(0.0, $this->getSalableQtyWithReservations->execute($sku, $websiteId));
        $this->logger->error(
            sprintf('Product "%s" is not salable for requested quantity %s, available: %s', $sku, $qty, $availableQty)
        );

        throw new QuoteItemOutOfStockException(
            __(
                'Item "%1" is no longer available in requested quantity: %2. Currently available: %3',
                $name,
                $qty,
                $availableQty
            )
        );
    }
}
