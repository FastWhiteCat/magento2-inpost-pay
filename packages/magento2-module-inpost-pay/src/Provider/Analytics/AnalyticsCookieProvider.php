<?php

declare(strict_types=1);

namespace InPost\InPostPay\Provider\Analytics;

use InPost\InPostPay\Model\Analytics\AnalyticsCodeHandlerPool;
use InPost\InPostPay\Provider\Config\AnalyticsConfigProvider;
use InvalidArgumentException;
use Magento\Framework\App\Area;
use Magento\Framework\App\State;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Framework\Stdlib\Cookie\CookieReaderInterface;

/**
 * Reads the aggregated analytics cookie written by the storefront.
 *
 * The cookie is browser supplied and therefore untrusted: it is size capped,
 * decoded defensively and reduced to values a registered handler accepts.
 *
 * @SuppressWarnings(PHPMD.CookieAndSessionMisuse)
 */
class AnalyticsCookieProvider
{
    private const MAX_COOKIE_LENGTH = 8192;

    private const ALLOWED_AREA_CODES = [
        Area::AREA_FRONTEND,
        Area::AREA_GRAPHQL,
    ];

    private array $analyticsDataByStore = [];

    /**
     * @param CookieReaderInterface $cookieReader
     * @param AnalyticsConfigProvider $analyticsConfigProvider
     * @param AnalyticsCodeHandlerPool $analyticsCodeHandlerPool
     * @param Json $serializer
     * @param State $appState
     */
    public function __construct(
        private readonly CookieReaderInterface $cookieReader,
        private readonly AnalyticsConfigProvider $analyticsConfigProvider,
        private readonly AnalyticsCodeHandlerPool $analyticsCodeHandlerPool,
        private readonly Json $serializer,
        private readonly State $appState
    ) {
    }

    /**
     * @param int|null $storeId
     * @return array code => value
     */
    public function getAnalyticsData(?int $storeId = null): array
    {
        $cacheKey = (string)$storeId;

        if (!isset($this->analyticsDataByStore[$cacheKey])) {
            $this->analyticsDataByStore[$cacheKey] = $this->resolveAnalyticsData($storeId);
        }

        return $this->analyticsDataByStore[$cacheKey];
    }

    /**
     * @param int|null $storeId
     * @return array
     */
    private function resolveAnalyticsData(?int $storeId): array
    {
        if (!$this->analyticsConfigProvider->isAnalyticsEnabled($storeId) || !$this->isAllowedArea()) {
            return [];
        }

        $rawCookie = $this->cookieReader->getCookie(
            $this->analyticsConfigProvider->getAnalyticsStorageKey($storeId)
        );

        if (!is_string($rawCookie) || $rawCookie === '' || strlen($rawCookie) > self::MAX_COOKIE_LENGTH) {
            return [];
        }

        return $this->filterHandledValues($this->decode($rawCookie));
    }

    /**
     * @param string $rawCookie
     * @return array
     */
    private function decode(string $rawCookie): array
    {
        try {
            $decoded = $this->serializer->unserialize($rawCookie);
        } catch (InvalidArgumentException $e) {
            return [];
        }

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * @param array $values
     * @return array
     */
    private function filterHandledValues(array $values): array
    {
        $filtered = [];

        foreach ($values as $code => $value) {
            $handler = is_string($code) ? $this->analyticsCodeHandlerPool->getHandler($code) : null;

            if ($handler !== null && is_scalar($value) && $handler->isValid((string)$value)) {
                $filtered[$code] = (string)$value;
            }
        }

        return $filtered;
    }

    /**
     * Requests coming from InPost Pay REST endpoints, cron and CLI carry no
     * browser cookie and must never overwrite stored analytics data.
     *
     * @return bool
     */
    private function isAllowedArea(): bool
    {
        try {
            return in_array($this->appState->getAreaCode(), self::ALLOWED_AREA_CODES, true);
        } catch (LocalizedException $e) {
            return false;
        }
    }
}
