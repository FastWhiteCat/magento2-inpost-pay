<?php

declare(strict_types=1);

namespace InPost\InPostPay\Service\Analytics;

use InPost\InPostPay\Model\Analytics\AnalyticsCodeHandlerPool;
use InPost\InPostPay\Provider\Analytics\AnalyticsCookieProvider;
use Magento\Framework\Exception\LocalizedException;

/**
 * Merges explicitly supplied analytics values with the aggregated cookie.
 *
 * Shared by the storefront controller and the GraphQL resolver so both keep
 * identical validation and precedence rules.
 */
class AnalyticsDataResolver
{
    /**
     * @param AnalyticsCookieProvider $analyticsCookieProvider
     * @param AnalyticsCodeHandlerPool $analyticsCodeHandlerPool
     */
    public function __construct(
        private readonly AnalyticsCookieProvider $analyticsCookieProvider,
        private readonly AnalyticsCodeHandlerPool $analyticsCodeHandlerPool
    ) {
    }

    /**
     * Explicitly supplied values win over the cookie, so integrations collecting
     * the identifiers themselves keep behaving exactly as before.
     *
     * @param array $suppliedValues code => raw value
     * @param int|null $storeId
     * @return array code => value
     * @throws LocalizedException
     */
    public function resolve(array $suppliedValues, ?int $storeId = null): array
    {
        $validatedValues = [];

        foreach ($suppliedValues as $code => $value) {
            $value = is_scalar($value) ? (string)$value : '';

            if ($value === '') {
                continue;
            }

            $this->validate((string)$code, $value);
            $validatedValues[$code] = $value;
        }

        return array_merge($this->analyticsCookieProvider->getAnalyticsData($storeId), $validatedValues);
    }

    /**
     * Explicitly supplied values are rejected loudly, unlike cookie values which
     * are silently dropped: a caller passing them deserves to know they are wrong.
     *
     * @param string $code
     * @param string $value
     * @return void
     * @throws LocalizedException
     */
    private function validate(string $code, string $value): void
    {
        $handler = $this->analyticsCodeHandlerPool->getHandler($code);

        if ($handler === null) {
            throw new LocalizedException(__('Analytics param %1 is not supported.', $code));
        }

        if (!$handler->isValid($value)) {
            throw new LocalizedException(__('Analytics param %1 is not valid.', $code));
        }
    }
}
