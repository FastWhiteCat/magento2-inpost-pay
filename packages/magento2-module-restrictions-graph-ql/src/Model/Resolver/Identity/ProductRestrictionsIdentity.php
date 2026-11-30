<?php

declare(strict_types=1);

namespace InPost\RestrictionsGraphQl\Model\Resolver\Identity;

use InPost\Restrictions\Model\Cache\RestrictedProducts\Type as RestrictedProductsCache;
use InPost\RestrictionsGraphQl\Model\Resolver\ProductRestrictionsBySkuResolver;
use Magento\Catalog\Model\Product;
use Magento\Framework\GraphQl\Query\Resolver\IdentityInterface;

class ProductRestrictionsIdentity implements IdentityInterface
{
    /**
     * Product cache tag is cleaned when restriction rules change the product's restrictions.
     *
     * @param array $resolvedData
     * @return string[]
     */
    public function getIdentities(array $resolvedData): array
    {
        $productId = $resolvedData[ProductRestrictionsBySkuResolver::PRODUCT_ID_RESULT_KEY] ?? null;
        if (!is_scalar($productId) || !(int)$productId) {
            return [];
        }

        return [
            sprintf('%s_%d', Product::CACHE_TAG, (int)$productId),
            RestrictedProductsCache::TYPE_IDENTIFIER,
        ];
    }
}
