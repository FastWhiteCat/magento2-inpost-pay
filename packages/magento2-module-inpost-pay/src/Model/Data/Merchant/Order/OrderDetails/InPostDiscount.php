<?php

declare(strict_types=1);

namespace InPost\InPostPay\Model\Data\Merchant\Order\OrderDetails;

use InPost\InPostPay\Api\Data\Merchant\Order\OrderDetails\InPostDiscountInterface;
use InPost\InPostPay\Service\Calculator\DecimalCalculator;
use Magento\Framework\Api\ExtensibleDataInterface;
use Magento\Framework\DataObject;

class InPostDiscount extends DataObject implements InPostDiscountInterface, ExtensibleDataInterface
{
    /**
     * @return string
     */
    public function getType(): string
    {
        $type = $this->getData(self::TYPE);

        return (is_scalar($type)) ? (string)$type : '';
    }

    /**
     * @param string $type
     * @return void
     */
    public function setType(string $type): void
    {
        $this->setData(self::TYPE, $type);
    }

    /**
     * @return float
     */
    public function getDiscount(): float
    {
        $discount = $this->getData(self::DISCOUNT);

        return (is_scalar($discount)) ? (float)$discount : 0.0;
    }

    /**
     * @param float $discount
     * @return void
     */
    public function setDiscount(float $discount): void
    {
        $this->setData(self::DISCOUNT, DecimalCalculator::round($discount));
    }
}
