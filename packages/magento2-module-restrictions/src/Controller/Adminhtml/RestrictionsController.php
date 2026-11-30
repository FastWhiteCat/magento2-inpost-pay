<?php

declare(strict_types=1);

namespace InPost\Restrictions\Controller\Adminhtml;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Backend\Model\View\Result\Page;
use Magento\Framework\View\Result\PageFactory;

abstract class RestrictionsController extends Action
{
    public const ADMIN_RESOURCE = 'InPost_Restrictions::management';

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
            __('InPost Restrictions')->render(),
            __('InPost Restrictions')->render()
        );

        return $resultPage;
    }
}
