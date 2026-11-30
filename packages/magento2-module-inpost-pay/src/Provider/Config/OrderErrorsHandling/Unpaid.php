<?php

declare(strict_types=1);

namespace InPost\InPostPay\Provider\Config\OrderErrorsHandling;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

class Unpaid
{
    public const DEFAULT_LIFETIME_MINUTES = 240;
    public const MIN_LIFETIME_MINUTES = 1;
    public const MAX_LIFETIME_MINUTES = 1440;
    public const BATCH_SIZE = 100;
    public const MAX_SYNC_ATTEMPTS = 3;
    private const XML_PATH_IS_ENABLED = 'payment/inpost_pay/order_errors_handling_unpaid_is_enabled';
    private const XML_PATH_LIFETIME_MINUTES = 'payment/inpost_pay/order_errors_handling_unpaid_lifetime_minutes';

    /**
     * @param ScopeConfigInterface $scopeConfig
     */
    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig
    ) {
    }

    /**
     * @param int|null $websiteId
     * @return bool
     */
    public function isEnabled(?int $websiteId = null): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_IS_ENABLED, ScopeInterface::SCOPE_WEBSITE, $websiteId);
    }

    /**
     * Store scope falls back to the website value, the setting is not available on store view level.
     *
     * @param int|null $storeId
     * @return bool
     */
    public function isEnabledForStore(?int $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_IS_ENABLED, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * Value can bypass admin validation (config:set, env.php), so it is always clamped to the allowed range.
     *
     * @param int|null $websiteId
     * @return int
     */
    public function getLifetimeMinutes(?int $websiteId = null): int
    {
        $value = $this->scopeConfig->getValue(
            self::XML_PATH_LIFETIME_MINUTES,
            ScopeInterface::SCOPE_WEBSITE,
            $websiteId
        );

        if (!is_numeric($value)) {
            return self::DEFAULT_LIFETIME_MINUTES;
        }

        return max(self::MIN_LIFETIME_MINUTES, min(self::MAX_LIFETIME_MINUTES, (int)$value));
    }
}
