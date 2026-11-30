<?php

declare(strict_types=1);

namespace InPost\InPostPay\Service\Order\UnpaidOrder;

use InPost\InPostPay\Api\Data\InPostPayOrderInterface;
use InPost\InPostPay\Enum\UnpaidCancelSyncStatus;
use InPost\InPostPay\Provider\Config\GeneralConfigProvider;
use InPost\InPostPay\Provider\Config\OrderErrorsHandling\Unpaid;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Magento\Sales\Model\Order;
use Magento\Store\Model\StoreManagerInterface;

class UnpaidOrderCandidatesProvider
{
    private const SALES_ORDER_TABLE = 'sales_order';
    private const RETRY_SYNC_INTERVAL_SECONDS = 300;
    private const SECONDS_IN_MINUTE = 60;

    /**
     * @param ResourceConnection $resourceConnection
     * @param StoreManagerInterface $storeManager
     * @param GeneralConfigProvider $generalConfigProvider
     * @param Unpaid $config
     * @param DateTime $dateTime
     */
    public function __construct(
        private readonly ResourceConnection $resourceConnection,
        private readonly StoreManagerInterface $storeManager,
        private readonly GeneralConfigProvider $generalConfigProvider,
        private readonly Unpaid $config,
        private readonly DateTime $dateTime
    ) {
    }

    /**
     * Returns IDs of website orders still waiting for InPost Pay payment longer than the configured lifetime.
     *
     * @param int $websiteId
     * @param int $limit
     * @return int[]
     */
    public function getOrderIdsToCancel(int $websiteId, int $limit = Unpaid::BATCH_SIZE): array
    {
        $statusConditions = $this->getNewOrderStatusConditions($websiteId);

        if (empty($statusConditions)) {
            return [];
        }

        $connection = $this->resourceConnection->getConnection();
        $createdBefore = $this->dateTime->gmtDate(
            'Y-m-d H:i:s',
            $this->dateTime->gmtTimestamp()
            - $this->config->getLifetimeMinutes($websiteId) * self::SECONDS_IN_MINUTE
        );

        $select = $connection->select()
            ->from(
                ['main_table' => $this->resourceConnection->getTableName(self::SALES_ORDER_TABLE)],
                ['entity_id']
            )
            ->join(
                ['ipo' => $this->resourceConnection->getTableName(InPostPayOrderInterface::TABLE_NAME)],
                'ipo.' . InPostPayOrderInterface::ORDER_ID . ' = main_table.entity_id',
                []
            )
            ->where('main_table.state = ?', Order::STATE_NEW)
            ->where(implode(' OR ', $statusConditions))
            ->where('main_table.created_at <= ?', $createdBefore)
            ->where('ipo.' . InPostPayOrderInterface::ORDER_STATUS . ' IS NULL')
            ->where('ipo.' . InPostPayOrderInterface::UNPAID_CANCELED_AT . ' IS NULL')
            ->where('main_table.base_total_due > 0')
            ->order('main_table.entity_id ASC')
            ->limit($limit);

        return array_map('intval', $connection->fetchCol($select));
    }

    /**
     * Returns IDs of auto-canceled orders whose cancellation still has to be sent to InPost Pay.
     *
     * @param int $limit
     * @return int[]
     */
    public function getOrderIdsToRetrySync(int $limit = Unpaid::BATCH_SIZE): array
    {
        $connection = $this->resourceConnection->getConnection();
        $lastAttemptBefore = $this->dateTime->gmtDate(
            'Y-m-d H:i:s',
            $this->dateTime->gmtTimestamp() - self::RETRY_SYNC_INTERVAL_SECONDS
        );

        $select = $connection->select()
            ->from(
                $this->resourceConnection->getTableName(InPostPayOrderInterface::TABLE_NAME),
                [InPostPayOrderInterface::ORDER_ID]
            )
            ->where(InPostPayOrderInterface::UNPAID_CANCEL_SYNC_STATUS . ' = ?', UnpaidCancelSyncStatus::PENDING->value)
            ->where(InPostPayOrderInterface::UNPAID_CANCEL_SYNC_ATTEMPTS . ' < ?', Unpaid::MAX_SYNC_ATTEMPTS)
            ->where(InPostPayOrderInterface::UPDATED_AT . ' <= ?', $lastAttemptBefore)
            ->order(InPostPayOrderInterface::ORDER_ID . ' ASC')
            ->limit($limit);

        return array_map('intval', $connection->fetchCol($select));
    }

    /**
     * Orders moved manually to another status than the one configured for new InPost Pay orders are not touched.
     *
     * @param int $websiteId
     * @return string[]
     */
    private function getNewOrderStatusConditions(int $websiteId): array
    {
        $connection = $this->resourceConnection->getConnection();
        $storeIdsByStatus = [];

        foreach ($this->storeManager->getStores() as $store) {
            if ((int)$store->getWebsiteId() !== $websiteId) {
                continue;
            }

            $storeId = (int)$store->getId();
            $storeIdsByStatus[$this->generalConfigProvider->getNewOrderStatus($storeId)][] = $storeId;
        }

        $conditions = [];
        foreach ($storeIdsByStatus as $status => $storeIds) {
            $conditions[] = sprintf(
                '(%s AND %s)',
                $connection->quoteInto('main_table.store_id IN (?)', $storeIds),
                $connection->quoteInto('main_table.status = ?', (string)$status)
            );
        }

        return $conditions;
    }
}
