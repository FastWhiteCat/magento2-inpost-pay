<?php

declare(strict_types=1);

namespace InPost\InPostPay\Controller\Adminhtml\Bestsellers;

use Exception;
use InPost\InPostPay\Api\Data\InPostPayBestsellerProductInterface;
use InPost\InPostPay\Api\InPostPayBestsellerProductRepositoryInterface;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\View\Result\PageFactory;

class Delete extends BestsellersController implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'InPost_InPostPay::bestseller_products';

    /**
     * @param Context $context
     * @param PageFactory $pageFactory
     * @param InPostPayBestsellerProductRepositoryInterface $inPostPayBestsellerProductRepository
     */
    public function __construct(
        Context $context,
        PageFactory $pageFactory,
        private readonly InPostPayBestsellerProductRepositoryInterface $inPostPayBestsellerProductRepository
    ) {
        parent::__construct($context, $pageFactory);
    }

    /**
     * @return ResultInterface
     */
    public function execute(): ResultInterface
    {
        $resultRedirect = $this->resultRedirectFactory->create();
        $bestsellerProductId = $this->getRequest()->getParam(
            InPostPayBestsellerProductInterface::BESTSELLER_PRODUCT_ID
        );
        $bestsellerProductId = (is_scalar($bestsellerProductId)) ? (int)$bestsellerProductId : 0;

        try {
            $this->inPostPayBestsellerProductRepository->deleteById($bestsellerProductId);
            $this->messageManager->addSuccessMessage(
                __('You have deleted InPost Pay Bestseller Product with ID %1.', $bestsellerProductId)->render()
            );

            return $resultRedirect->setPath('*/*/');
        } catch (Exception $e) {
            $this->messageManager->addErrorMessage($e->getMessage());

            return $resultRedirect->setPath(
                '*/*/index',
                [InPostPayBestsellerProductInterface::BESTSELLER_PRODUCT_ID => $bestsellerProductId]
            );
        }
    }
}
