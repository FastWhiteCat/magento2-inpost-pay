<?php

declare(strict_types=1);

namespace InPost\InPostPay\Model\Data\Merchant\Basket;

use InPost\InPostPay\Api\Data\Merchant\Basket\PriceInterface;
use InPost\InPostPay\Service\Calculator\DecimalCalculator;
use Magento\Framework\Api\ExtensibleDataInterface;
use Magento\Framework\DataObject;

class Price extends DataObject implements PriceInterface, ExtensibleDataInterface
{
    /**
     * @return float
     */
    public function getNet(): float
    {
        return $this->getAmount(self::NET);
    }

    /**
     * @param float $net
     * @return void
     */
    public function setNet(float $net): void
    {
        $this->setData(self::NET, $this->normalizeAmount($net));
    }

    /**
     * @return float
     */
    public function getGross(): float
    {
        return max($this->getAmount(self::GROSS), $this->getNet());
    }

    /**
     * @param float $gross
     * @return void
     */
    public function setGross(float $gross): void
    {
        $this->setData(self::GROSS, $this->normalizeAmount($gross));
    }

    /**
     * @return float
     */
    public function getVat(): float
    {
        if ($this->getNet() > $this->getAmount(self::GROSS)) {
            return 0.00;
        }

        return $this->getAmount(self::VAT);
    }

    /**
     * @param float $vat
     * @return void
     */
    public function setVat(float $vat): void
    {
        $this->setData(self::VAT, $this->normalizeAmount($vat));
    }

    /**
     * @param string $key
     * @return float
     */
    private function getAmount(string $key): float
    {
        $amount = $this->getData($key);

        return is_scalar($amount) ? DecimalCalculator::round((float)$amount) : 0.00;
    }

    /**
     * @param float $amount
     * @return float
     */
    private function normalizeAmount(float $amount): float
    {
        return max(0.00, DecimalCalculator::round($amount));
    }
}
