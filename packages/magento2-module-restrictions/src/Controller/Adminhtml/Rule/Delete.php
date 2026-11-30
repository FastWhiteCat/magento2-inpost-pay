<?php

declare(strict_types=1);

namespace InPost\Restrictions\Controller\Adminhtml\Rule;

use Exception;
use InPost\Restrictions\Api\Data\RestrictionsRuleInterface;
use InPost\Restrictions\Controller\Adminhtml\RestrictionsController;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultInterface;
use InPost\Restrictions\Api\RestrictionsRuleRepositoryInterface;
use Magento\Framework\View\Result\PageFactory;

class Delete extends RestrictionsController implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'InPost_Restrictions::rule_delete';

    /**
     * @param Context $context
     * @param PageFactory $pageFactory
     * @param RestrictionsRuleRepositoryInterface $restrictionsRuleRepository
     */
    public function __construct(
        Context $context,
        PageFactory $pageFactory,
        private readonly RestrictionsRuleRepositoryInterface $restrictionsRuleRepository
    ) {
        parent::__construct($context, $pageFactory);
    }

    /**
     * @return ResultInterface
     */
    public function execute(): ResultInterface
    {
        $resultRedirect = $this->resultRedirectFactory->create();
        $ruleId = $this->getRequest()->getParam(RestrictionsRuleInterface::RULE_ID);
        $ruleId = (is_scalar($ruleId)) ? (int)$ruleId : 0;

        try {
            $this->restrictionsRuleRepository->deleteById($ruleId);
            $this->messageManager->addSuccessMessage(
                __('You deleted Restrictions Rule with ID %1.', $ruleId)->render()
            );

            return $resultRedirect->setPath('*/*/');
        } catch (Exception $e) {
            $this->messageManager->addErrorMessage($e->getMessage());

            return $resultRedirect->setPath('*/*/edit', [RestrictionsRuleInterface::RULE_ID => $ruleId]);
        }
    }
}
