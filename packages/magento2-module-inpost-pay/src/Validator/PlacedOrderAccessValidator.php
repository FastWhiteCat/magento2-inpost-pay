<?php

declare(strict_types=1);

namespace InPost\InPostPay\Validator;

use InPost\InPostPay\Api\Data\InPostPayOrderInterface;
use InPost\InPostPay\Exception\PlacedOrderAccessDeniedException;
use InPost\InPostPay\Provider\Config\SuccessPageUrlConfigProvider;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Magento\Sales\Api\Data\OrderInterface;
use Psr\Log\LoggerInterface;

class PlacedOrderAccessValidator
{
    public function __construct(
        private readonly SuccessPageUrlConfigProvider $successPageUrlConfigProvider,
        private readonly DateTime $dateTime,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * @param OrderInterface $order
     * @param InPostPayOrderInterface $inPostPayOrder
     * @param int|null $requesterCustomerId null for guest caller
     * @param int|null $requesterQuoteId quote ID the caller proved possession of
     * @return void
     * @throws PlacedOrderAccessDeniedException
     */
    public function validate(
        OrderInterface $order,
        InPostPayOrderInterface $inPostPayOrder,
        ?int $requesterCustomerId,
        ?int $requesterQuoteId
    ): void {
        $orderId = is_scalar($order->getEntityId()) ? (int)$order->getEntityId() : null;

        if (!$this->isWithinAccessWindow($order)) {
            $this->logger->info(
                'Placed order data access denied: access time has expired.',
                [InPostPayOrderInterface::ORDER_ID => $orderId]
            );

            throw new PlacedOrderAccessDeniedException();
        }

        $ownershipDeniedReason = $this->getOwnershipDeniedReason(
            $order,
            $inPostPayOrder,
            $requesterCustomerId,
            $requesterQuoteId
        );

        if ($ownershipDeniedReason !== null) {
            $this->logger->warning(
                sprintf('Placed order data access denied: %s', $ownershipDeniedReason),
                [InPostPayOrderInterface::ORDER_ID => $orderId]
            );

            throw new PlacedOrderAccessDeniedException();
        }
    }

    /**
     * Customer-initiated order requires the owner customer. Guest-initiated order (also when assigned to a customer
     * by InPost account email) requires the quote the order was placed from, or the owner customer.
     *
     * @param OrderInterface $order
     * @param InPostPayOrderInterface $inPostPayOrder
     * @param int|null $requesterCustomerId
     * @param int|null $requesterQuoteId
     * @return string|null null when requester is the owner of the order
     */
    private function getOwnershipDeniedReason(
        OrderInterface $order,
        InPostPayOrderInterface $inPostPayOrder,
        ?int $requesterCustomerId,
        ?int $requesterQuoteId
    ): ?string {
        $orderCustomerId = is_scalar($order->getCustomerId()) ? (int)$order->getCustomerId() : 0;
        $isRequesterOrderCustomer = $orderCustomerId > 0 && $requesterCustomerId === $orderCustomerId;

        if ($orderCustomerId > 0 && !$inPostPayOrder->isCustomerAssignedByEmail()) {
            return $isRequesterOrderCustomer ? null : 'requester is not the customer who placed the order.';
        }

        return $this->isRequesterQuoteOwner($order, $requesterQuoteId) || $isRequesterOrderCustomer
            ? null
            : 'requester does not hold the cart the order was placed from.';
    }

    private function isRequesterQuoteOwner(OrderInterface $order, ?int $requesterQuoteId): bool
    {
        $orderQuoteId = is_scalar($order->getQuoteId()) ? (int)$order->getQuoteId() : 0;

        return $orderQuoteId > 0 && $requesterQuoteId === $orderQuoteId;
    }

    private function isWithinAccessWindow(OrderInterface $order): bool
    {
        $createdAt = $order->getCreatedAt();
        $createdAtTimestamp = is_string($createdAt) ? strtotime($createdAt . ' UTC') : false;

        if ($createdAtTimestamp === false) {
            return false;
        }

        $storeId = is_scalar($order->getStoreId()) ? (int)$order->getStoreId() : null;
        $accessWindowMinutes = $this->successPageUrlConfigProvider->getPlacedOrderDataAccessWindowMinutes($storeId);

        return $createdAtTimestamp + $accessWindowMinutes * 60 >= (int)$this->dateTime->gmtTimestamp();
    }
}
