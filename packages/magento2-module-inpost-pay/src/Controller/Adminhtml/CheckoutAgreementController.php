<?php

declare(strict_types=1);

namespace InPost\InPostPay\Controller\Adminhtml;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Backend\Model\View\Result\Page;
use Magento\Framework\View\Result\PageFactory;

abstract class CheckoutAgreementController extends Action
{
    public const ADMIN_RESOURCE = 'InPost_InPostPay::checkoutagreement';

    /**
     * @param Context $context
     * @param PageFactory $pageFactory
     */
    public function __construct(
        Context $context,
        protected readonly PageFactory $pageFactory
    ) {
        parent::__construct($context);
    }

    protected function initPage(Page $resultPage): Page
    {
        $resultPage->setActiveMenu(self::ADMIN_RESOURCE)->addBreadcrumb(
            __('InPost Pay Terms And Conditions')->render(),
            __('InPost Pay Terms And Conditions')->render()
        );

        return $resultPage;
    }
}
