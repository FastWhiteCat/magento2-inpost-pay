<?php

declare(strict_types=1);

namespace InPost\InventoryLegacy\Model\Data;

use InPost\InventoryApi\Api\Data\StockItemConfigurationInterface;

class StockItemConfiguration implements StockItemConfigurationInterface
{
    private float $minSaleQty = 1.0;
    private float $maxSaleQty = 0.0;
    private int $backorders = 0;
    private bool $manageStock = true;

    public function getMinSaleQty(): float
    {
        return $this->minSaleQty;
    }

    public function setMinSaleQty(float $minSaleQty): void
    {
        $this->minSaleQty = $minSaleQty;
    }

    public function getMaxSaleQty(): float
    {
        return $this->maxSaleQty;
    }

    public function setMaxSaleQty(float $maxSaleQty): void
    {
        $this->maxSaleQty = $maxSaleQty;
    }

    public function getBackorders(): int
    {
        return $this->backorders;
    }

    public function setBackorders(int $backorders): void
    {
        $this->backorders = $backorders;
    }

    public function isManageStock(): bool
    {
        return $this->manageStock;
    }

    public function setIsManageStock(bool $manageStock): void
    {
        $this->manageStock = $manageStock;
    }
}
