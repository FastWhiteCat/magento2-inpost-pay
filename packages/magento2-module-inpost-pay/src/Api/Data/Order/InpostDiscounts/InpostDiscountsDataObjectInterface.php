<?php

declare(strict_types=1);

namespace InPost\InPostPay\Api\Data\Order\InpostDiscounts;

interface InpostDiscountsDataObjectInterface
{
    public const ORIGINAL_SHIPPING_PRICE = 'original_shipping_price';
    public const INPOST_DISCOUNTS_TOTAL = 'inpost_discounts_total';
    public const REAL_SHIPPING_DISCOUNT = 'real_shipping_discount';
    public const SHIPPING_METHOD_CODE = 'shipping_method_code';
    public const ORIGINAL_INPOST_DISCOUNTS_DATA = 'original_inpost_discounts_data';
    public const ORIGINAL_INPOST_DISCOUNTS = 'original_inpost_discounts';

    /**
     * @return float|null
     */
    public function getOriginalShippingPrice(): ?float;

    /**
     * @param float $originalShippingPrice
     * @return void
     */
    public function setOriginalShippingPrice(float $originalShippingPrice): void;

    /**
     * @return float|null
     */
    public function getInpostDiscountsTotal(): ?float;

    /**
     * @param float $inpostDiscountsTotal
     * @return void
     */
    public function setInpostDiscountsTotal(float $inpostDiscountsTotal): void;

    /**
     * @return float|null
     */
    public function getRealShippingDiscount(): ?float;

    /**
     * @param float $realShippingDiscount
     * @return void
     */
    public function setRealShippingDiscount(float $realShippingDiscount): void;

    /**
     * @return string|null
     */
    public function getShippingMethodCode(): ?string;

    /**
     * @param string $shippingMethodCode
     * @return void
     */
    public function setShippingMethodCode(string $shippingMethodCode): void;

    /**
     * @return InpostDiscountDataObjectInterface[]
     */
    public function getOriginalInpostDiscounts(): array;

    /**
     * @param InpostDiscountDataObjectInterface[] $originalInpostDiscounts
     * @return void
     */
    public function setOriginalInpostDiscounts(array $originalInpostDiscounts): void;
}
