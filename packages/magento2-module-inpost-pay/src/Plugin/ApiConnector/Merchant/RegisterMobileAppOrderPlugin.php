<?php

declare(strict_types=1);

namespace InPost\InPostPay\Plugin\ApiConnector\Merchant;

use InPost\InPostPay\Api\ApiConnector\Merchant\OrderCreateInterface;
use InPost\InPostPay\Api\Data\Merchant\Order\AccountInfoInterface;
use InPost\InPostPay\Api\Data\Merchant\Order\DeliveryInterface;
use InPost\InPostPay\Api\Data\Merchant\Order\InvoiceDetailsInterface;
use InPost\InPostPay\Api\Data\Merchant\Order\OrderDetailsInterface;
use InPost\InPostPay\Api\InPostPayQuoteRepositoryInterface;
use InPost\InPostPay\Registry\InPostPayMobileAppOrderRegistry;
use Magento\Framework\Exception\NoSuchEntityException;
use Psr\Log\LoggerInterface;

class RegisterMobileAppOrderPlugin
{
    private readonly InPostPayMobileAppOrderRegistry $mobileAppOrderRegistry;

    private readonly InPostPayQuoteRepositoryInterface $inPostPayQuoteRepository;

    private readonly LoggerInterface $logger;

    /**
     * @param InPostPayMobileAppOrderRegistry $mobileAppOrderRegistry
     * @param InPostPayQuoteRepositoryInterface $inPostPayQuoteRepository
     * @param LoggerInterface $logger
     */
    public function __construct(
        InPostPayMobileAppOrderRegistry $mobileAppOrderRegistry,
        InPostPayQuoteRepositoryInterface $inPostPayQuoteRepository,
        LoggerInterface $logger
    ) {
        $this->mobileAppOrderRegistry = $mobileAppOrderRegistry;
        $this->inPostPayQuoteRepository = $inPostPayQuoteRepository;
        $this->logger = $logger;
    }

    /**
     * Before execute plugin to register mobile app orders
     *
     * @param OrderCreateInterface $subject
     * @param OrderDetailsInterface $orderDetails
     * @param AccountInfoInterface $accountInfo
     * @param DeliveryInterface $delivery
     * @param array $consents
     * @param InvoiceDetailsInterface|null $invoiceDetails
     * @return array
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function beforeExecute(
        OrderCreateInterface $subject,
        OrderDetailsInterface $orderDetails,
        AccountInfoInterface $accountInfo,
        DeliveryInterface $delivery,
        array $consents,
        ?InvoiceDetailsInterface $invoiceDetails = null
    ): array {
        $basketId = $orderDetails->getBasketId();

        try {
            $inPostPayQuote = $this->inPostPayQuoteRepository->getByBasketId($basketId);
            $this->mobileAppOrderRegistry->registerMobileAppQuote((int)$inPostPayQuote->getQuoteId());
        } catch (NoSuchEntityException $e) {
            $this->logger->debug(
                'InPost Pay quote not found for the given basket. Mobile app quote has not been registered.',
                [
                    'basket_id' => $basketId,
                    'exception' => $e->getMessage()
                ]
            );
        }

        return [$orderDetails, $accountInfo, $delivery, $consents, $invoiceDetails];
    }
}
