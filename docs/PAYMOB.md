# Card payments with Paymob (Visa / Mastercard)

Customers who pick **Bank card** at checkout are sent to Paymob's hosted payment page, where they type the card
number, expiry date, CVV and name and see the amount. Card data never reaches this server (PCI DSS), and only Paymob's
signed callback can mark the order **Paid**. After payment the order page shows
"Thank you for using Rich Market ... we will contact you about receiving your order" (Arabic or English).

## Setup
1. Paymob dashboard: create a **Card** payment integration and note its **Integration ID**. Copy the **Secret key**, **Public key** and **HMAC secret** (Settings > Account Info).
2. In `.env`: `PAYMOB_SECRET_KEY`, `PAYMOB_PUBLIC_KEY`, `PAYMOB_HMAC_SECRET`, `PAYMOB_INTEGRATION_IDS` (see `.env.example`). Without all four, the card option stays hidden.
3. In the Paymob integration settings set **Transaction processed callback** to `https://YOUR-DOMAIN/webhooks/paymob`.
4. `php artisan migrate` (adds the card method and the Paymob columns), then restart / rebuild.
5. Test with Paymob's **test** keys and test cards before using live keys. Make one successful and one declined payment and check the order page and the admin panel.

## How an order moves
`pending_payment` -> (callback success) `paid` | (declined) `failed` -> customer can press **Pay now** again.
Unpaid card orders are cancelled after `PAYMOB_UNPAID_EXPIRY_MINUTES` (default 60) and their stock is returned
(needs the scheduler: Docker `scheduler` service or cron `php artisan schedule:run`).
If a payment arrives for an order that was already cancelled it is still recorded as paid and the order history says
"refund needed": refund it from the Paymob dashboard.

Staff cannot mark card orders paid by hand and cannot accept an unpaid card order.

## Hardened checkout and reconciliation

The default region is UAE (`https://uae.paymob.com` for the API and `https://uae.checkout.paymob.com/` for checkout). Set both `PAYMOB_BASE_URL` and `PAYMOB_CHECKOUT_URL` if deploying with a different supported region and confirm settlement currency before enabling card payments. Use Test-mode credentials first.

A POST reserves the payment attempt in a short transaction, then calls Paymob without a database lock. A second short transaction binds its signed gateway order ID and encrypted checkout secret. If Paymob times out after accepting the request, the reservation is intentionally not cleared. Inspect `php artisan rich:reconcile-paymob ORDER_NUMBER`. Verify the merchant, order reference and exact amount on the Paymob dashboard before using `--bind=GATEWAY_ORDER_ID` or `--clear`. `--clear` is safe only when the old link cannot charge. A successful charge after local cancellation must be reviewed and refunded externally, not treated as a new customer order. A declined card can retry on the same still-valid hosted link; no blind second intention is issued.

Only signed callback fields determine settlement. The browser redirect and `merchant_order_id` in the JSON are not payment proof. A clearly signed full refund or void may transition the order; ambiguous/partial refunds stay for Paymob reconciliation. Use `--mark-full-refund` to record a confirmed full refund from the dashboard, not to move funds. Before production, use Paymob Test mode to verify checkout, successful/declined/pending callbacks, webhook retries or delayed delivery, dashboard refunds including partials, and notifications. Do not rely on mock tests alone.

Official references: https://developers.paymob.com/paymob-docs/developers/intention-apis/create-intention, https://developers.paymob.com/paymob-docs/developers/checkout-experiences/unified-checkout-redirection, and https://developers.paymob.com/paymob-docs/developers/webhook-callbacks-and-hmac/hmac/hmac-transaction-callback.
