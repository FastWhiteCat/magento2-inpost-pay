# Changelog

All notable changes to this project will be documented in this file.

## [3.0.4] - 2026-10-27

### Fixed

- `setup:di:compile` failing on `BasketPriceIncludingGiftWrappingValidator` after the InPost_InPostPay 3.0.1 upgrade. The validator now matches the current InPost_InPostPay basket price validation (digital deliveries, InPost shipping discounts, precise price comparison) and still adds the gift wrapping cost.
- SQL injection in `QuoteToBasketPromoCodesDataTransfer`: the coupon code and store ID are now passed to the query as bound values.
- Omnibus regulation type is now set on promo codes for cart price rules marked as Omnibus, using the store-level configuration.

### Changed

- Requires `inpost/magento2-module-inpost-pay` `^3.0.1`.

## [2.7.0] - 2026-05-29

### Added

- blocking purchasing orders with gift card and/or reward points usage on bound baskets with InPost Pay Mobile App.

## [2.2.1] - 2025-07-10

### Added

- handling for native gift wrapping. From now on, the cost of gift wrappings set by customers in the cart will be added to the final price in InPost Pay Mobile App.

## [2.0.5] - 2025-03-04

### Fixed

- updated InPost_InPostPayCommerce module to match up-to-date version of InPost_InPostPay dedicated for Open Source versions of Magento.

## [1.0.0]

- Initial version
