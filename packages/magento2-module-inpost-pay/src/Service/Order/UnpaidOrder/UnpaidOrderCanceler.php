<?php

declare(strict_types=1);

namespace InPost\InPostPay\Service\Order\UnpaidOrder;

use InPost\InPostPay\Api\Data\InPostPayOrderInterface;
use InPost\InPostPay\Api\InPostPayOrderRepositoryInterface;
use InPost\InPostPay\Enum\UnpaidCancelSyncStatus;
use InPost\InPostPay\Provider\Config\GeneralConfigProvider;
use InPost\InPostPay\Provider\Config\OrderErrorsHandling\Unpaid;
use InPost\InPostPay\Service\ApiConnector\Merchant\OrderEvent;
use InPost\InPostPay\Service\ApiConnector\UpdateOrder;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Lock\LockManagerInterface;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Magento\Sales\Api\OrderRepositoryInterface;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\OrderFactory;
use Magento\Sales\Model\ResourceModel\Order as OrderResource;
use Magento\Store\Model\StoreManagerInterface;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * @SuppressWarnings(PHPMD.CouplingBetweenObjects)
 */
class UnpaidOrderCanceler
{
    public const ORDER_LOCK_PREFIX = 'inpost_pay_order_';
    private const REASON_MAX_LENGTH = 255;

