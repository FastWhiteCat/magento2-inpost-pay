<?php

declare(strict_types=1);

namespace InPost\InventoryApi\Api\Data;

/**
 * Inventory configuration for a single product/stock combination.
 * Covers the subset of fields required by InPost modules.
 */
interface StockItemConfigurationInterface
{
    public function getMinSaleQty(): float;

    public function getMaxSaleQty(): float;

    /**
     * Backorders setting — mirrors Magento's Stock\Item backorders values:
     *   0 = no backorders, 1 = allow backorders, 2 = allow and notify.
     * A value > 0 means the product can be ordered when out of stock.
     */
    public function getBackorders(): int;

    public function isManageStock(): bool;
}
