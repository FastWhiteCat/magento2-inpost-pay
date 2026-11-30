# Changelog

All notable changes to this project will be documented in this file.

## [3.1.2] - 2026-11-27

### Changed
- Changed the way module version provider works. Instead of looking for version in composer.json it now uses Composer\InstalledVersions and only fallbacks to .json file if not found in composer installed modules (in case of .zip installed modules).

## [3.1.1] - 2026-11-17

### Added
- Split bound widget on the product page: the "Add to basket" button in the InPost Pay widget adds the product to the cart (with the form validation and analytics parameters) and binds the basket with InPost Pay.

### Fixed
- InPost Pay script on the basket popup loads with a short delay so the widget initializes after the popup is rendered.
- Typo in the admin section label: "InPost Pay Receont Logs" → "InPost Pay Recent Logs".

## [3.1.0] - 2026-11-07

### Added
- "Placed order data access time (minutes)" setting (Display Settings, default 2 minutes): how long after the order is placed the browser can retrieve its data and be redirected to the success page.
- Unpaid orders auto-cancellation (Order Errors Handling Settings, disabled by default, website scope): a CRON job cancels InPost Pay orders still unpaid after the configured time (default 240 minutes, allowed range 1–1440) and sends the rejection to InPost Pay. A failed rejection is retried automatically up to 3 attempts in total; each failure is noted in the order history.

### Fixed
- Bestseller products are no longer synchronized to InPost Pay for websites where InPost Pay is disabled, even when bestseller synchronization is enabled there.
- Additional product attributes needed by InPost Pay are no longer loaded for cart items on store views where InPost Pay is disabled. For InPost Pay REST requests, which run without a store code, they are skipped only when InPost Pay is disabled on all store views.
- InPost Pay order status is no longer marked as sent when the order update request to InPost Pay fails, so the status is sent again with the next order update.
- InPost Pay basket lookups no longer reuse another cart's binding when one process handles several carts (quote merge on login, asynchronous basket export).
- Security: the order complete redirect (`inpostizi/OrderComplete/Get`) now works only for the browser that started the InPost Pay flow (same cart or same logged-in customer) and only within the access time. Other callers get a generic error, no session data is set and no order update is sent to InPost Pay. The Basket Binding API Key is no longer written to the log.

### Changed
- Orders assigned to an existing customer account by the InPost account e-mail are now marked in `inpost_pay_order` (new `customer_assigned_by_email` column).
- Widget product restriction check (`ViewModel\Widget::isProductRestricted()`) now uses the `InPostPayAvailabilityChecker` service from InPost_Restrictions. No behaviour change.

## [3.0.3] - 2026-10-07

### Fixed
- Admin pages for Bestseller Products and Terms and Conditions now require admin ACL permissions; delete actions accept POST only.
- Signed InPost Pay requests with a timestamp too far in the future are rejected; a missing public key now fails validation with a clear log message.
- `basketBindingApiKey` cookie gets the Secure flag on HTTPS stores.
- Asynchronous basket export now uses the message queue connection configured in Magento (RabbitMQ or database) instead of always RabbitMQ.
- Product ID passed to the widget is validated before it is used on the product page.
- "New"/"Edit" breadcrumb shown the wrong way round on the Bestseller Product edit page.

### Changed
- Database indexes added for InPost Pay orders and quotes; `basket_binding_api_key` column shortened to 255 characters.
- Logging added where some errors were previously ignored silently.
- Composer requirements made precise and fixed a version constraint that blocked installation; supported Magento versions start at 2.4.6. Dependencies on Magento_Analytics and Magento_Swatches removed.

## [3.0.2] - 2026-09-30

### Fixed
- casting error string to int/float for qty field on cart item qty update action when config Store->Config->Catalog->Inventory->Stock Options->Enable Inventory Check On Cart Load is disabled.

## [3.0.1] - 2026-08-31

