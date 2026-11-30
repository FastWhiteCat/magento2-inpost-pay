<?php

declare(strict_types=1);

namespace InPost\InPostPay\Service\Calculator;

class DecimalCalculator
{
    /**
     * Number of decimals of the smallest payable unit of the currencies supported by InPost Pay.
     */
    public const PRICE_PRECISION = 2;

    /**
     * Precision kept for intermediate results, so that consecutive operations do not accumulate rounding errors.
     */
    private const OPERATION_SCALE = 4;

    // phpcs:ignore Magento2.Functions.StaticFunction.StaticFunction
    public static function add(float|int $num, float|int $num2): float
    {
        return (float)bcadd(
            (string)$num,
            (string)$num2,
            self::OPERATION_SCALE
        );
    }

    // phpcs:ignore Magento2.Functions.StaticFunction.StaticFunction
    public static function sub(float|int $num, float|int $num2): float
    {
        return (float)bcsub(
            (string)$num,
            (string)$num2,
            self::OPERATION_SCALE
        );
    }

    // phpcs:ignore Magento2.Functions.StaticFunction.StaticFunction
    public static function mul(float|int $num, float|int $num2): float
    {
        return (float)bcmul(
            (string)$num,
            (string)$num2,
            self::OPERATION_SCALE
        );
    }

    // phpcs:ignore Magento2.Functions.StaticFunction.StaticFunction
    public static function div(float|int $num, float|int $num2): float
    {
        return (float)bcdiv(
            (string)$num,
            (string)$num2,
            self::OPERATION_SCALE
        );
    }

    // phpcs:ignore Magento2.Functions.StaticFunction.StaticFunction
    public static function round(float|int $num, int $precision = self::PRICE_PRECISION): float
    {
        return round($num, $precision);
    }

    /**
     * Compare two amounts on the payable precision without relying on float equality.
     *
     * @param float|int $num
     * @param float|int $num2
     * @param int $precision
     * @return bool
     */
    // phpcs:ignore Magento2.Functions.StaticFunction.StaticFunction
    public static function isEqual(float|int $num, float|int $num2, int $precision = self::PRICE_PRECISION): bool
    {
        return bccomp(
            (string)self::round($num, $precision),
            (string)self::round($num2, $precision),
            $precision
        ) === 0;
    }
}
