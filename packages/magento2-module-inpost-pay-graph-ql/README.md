# InPost Pay for Magneto 2 with GraphQL
Module adds GraphQL mutations, queries and types for InPost_InPostPay module.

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
- `bin/magento module:enable InPost_InPostPayGraphQl`
- `bin/magento setup:upgrade`

### Placed order data (`inPostPayGetPlacedOrderData`)
The query returns the placed order data and the success page `redirect` URL after the order has been created in the
InPost Pay Mobile App. Data is returned only to the browser that started the flow, and only for a limited time:

- **Guest cart:** pass the masked cart ID of the cart bound to InPost Pay as `cart_id`. This also applies when
  InPost Pay assigned the order to an existing customer account by the InPost account e-mail.
- **Customer cart:** send the customer token (`Authorization: Bearer <token>`) of the customer who placed the order.
  A masked cart ID of a customer cart is not accepted without the token.
- **Access time:** Stores > Configuration > Sales > Payment Methods > InPost Pay > Display Settings >
  "Placed order data access time (minutes)" (`payment/inpost_pay/placed_order_data_access_window`, default 2 minutes),
  counted from the order creation time.

In every other case (unknown key, wrong or missing `cart_id`/token, access time expired) the query returns
`success: false` with the same generic error, "Order data is no longer available.".

```graphql
query {
    inPostPayGetPlacedOrderData(basket_binding_api_key: "<basket binding API key>", cart_id: "<masked cart ID>") {
        success
        increment_id
        redirect
        error
    }
}
```

> **Integration note:** keep the masked cart ID of the cart bound to InPost Pay until `inPostPayGetPlacedOrderData`
> has returned. Do not replace it with a new empty cart before that call.

**Upgrade note (security fix):** PWA integrations that do not send `cart_id` no longer receive success page data
for guest orders. Update the client to pass `cart_id` (guest) or the customer token (customer).
