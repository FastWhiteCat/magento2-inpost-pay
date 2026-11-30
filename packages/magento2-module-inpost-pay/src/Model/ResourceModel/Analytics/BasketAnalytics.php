<?php

declare(strict_types=1);

namespace InPost\InPostPay\Model\ResourceModel\Analytics;

use Magento\Framework\App\ResourceConnection;

/**
 * Key/value storage for basket analytics.
 *
 * Deliberately not an AbstractModel entity: the data is a flat code/value map
 * read and written as a whole, so the ORM would only add indirection.
 */
class BasketAnalytics
{
    public const TABLE_NAME = 'inpost_pay_basket_analytics';
    public const BASKET_ID = 'basket_id';
    public const CODE = 'code';
    public const ANALYTICS_DATA = 'analytics_data';
    public const UPDATED_AT = 'updated_at';

    /**
     * @param ResourceConnection $resourceConnection
     */
    public function __construct(
        private readonly ResourceConnection $resourceConnection
    ) {
    }

    /**
     * @param string $basketId
     * @return array code => value
     */
    public function getByBasketId(string $basketId): array
    {
        $connection = $this->resourceConnection->getConnection();
        $select = $connection->select()
            ->from($this->getTableName(), [self::CODE, self::ANALYTICS_DATA])
            ->where(self::BASKET_ID . ' = ?', $basketId);

        return $connection->fetchPairs($select);
    }

    /**
     * Single batched upsert; the unique basket_id/code key makes it idempotent.
     *
     * @param string $basketId
     * @param array $values code => value
     * @return void
     */
    public function saveByBasketId(string $basketId, array $values): void
    {
        if ($values === []) {
            return;
        }

        $rows = [];

        foreach ($values as $code => $value) {
            $rows[] = [
                self::BASKET_ID => $basketId,
                self::CODE => (string)$code,
                self::ANALYTICS_DATA => (string)$value,
            ];
        }

        $connection = $this->resourceConnection->getConnection();
        $connection->insertOnDuplicate($this->getTableName(), $rows, [self::ANALYTICS_DATA]);
    }

    /**
     * Moves records onto another basket ID. Any records already stored under the target
     * are discarded first, because the unique basket_id/code key would otherwise block
     * the move and the incoming records are the current ones.
     *
     * @param string $fromBasketId
     * @param string $toBasketId
     * @return void
     */
    public function reassignBasketId(string $fromBasketId, string $toBasketId): void
    {
        $connection = $this->resourceConnection->getConnection();
        $connection->delete($this->getTableName(), [self::BASKET_ID . ' = ?' => $toBasketId]);
        $connection->update(
            $this->getTableName(),
            [self::BASKET_ID => $toBasketId],
            [self::BASKET_ID . ' = ?' => $fromBasketId]
        );
    }

    /**
     * @param string $basketId
     * @return void
     */
    public function deleteByBasketId(string $basketId): void
    {
        $connection = $this->resourceConnection->getConnection();
        $connection->delete($this->getTableName(), [self::BASKET_ID . ' = ?' => $basketId]);
    }

    /**
     * @param string $updatedBefore
     * @return int number of removed records
     */
    public function deleteUpdatedBefore(string $updatedBefore): int
    {
        $connection = $this->resourceConnection->getConnection();

        return $connection->delete($this->getTableName(), [self::UPDATED_AT . ' < ?' => $updatedBefore]);
    }

    /**
     * @return string
     */
    private function getTableName(): string
    {
        return $this->resourceConnection->getTableName(self::TABLE_NAME);
    }
}
