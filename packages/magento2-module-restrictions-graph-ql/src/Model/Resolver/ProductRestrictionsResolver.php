<?php

declare(strict_types=1);

namespace InPost\RestrictionsGraphQl\Model\Resolver;

use InPost\Restrictions\Service\InPostPayAvailabilityChecker;
use Magento\Catalog\Api\Data\ProductInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;

class ProductRestrictionsResolver implements ResolverInterface
{
    /**
     * @param InPostPayAvailabilityChecker $inPostPayAvailabilityChecker
     */
    public function __construct(
        private readonly InPostPayAvailabilityChecker $inPostPayAvailabilityChecker
    ) {
    }

    /**
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function resolve(
        Field $field,
        $context,
        ResolveInfo $info,
        ?array $value = null,
        ?array $args = null
    ): bool {
        $product = $value['model'] ?? null;
        if (!$product instanceof ProductInterface) {
            throw new LocalizedException(__('"model" value should be specified'));
        }

        $websiteId = (int)$context->getExtensionAttributes()->getStore()->getWebsiteId();
        $productId = is_scalar($product->getId()) ? (int)$product->getId() : 0;

        return $this->inPostPayAvailabilityChecker->isProductRestricted($productId, $websiteId);
    }
}
