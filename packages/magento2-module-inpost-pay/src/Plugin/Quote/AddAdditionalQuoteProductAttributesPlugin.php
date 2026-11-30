<?php

declare(strict_types=1);

namespace InPost\InPostPay\Plugin\Quote;

use InPost\InPostPay\Provider\Config\EnabledInAnyStoreProvider;
use InPost\InPostPay\Provider\Config\GeneralConfigProvider;
use InPost\InPostPay\Provider\Product\Attribute\InPostPayProductAttributesProvider;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Quote\Model\Quote\Config;
use Magento\Store\Model\StoreManagerInterface;

class AddAdditionalQuoteProductAttributesPlugin
{
    /**
     * @param InPostPayProductAttributesProvider $inPostPayProductAttributesProvider
     * @param GeneralConfigProvider $generalConfigProvider
     * @param EnabledInAnyStoreProvider $enabledInAnyStoreProvider
     * @param StoreManagerInterface $storeManager
     * @param bool $isCurrentStoreQuoteStore false where the current store can differ from the quote store
     *                                       (InPost Pay REST calls run in the default store)
     */
    public function __construct(
        private readonly InPostPayProductAttributesProvider $inPostPayProductAttributesProvider,
        private readonly GeneralConfigProvider $generalConfigProvider,
        private readonly EnabledInAnyStoreProvider $enabledInAnyStoreProvider,
        private readonly StoreManagerInterface $storeManager,
        private readonly bool $isCurrentStoreQuoteStore = true
    ) {
    }

    /**
     * @param Config $subject
     * @param array $result
     * @return array
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function afterGetProductAttributes(Config $subject, array $result): array
    {
        if (!$this->isEnabled()) {
            return $result;
        }

        $result = array_merge($result, $this->inPostPayProductAttributesProvider->getProductAttributeCodes());

        return array_unique($result);
    }

    private function isEnabled(): bool
    {
        if ($this->isCurrentStoreQuoteStore) {
            try {
                return $this->generalConfigProvider->isEnabled((int)$this->storeManager->getStore()->getId());
            } catch (NoSuchEntityException) { // phpcs:ignore Magento2.CodeAnalysis.EmptyBlock
                // Store not resolved: fall back to the check below.
            }
        }

        return $this->enabledInAnyStoreProvider->isEnabledInAnyStore();
    }
}
