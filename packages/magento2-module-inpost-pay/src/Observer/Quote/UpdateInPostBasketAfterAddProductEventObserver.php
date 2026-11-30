<?php

declare(strict_types=1);

namespace InPost\InPostPay\Observer\Quote;

use InPost\InPostPay\Api\Data\InPostPayQuoteInterface;
use InPost\InPostPay\Api\InPostPayQuoteRepositoryInterface;
use InPost\InPostPay\Provider\Config\GeneralConfigProvider;
use InPost\InPostPay\Registry\SaveQuoteAddressActionRegistry;
use InPost\InPostPay\Service\UpdateInPostBasketEvent;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Checkout\Model\Cart;
use Magento\Quote\Model\Quote;

class UpdateInPostBasketAfterAddProductEventObserver implements ObserverInterface
{
    /**
     * @var array<int, InPostPayQuoteInterface|null>
     */
    private array $inPostPayQuotes = [];

    public function __construct(
        private readonly InPostPayQuoteRepositoryInterface $inPostPayQuoteRepository,
        private readonly UpdateInPostBasketEvent $updateInPostBasketEvent,
        private readonly SaveQuoteAddressActionRegistry $saveQuoteAddressActionRegistry,
        private readonly GeneralConfigProvider $generalConfigProvider
    ) {
    }

    /**
     * @param Observer $observer
     * @return void
     */
    public function execute(Observer $observer): void
    {
        $cart = $observer->getEvent()->getData('cart');
        if (!$cart instanceof Cart) {
            return;
        }

        $quote = $cart->getQuote();
        if (!$quote instanceof Quote) {
            return;
        }

        $quoteId = (int)(is_scalar($quote->getId()) ? $quote->getId() : null);

        try {
            if ($this->canSync($quote)) {
                $this->updateInPostBasketEvent->execute($quote);
            }
        } finally {
            $this->clearInPostPayQuoteCache($quoteId);
        }
    }

    private function canSync(Quote $quote): bool
    {
        if (!$this->generalConfigProvider->isEnabled($quote->getStoreId())) {
            return false;
        }

        if ($quote->getData(UpdateInPostBasketEventObserver::SKIP_INPOST_PAY_SYNC_FLAG)) {
            return false;
        }

        if ($this->saveQuoteAddressActionRegistry->isSaveQuoteAddressActionRegistered()) {
            return false;
        }

        $quoteId = (int)(is_scalar($quote->getId()) ? $quote->getId() : null);
        $inPostPayQuote = $this->getInPostPayQuoteByQuoteId($quoteId);
        if (!$inPostPayQuote) {
            return false;
        }

        return $inPostPayQuote->getBrowserTrusted();
    }

    private function getInPostPayQuoteByQuoteId(int $quoteId): ?InPostPayQuoteInterface
    {
        if ($quoteId <= 0) {
            return null;
        }

        if (!array_key_exists($quoteId, $this->inPostPayQuotes)) {
            try {
                $inPostPayQuote = $this->inPostPayQuoteRepository->getByQuoteId($quoteId);
            } catch (NoSuchEntityException | LocalizedException $e) {
                $inPostPayQuote = null;
            }

            $this->inPostPayQuotes[$quoteId] = $inPostPayQuote;
        }

        return $this->inPostPayQuotes[$quoteId];
    }

    private function clearInPostPayQuoteCache(int $quoteId): void
    {
        unset($this->inPostPayQuotes[$quoteId]);
    }
}
