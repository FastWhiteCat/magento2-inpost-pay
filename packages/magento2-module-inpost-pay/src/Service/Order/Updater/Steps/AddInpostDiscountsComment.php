<?php

declare(strict_types=1);

namespace InPost\InPostPay\Service\Order\Updater\Steps;

use InPost\InPostPay\Api\Data\Order\InpostDiscounts\InpostDiscountsDataObjectInterface;
use InPost\InPostPay\Api\InPostPayOrderRepositoryInterface;
use InPost\InPostPay\Api\OrderPostProcessingStepInterface;
use InPost\InPostPay\Api\Data\Merchant\OrderInterface as InPostOrderInterface;
use InPost\InPostPay\Service\ApiConnector\Merchant\OrderEvent;
use InPost\InPostPay\Service\Order\Creator\Steps\OrderProcessingStep;
use Magento\Framework\Exception\LocalizedException;
use Magento\Sales\Model\Order;
use Psr\Log\LoggerInterface;
use Magento\Sales\Api\OrderRepositoryInterface;

class AddInpostDiscountsComment extends OrderProcessingStep implements OrderPostProcessingStepInterface
{
    /**
     * @param OrderRepositoryInterface $orderRepository
     * @param InPostPayOrderRepositoryInterface $inPostPayOrderRepository
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly OrderRepositoryInterface $orderRepository,
        private readonly InPostPayOrderRepositoryInterface $inPostPayOrderRepository,
        LoggerInterface $logger
    ) {
        parent::__construct($logger);
    }

    /**
     * @param Order $order
     * @param InPostOrderInterface $inPostOrder
     * @return void
     */
    public function process(Order $order, InPostOrderInterface $inPostOrder): void
    {
        try {
            $orderId = is_scalar($order->getId()) ? (int)$order->getId() : 0;
            $inPostPayOrderEntity = $this->inPostPayOrderRepository->getByOrderId($orderId);
            $inpostDiscountsDataObject = $inPostPayOrderEntity->getInpostDiscountsDataObject();

            if ($inpostDiscountsDataObject === null) {
                return;
            }

            $comment = $this->prepareInPostDiscountsOrderComment($inpostDiscountsDataObject);
            $order->addCommentToStatusHistory($comment)->setIsCustomerNotified(0);
            $order->setData(OrderEvent::SKIP_INPOST_PAY_SYNC_FLAG, true);
            $this->orderRepository->save($order);
            $this->createLog($comment);
        } catch (LocalizedException $e) {
            $this->createLog(
                sprintf(
                    'Could not add InPost Pay Shipping Discount comment to order #%s. Reason: %s',
                    $order->getIncrementId(),
                    $e->getMessage()
                ),
                [],
                true
            );
        }
    }

    /**
     * @param InpostDiscountsDataObjectInterface $inpostDiscountsDataObject
     * @return string
     */
    private function prepareInPostDiscountsOrderComment(
        InpostDiscountsDataObjectInterface $inpostDiscountsDataObject
    ): string {
        $commentsArray = [];
        $commentsArray[] = __('InPost Pay shipping discounts have been applied to this order.')->render();
        $commentsArray[] = __(
            'Shipping method code: %1',
            '<b>' . (string)$inpostDiscountsDataObject->getShippingMethodCode() . '</b>'
        )->render();
        $commentsArray[] = __(
            'Original discounts total requested by InPost Pay: %1',
            '<b>' . number_format((float)$inpostDiscountsDataObject->getInpostDiscountsTotal(), 2, '.', '') . '</b>'
        );
        $commentsArray[] = __(
            'Original shipping price: %1',
            '<b>' . number_format((float)$inpostDiscountsDataObject->getOriginalShippingPrice(), 2, '.', '') . '</b>'
        );
        $commentsArray[] = __(
            'Real applied shipping discount: %1',
            '<b>' . number_format((float)$inpostDiscountsDataObject->getRealShippingDiscount(), 2, '.', '') . '</b>'
        );

        $commentsList = [];
        foreach ($inpostDiscountsDataObject->getOriginalInpostDiscounts() as $inpostDiscount) {
            $discountComment = __(
                ' - Type: %1, Amount: %2',
                $inpostDiscount->getType(),
                number_format($inpostDiscount->getDiscount(), 2, '.', '')
            )->render();
            $commentsList[] = $discountComment;
        }

        if ($commentsList) {
            $commentsArray[] = __('List of InPost requested discounts with descriptions:')->render()
                . '<br/>' . implode('<br/>', $commentsList);
        }

        return implode('<br/>', $commentsArray);
    }
}
