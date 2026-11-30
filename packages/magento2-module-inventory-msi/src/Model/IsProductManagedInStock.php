<?php

declare(strict_types=1);

namespace InPost\InventoryMSI\Model;

use InPost\InventoryApi\Api\IsProductManagedInStockInterface;
use InPost\InventoryApi\Api\ResolveStockIdByWebsiteInterface;
use Magento\InventorySales\Model\IsProductSalableCondition\ManageStockCondition;

/**
 * MSI implementation — delegates to ManageStockCondition, which returns true when stock is UNMANAGED.
 * We negate the result so this service returns true when stock IS managed, matching the interface contract.
 */
class IsProductManagedInStock implements IsProductManagedInStockInterface
{
    public function __construct(
        private readonly ResolveStockIdByWebsiteInterface $resolveStockIdByWebsite,
        private readonly ManageStockCondition $manageStockCondition
    ) {
    }

    public function execute(string $sku, int $websiteId): bool
    {
        $stockId = $this->resolveStockIdByWebsite->execute($websiteId);

        return !$this->manageStockCondition->execute($sku, $stockId);
    }
}
