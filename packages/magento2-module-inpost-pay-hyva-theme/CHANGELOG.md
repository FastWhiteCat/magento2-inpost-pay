# Changelog

All notable changes to this project will be documented in this file.

## [3.1.0] - 2026-11-07

### Fixed
- Widget templates (product, cart, mini cart, login, register, success page) no longer cause a fatal error when their script child block is removed or renamed in a theme layout; the script part is skipped instead.

### Changed
- Widget templates read the widget view model only from the `widget_view_model` block argument instead of also loading it through the Hyvä view model registry. No behaviour change.
- Code quality cleanup in `inpostpay-script.phtml` and `analytics-data-script.phtml`. No behaviour change.

## [3.0.0] - 2026-08-19

### Added
- `analytics-data-script.phtml` template exposing `window.InPostPayAnalyticsData`, the storefront side of the reworked analytics handling. It collects GA4 `client_id`, `session_id` and `session_number`, `fbclid`, `gclid`, `ttclid`, `wbraid`, `gbraid`, RTB House `rtb_uid` and `rtb_lid` and Criteo `gum_caller_id`, and writes them into the single aggregated cookie InPost_InPostPay 3.0.0 reads.
- Click identifiers (`fbclid`, `gclid`, `ttclid`, `gbraid`, `wbraid`) are captured from the current URL into browser storage, so they are still available after the customer navigates away from the landing page.
- The aggregated analytics cookie is refreshed on every customer data cart update, not only when the widget initialises.
- Analytics configuration is passed to the widget script: analytics storage key, GA4 measurement (stream) ID, Cookie Restriction Mode flag and website ID.

### Changed
- **Breaking:** requires InPost_InPostPay >= 3.0.0 and InPost_Restrictions >= 3.0.0.
- Analytics identifiers are no longer sent as individual `ga_client_id`, `fbclid`, `gclid` and `ttclid` fields of the basket binding and customer register requests. The backend reads them from the aggregated cookie instead.
- Analytics data source priority is the aggregated storage entry first, the legacy single purpose local storage keys (`client_id`, `fbclid`, `gclid`) second, source cookies last. A live GA4 session always wins over the stored copy, which goes stale after 30 minutes.
- The aggregated cookie is written only when Magento's Cookie Restriction Mode allows it for the current website. Consent is read in the browser rather than rendered into the template, because the widget markup is full page cached and a rendered value would serve one visitor's consent state to every other visitor.
- Values are capped per identifier, mirroring the backend handler configuration, and the whole payload is kept under the browser cookie size limit. When it does not fit, `gum_caller_id`, `rtb_lid`, `rtb_uid` and `session_number` are dropped first so that the GA and click identifiers always survive.

### Fixed
- Fixed InPost Pay Widget button visibility when cart items are added or removed by AJAX without a page reload. The widget script is now loaded once through a shared promise and the widget is re-initialised on cart updates, instead of the script bailing out because the `inpost-api` element was already present.

### Removed
- Unused `isCart` and `isInitialized` flags and the cart only `rerender()` call they guarded, made redundant by the re-initialisation logic above.

## [2.7.1] - 2026-06-16

### Fixed
- Unified Widget JS scripts analytics data sources for Hyva. Before that InPost Pay Hyva modules searched for analytics data in local storage and Luma widget JSs searched for cookies.


## [2.6.3] - 2026-04-09

- Fixed InPost Pay Widget button for bundle products pages on Hyva

## [2.4.0] - 2025-11-04

- Initial version
