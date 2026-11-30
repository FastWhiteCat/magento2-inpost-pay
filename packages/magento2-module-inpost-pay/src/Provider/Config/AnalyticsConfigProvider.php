<?php

declare(strict_types=1);

namespace InPost\InPostPay\Provider\Config;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

class AnalyticsConfigProvider
{
    private const XML_PATH_ANALYTICS_ENABLED = 'payment/inpost_pay/analytics_enabled';
    private const XML_PATH_GA_MEASUREMENT_ID = 'payment/inpost_pay/ga_measurement_id';
    private const XML_PATH_GA_API_SECRET = 'payment/inpost_pay/ga_api_secret';
    private const XML_PATH_GA_API_URL = 'payment/inpost_pay/ga_api_url';
    private const XML_PATH_ASYNC_SENDING_ENABLED = 'payment/inpost_pay/analytics_async_sending_enabled';
    private const XML_PATH_ANALYTICS_STORAGE_KEY = 'payment/inpost_pay/analytics_storage_key';
    private const XML_PATH_ANALYTICS_RETENTION_DAYS = 'payment/inpost_pay/analytics_retention_days';

    /**
     * Must stay in sync with DEFAULT_STORAGE_KEY in view/frontend/web/js/model/analytics-data.js
     * and with the config.xml default - a mismatch yields no analytics data and no error.
     */
    private const DEFAULT_ANALYTICS_STORAGE_KEY = 'inpost_pay_analytics';

    private const GA_MEASUREMENT_ID_PREFIX = 'G-';
    private const DEFAULT_ANALYTICS_RETENTION_DAYS = 30;

    /**
     * @param ScopeConfigInterface $scopeConfig
     */
    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig,
    ) {
    }

    /**
     * @param int|null $storeId
     * @return bool
     */
    public function isAnalyticsEnabled(?int $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag(
            self::XML_PATH_ANALYTICS_ENABLED,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    /**
     * @param int|null $storeId
     * @return string
     */
    public function getAnalyticsStorageKey(?int $storeId = null): string
    {
        $storageKey = $this->scopeConfig->getValue(
            self::XML_PATH_ANALYTICS_STORAGE_KEY,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );

        return is_scalar($storageKey) && !empty($storageKey)
            ? (string)$storageKey
            : self::DEFAULT_ANALYTICS_STORAGE_KEY;
    }

    /**
     * GA4 keeps the session in a _ga_<STREAM_ID> cookie, where STREAM_ID is the
     * measurement ID without its G- prefix.
     *
     * @param int|null $storeId
     * @return string|null
     */
    public function getGaStreamId(?int $storeId = null): ?string
    {
        $measurementId = $this->getGaMeasurementId($storeId);

        if ($measurementId === null) {
            return null;
        }

        $streamId = preg_replace('/^' . self::GA_MEASUREMENT_ID_PREFIX . '/i', '', $measurementId);

        return is_string($streamId) && preg_match('/^[A-Za-z0-9]{1,32}$/', $streamId) === 1 ? $streamId : null;
    }

    /**
     * @return bool
     */
    public function isAsyncSendingEnabled(): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_ASYNC_SENDING_ENABLED);
    }

    /**
     * @param int|null $storeId
     * @return string|null
     */
    public function getGaMeasurementId(?int $storeId = null): ?string
    {
        $gaMeasurementId = $this->scopeConfig->getValue(
            self::XML_PATH_GA_MEASUREMENT_ID,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );

        return is_scalar($gaMeasurementId) && !empty($gaMeasurementId) ? (string)$gaMeasurementId : null;
    }

    /**
     * @param int|null $storeId
     * @return string|null
     */
    public function getGaApiSecret(?int $storeId = null): ?string
    {
        $gaApiSecret = $this->scopeConfig->getValue(
            self::XML_PATH_GA_API_SECRET,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );

        return is_scalar($gaApiSecret) && !empty($gaApiSecret) ? (string)$gaApiSecret : null;
    }

    /**
     * @return string|null
     */
    public function getGaApiUrl(): ?string
    {
        $gaApiUrl = $this->scopeConfig->getValue(self::XML_PATH_GA_API_URL);

        return is_scalar($gaApiUrl) && !empty($gaApiUrl) ? (string)$gaApiUrl : null;
    }

    /**
     * Generic per code sending flag, so handlers can declare their own config path.
     *
     * @param string $xmlPath
     * @param int|null $storeId
     * @return bool
     */
    public function isSendingEnabledByPath(string $xmlPath, ?int $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag($xmlPath, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * @return int
     */
    public function getAnalyticsRetentionDays(): int
    {
        $retentionDays = $this->scopeConfig->getValue(self::XML_PATH_ANALYTICS_RETENTION_DAYS);
        $retentionDays = is_scalar($retentionDays) ? (int)$retentionDays : 0;

        return $retentionDays > 0 ? $retentionDays : self::DEFAULT_ANALYTICS_RETENTION_DAYS;
    }
}
