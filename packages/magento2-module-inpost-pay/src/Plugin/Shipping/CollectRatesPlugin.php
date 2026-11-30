<?php

declare(strict_types=1);

namespace InPost\InPostPay\Plugin\Shipping;

use InPost\InPostPay\Api\Data\InPostPayQuoteInterface;
use InPost\InPostPay\Registry\InPostPayMobileAppOrderRegistry;
use InPost\InPostPay\Registry\InPostShippingDiscountRegistry;
use InPost\InPostPay\Service\Calculator\DecimalCalculator;
use Magento\Framework\App\ResourceConnection;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\Address\RateRequest;
use Magento\Quote\Model\Quote\Address\RateResult\Method;
use Magento\Shipping\Model\Shipping;
use Magento\Tax\Helper\Data as TaxHelper;

class CollectRatesPlugin
{
    public function __construct(
        private readonly InPostShippingDiscountRegistry $discountRegistry,
        private readonly InPostPayMobileAppOrderRegistry $inPostPayMobileAppOrderRegistry,
        private readonly ResourceConnection $resourceConnection,
        private readonly TaxHelper $taxHelper,
    ) {
    }

    /**
     * @param Shipping $subject
     * @param Shipping $result
     * @param RateRequest $request
     * @return Shipping
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function afterCollectRates(
        Shipping $subject,
        Shipping $result,
        RateRequest $request
    ): Shipping {
        $items = $request->getAllItems();
        if (empty($items)) {
            return $result;
        }

        $firstItem = reset($items);
        $quote = $firstItem->getQuote();
        $quoteId = (int)(is_scalar($quote->getId()) ? $quote->getId() : 0);

        if (!$this->inPostPayMobileAppOrderRegistry->isMobileAppQuote($quoteId)) {
            return $result;
        }

        $inPostPayBasketId = $this->getBasketIdByQuoteId($quoteId);

        if ($inPostPayBasketId === null || !$this->discountRegistry->has($inPostPayBasketId)) {
            return $result;
        }

        $discountTotal = $this->discountRegistry->getShippingDiscount($inPostPayBasketId);
        $shippingMethod = $this->resolveShippingMethodCode($quote, $inPostPayBasketId);

        if (empty($shippingMethod)) {
            return $result;
        }

        /** @var Method $rate */
        foreach ($result->getResult()->getAllRates() as $rate) {
            if ($rate->getCarrier() . '_' . $rate->getMethod() !== $shippingMethod) {
                continue;
            }
            $rate->setPrice($this->calculateDiscountedRatePrice($rate, $quote, $discountTotal));
        }

        return $result;
    }

    /**
     * InPost discounts always refer to the delivery option selected in the mobile app, so the code registered for
     * the incoming request takes precedence. The quote address value is only a fallback - Magento resets it to an
     * empty string on every rate collection that does not match the currently selected method.
     *
     * @param Quote $quote
     * @param string $inPostPayBasketId
     * @return string
     */
    private function resolveShippingMethodCode(Quote $quote, string $inPostPayBasketId): string
    {
        $shippingMethod = (string)$this->discountRegistry->getShippingMethodCode($inPostPayBasketId);

        if (empty($shippingMethod)) {
            $shippingMethod = (string)$quote->getShippingAddress()->getShippingMethod();
        }

        return $shippingMethod;
    }

    /**
     * InPost sends discounts as gross amounts, while the rate price is kept on the tax basis configured for shipping
     * (net when shipping prices exclude tax). The discount is applied on the gross value and the result is converted
     * back to the original tax basis, so that the shipping price seen by the customer in the app is the one charged.
     *
     * @param Method $rate
     * @param Quote $quote
     * @param float $discountTotal
     * @return float
     */
    private function calculateDiscountedRatePrice(Method $rate, Quote $quote, float $discountTotal): float
    {
        $ratePrice = (float)$rate->getPrice();
        $ratePriceInclTax = (float)$this->taxHelper->getShippingPrice(
            $ratePrice,
            true,
            // @phpstan-ignore-next-line - core passes a quote address here as well (ShippingMethodConverter)
            $quote->getShippingAddress(),
            $quote->getCustomerTaxClassId()
        );

        if ($ratePrice <= 0.0) {
            return 0.0;
        }

        if ($ratePriceInclTax <= 0.0) {
            // Gross price could not be resolved - fall back to subtracting on the rate basis.
            return max(0.0, DecimalCalculator::sub($ratePrice, $discountTotal));
        }

        $discountedPriceInclTax = max(0.0, DecimalCalculator::sub($ratePriceInclTax, $discountTotal));

        if ($discountedPriceInclTax === 0.0) {
            return 0.0;
        }

        return DecimalCalculator::round(
            DecimalCalculator::mul(
                $discountedPriceInclTax,
                DecimalCalculator::div($ratePrice, $ratePriceInclTax)
            )
        );
    }

    private function getBasketIdByQuoteId(int $quoteId): ?string
    {
        $connection = $this->resourceConnection->getConnection();
        $tableName = $this->resourceConnection->getTableName(InPostPayQuoteInterface::TABLE_NAME);

        $select = $connection->select()
            ->from($tableName, ['basket_id'])
            ->where('quote_id = ?', $quoteId)
            ->limit(1);

        $basketId = $connection->fetchOne($select);

        if (!$basketId) {
            return null;
        }

        return $basketId;
    }
}
