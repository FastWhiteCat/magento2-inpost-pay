<?php

declare(strict_types=1);

namespace InPost\InPostPay\Observer\Quote;

use InPost\InPostPay\Api\Data\InPostPayQuoteInterface;
use InPost\InPostPay\Api\InPostPayQuoteRepositoryInterface;
use InPost\InPostPay\Provider\Config\GeneralConfigProvider;
use InPost\InPostPay\Registry\SaveQuoteAddressActionRegistry;
use InPost\InPostPay\Service\UpdateInPostBasketEvent;
use Magento\Catalog\Model\Product\Type;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Quote\Model\Quote;

class UpdateInPostBasketEventObserver implements ObserverInterface
{
    public const SKIP_INPOST_PAY_SYNC_FLAG = 'skip_inpost_pay_sync';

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
        $quote = $observer->getEvent()->getData('quote');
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

        if ($quote->getData(self::SKIP_INPOST_PAY_SYNC_FLAG)) {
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

        foreach ($quote->getAllVisibleItems() as $item) {
            if ($item->getProduct()->getTypeId() === Type::TYPE_BUNDLE
                && !$item->getItemId()
            ) {
                return false;
            }
        }

        $quote->setData(self::SKIP_INPOST_PAY_SYNC_FLAG, true);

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
