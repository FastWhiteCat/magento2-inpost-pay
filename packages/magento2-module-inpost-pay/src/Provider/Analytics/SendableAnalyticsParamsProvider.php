<?php

declare(strict_types=1);

namespace InPost\InPostPay\Provider\Analytics;

use InPost\InPostPay\Api\Data\InPostPayOrderInterface;
use InPost\InPostPay\Model\Analytics\AnalyticsCodeHandlerPool;
use InPost\InPostPay\Service\Analytics\BasketAnalyticsRepository;

/**
 * Resolves which analytics identifiers of an order may be sent outwards.
 */
class SendableAnalyticsParamsProvider
{
    /**
     * @param BasketAnalyticsRepository $basketAnalyticsRepository
     * @param AnalyticsCodeHandlerPool $analyticsCodeHandlerPool
     */
    public function __construct(
        private readonly BasketAnalyticsRepository $basketAnalyticsRepository,
        private readonly AnalyticsCodeHandlerPool $analyticsCodeHandlerPool
    ) {
    }

    /**
     * @param InPostPayOrderInterface $inPostPayOrder
     * @param int $storeId
     * @param bool|null $forceAll
     * @return array code => value
     */
    public function getParams(InPostPayOrderInterface $inPostPayOrder, int $storeId, ?bool $forceAll = false): array
    {
        $basketId = (string)$inPostPayOrder->getBasketId();
        $params = [];

        foreach ($this->basketAnalyticsRepository->get($basketId) as $code => $value) {
            $handler = $this->analyticsCodeHandlerPool->getHandler((string)$code);

            if ($handler === null) {
                continue;
            }

            if ($forceAll || $handler->isSendingEnabled($storeId)) {
                $params[$code] = $value;
            }
        }

        return $params;
    }
}
