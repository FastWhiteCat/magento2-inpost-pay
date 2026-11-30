<?php

declare(strict_types=1);

namespace InPost\InPostPay\Model\Data\Order\InpostDiscounts;

use InPost\InPostPay\Api\Data\Order\InpostDiscounts\InpostDiscountDataObjectInterface;
use InPost\InPostPay\Service\Calculator\DecimalCalculator;
use Magento\Framework\DataObject;

class InpostDiscount extends DataObject implements InpostDiscountDataObjectInterface
{
    public function getType(): string
    {
        $type = $this->getData(InpostDiscountDataObjectInterface::TYPE);

        return is_scalar($type) ? (string)$type : '';
    }

    public function setType(string $type): void
    {
        $this->setData(InpostDiscountDataObjectInterface::TYPE, $type);
    }

    public function getDiscount(): float
    {
        $discount = $this->getData(InpostDiscountDataObjectInterface::DISCOUNT);

        return is_scalar($discount) ? (float)$discount : 0.00;
    }

    public function setDiscount(float $discount): void
    {
        $this->setData(InpostDiscountDataObjectInterface::DISCOUNT, DecimalCalculator::round($discount));
    }
}
