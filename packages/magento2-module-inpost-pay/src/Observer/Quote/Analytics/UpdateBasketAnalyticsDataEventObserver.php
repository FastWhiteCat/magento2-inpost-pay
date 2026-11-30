<?php

declare(strict_types=1);

namespace InPost\InPostPay\Observer\Quote\Analytics;

use Exception;
use InPost\InPostPay\Provider\Config\GeneralConfigProvider;
use InPost\InPostPay\Service\Analytics\UpdateBasketAnalyticsData;
use Magento\Checkout\Model\Cart;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Quote\Model\Quote;

/**
 * Refreshes stored analytics data on storefront driven quote changes.
 *
 * Deliberately independent of the InPost basket sync guards: analytics must stay
 * current even while the basket is not trusted or its sync is being throttled.
 */
class UpdateBasketAnalyticsDataEventObserver implements ObserverInterface
{
    /**
     * @param UpdateBasketAnalyticsData $updateBasketAnalyticsData
     * @param GeneralConfigProvider $generalConfigProvider
     */
    public function __construct(
        private readonly UpdateBasketAnalyticsData $updateBasketAnalyticsData,
        private readonly GeneralConfigProvider $generalConfigProvider
    ) {
    }

    /**
     * @param Observer $observer
     * @return void
     */
    public function execute(Observer $observer): void
    {
        $quote = $this->resolveQuote($observer);

        if (!$quote instanceof Quote) {
            return;
        }

        $storeId = (int)$quote->getStoreId();

        if (!$this->generalConfigProvider->isEnabled($storeId)) {
            return;
        }

        $quoteId = is_scalar($quote->getId()) ? (int)$quote->getId() : 0;

        try {
            $this->updateBasketAnalyticsData->executeOnceForQuote($quoteId, $storeId);
        } catch (Exception $e) {
            return;
        }
    }

    /**
     * @param Observer $observer
     * @return Quote|null
     */
    private function resolveQuote(Observer $observer): ?Quote
    {
        $quote = $observer->getEvent()->getData('quote');

        if ($quote instanceof Quote) {
            return $quote;
        }

        $cart = $observer->getEvent()->getData('cart');

        return $cart instanceof Cart && $cart->getQuote() instanceof Quote ? $cart->getQuote() : null;
    }
}
