# Changelog

All notable changes to this project will be documented in this file.

## [3.1.0] - 2026-11-07

### Changed
- Checkout widget template reads the widget view model only from the `widget_view_model` block argument instead of also loading it through the Hyvä view model registry. No behaviour change.
- Code quality cleanup in `inpostpay-checkout-script.phtml` and `analytics-data-script.phtml`. No behaviour change.

## [3.0.0] - 2026-08-19

### Added
- `analytics-data-script.phtml` template exposing `window.InPostPayAnalyticsData`, the Hyvä Checkout side of the reworked analytics handling. It collects GA4 `client_id`, `session_id` and `session_number`, `fbclid`, `gclid`, `ttclid`, `wbraid`, `gbraid`, RTB House `rtb_uid` and `rtb_lid` and Criteo `gum_caller_id`, and writes them into the single aggregated cookie InPost_InPostPay 3.0.0 reads.
- Click identifiers (`fbclid`, `gclid`, `ttclid`, `gbraid`, `wbraid`) present in the checkout URL are captured into browser storage, so they are not lost when the customer moves between checkout steps.
- The aggregated analytics cookie is refreshed on every cart data update in checkout, not only when the widget initialises.
- Analytics configuration is passed to the checkout widget script: analytics storage key, GA4 measurement (stream) ID, Cookie Restriction Mode flag and website ID.

### Changed
- **Breaking:** requires InPost_InPostPay >= 3.0.0 and InPost_Restrictions >= 3.0.0.
- Analytics identifiers are no longer sent as individual `ga_client_id`, `fbclid`, `gclid` and `ttclid` fields of the basket binding request. The backend reads them from the aggregated cookie instead.
- Analytics data source priority is the aggregated storage entry first, the legacy single purpose local storage keys (`client_id`, `fbclid`, `gclid`) second, source cookies last. A live GA4 session always wins over the stored copy, which goes stale after 30 minutes.
- The aggregated cookie is written only when Magento's Cookie Restriction Mode allows it for the current website. Consent is read in the browser rather than rendered into the template, because the widget markup is full page cached and a rendered value would serve one visitor's consent state to every other visitor.
- Values are capped per identifier, mirroring the backend handler configuration, and the whole payload is kept under the browser cookie size limit. When it does not fit, `gum_caller_id`, `rtb_lid`, `rtb_uid` and `session_number` are dropped first so that the GA and click identifiers always survive.

## [2.7.1] - 2026-06-16

### Fixed
- Unified Widget JS scripts analytics data sources for Hyva Checkout. Before that InPost Pay Hyva modules searched for analytics data in local storage and Luma widget JSs searched for cookies.

## [2.7.0] - 2026-05-29

- Fixed handling of checkout purchase on a bound basket. Before events from Widget related to basket binding delete action prevented success page redirect.

## [2.6.3] - 2026-04-09

- Added a plugin that hides InPost Pay payment method option from the checkout page of Hyva

## [2.4.0] - 2025-11-04

- Initial version
