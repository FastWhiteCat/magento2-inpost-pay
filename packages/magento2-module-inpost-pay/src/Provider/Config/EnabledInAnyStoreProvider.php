<?php

declare(strict_types=1);

namespace InPost\InPostPay\Provider\Config;

use Magento\Store\Model\StoreManagerInterface;

/**
 * For code that has no store context: tells whether InPost Pay is enabled on at least one store view.
 */
class EnabledInAnyStoreProvider
{
    private ?bool $isEnabledInAnyStore = null;

    /**
     * @param GeneralConfigProvider $generalConfigProvider
     * @param StoreManagerInterface $storeManager
     */
    public function __construct(
        private readonly GeneralConfigProvider $generalConfigProvider,
        private readonly StoreManagerInterface $storeManager
    ) {
    }

    /**
     * @return bool
     */
    public function isEnabledInAnyStore(): bool
    {
        if ($this->isEnabledInAnyStore === null) {
            $this->isEnabledInAnyStore = false;

            foreach ($this->storeManager->getStores() as $store) {
                if ($this->generalConfigProvider->isEnabled((int)$store->getId())) {
                    $this->isEnabledInAnyStore = true;

                    break;
                }
            }
        }

        return $this->isEnabledInAnyStore;
    }
}
