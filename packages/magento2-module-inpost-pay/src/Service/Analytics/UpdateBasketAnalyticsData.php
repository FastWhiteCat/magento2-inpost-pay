<?php

declare(strict_types=1);

namespace InPost\InPostPay\Service\Analytics;

use InPost\InPostPay\Api\InPostPayQuoteRepositoryInterface;
use InPost\InPostPay\Provider\Analytics\AnalyticsCookieProvider;
use InPost\InPostPay\Provider\Config\AnalyticsConfigProvider;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Keeps stored analytics data aligned with the storefront for a bound basket.
 */
class UpdateBasketAnalyticsData
{
    /**
     * @var int[]
     */
    private array $processedQuoteIds = [];

    /**
     * @param InPostPayQuoteRepositoryInterface $inPostPayQuoteRepository
     * @param BasketAnalyticsRepository $basketAnalyticsRepository
     * @param AnalyticsCookieProvider $analyticsCookieProvider
     * @param AnalyticsConfigProvider $analyticsConfigProvider
     */
    public function __construct(
        private readonly InPostPayQuoteRepositoryInterface $inPostPayQuoteRepository,
        private readonly BasketAnalyticsRepository $basketAnalyticsRepository,
        private readonly AnalyticsCookieProvider $analyticsCookieProvider,
        private readonly AnalyticsConfigProvider $analyticsConfigProvider
    ) {
    }

    /**
     * @param string $basketId
     * @param int|null $storeId
     * @param array $analyticsData falls back to the analytics cookie when empty
     * @return void
     */
    public function execute(string $basketId, ?int $storeId = null, array $analyticsData = []): void
    {
        if ($basketId === '' || !$this->analyticsConfigProvider->isAnalyticsEnabled($storeId)) {
            return;
        }

        $analyticsData = $analyticsData ?: $this->analyticsCookieProvider->getAnalyticsData($storeId);

        if ($analyticsData !== []) {
            $this->basketAnalyticsRepository->save($basketId, $analyticsData);
        }
    }

    /**
     * Runs at most once per quote within a request, as quote save events fire repeatedly.
     *
     * @param int $quoteId
     * @param int|null $storeId
     * @return void
     */
    public function executeOnceForQuote(int $quoteId, ?int $storeId = null): void
    {
        if ($quoteId <= 0 || in_array($quoteId, $this->processedQuoteIds, true)) {
            return;
        }

        $this->processedQuoteIds[] = $quoteId;

        if (!$this->analyticsConfigProvider->isAnalyticsEnabled($storeId)) {
            return;
        }

        try {
            $inPostPayQuote = $this->inPostPayQuoteRepository->getByQuoteId($quoteId);
        } catch (NoSuchEntityException | LocalizedException $e) {
            return;
        }

        $this->execute($inPostPayQuote->getBasketId(), $storeId);
    }
}
