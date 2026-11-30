# Changelog

All notable changes to this project will be documented in this file.

## [3.1.0] - 2026-11-07

### Fixed
- Bestseller product update after a stock reservation no longer runs when InPost Pay is disabled on all store views; websites where InPost Pay is disabled are skipped.

## [3.0.3] - 2026-10-07

### Changed
- Composer requirements made precise and fixed a version constraint that blocked installation; PHP 8.1 is supported again.
- Errors while updating bestseller products after stock reservation are now logged instead of being ignored.

## [2.8.0] - 2026-06-23

### Added

- Initial version
- Module implement Interfaces from InPost_InventoryApi bridge-module between InPost Pay modules and Magento with MSI installed (if no MSI is installed, use the InPost_InventoryLegacy module instead)
