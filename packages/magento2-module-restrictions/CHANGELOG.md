# Changelog

All notable changes to this project will be documented in this file.

## [3.1.0] - 2026-11-07

### Added
- `InPostPayAvailabilityChecker` service: checks whether a product can be bought via InPost Pay on a website (used by the InPost Pay widget and the new InPost_RestrictionsGraphQl module).

### Fixed
- Product restricted for APM on one website and for Courier on another website is no longer treated as fully restricted on the first website.

**Upgrade note:** run `bin/magento cache:clean inpost_restricted_products full_page` after upgrade, so the restricted products lists and product pages cached before the fix are rebuilt.

## [3.0.3] - 2026-10-07

### Fixed
- Restriction rule admin pages now require admin login and ACL permissions; delete action accepts POST only.
- "New"/"Edit" breadcrumb shown the wrong way round on the restriction rule edit page.

### Changed
- Composer requirements made precise and fixed invalid version constraints that blocked installation.

## [2.8.0] - 2026-06-23

### Changed

- Composer.json requirements after implementing InPost_InventoryApi module

## [2.0.0] - 2025-01-17

### Fixed

- Fixed modules dependencies by moving custom logger injection from InPost_Restriction module to InPost_InPostPay module

## [1.0.8] - 2024-09-05

### Added

- Configuration that allows to set up CRON process for refreshing restricted products list
- CRON job that deletes and regenerates all products restricted by configured restriction rules

## [1.0.7] - 2024-08-08

### Added

- Configuration that separates delivery methods for restrictions allowing to restrict for example only pickup points

### Changed

- Data sent to InPost Pay API - reduced available deliveries if basket item is restricted
- Data sent to InPost Pay API - information about product allowed delivery methods

## [1.0.0]

- Initial version
