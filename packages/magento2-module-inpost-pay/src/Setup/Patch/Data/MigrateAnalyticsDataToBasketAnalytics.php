<?php

declare(strict_types=1);

namespace InPost\InPostPay\Setup\Patch\Data;

use InPost\InPostPay\Api\Data\InPostPayOrderInterface;
use InPost\InPostPay\Api\Data\InPostPayQuoteInterface;
use InPost\InPostPay\Model\ResourceModel\Analytics\BasketAnalytics as BasketAnalyticsResource;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\Patch\DataPatchInterface;
use Magento\Framework\Setup\Patch\NonTransactionableInterface;

/**
 * Moves analytics identifiers from the per entity columns into inpost_pay_basket_analytics.
 *
 * The old columns are intentionally absent from db_schema.xml and db_schema_whitelist.json,
 * which stops declarative schema from dropping them: without the whitelist entry the drop is
 * never registered as a change. That leaves them in place until this patch has copied their
 * contents, and the patch then drops them itself. Doing it here rather than declaratively is
 * what makes a direct upgrade from any 2.x release safe, because data patches run after the
 * schema stage.
 *
 * Declared non transactionable because MySQL forbids DDL inside a transaction, which is
 * what the patch applier would otherwise open around apply(). Losing the transaction means
 * losing the rollback, so every step is idempotent: values are written with an upsert and
 * each column is dropped only once it is confirmed to still exist. A failed run leaves the
 * patch unapplied and is safe to repeat.
 */
class MigrateAnalyticsDataToBasketAnalytics implements DataPatchInterface, NonTransactionableInterface
{
    private const INSERT_BATCH_SIZE = 500;

    /**
     * Legacy column => analytics code.
     */
    private const COLUMN_TO_CODE = [
        'ga_client_id' => 'client_id',
        'ga_session_id' => 'session_id',
        'fbclid' => 'fbclid',
        'gclid' => 'gclid',
        'ttclid' => 'ttclid',
        'wbraid' => 'wbraid',
        'gbraid' => 'gbraid',
        'rtb_uid' => 'rtb_uid',
        'rtb_lid' => 'rtb_lid',
        'gum_caller_id' => 'gum_caller_id',
    ];

    /**
     * Quote first, then order: an order row holds the values as they stood when it was
     * placed, so it must win where both carry the same basket.
     */
    private const SOURCE_TABLES = [
        InPostPayQuoteInterface::TABLE_NAME,
        InPostPayOrderInterface::TABLE_NAME,
    ];

    /**
     * @param ModuleDataSetupInterface $moduleDataSetup
     */
    public function __construct(
        private readonly ModuleDataSetupInterface $moduleDataSetup
    ) {
    }

    /**
     * @return string[]
     */
    public static function getDependencies(): array
    {
        return [];
    }

    /**
     * @return string[]
     */
    public function getAliases(): array
    {
        return [];
    }

    /**
     * @return $this
     */
    public function apply(): self
    {
        $connection = $this->moduleDataSetup->getConnection();

        foreach (self::SOURCE_TABLES as $sourceTable) {
            $this->migrateTable($connection, $sourceTable);
        }

        return $this;
    }

    /**
     * @param AdapterInterface $connection
     * @param string $sourceTable
     * @return void
     */
    private function migrateTable(AdapterInterface $connection, string $sourceTable): void
    {
        $tableName = $this->moduleDataSetup->getTable($sourceTable);

        if (!$connection->isTableExists($tableName)) {
            return;
        }

        $presentColumns = array_filter(
            array_keys(self::COLUMN_TO_CODE),
            static fn (string $column): bool => $connection->tableColumnExists($tableName, $column)
        );

        if ($presentColumns === []) {
            return;
        }

        $this->copyValues($connection, $tableName, $presentColumns);

        foreach ($presentColumns as $column) {
            $connection->dropColumn($tableName, $column);
        }
    }

    /**
     * Streams the source rows and writes in batches: these tables can be large on
     * established installations.
     *
     * @param AdapterInterface $connection
     * @param string $tableName
     * @param string[] $columns
     * @return void
     */
    private function copyValues(AdapterInterface $connection, string $tableName, array $columns): void
    {
        $targetTable = $this->moduleDataSetup->getTable(BasketAnalyticsResource::TABLE_NAME);
        $select = $connection->select()
            ->from($tableName, array_merge([BasketAnalyticsResource::BASKET_ID], $columns))
            ->where(BasketAnalyticsResource::BASKET_ID . ' IS NOT NULL')
            ->where(BasketAnalyticsResource::BASKET_ID . ' != ?', '');

        $statement = $connection->query($select);
        $records = [];

        while ($row = $statement->fetch()) {
            if (!is_array($row)) {
                continue;
            }

            foreach ($columns as $column) {
                if (!empty($row[$column])) {
                    $records[] = [
                        BasketAnalyticsResource::BASKET_ID => $row[BasketAnalyticsResource::BASKET_ID],
                        BasketAnalyticsResource::CODE => self::COLUMN_TO_CODE[$column],
                        BasketAnalyticsResource::ANALYTICS_DATA => (string)$row[$column],
                    ];
                }
            }

            if (count($records) >= self::INSERT_BATCH_SIZE) {
                $this->insertRecords($connection, $targetTable, $records);
                $records = [];
            }
        }

        $this->insertRecords($connection, $targetTable, $records);
    }

    /**
     * @param AdapterInterface $connection
     * @param string $targetTable
     * @param array $records
     * @return void
     */
    private function insertRecords(AdapterInterface $connection, string $targetTable, array $records): void
    {
        if ($records !== []) {
            $connection->insertOnDuplicate($targetTable, $records, [BasketAnalyticsResource::ANALYTICS_DATA]);
        }
    }
}