    /**
     * @param LockManagerInterface $lockManager
     * @param OrderFactory $orderFactory
     * @param OrderResource $orderResource
     * @param OrderRepositoryInterface $orderRepository
     * @param InPostPayOrderRepositoryInterface $inPostPayOrderRepository
     * @param UpdateOrder $updateOrder
     * @param GeneralConfigProvider $generalConfigProvider
     * @param Unpaid $config
     * @param StoreManagerInterface $storeManager
     * @param DateTime $dateTime
     * @param LoggerInterface $logger
     * @SuppressWarnings(PHPMD.ExcessiveParameterList)
     */
    public function __construct(
        private readonly LockManagerInterface $lockManager,
        private readonly OrderFactory $orderFactory,
        private readonly OrderResource $orderResource,
        private readonly OrderRepositoryInterface $orderRepository,
        private readonly InPostPayOrderRepositoryInterface $inPostPayOrderRepository,
        private readonly UpdateOrder $updateOrder,
        private readonly GeneralConfigProvider $generalConfigProvider,
        private readonly Unpaid $config,
        private readonly StoreManagerInterface $storeManager,
        private readonly DateTime $dateTime,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Cancels unpaid order in Magento and sends the cancellation to InPost Pay.
     *
     * @param int $orderId
     * @return void
     */
    public function cancel(int $orderId): void
    {
        $this->executeWithOrderLock($orderId, function () use ($orderId): void {
            try {
                $order = $this->loadOrder($orderId);
                $inPostPayOrder = $this->inPostPayOrderRepository->getByOrderId($orderId, true);

                if (!$this->canCancel($order, $inPostPayOrder)) {
                    $this->logger->debug(
                        sprintf('Order ID:%s is no longer unpaid. Skipping auto-cancellation.', $orderId)
                    );

                    return;
                }

                $this->cancelOrder($order, $inPostPayOrder);
            } catch (Throwable $e) {
                $this->logger->error(
                    sprintf('Unable to auto-cancel unpaid order ID:%s. Reason: %s', $orderId, $e->getMessage())
                );

                return;
            }

            $this->syncCancellation($order, $inPostPayOrder);
        });
    }

    /**
     * Sends again the cancellation of auto-canceled order which could not be sent to InPost Pay before.
     *
     * @param int $orderId
     * @return void
     */
    public function retrySync(int $orderId): void
    {
        $this->executeWithOrderLock($orderId, function () use ($orderId): void {
            try {
                $order = $this->loadOrder($orderId);
                $inPostPayOrder = $this->inPostPayOrderRepository->getByOrderId($orderId, true);

                if ($inPostPayOrder->getUnpaidCancelSyncStatus() !== UnpaidCancelSyncStatus::PENDING->value
                    || $inPostPayOrder->getUnpaidCancelSyncAttempts() >= Unpaid::MAX_SYNC_ATTEMPTS
                ) {
                    return;
                }

                if ($order->getState() !== Order::STATE_CANCELED) {
                    $this->logger->warning(
                        sprintf(
                            'Auto-canceled order ID:%s is no longer canceled. Cancellation will not be sent.',
                            $orderId
                        )
                    );
                    $inPostPayOrder->setUnpaidCancelSyncStatus(UnpaidCancelSyncStatus::NOT_APPLICABLE->value);
                    $this->inPostPayOrderRepository->save($inPostPayOrder);

                    return;
                }
            } catch (Throwable $e) {
                $this->logger->error(
                    sprintf(
                        'Unable to retry sending cancellation of order ID:%s. Reason: %s',
                        $orderId,
                        $e->getMessage()
                    )
                );

                return;
            }

            $this->syncCancellation($order, $inPostPayOrder);
        });
    }

    /**
     * @param int $orderId
     * @param callable $callback
     * @return void
     */
    private function executeWithOrderLock(int $orderId, callable $callback): void
    {
        $lockName = self::ORDER_LOCK_PREFIX . $orderId;

        if (!$this->lockManager->lock($lockName, 0)) {
            $this->logger->debug(sprintf('Order ID:%s is locked. Skipping unpaid order handling.', $orderId));

            return;
        }

        try {
            $callback();
        } finally {
            $this->lockManager->unlock($lockName);
        }
    }

    /**
     * Order is loaded directly from DB, because repository may hold outdated instance in long-running process.
     *
     * @param int $orderId
     * @return Order
     * @throws LocalizedException
     */
    private function loadOrder(int $orderId): Order
    {
        $order = $this->orderFactory->create();
        $this->orderResource->load($order, $orderId);

        if (!$order->getId()) {
            throw new LocalizedException(__('Order ID:%1 not found.', $orderId));
        }

        return $order;
    }

    /**
     * @param Order $order
     * @param InPostPayOrderInterface $inPostPayOrder
     * @return bool
     */
    private function canCancel(Order $order, InPostPayOrderInterface $inPostPayOrder): bool
    {
        $storeId = is_scalar($order->getStoreId()) ? (int)$order->getStoreId() : null;

        return $order->getState() === Order::STATE_NEW
            && $order->getStatus() === $this->generalConfigProvider->getNewOrderStatus($storeId)
            && $order->canCancel()
            && $inPostPayOrder->getOrderStatus() === null
            && $inPostPayOrder->getUnpaidCanceledAt() === null;
    }

    /**
     * @param Order $order
     * @param InPostPayOrderInterface $inPostPayOrder
     * @return void
     * @throws LocalizedException
     */
    private function cancelOrder(Order $order, InPostPayOrderInterface $inPostPayOrder): void
    {
        $storeId = is_scalar($order->getStoreId()) ? (int)$order->getStoreId() : null;
        $websiteId = (int)$this->storeManager->getStore($storeId)->getWebsiteId();

        $order->cancel();
        $order->addCommentToStatusHistory(
            __(
                'InPost Pay: order canceled automatically because it was not paid within %1 minutes.',
                $this->config->getLifetimeMinutes($websiteId)
            )->render()
        )->setIsCustomerNotified(0);
        $order->setData(OrderEvent::SKIP_INPOST_PAY_SYNC_FLAG, true);
        $this->orderRepository->save($order);

        $inPostPayOrder->setUnpaidCanceledAt($this->dateTime->gmtDate());
        $inPostPayOrder->setUnpaidCancelSyncStatus(UnpaidCancelSyncStatus::PENDING->value);
        $this->inPostPayOrderRepository->save($inPostPayOrder);
    }

    /**
     * @param Order $order
     * @param InPostPayOrderInterface $inPostPayOrder
     * @return void
     */
    private function syncCancellation(Order $order, InPostPayOrderInterface $inPostPayOrder): void
    {
        try {
            $this->updateOrder->execute($order, $inPostPayOrder);

            if ($inPostPayOrder->getOrderStatus() !== OrderEvent::ORDER_STATUS_REJECTED) {
                throw new LocalizedException(
                    __('Order status "%1" is not sent to InPost Pay as rejected.', $order->getStatus())
                );
            }

            $inPostPayOrder->setUnpaidCancelSyncStatus(UnpaidCancelSyncStatus::SYNCED->value);
            $this->inPostPayOrderRepository->save($inPostPayOrder);
            $this->logger->info(
                __(
                    'Unpaid InPost Pay order #%1 canceled and synchronized with InPost Pay.',
                    (string)$order->getIncrementId()
                )->render()
            );
        } catch (Throwable $e) {
            $this->handleSyncFailure($order, $inPostPayOrder, $e);
        }
    }

    /**
     * @param Order $order
     * @param InPostPayOrderInterface $inPostPayOrder
     * @param Throwable $exception
     * @return void
     */
    private function handleSyncFailure(
        Order $order,
        InPostPayOrderInterface $inPostPayOrder,
        Throwable $exception
    ): void {
        $attempt = $inPostPayOrder->getUnpaidCancelSyncAttempts() + 1;
        $reason = mb_substr($exception->getMessage(), 0, self::REASON_MAX_LENGTH);

        $this->logger->critical(
            sprintf(
                'Cancellation of unpaid order #%s could not be sent to InPost Pay (attempt %s of %s).',
                (string)$order->getIncrementId(),
                $attempt,
                Unpaid::MAX_SYNC_ATTEMPTS
            ),
            [
                'exception' => $exception,
                'order_id' => $order->getId(),
                'increment_id' => $order->getIncrementId(),
            ]
        );

        try {
            $inPostPayOrder->setUnpaidCancelSyncAttempts($attempt);
            $this->inPostPayOrderRepository->save($inPostPayOrder);

            if ($attempt >= Unpaid::MAX_SYNC_ATTEMPTS) {
                $comment = __(
                    'InPost Pay: the cancellation could not be sent to InPost Pay after %1 attempts'
                    . ' (last reason: %2). Manual action required: contact InPost Pay support to reject this order,'
                    . ' otherwise the customer may still pay for it.',
                    $attempt,
                    $reason
                );
            } else {
                $comment = __(
                    'InPost Pay: the order was canceled in Magento, but the cancellation could not be sent'
                    . ' to InPost Pay (attempt %1 of %2, reason: %3). The customer may still be able to pay'
                    . ' for this order in the InPost Pay app. Another attempt will be made automatically.',
                    $attempt,
                    Unpaid::MAX_SYNC_ATTEMPTS,
                    $reason
                );
            }

            $order->addCommentToStatusHistory($comment->render())->setIsCustomerNotified(0);
            $order->setData(OrderEvent::SKIP_INPOST_PAY_SYNC_FLAG, true);
            $this->orderRepository->save($order);
        } catch (Throwable $e) {
            $this->logger->error(
                sprintf(
                    'Unable to save failed cancellation sync of order #%s. Reason: %s',
                    (string)$order->getIncrementId(),
                    $e->getMessage()
                )
            );
        }
    }
}
