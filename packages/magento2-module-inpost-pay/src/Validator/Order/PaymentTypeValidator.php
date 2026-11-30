<?php

declare(strict_types=1);

namespace InPost\InPostPay\Validator\Order;

use InPost\InPostPay\Api\Data\InPostPayQuoteInterface;
use InPost\InPostPay\Api\Data\Merchant\Order\OrderDetailsInterface;
use InPost\InPostPay\Api\Data\Merchant\OrderInterface;
use InPost\InPostPay\Api\Validator\OrderValidatorInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Quote\Model\Quote;

class PaymentTypeValidator implements OrderValidatorInterface
{
    public function validate(Quote $quote, InPostPayQuoteInterface $inPostPayQuote, OrderInterface $inPostOrder): void
    {
        $orderPaymentType = $inPostOrder->getOrderDetails()->getPaymentType();
        $basketPrice = $inPostOrder->getOrderDetails()->getBasketPrice();

        if ($basketPrice
            && $basketPrice->getGross() === 0.00
            && $orderPaymentType !== OrderDetailsInterface::FREE_ORDER
        ) {
            throw new LocalizedException(__('Payment type %1 is not acceptable by merchant.', $orderPaymentType));
        }
    }
}
