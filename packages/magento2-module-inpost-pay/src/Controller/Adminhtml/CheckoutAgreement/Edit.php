<?php

declare(strict_types=1);

namespace InPost\InPostPay\Controller\Adminhtml\CheckoutAgreement;

use InPost\InPostPay\Api\Data\InPostPayCheckoutAgreementInterface;
use InPost\InPostPay\Controller\Adminhtml\CheckoutAgreementController;
use Magento\Backend\App\Action\Context;
use Magento\Backend\Model\View\Result\Page;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\View\Result\PageFactory;
use InPost\InPostPay\Api\Data\InPostPayCheckoutAgreementInterfaceFactory;
use InPost\InPostPay\Api\InPostPayCheckoutAgreementRepositoryInterface;

class Edit extends CheckoutAgreementController implements HttpGetActionInterface
{
    /**
     * @param Context $context
     * @param PageFactory $pageFactory
     * @param InPostPayCheckoutAgreementRepositoryInterface $inPostPayCheckoutAgreementRepository
     * @param InPostPayCheckoutAgreementInterfaceFactory $inPostPayCheckoutAgreementInterfaceFactory
     */
    public function __construct(
        Context $context,
        PageFactory $pageFactory,
        private readonly InPostPayCheckoutAgreementRepositoryInterface $inPostPayCheckoutAgreementRepository,
        private readonly InPostPayCheckoutAgreementInterfaceFactory $inPostPayCheckoutAgreementInterfaceFactory
    ) {
        parent::__construct($context, $pageFactory);
    }

    /**
     * @return ResultInterface
     */
    public function execute(): ResultInterface
    {
        $agreementId = $this->getRequest()->getParam(InPostPayCheckoutAgreementInterface::AGREEMENT_ID);
        $agreementId = (is_scalar($agreementId)) ? (int)$agreementId : null;

        try {
            $checkoutAgreement = $this->inPostPayCheckoutAgreementRepository->get((int)$agreementId);
        } catch (LocalizedException $e) {
            $checkoutAgreement = $this->inPostPayCheckoutAgreementInterfaceFactory->create();
        }

        $isNew = $checkoutAgreement->getAgreementId() === null;

        /** @var Page $resultPage */
        $resultPage = $this->pageFactory->create();
        $this->initPage($resultPage)->addBreadcrumb(
            __('InPost Pay Checkout Agreement')->render(),
            $isNew ? __('New')->render() : __('Edit')->render()
        );
        $resultPage->getConfig()->getTitle()->prepend(__('InPost Pay Checkout Agreement')->render());

        if (!$isNew) {
            $title = __('Edit InPost Pay Checkout Agreement %1', $agreementId)->render();
        } else {
            $title = __('New InPost Pay Checkout Agreement')->render();
        }

        $resultPage->getConfig()->getTitle()->prepend($title);

        return $resultPage;
    }
}
