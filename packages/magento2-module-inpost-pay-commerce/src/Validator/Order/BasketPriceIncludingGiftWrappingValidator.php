<?php

declare(strict_types=1);

namespace InPost\InPostPayCommerce\Validator\Order;

use InPost\InPostPay\Api\Data\InPostPayQuoteInterface;
use InPost\InPostPay\Api\Data\Merchant\OrderInterface;
use InPost\InPostPay\Api\Validator\OrderValidatorInterface;
use InPost\InPostPay\Api\Data\Merchant\Basket\PriceInterface;
use InPost\InPostPay\Enum\InPostDeliveryType;
use InPost\InPostPay\Registry\InPostShippingDiscountRegistry;
use InPost\InPostPay\Service\Calculator\DecimalCalculator;
use InPost\InPostPay\Service\Shipping\ShippingMethodResolver;
use InPost\InPostPay\Validator\Order\BasketPriceValidator;
use Magento\Framework\Exception\LocalizedException;
use Magento\Quote\Api\Data\ShippingMethodInterface;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\Address;
use Magento\Quote\Model\Quote\Address\Total;
use InPost\InPostPayCommerce\Provider\Quote\Total\GiftWrappingTotalProvider;

/**
 * @SuppressWarnings(PHPMD.CouplingBetweenObjects)
 */
class BasketPriceIncludingGiftWrappingValidator extends BasketPriceValidator implements OrderValidatorInterface
{
    public function __construct(
        private readonly GiftWrappingTotalProvider $giftWrappingTotalProvider,
        private readonly ShippingMethodResolver $shippingMethodResolver,
        private readonly InPostShippingDiscountRegistry $shippingDiscountRegistry
    ) {
        parent::__construct($shippingMethodResolver, $shippingDiscountRegistry);
    }

    /**
     * @param Quote $quote
     * @param InPostPayQuoteInterface $inPostPayQuote
     * @param OrderInterface $inPostOrder
     * @return void
     * @throws LocalizedException
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function validate(Quote $quote, InPostPayQuoteInterface $inPostPayQuote, OrderInterface $inPostOrder): void
    {
        if ($inPostOrder->getDelivery()->getDeliveryType() === InPostDeliveryType::DIGITAL->value) {
            $billingAddress = $quote->getBillingAddress();
            $this->validateCurrency($quote, $inPostOrder);
            $this->validateGrossPrice($billingAddress, $inPostOrder->getOrderDetails()->getBasketPrice());
        } else {
            $shippingAddress = $quote->getShippingAddress();
            $shippingMethod = $this->shippingMethodResolver->getSelectedShippingMethod($quote, $inPostOrder);
            $shippingDiscount = $this->shippingDiscountRegistry->getShippingDiscount(
                $inPostOrder->getOrderDetails()->getBasketId()
            );
            $originalShippingPrice = $this->shippingDiscountRegistry->getOriginalShippingPrice(
                $inPostOrder->getOrderDetails()->getBasketId()
            );
            $shippingDiscount = min($originalShippingPrice, $shippingDiscount);
            $this->validateCurrency($quote, $inPostOrder);
            $this->validateGrossPrice(
                $shippingAddress,
                $inPostOrder->getOrderDetails()->getBasketPrice(),
                $shippingMethod,
                $shippingDiscount
            );
        }
    }

    /**
     * @param Address $address
     * @param PriceInterface|null $basketPrice
     * @param ShippingMethodInterface|null $shippingMethod
     * @param float $shippingDiscount
     * @return void
     * @throws LocalizedException
     */
    private function validateGrossPrice(
        Address $address,
        ?PriceInterface $basketPrice,
        ?ShippingMethodInterface $shippingMethod = null,
        float $shippingDiscount = 0.0,
    ): void {
        $shippingCost = $shippingMethod ? DecimalCalculator::round((float)$shippingMethod->getPriceInclTax()) : 0.00;

        $discountInclTax = DecimalCalculator::round((float)$address->getDiscountAmount());
        $priceInclTaxWithShipping = DecimalCalculator::add(
            DecimalCalculator::round((float)$address->getSubtotalInclTax()),
            $shippingCost
        );
        $finalPriceInclTax = DecimalCalculator::round(
            DecimalCalculator::add($priceInclTaxWithShipping, $discountInclTax)
        );

        $finalPriceInclTax = DecimalCalculator::round(
            DecimalCalculator::add(
                $finalPriceInclTax,
                $this->getGiftWrappingTotalInclTax($address)
            )
        );

        if ($basketPrice === null) {
            throw new LocalizedException(__('Order final Gross value was not provided.'));
        }

        $adjustedBasketGross = DecimalCalculator::sub(
            $basketPrice->getGross(),
            DecimalCalculator::round($shippingDiscount)
        );

        if (!DecimalCalculator::isEqual($adjustedBasketGross, $finalPriceInclTax)) {
            throw new LocalizedException(
                __(
                    'Order final Gross value is incorrect. Expected: %1 Received: %2',
                    $finalPriceInclTax,
                    $basketPrice->getGross()
                )
            );
        }
    }

    /**
     * @param Quote $quote
     * @param OrderInterface $inPostOrder
     * @return void
     * @throws LocalizedException
     */
    private function validateCurrency(Quote $quote, OrderInterface $inPostOrder): void
    {
        if ($inPostOrder->getOrderDetails()->getCurrency() !== $quote->getQuoteCurrencyCode()) {
            throw new LocalizedException(
                __(
                    'Order currency is incorrect. Expected: %1 Received: %2',
                    $quote->getQuoteCurrencyCode(),
                    $inPostOrder->getOrderDetails()->getCurrency()
                )
            );
        }
    }

    private function getGiftWrappingTotalInclTax(Address $address): float
    {
        $giftWrappingTotalGross = 0.00;
        $totals = $address->getTotals();
        $giftWrappingTotal = $totals['giftwrapping'] ?? null;

        if ($giftWrappingTotal instanceof Total) {
            $giftWrappingTotalGross = $this->giftWrappingTotalProvider->getGiftWrappingTotalGross($giftWrappingTotal);
        }

        return $giftWrappingTotalGross;
    }
}
