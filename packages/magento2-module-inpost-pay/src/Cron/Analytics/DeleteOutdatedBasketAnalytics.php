<?php

declare(strict_types=1);

namespace InPost\InPostPay\Cron\Analytics;

use InPost\InPostPay\Model\ResourceModel\Analytics\BasketAnalytics as BasketAnalyticsResource;
use InPost\InPostPay\Provider\Config\AnalyticsConfigProvider;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Psr\Log\LoggerInterface;

/**
 * Enforces the retention window on collected analytics identifiers.
 *
 * Records cannot be removed once their order is reported, because most baskets
 * never reach that point: baskets are abandoned, and orders placed in Magento
 * checkout are reported by the merchant's own tags rather than by this module.
 * Marketing identifiers are personal data, so an age based window is also the
 * behaviour a retention policy expects.
 */
class DeleteOutdatedBasketAnalytics
{
    private const SECONDS_IN_DAY = 86400;

    /**
     * @param BasketAnalyticsResource $basketAnalyticsResource
     * @param AnalyticsConfigProvider $analyticsConfigProvider
     * @param DateTime $dateTime
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly BasketAnalyticsResource $basketAnalyticsResource,
        private readonly AnalyticsConfigProvider $analyticsConfigProvider,
        private readonly DateTime $dateTime,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * @return void
     */
    public function execute(): void
    {
        $retentionDays = $this->analyticsConfigProvider->getAnalyticsRetentionDays();
        $updatedBefore = $this->dateTime->gmtDate(
            'Y-m-d H:i:s',
            $this->dateTime->gmtTimestamp() - ($retentionDays * self::SECONDS_IN_DAY)
        );

        $deletedRecords = $this->basketAnalyticsResource->deleteUpdatedBefore($updatedBefore);

        $this->logger->debug(
            sprintf(
                'InPost Pay basket analytics cleanup removed %d records not updated since %s.',
                $deletedRecords,
                $updatedBefore
            )
        );
    }
}
