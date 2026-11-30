<?php

declare(strict_types=1);

namespace InPost\InPostPay\Service\Cart;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Session\Config;
use Magento\Framework\Session\Config\ConfigInterface as SessionConfigInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\Framework\Stdlib\Cookie\CookieMetadataFactory;
use Magento\Framework\Stdlib\Cookie\PublicCookieMetadata;
use Magento\Framework\Stdlib\CookieManagerInterface;
use Magento\Store\Model\StoreManagerInterface;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * @SuppressWarnings(PHPMD.CookieAndSessionMisuse)
 */
class BasketBindingApiKeyCookieService
{
    public const BASKET_BINDING_API_KEY_COOKIE = 'basketBindingApiKey';

    /**
     * @param CookieManagerInterface $cookieManager
     * @param CookieMetadataFactory $cookieMetadataFactory
     * @param StoreManagerInterface $storeManager
     * @param ScopeConfigInterface $scopeConfig
     * @param LoggerInterface $logger
     * @param SessionConfigInterface $sessionConfig
     */
    public function __construct(
        private readonly CookieManagerInterface $cookieManager,
        private readonly CookieMetadataFactory $cookieMetadataFactory,
        private readonly StoreManagerInterface $storeManager,
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly LoggerInterface $logger,
        private readonly SessionConfigInterface $sessionConfig
    ) {
    }

    public function createOrUpdateBasketBindingCookie(string $basketBindingApiKey): void
    {
        try {
            $value = $this->cookieManager->getCookie(self::BASKET_BINDING_API_KEY_COOKIE);

            if ($value === $basketBindingApiKey) {
                return;
            }

            $metadata = $this->createCookieMetadata();

            if ($value) {
                $this->cookieManager->deleteCookie(self::BASKET_BINDING_API_KEY_COOKIE, $metadata);
            }

            if ($basketBindingApiKey) {
                $this->cookieManager->setPublicCookie(
                    self::BASKET_BINDING_API_KEY_COOKIE,
                    $basketBindingApiKey,
                    $metadata
                );
            }
        } catch (Throwable $e) {
            $this->logger->error(
                sprintf('Unable to update Basket Binding API Key cookie. Reason: %s', $e->getMessage())
            );
        }
    }

    public function deleteBasketBindingKeyCookie(): void
    {
        try {
            $value = $this->cookieManager->getCookie(self::BASKET_BINDING_API_KEY_COOKIE);

            if ($value) {
                $this->cookieManager->deleteCookie(self::BASKET_BINDING_API_KEY_COOKIE, $this->createCookieMetadata());
            }
        } catch (Throwable $e) {
            $this->logger->error(
                sprintf('Unable to delete Basket Binding API Key cookie. Reason: %s', $e->getMessage())
            );
        }
    }

    /**
     * HttpOnly must stay disabled: the merchant widgets read this cookie from JavaScript.
     * Secure follows the session cookie, so it is only set on fully HTTPS stores.
     *
     * @return PublicCookieMetadata
     */
    private function createCookieMetadata(): PublicCookieMetadata
    {
        // @phpstan-ignore-next-line
        $storePath = $this->storeManager->getStore()->getStorePath();

        // @phpstan-ignore-next-line
        return $this->cookieMetadataFactory->createPublicCookieMetadata()
            ->setHttpOnly(false)
            ->setSecure((bool)$this->sessionConfig->getCookieSecure())
            ->setDuration((int)$this->getCookieLifeTime())
            ->setPath($storePath)
            ->setSameSite('Lax');
    }

    /**
     * Get CookieLifeTime
     * @return int scopeCode
     */
    public function getCookieLifeTime(): int
    {
        $cookieLifetime = $this->scopeConfig->getValue(
            Config::XML_PATH_COOKIE_LIFETIME,
            ScopeInterface::SCOPE_STORE
        );

        return is_scalar($cookieLifetime) ? (int)$cookieLifetime : Config::COOKIE_LIFETIME_DEFAULT;
    }
}
