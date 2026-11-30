<?php

declare(strict_types=1);

namespace InPost\RestrictionsGraphQl\Model\Resolver;

use InPost\Restrictions\Service\InPostPayAvailabilityChecker;
use Magento\Catalog\Api\Data\ProductInterface;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\Product\Attribute\Source\Status;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use Magento\Framework\GraphQl\Exception\GraphQlNoSuchEntityException;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;

class ProductRestrictionsBySkuResolver implements ResolverInterface
{
    public const SKU_ARGUMENT_KEY = 'sku';
    public const RESTRICTIONS_RESULT_KEY = 'inpost_pay_product_restrictions';
    public const PRODUCT_ID_RESULT_KEY = 'product_id';

    /**
     * @param ProductRepositoryInterface $productRepository
     * @param InPostPayAvailabilityChecker $inPostPayAvailabilityChecker
     */
    public function __construct(
        private readonly ProductRepositoryInterface $productRepository,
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
    ): array {
        $sku = $args[self::SKU_ARGUMENT_KEY] ?? null;
        if (!is_string($sku) || trim($sku) === '') {
            throw new GraphQlInputException(__('Required parameter "%1" is missing.', self::SKU_ARGUMENT_KEY));
        }

        $store = $context->getExtensionAttributes()->getStore();
        $storeId = (int)$store->getId();
        $websiteId = (int)$store->getWebsiteId();
        $product = $this->getVisibleProduct($sku, $storeId, $websiteId);
        $productId = is_scalar($product->getId()) ? (int)$product->getId() : 0;

        return [
            self::RESTRICTIONS_RESULT_KEY => $this->inPostPayAvailabilityChecker->isProductRestricted(
                $productId,
                $websiteId
            ),
            self::PRODUCT_ID_RESULT_KEY => $productId,
        ];
    }

    /**
     * Same error for a missing, disabled or other website product, so hidden products are not revealed.
     *
     * @param string $sku
     * @param int $storeId
     * @param int $websiteId
     * @return ProductInterface
     * @throws GraphQlNoSuchEntityException
     */
    private function getVisibleProduct(string $sku, int $storeId, int $websiteId): ProductInterface
    {
        $notFoundException = new GraphQlNoSuchEntityException(__('Product with SKU "%1" not found.', $sku));

        try {
            $product = $this->productRepository->get($sku, false, $storeId);
        } catch (NoSuchEntityException) {
            throw $notFoundException;
        }

        if (!$product instanceof Product
            || (int)$product->getStatus() !== Status::STATUS_ENABLED
            || !in_array($websiteId, array_map('intval', (array)$product->getWebsiteIds()), true)
        ) {
            throw $notFoundException;
        }

        return $product;
    }
}