### Added
- forced all prices rounding up to 2 digits in InPost Pay API communication

### Removed
- configuration that allows Merchants to define payment_methods available in Mobile App Baskets. This option is available at Merchants Admin Panel in InPost Account.

## [3.0.0] - 2026-08-19

### Added
- Six additional analytics identifiers collected, stored and forwarded: GA4 `session_id`, `wbraid`, `gbraid`, RTB House `rtb_uid` and `rtb_lid`, and Criteo `gum_caller_id`.
- New `inpost_pay_basket_analytics` table storing analytics identifiers per basket as code/value records, keyed by `basket_id` so the same data serves the quote and the resulting order.
- Analytics identifiers are now declared as handlers in the `analyticsCodeHandlers` pool. Merchants can support their own identifier by adding its key to the analytics cookie and registering a handler in `di.xml`; collection, storage, validation and sending are then handled by existing code.
- Analytics data is refreshed on every storefront driven quote change instead of only at basket initiation.
- Configurable analytics storage key (`payment/inpost_pay/analytics_storage_key`), naming both the browser localStorage entry and the cookie read by the backend.
- Retention CRON removing analytics records not updated within a configurable window, defaulting to 30 days.
- Per identifier sending toggles for `session_id`, `wbraid`, `gbraid`, RTB House IDs and Criteo ID.
- Handling for special InPost Pay discounts that are applied to shipping costs allowing free shipping orders from InPost Pay.

### Changed
- **Breaking:** analytics identifiers are no longer columns of `inpost_pay_quote` and `inpost_pay_order`. The related constants, getters and setters were removed from `InPostPayQuoteInterface` and `InPostPayOrderInterface`; read them through `BasketAnalyticsRepository` using the basket ID. Existing values are migrated automatically.
- **Breaking:** `InitBasketProcessor::process()` and `GetBasketId::get()` no longer take individual analytics arguments; `process()` accepts a code/value array.
- Analytics data source priority is now localStorage first, browser cookies second. The storefront aggregates the result into a single cookie the backend reads, instead of posting identifiers during basket initiation.
- The aggregated analytics cookie is only written when Magento's Cookie Restriction Mode allows it.
- Validation is per identifier, declared by its handler; a single charset could not accept Criteo's encoded value.
- GA4 event parameters are capped at the limits GA4 enforces (25 parameters, 100 characters per value). Anything over is skipped rather than sent truncated, and the skipped codes are logged. This can affect `gum_caller_id`, which is still sent to InPost in full.

### Removed
- `CopyAnalyticsDataFromInPostPayQuoteToOrderEventObserver`, obsolete now that quote and order read the same basket keyed records.

### Fixed
- Removed a duplicated `analytics_async_sending_enabled` default in `config.xml`.

## [2.8.2] - 2026-08-04

### Fixed
- Prices returned by Basket object can no longer have a negative value 

## [2.8.1] - 2026-07-22

### Added
- Added forced rounding to GA4 payload prices
- Added additional param to GA4 payload: payment_type with value InPost Pay

## [2.8.0] - 2026-06-23

### Removed
- direct usage of MSI modules, instead InPost_InPostPay modules uses an Interface Bridge module: InPost_InventoryApi that has a separated implementation for MSI modules in InPost_InventoryMsi module or InPost_InventoryLegacy module depending on whether MSI modules are installed or not.

### Added
- Added usage of InPost_InventoryApi interfaces instead of direct MSI classes.

## [2.7.1] - 2026-06-16

### Fixed
- Unified Widget JS scripts analytics data sources for checkout and rest of places. Before that Checkout searched for analytics data in local storage and other widget JSs searched for cookies.

## [2.7.0] - 2026-05-29

### Added
- Added InPost Pay Module version header to all defined WebAPI endpoints responses. Before there was only header added to sent requests.

