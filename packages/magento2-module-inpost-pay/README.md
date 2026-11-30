# InPost Pay for Magneto 2
Module adds integration of customer and guest carts with InPost Pay.

## License
* This plugin is licensed under the Creative Commons BY-NC-ND 4.0 License.
* You are free to use this plugin in its original, unmodified form for non-commercial purposes only.
* Redistribution, modification, and commercial use are strictly prohibited.
* License details: http://creativecommons.org/licenses/by-nc-nd/4.0/

### Compatibility
- Magento Community 2.4.6
- Not tested in other versions

### Installation
To enable this extension run following commands:
- `bin/magento module:enable InPost_InPostPay`
- `bin/magento setup:upgrade`

### Unpaid orders auto-cancellation
Stores > Configuration > Sales > Payment Methods > InPost Pay > Order Errors Handling Settings > Unpaid orders auto-cancellation.
- When enabled, the `inpostpay_cancel_unpaid_orders` CRON job (group `inpostpay`) cancels orders that are still waiting for the InPost Pay payment (status configured for new InPost Pay orders) after the configured number of minutes (default 240, allowed range 1–1440), and sends the rejection to InPost Pay, so the customer can no longer pay for them in the InPost Pay app.
- Set the time to not less than the payment window of InPost Pay, otherwise orders that the customer is still paying for can be canceled.
- If the rejection cannot be sent, it is retried automatically (3 attempts in total, at least 5 minutes apart). After the last failed attempt the order history asks for manual action. Such orders can be found with `SELECT order_id FROM inpost_pay_order WHERE unpaid_cancel_sync_status = 2 AND unpaid_cancel_sync_attempts >= 3`.
- Orders moved to another status (for example by the timeout handling set to change the status) are not canceled.
