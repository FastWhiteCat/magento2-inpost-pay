<?php

declare(strict_types=1);

namespace InPost\InPostPay\Registry;

use InPost\InPostPay\Api\Data\Merchant\Order\OrderDetails\InPostDiscountInterface;
use InPost\InPostPay\Api\Data\Order\InpostDiscounts\InpostDiscountDataObjectInterface;
use InPost\InPostPay\Api\Data\Order\InpostDiscounts\InpostDiscountsDataObjectInterface;
use InPost\InPostPay\Service\Calculator\DecimalCalculator;

class InPostShippingDiscountRegistry
{
    private array $data = [];

    public function set(
        string $basketId,
        float $originalShippingPrice,
        float $requestedTotalShippingDiscount,
        string $shippingMethodCode,
        array $originalInpostDiscounts
    ): void {
        $originalInpostDiscountsData = [];

        foreach ($originalInpostDiscounts as $originalInpostDiscount) {
            if ($originalInpostDiscount instanceof InPostDiscountInterface) {
                $originalInpostDiscountsData[] = [
                    InpostDiscountDataObjectInterface::TYPE => $originalInpostDiscount->getType(),
                    InpostDiscountDataObjectInterface::DISCOUNT => $originalInpostDiscount->getDiscount()
                ];
            }
        }

        $originalShippingPrice = DecimalCalculator::round($originalShippingPrice);
        $requestedTotalShippingDiscount = DecimalCalculator::round($requestedTotalShippingDiscount);
        $this->data[$basketId] = [
            InpostDiscountsDataObjectInterface::ORIGINAL_SHIPPING_PRICE => $originalShippingPrice,
            InpostDiscountsDataObjectInterface::INPOST_DISCOUNTS_TOTAL => $requestedTotalShippingDiscount,
            InpostDiscountsDataObjectInterface::REAL_SHIPPING_DISCOUNT => min(
                $requestedTotalShippingDiscount,
                $originalShippingPrice
            ),
            InpostDiscountsDataObjectInterface::SHIPPING_METHOD_CODE => $shippingMethodCode,
            InpostDiscountsDataObjectInterface::ORIGINAL_INPOST_DISCOUNTS_DATA => $originalInpostDiscountsData
        ];
    }

    public function getOriginalShippingPrice(string $basketId): float
    {
        return $this->data[$basketId][InpostDiscountsDataObjectInterface::ORIGINAL_SHIPPING_PRICE] ?? 0.0;
    }

    public function getShippingDiscount(string $basketId): float
    {
        return $this->data[$basketId][InpostDiscountsDataObjectInterface::REAL_SHIPPING_DISCOUNT] ?? 0.0;
    }

    public function getShippingMethodCode(string $basketId): ?string
    {
        return $this->data[$basketId][InpostDiscountsDataObjectInterface::SHIPPING_METHOD_CODE] ?? null;
    }

    public function getDataByBasketId(string $basketId): array
    {
        return $this->data[$basketId] ?? [];
    }

    public function has(string $basketId): bool
    {
        return isset($this->data[$basketId])
            && $this->data[$basketId][InpostDiscountsDataObjectInterface::REAL_SHIPPING_DISCOUNT] > 0.0;
    }
}