### Fixed
- Fixed security and performance issues related to: DB query parameter binding, PHTML escaping, timeout handling, signature comparison, form_key validation and early returns in native observers
- Fixed displaying all options to Bundle Products in InPost Pay Order preview
- Fixed calculating total discount on order preview
- Fixed logs by silencing 404 critical error on failed basket binding when that is expected

## [2.6.4] - 2026-04-14

### Fixed
- Fixed displaying Bundle Products options in InPost Pay Basket when Bundle has multiple checkbox options in a single section. Before only the first option was displayed.

## [2.6.2] - 2026-03-24

### Fixed
- Fixed cross-sell products prices. In Mobile App cross-sell products will no longer display the regular price but the final price.

## [2.6.1] - 2026-03-05

### Fixed
- Fixed getBasket request handling by adding forced collectTotals. That fixes the issue with cart price rule not being correctly calculated when the rule is enabled or disabled and the cart has not been changed.

## [2.6.0] - 2026-02-19

### Added
- Support for PHP 8.4
- Handling of new analytics parameter ttclid
- Change in analytics parameters source from browser storage to cookies

### Fixed
- Fixed the handling of native Magento customer address configuration that limits street lines between 1 and 4 lines

## [2.5.0] - 2026-01-29

### Added
- Modified handling of creditmemo refunds. From now on, if InPost Pay API returns an error on refund creation, depending on the error code, order transaction will be checked after a short delay in case of that refund was successfully created while API timed out. 
- Creditmemo refunds will be created even in case of handled error codes from the API however, the status of that creditmemo will be opened.
- Added a webapi endpoint for handling refund confirmation webhook. If the confirmation is received, the creditmemo changes status based on external API status, either refunded or canceled.

## [2.4.2] - 2025-12-16

### Fixed
- Fixed issue with stock validation for configurable products
- Fixed issue with not displayed widget on modified checkout thank-you page with no minicart loaded
- changed flag is_offline=1 in general payment configuration to is_offline=0

## [2.4.1] - 2025-11-26

### Fixed
- Resolved an issue where previous order emails could be added to subsequent orders in mass processing scenarios by clearing registry state.

## [2.4.0] - 2025-11-04

### Added

- Added support for Hyva Theme and Hyva Checkout (requires installation of InPost Pay Hyva module)
- Added new configuration for InPost Pay timed-out orders error handling
- Changed configuration for widget styles

## [2.3.1] - 2025-10-22

### Added

- Added Owebia Advanced Shipping support by adding a configuration field for mapping custom shipping method code not present in a dropdown list. 

## [2.3.0] - 2025-10-01

### Added

- Added support for downloadable and virtual products
- Added new configuration for InPost Pay Terms and Conditions (legacy configuration is still default)
- Added Magento Coupon condition that only works if an order is placed via InPost Pay Mobile App
- Added support for free orders, for example, a voucher that covers all order costs (requires InPost Mobile App upgrade)

### Fixed
- Fixed handling of backorders and disabled stock management
- Fixed error from logs for Merchants with no Smartmage_InPost logistic module installed
- Fixed: delivery_product object is no longer sent to InPost Pay API as an order response, it was unnecessary
- Fixed: after an order from a bound basket is placed via browser, the basket is deleted from InPost Pay API

## [2.2.3] - 2025-08-25

### Fixed

- Fixed deleting no longer valid InPost Pay Basket after an order has been placed in Magento Checkout from a cart bound with InPost Pay.
- Fixed a scope error in InPost Pay Admin Panel configuration validator of Shipping Methods Mapping.

## [2.2.2] - 2025-08-05

### Fixed

- Fixed the handling of free delivery set by Cart Rule with one of the conditions depending on the shipping country equals Poland.
- Fixed compatibility with newer Magento 2 Open Source v2.4.8-p1 on PHP 8.3
- Fixed compatibility with older Magento 2 Open Source v2.4.6 on PHP 8.1

## [2.2.1] - 2025-06-27

### Added

