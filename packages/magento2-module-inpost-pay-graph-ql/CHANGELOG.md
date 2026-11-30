# Changelog

All notable changes to this project will be documented in this file.

## [3.1.0] - 2026-11-07

### Added
- Optional `cart_id` argument (masked cart ID) on the `inPostPayGetPlacedOrderData` query.

### Fixed
- **Security fix with a client-side requirement:** `inPostPayGetPlacedOrderData` returns order data only to the owner of the order and only within the access time configured in InPost Pay Display Settings (default 2 minutes). Guest carts must pass `cart_id` (also when the order was assigned to a customer account by the InPost account e-mail); customer carts must send the customer token. PWA clients that do not send `cart_id` no longer receive success page data for guest orders. See README.
- `inPostPayGetPlacedOrderData` returns the same generic error for an unknown key, a missing order, a wrong owner and an expired access time, and is never cached (`@cache(cacheable: false)`). The Basket Binding API Key is no longer written to the log.

## [3.0.3] - 2026-10-07

### Changed
- Composer requirements made precise; supported Magento versions start at 2.4.6.

## [3.0.0] - 2026-08-19

### Added
- Optional `session_id`, `wbraid`, `gbraid`, `rtb_uid`, `rtb_lid` and `gum_caller_id` arguments on the `inPostPayInitBasket` mutation.
- `inpost_pay_analytics_storage_key` and `inpost_pay_ga_measurement_id` store config fields, so PWA frontends can build the same analytics cookie the Luma storefront writes.

### Changed
- When an analytics argument is not supplied, the resolver falls back to the aggregated analytics cookie. Integrations passing the arguments explicitly are unaffected.
- Requires InPost_InPostPay 3.0.0.

## [2.8.0] - 2026-06-23

### Changed

- Composer.json requirements versions

## [2.7.1] - 2026-06-16

### Added
- Added handling for analytics data passing from frontend to backend via GraphQl.


## [2.6.0] - 2026-02-19

### Added
- Support for PHP 8.4

## [2.3.0] - 2025-10-01

### Added

- Additional config for InPost Pay production test mode (for testing a hidden widget in production environment)

## [2.2.0] - 2025-06-04

### Added

- Additional data to InPostPayPlacedOrderData: email, postcode, cart

### Changed

- Changed flag configs from string output to boolean tyoe 

## [2.0.0] - 2025-01-17

### Removed

- Removed no longer handled by backend GraphQL queries and mutations

### Added

- Mutation that initiates basket and provides basket binding API key for frontend

### Changed

- Result of a query that checks if order was initiated from InPost Pay API 

## [1.0.0]

- Initial version
