<?php

declare(strict_types=1);

namespace InPost\InPostPay\Service\Shipping;

use InPost\InPostPay\Api\Data\Merchant\OrderInterface;
use InPost\InPostPay\Exception\InPostPayInternalException;
use InPost\InPostPay\Provider\Config\ShipmentMappingConfigProvider;
use Magento\Framework\Exception\LocalizedException;
use Magento\Quote\Api\Data\ShippingMethodInterface;
use Magento\Quote\Api\ShippingMethodManagementInterface;
use Magento\Quote\Model\Quote;

class ShippingMethodResolver
{
    public function __construct(
        private readonly ShipmentMappingConfigProvider $shipmentMappingConfigProvider,
        private readonly ShippingMethodManagementInterface $shippingManager
    ) {
    }

    /**
     * @param Quote $quote
     * @param OrderInterface $inPostOrder
     * @return ShippingMethodInterface
     * @throws LocalizedException
     */
    public function getSelectedShippingMethod(Quote $quote, OrderInterface $inPostOrder): ShippingMethodInterface
    {
        $quoteAvailableShippingMethods = $this->getQuoteAvailableShippingMethods($quote, $inPostOrder);
        $deliveryType = $inPostOrder->getDelivery()->getDeliveryType();
        $deliveryOption = $this->getSelectedDeliveryOption($inPostOrder);
        try {
            $mappedMethodCode = $this->shipmentMappingConfigProvider->getCarrierMethodCodeForOptions(
                $deliveryType,
                $deliveryOption
            );
        } catch (InPostPayInternalException $e) {
            $mappedMethodCode = null;
        }

        foreach ($quoteAvailableShippingMethods as $shippingMethod) {
            $allowedMethodCode = sprintf(
                '%s_%s',
                $shippingMethod->getCarrierCode(),
                $shippingMethod->getMethodCode()
            );
            if ($shippingMethod instanceof ShippingMethodInterface && $allowedMethodCode === $mappedMethodCode) {
                return $shippingMethod;
            }
        }

        throw new LocalizedException(
            __(
                'Selected shipping method is not available [%1 %2].',
                $deliveryType,
                $deliveryOption
            )
        );
    }

    private function getSelectedDeliveryOption(OrderInterface $inPostOrder): string
    {
        if (empty($inPostOrder->getDelivery()->getDeliveryCodes())) {
            return ShipmentMappingConfigProvider::OPTION_STANDARD;
        } else {
            return implode('', $inPostOrder->getDelivery()->getDeliveryCodes());
        }
    }

    /**
     * @param Quote $quote
     * @param OrderInterface $inPostOrder
     * @return ShippingMethodInterface[]
     */
    private function getQuoteAvailableShippingMethods(Quote $quote, OrderInterface $inPostOrder): array
    {
        $quoteId = (is_scalar($quote->getId())) ? (int)$quote->getId() : 0;
        $countryId = $inPostOrder->getDelivery()->getDeliveryAddress()->getCountryCode();
        $shippingAddress = $quote->getShippingAddress();
        $shippingAddress->setCountryId($countryId);

        // @phpstan-ignore-next-line
        return $this->shippingManager->estimateByExtendedAddress($quoteId, $shippingAddress);
    }
}
