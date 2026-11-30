<?php

declare(strict_types=1);

namespace InPost\Restrictions\Service;

use InPost\Restrictions\Provider\RestrictedProductIdsProvider;

/**
 * Checks if a product can be bought via InPost Pay, i.e. at least one InPost delivery method is allowed for it.
 */
class InPostPayAvailabilityChecker
{
    /**
     * Restricted product IDs as array keys, per website ID.
     *
     * @var array<int, array<int|string, int>>
     */
    private array $restrictedProductIdsLookup = [];

    /**
     * @param RestrictedProductIdsProvider $restrictedProductIdsProvider
     */
    public function __construct(
        private readonly RestrictedProductIdsProvider $restrictedProductIdsProvider
    ) {
    }

    /**
     * Returns true when no InPost delivery method can be used for the product on the given website.
     *
     * @param int $productId
     * @param int $websiteId
     * @return bool
     */
    public function isProductRestricted(int $productId, int $websiteId): bool
    {
        if (!isset($this->restrictedProductIdsLookup[$websiteId])) {
            $this->restrictedProductIdsLookup[$websiteId] = array_flip(
                array_map('intval', $this->restrictedProductIdsProvider->getList($websiteId))
            );
        }

        return isset($this->restrictedProductIdsLookup[$websiteId][$productId]);
    }
}
