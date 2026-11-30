<?php

declare(strict_types=1);

namespace InPost\InPostPay\Block\Adminhtml\System\Config\Form;

use InPost\InPostPay\Provider\MagentoModuleVersionProvider;
use Magento\Backend\Block\Template\Context;
use Magento\Config\Block\System\Config\Form\Field;
use Magento\Framework\Data\Form\Element\AbstractElement;

class ModuleVersion extends Field
{
    public const UNKNOWN_VERSION = 'Unknown';

    /**
     * @param MagentoModuleVersionProvider $versionProvider
     * @param Context $context
     * @param array $data
     */
    public function __construct(
        private readonly MagentoModuleVersionProvider $versionProvider,
        Context $context,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    /**
     * Return element html
     *
     * @param AbstractElement $element
     * @return string
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    protected function _getElementHtml(AbstractElement $element): string
    {
        $label = $this->versionProvider->isVersionKnown()
            ? sprintf('v%s', $this->versionProvider->getVersion())
            : __('Unknown')->render();
        $html = $this->_escaper->escapeHtml($label);

        return is_string($html) ? $html : '';
    }
}