- InPost Pay Bestseller Product objects that are synchronized with InPost Pay API will now contain also Product URL
- InPost Pay Bestseller Products will now be synchronized when an attribute is saved in Admin Panel
- In the case of configuration requiring Region for Poland, InPost Pay Module will now resolve Voivodeship based on post-code first two digits provided by InPost Pay due to lack of information about a region from the incoming request. 

### Updated

- Available Payment Methods will now work the opposite way. Instead of forcing Merchant to configure his list of available payment methods, it is allowed to configure which are not available.
- Limit for InPost Pay Bestseller Products that can be synchronized with InPost Pay is no longer limited to 5. Limit only exists in InPost Pay API.

### Fixed

- Fixed sending a header with module version to InPost Pay API on each request.

## [2.2.0] - 2025-06-04

### Added

- Unique validator for delivery mapping settings
- Handling for order email in InPost Pay domain

### Fixed

- CRON Bestseller Products synchronization process should now send correct prices
- type of accepted_consents column in inpost_pay_order DB table from varchar to text to allow longer JSONs

## [2.1.1] - 2025-05-12

### Added

- More than one product images will be sent to InPost Pay as gallery if set in Magento
- Limit of 10x for configured terms and agreements handled by InPost Pay integration has been added
- Limit of 255 characters for product attributes labels and values sent to InPost Pay API
- Available in Mobile App Coupon Promotion configuration has been added
- Configuration of Bestseller Products in Magento has been added. Those products (if accepted by InPost) will be displayed to customers in their Mobile Apps.
- Quote remote initiation has been added - if Customer adds configured Bestseller Product in Mobile App the cart will be initialized and bound with InPost Pay. Previously all the carts had to be initiated in browser.
- If not configured otherwise logs will be anonymised hiding firstnames, lastnames, emails, addresses, etc.
- Configuration that allows setting up Google Analytics purchase event sending for orders created via InPost Pay Mobile App

### Updated

- Optimized shipping methods loading time
- Optimized products data loading time
- Optimized cross-sell products loading time

### Fixed

- handling of AMQP RabbitMQ integration for cart updates initiated by Magento. If configured - cart data will be sent to InPost Pay indirectly, first into RabbitMQ queue, than consumer will send data to InPost Pay API to reduce downtime of cart actions such as adding products, updating quantity, removing products
- handling of bearer token generation in asynchronous cart update mode
- handling of new order status configuration if different values has been saved for more than one website

## [2.0.7] - 2025-03-24

### Fixed

- handling of New Order Status payment method configuration for multistore with different values for each website

## [2.0.6] - 2025-03-13

### Added

- separated handling for Refund and Offline Refund Admin Panel Actions, one that refunds InPost Pay transaction, second that only creates Magento Credit Memo with no online transaction refunds

### Fixed

- fixed error when module is installed but not configured (empty: client ID, secret, merchant client ID, pos ID, Auth and API URLs)

## [2.0.5] - 2025-03-04

### Fixed

- obtaining correct Bearer Token for Transaction List for Refunds using order's Store ID instead of Default Store ID to access credentials 
- removed overriding BaseUrl for Frontend Widget with configurable value

## [2.0.4] - 2025-01-31

### Added

- configuration that allows to select if customer account should be assigned to guest quote based on InPost Pay App Account email address

### Fixed

- assigning guest cart to Magento Account based on InPost Pay Account email
- order creation process when after guest cart was assigned to an account total amount has changed resulting in InPost Pay App error

## [2.0.3] - 2025-01-17

### Fixed

- handling of order update event for legacy identification

## [2.0.2] - 2025-01-17

### Added

- sending of module version in header of requests to InPost Pay API

### Changed

- handling both order ID and order Increment ID in communication with InPost Pay API 

## [2.0.1] - 2025-01-17

### Fixed

- reference block has been changed to reference container in layout XMLs to correctly display widget in all areas

## [2.0.0] - 2025-01-17

