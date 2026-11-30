<?php

declare(strict_types=1);

namespace InPost\InPostPay\Cron;

use InPost\InPostPay\Provider\Config\OrderErrorsHandling\Unpaid;
use InPost\InPostPay\Service\Order\UnpaidOrder\UnpaidOrderCanceler;
use InPost\InPostPay\Service\Order\UnpaidOrder\UnpaidOrderCandidatesProvider;
use Magento\Store\Model\StoreManagerInterface;
use Psr\Log\LoggerInterface;
use Throwable;

class CancelUnpaidOrders
{
    /**
     * @param Unpaid $config
     * @param StoreManagerInterface $storeManager
     * @param UnpaidOrderCandidatesProvider $candidatesProvider
     * @param UnpaidOrderCanceler $unpaidOrderCanceler
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly Unpaid $config,
        private readonly StoreManagerInterface $storeManager,
        private readonly UnpaidOrderCandidatesProvider $candidatesProvider,
        private readonly UnpaidOrderCanceler $unpaidOrderCanceler,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * @return void
     */
    public function execute(): void
    {
        $websiteIds = $this->getEnabledWebsiteIds();

        if (empty($websiteIds)) {
            return;
        }

        try {
            $this->cancelUnpaidOrders($websiteIds);

            foreach ($this->candidatesProvider->getOrderIdsToRetrySync() as $orderId) {
                $this->unpaidOrderCanceler->retrySync($orderId);
            }
        } catch (Throwable $e) {
            $this->logger->error(sprintf('Error while canceling unpaid InPost Pay orders: %s', $e->getMessage()));
        }
    }

    /**
     * @param int[] $websiteIds
     * @return void
     */
    private function cancelUnpaidOrders(array $websiteIds): void
    {
        $limit = Unpaid::BATCH_SIZE;

        foreach ($websiteIds as $websiteId) {
            if ($limit <= 0) {
                return;
            }

            $orderIds = $this->candidatesProvider->getOrderIdsToCancel($websiteId, $limit);
            $limit -= count($orderIds);

            foreach ($orderIds as $orderId) {
                $this->unpaidOrderCanceler->cancel($orderId);
            }
        }
    }

    /**
     * @return int[]
     */
    private function getEnabledWebsiteIds(): array
    {
        $websiteIds = [];

        foreach ($this->storeManager->getWebsites() as $website) {
            $websiteId = (int)$website->getId();
            if ($this->config->isEnabled($websiteId)) {
                $websiteIds[] = $websiteId;
            }
        }

        return $websiteIds;
    }
}
