<?php

declare(strict_types=1);

namespace InPost\InPostPay\Model\Analytics;

use InPost\InPostPay\Api\Analytics\AnalyticsCodeHandlerInterface;
use InPost\InPostPay\Provider\Config\AnalyticsConfigProvider;

/**
 * Configuration driven handler covering every identifier shipped with the module.
 * Built-in codes are declared as virtual types in di.xml.
 */
class AnalyticsCodeHandler implements AnalyticsCodeHandlerInterface
{
    public const DEFAULT_PATTERN = '/^[A-Za-z0-9._-]+$/';
    public const DEFAULT_MAX_LENGTH = 255;

    /**
     * @param AnalyticsConfigProvider $analyticsConfigProvider
     * @param string $code
     * @param string $pattern
     * @param int $maxLength
     * @param string $configPath empty means the code is sent whenever analytics is enabled
     */
    public function __construct(
        private readonly AnalyticsConfigProvider $analyticsConfigProvider,
        private readonly string $code,
        private readonly string $pattern = self::DEFAULT_PATTERN,
        private readonly int $maxLength = self::DEFAULT_MAX_LENGTH,
        private readonly string $configPath = ''
    ) {
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function isValid(string $value): bool
    {
        return $value !== ''
            && strlen($value) <= $this->maxLength
            && preg_match($this->pattern, $value) === 1;
    }

    public function isSendingEnabled(?int $storeId = null): bool
    {
        if (!$this->analyticsConfigProvider->isAnalyticsEnabled($storeId)) {
            return false;
        }

        return $this->configPath === ''
            || $this->analyticsConfigProvider->isSendingEnabledByPath($this->configPath, $storeId);
    }
}
