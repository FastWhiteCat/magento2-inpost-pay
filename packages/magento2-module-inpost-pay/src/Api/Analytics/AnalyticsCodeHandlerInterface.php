<?php

declare(strict_types=1);

namespace InPost\InPostPay\Api\Analytics;

/**
 * Describes a single analytics identifier handled by the module.
 *
 * Merchants can support their own identifier by adding the key to the analytics
 * cookie and registering a handler in the analyticsCodeHandlers pool; collection,
 * storage and sending are then handled by the existing code.
 */
interface AnalyticsCodeHandlerInterface
{
    /**
     * Key used in the analytics cookie, the database and outgoing payloads.
     *
     * @return string
     */
    public function getCode(): string;

    /**
     * @param string $value
     * @return bool
     */
    public function isValid(string $value): bool;

    /**
     * Gates sending to both Google Analytics and the InPost order parameters.
     *
     * @param int|null $storeId
     * @return bool
     */
    public function isSendingEnabled(?int $storeId = null): bool;
}
