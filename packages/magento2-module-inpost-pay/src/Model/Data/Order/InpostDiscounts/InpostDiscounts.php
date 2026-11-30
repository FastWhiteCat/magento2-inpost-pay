<?php

declare(strict_types=1);

namespace InPost\InPostPay\Model\Data\Order\InpostDiscounts;

use InPost\InPostPay\Api\Data\Order\InpostDiscounts\InpostDiscountsDataObjectInterface;
use InPost\InPostPay\Service\Calculator\DecimalCalculator;
use Magento\Framework\DataObject;

class InpostDiscounts extends DataObject implements InpostDiscountsDataObjectInterface
{
    public function getOriginalShippingPrice(): ?float
    {
        $originalShippingPrice = $this->getData(InpostDiscountsDataObjectInterface::ORIGINAL_SHIPPING_PRICE);

        return is_scalar($originalShippingPrice) ? (float)$originalShippingPrice : null;
    }

    public function setOriginalShippingPrice(float $originalShippingPrice): void
    {
        $this->setData(
            InpostDiscountsDataObjectInterface::ORIGINAL_SHIPPING_PRICE,
            DecimalCalculator::round($originalShippingPrice)
        );
    }

    public function getInpostDiscountsTotal(): ?float
    {
        $inpostDiscountsTotal = $this->getData(InpostDiscountsDataObjectInterface::INPOST_DISCOUNTS_TOTAL);

        return is_scalar($inpostDiscountsTotal) ? (float)$inpostDiscountsTotal : null;
    }

    public function setInpostDiscountsTotal(float $inpostDiscountsTotal): void
    {
        $this->setData(
            InpostDiscountsDataObjectInterface::INPOST_DISCOUNTS_TOTAL,
            DecimalCalculator::round($inpostDiscountsTotal)
        );
    }

    public function getRealShippingDiscount(): ?float
    {
        $realShippingDiscount = $this->getData(InpostDiscountsDataObjectInterface::REAL_SHIPPING_DISCOUNT);

        return is_scalar($realShippingDiscount) ? (float)$realShippingDiscount : null;
    }

    public function setRealShippingDiscount(float $realShippingDiscount): void
    {
        $this->setData(
            InpostDiscountsDataObjectInterface::REAL_SHIPPING_DISCOUNT,
            DecimalCalculator::round($realShippingDiscount)
        );
    }

    public function getShippingMethodCode(): ?string
    {
        $shippingMethodCode = $this->getData(InpostDiscountsDataObjectInterface::SHIPPING_METHOD_CODE);

        return is_scalar($shippingMethodCode) ? (string)$shippingMethodCode : null;
    }

    public function setShippingMethodCode(string $shippingMethodCode): void
    {
        $this->setData(InpostDiscountsDataObjectInterface::SHIPPING_METHOD_CODE, $shippingMethodCode);
    }

    public function getOriginalInpostDiscounts(): array
    {
        $originalInpostDiscounts = $this->getData(
            InpostDiscountsDataObjectInterface::ORIGINAL_INPOST_DISCOUNTS
        ) ?? [];

        return is_array($originalInpostDiscounts) ? $originalInpostDiscounts : [];
    }

    public function setOriginalInpostDiscounts(array $originalInpostDiscounts): void
    {
        $this->setData(InpostDiscountsDataObjectInterface::ORIGINAL_INPOST_DISCOUNTS, $originalInpostDiscounts);
    }
}
