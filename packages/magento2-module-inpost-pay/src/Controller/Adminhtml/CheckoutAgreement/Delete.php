<?php

declare(strict_types=1);

namespace InPost\InPostPay\Controller\Adminhtml\CheckoutAgreement;

use Exception;
use InPost\InPostPay\Api\Data\InPostPayCheckoutAgreementInterface;
use InPost\InPostPay\Api\InPostPayCheckoutAgreementRepositoryInterface;
use InPost\InPostPay\Controller\Adminhtml\CheckoutAgreementController;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\View\Result\PageFactory;

class Delete extends CheckoutAgreementController implements HttpPostActionInterface
{
    /**
     * @param Context $context
     * @param PageFactory $pageFactory
     * @param InPostPayCheckoutAgreementRepositoryInterface $inPostPayCheckoutAgreementRepository
     */
    public function __construct(
        Context $context,
        PageFactory $pageFactory,
        private readonly InPostPayCheckoutAgreementRepositoryInterface $inPostPayCheckoutAgreementRepository
    ) {
        parent::__construct($context, $pageFactory);
    }

    /**
     * @return ResultInterface
     */
    public function execute(): ResultInterface
    {
        $resultRedirect = $this->resultRedirectFactory->create();
        $agreementId = $this->getRequest()->getParam(InPostPayCheckoutAgreementInterface::AGREEMENT_ID);
        $agreementId = (is_scalar($agreementId)) ? (int)$agreementId : 0;

        try {
            $this->inPostPayCheckoutAgreementRepository->deleteById($agreementId);
            $this->messageManager->addSuccessMessage(
                __('You deleted Checkout Agreement with ID %1.', $agreementId)->render()
            );

            return $resultRedirect->setPath('*/*/');
        } catch (Exception $e) {
            $this->messageManager->addErrorMessage($e->getMessage());

            return $resultRedirect->setPath(
                '*/*/edit',
                [InPostPayCheckoutAgreementInterface::AGREEMENT_ID => $agreementId]
            );
        }
    }
}
