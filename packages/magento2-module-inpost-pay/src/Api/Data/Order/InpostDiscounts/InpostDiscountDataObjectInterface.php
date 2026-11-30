<?php

declare(strict_types=1);

namespace InPost\InPostPay\Api\Data\Order\InpostDiscounts;

interface InpostDiscountDataObjectInterface
{
    public const TYPE = 'type';
    public const DISCOUNT = 'discount';

    /**
     * @return string
     */
    public function getType(): string;

    /**
     * @param string $type
     * @return void
     */
    public function setType(string $type): void;

    /**
     * @return float
     */
    public function getDiscount(): float;

    /**
     * @param float $discount
     * @return void
     */
    public function setDiscount(float $discount): void;
}
