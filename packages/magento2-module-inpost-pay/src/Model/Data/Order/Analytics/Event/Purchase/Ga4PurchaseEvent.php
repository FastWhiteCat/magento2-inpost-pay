<?php

declare(strict_types=1);

namespace InPost\InPostPay\Model\Data\Order\Analytics\Event\Purchase;

use InPost\InPostPay\Api\Data\Order\Analytics\Event\PurchaseEventInterface;
use InPost\InPostPay\Api\InPostPayOrderRepositoryInterface;
use InPost\InPostPay\Provider\Analytics\SendableAnalyticsParamsProvider;
use InPost\InPostPay\Service\Calculator\DecimalCalculator;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Sales\Api\Data\OrderItemInterface;
use Magento\Sales\Model\Order;
use Psr\Log\LoggerInterface;

class Ga4PurchaseEvent implements PurchaseEventInterface
{
    public const EVENT_CODE = 'ga4_purchase_event';
    public const AFFILIATION = 'InPost Pay';
    public const PAYMENT_TYPE = 'InPost Pay';
    public const ENGAGEMENT_TIME = 100;
    public const PRICE_PRECISION = 2;

    /**
     * GA4 truncates event parameter values beyond this length and rejects events
     * carrying more parameters, so anything over the limits is skipped rather
     * than reported as a meaningless fragment.
     */
    private const GA4_PARAM_VALUE_MAX_LENGTH = 100;
    private const GA4_PARAMS_MAX_COUNT = 25;

    public const CLIENT_ID_PARAM = 'client_id';

    /**
     * @param InPostPayOrderRepositoryInterface $inPostPayOrderRepository
     * @param SendableAnalyticsParamsProvider $sendableAnalyticsParamsProvider
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly InPostPayOrderRepositoryInterface $inPostPayOrderRepository,
        private readonly SendableAnalyticsParamsProvider $sendableAnalyticsParamsProvider,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * @return string
     */
    public function getEventCode(): string
    {
        return self::EVENT_CODE;
    }

    /**
     * @param Order $order
     * @return array
     */
    public function getEventData(Order $order): array
    {
        try {
            $orderId = is_scalar($order->getId()) ? (int)$order->getId() : 0;
            $inPostPayOrder = $this->inPostPayOrderRepository->getByOrderId($orderId, true);
        } catch (NoSuchEntityException $e) {
            $this->logger->error(
                sprintf(
                    'Could not return event [%s] data for order #%s. Reason: %s',
                    $this->getEventCode(),
                    $order->getIncrementId(),
                    $e->getMessage()
                )
            );

            return [];
        }

        $currentTimestampInMicroseconds = (int) (microtime(true) * 1000000);
        $storeId = (int)$order->getStoreId();
        $analyticsParams = $this->sendableAnalyticsParamsProvider->getParams($inPostPayOrder, $storeId);
        $clientId = $analyticsParams[self::CLIENT_ID_PARAM] ?? null;
        unset($analyticsParams[self::CLIENT_ID_PARAM]);

        $eventData = [
            self::CLIENT_ID_PARAM => $clientId,
            'timestamp_micros' => $currentTimestampInMicroseconds,
            'non_personalized_ads' => false
        ];
        $purchaseEventParams = $this->preparePurchaseEventParams($order);
        $eventParams = array_merge(
            $purchaseEventParams,
            $this->limitAnalyticsParams($analyticsParams, count($purchaseEventParams), $order->getIncrementId())
        );

        $eventData['events'] = [];
        $eventData['events'][] = [
            'name' => 'purchase',
            'params' => $eventParams
        ];

        return $eventData;
    }

    /**
     * @param Order $order
     * @return array
     */
    private function preparePurchaseEventParams(Order $order): array
    {
        $items = [];

        /** @var OrderItemInterface $item */
        foreach ($order->getAllVisibleItems() as $item) {
            $qtyOrdered = (float)$item->getQtyOrdered() > 0 ? (float)$item->getQtyOrdered() : 1.00;
            $itemRowTotalInclTaxAndDiscount = DecimalCalculator::sub(
                (float)$item->getRowTotalInclTax(),
                abs((float)$item->getDiscountAmount())
            );
            $finalUnitPriceInclTax = DecimalCalculator::div(
                $itemRowTotalInclTaxAndDiscount,
                $qtyOrdered
            );

            $items[] = [
                'item_id' => $item->getSku(),
                'item_name' => $item->getName(),
                'price' => DecimalCalculator::round($finalUnitPriceInclTax, self::PRICE_PRECISION),
                'quantity' => (int)$qtyOrdered,
            ];
        }

        $totalProductsWithTaxAndDiscount = DecimalCalculator::sub(
            (float)$order->getSubtotalInclTax(),
            abs((float)$order->getDiscountAmount())
        );
        $productsTaxAmount = DecimalCalculator::sub(
            (float)$order->getTaxAmount(),
            (float)$order->getShippingTaxAmount()
        );
        $eventParams = [
            'transaction_id' => $order->getIncrementId(),
            'affiliation' => self::AFFILIATION,
            'payment_type' => self::PAYMENT_TYPE,
            'value' => DecimalCalculator::round($totalProductsWithTaxAndDiscount, self::PRICE_PRECISION),
            'currency' => $order->getOrderCurrencyCode(),
            'tax' => DecimalCalculator::round($productsTaxAmount, self::PRICE_PRECISION),
            'shipping' => DecimalCalculator::round((float)$order->getShippingInclTax(), self::PRICE_PRECISION),
            'engagement_time_msec' => self::ENGAGEMENT_TIME,
            'items' => $items
        ];

        if ($order->getCouponCode()) {
            $eventParams['coupon'] = (string)$order->getCouponCode();
        }

        return $eventParams;
    }

    /**
     * @param array $analyticsParams
     * @param int $usedParamsCount
     * @param string $orderIncrementId
     * @return array
     */
    private function limitAnalyticsParams(array $analyticsParams, int $usedParamsCount, string $orderIncrementId): array
    {
        $availableSlots = self::GA4_PARAMS_MAX_COUNT - $usedParamsCount;
        $limitedParams = [];
        $skippedCodes = [];

        foreach ($analyticsParams as $code => $value) {
            if (strlen((string)$value) > self::GA4_PARAM_VALUE_MAX_LENGTH || count($limitedParams) >= $availableSlots) {
                $skippedCodes[] = $code;

                continue;
            }

            $limitedParams[$code] = $value;
        }

        if ($skippedCodes !== []) {
            $this->logger->info(
                sprintf(
                    'InPost Pay GA4 purchase event for order #%s skipped analytics params exceeding'
                    . ' the GA4 limits (%d params, %d characters per value): %s.',
                    $orderIncrementId,
                    self::GA4_PARAMS_MAX_COUNT,
                    self::GA4_PARAM_VALUE_MAX_LENGTH,
                    implode(', ', $skippedCodes)
                )
            );
        }

        return $limitedParams;
    }
}