### Removed

- Removed backend code responsible for creating, checking and deleting bindings of browser and basket between Magento and InPost Pay API
- Removed no longer handled by backend controllers 

### Added

- Added new configuration fields for authorization and display sections
- Added controller that initiates basket and returns binding API key for frontend
- Added new webapi endpoint that provides debugging logs
- Added test mode handling for production use to hide InPost Pay unless a special param is present in URL

### Changed

- Frontend code is now responsible for keeping widget bound and up to date with customer mobile App basket
- Backend controllers are no longer being constantly requested to keep InPost Widget up to date
- Communication between Magento frontend and backend has been reduced and replace with communication between frontend and InPost Pay API directly
- Payment method title from now on contains also information about chosen payment type by customer (BLIK, Card, Cash on delivery, etc.)

### Fixed

- Public Key for signature validation cache key now contains store ID to handle correctly multistore Magento instances with separated InPost Pay Client Credentials

## [1.0.12] - 2024-12-17

### Fixed

- Bundle Products will no longer throw not found exception when gathering product image URL data.

## [1.0.11] - 2024-12-05

### Fixed

- Widget will now be displayed if configured in Checkout for logged in customers.

## [1.0.10] - 2024-12-05

### Fixed

- InPost Pay Terms And Conditions Cache will now keep configured values for each store separately instead of one single cached record.
- InPost Pay Public Key for API requests Signature validation Cache will now keep Public Key versions for each store separately instead of one single cached record.

## [1.0.9] - 2024-09-26

### Added

- Custom Promo Price - configuration that allows to select customer groups and product attribute that contains custom promo price
- In case of a logged in customer with group selected in configuration price from attribute will be sent
- In above case, cart total is unchanged from what Magento calculates. It is only used to display custom promo price.

### Changed

- Change method that provides browser and server data to public
- In case of no SERVER_PORT, 443 as default will be used

### Fixed

- InPost Pay Baskets merging in scenario when guest with connected cart logs in to an account with another Basket 

## [1.0.8] - 2024-09-05

### Added

- Omnibus - configuration that allows to mark rules with Omnibus flag and select which attribute contains lowest price

### Changed

- Mapping for terms and condition. It now allows to create a tree structure with sub links

### Fixed

- Zero quantity on place order from mobile App will now trigger notices and warnings 

## [1.0.7] - 2024-08-08

### Changed

- Configuration - Hardcoded list of available payment methods has been replaced with API loaded list
- Data sent to InPost Pay API - basket - coupon codes notifications have been reorganised
- Data sent to InPost Pay API - order details - tracking numbers are now added every time tracking object is saved

### Fixed

- Data sent to InPost Pay API - basket - fixed handling for delivery methods free delivery threshold configuration
- Data sent to InPost Pay API - order creation - fixed handling no address details as separated street, flat and number
- Data sent to InPost Pay API - order details - fixed configurable product's child simple product actual price
- Data sent to InPost Pay API - order details - fixed product image URLs for simple and configurable variants

## [1.0.6] - 2024-07-19

### Added

- Widget display toggle switch configuration per store
- Widget Min Height parameter configuration
- Configuration that allows to set which product image roles will be displayed in InPost Pay Mobile app

### Fixed

- Mass Action cancel status sending to InPost Pay API

## [1.0.5] - 2024-07-05

### Added

- Long Polling configuration for frontend widget

## [1.0.4] - 2024-06-27

### Added

- Third color version option in configuration

## [1.0.3] - 2024-06-26

### Added

- Configuration and priority for firstname and lastname data source for InPost Pay Order - Customer or Address.
- Handling for products with disabled stock management

## [1.0.2] - 2024-06-19

### Fixed

- Prevented text attributes containing no non-HTML code after cleaning from sending as empty value to InPost Pay API
- Removed additional tax amount and net price validation on order create request. Only final gross price is validated.

## [1.0.0]

- Initial version
