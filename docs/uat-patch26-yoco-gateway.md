# Patch 26: Yoco hosted checkout (opt in)

## Safety and activation

This adds an independent Yoco Checkout API adapter. The existing PayFast gateway
file and integration are intentionally untouched. The initial setting remains
`PAYMENT_DEFAULT_GATEWAY=payfast`, and Yoco is disabled by default.

1. Register a Yoco merchant account and verify the HTTPS site domain.
2. Start with the Yoco test secret key (never put credentials in Git).
3. Set in the staging environment:

   PAYMENT_DEFAULT_GATEWAY=yoco
   PAYMENT_CURRENCY=ZAR
   YOCO_ACTIVE=true
   YOCO_SECRET_KEY=<test-key-from-yoco>
   YOCO_WEBHOOK_SECRET=<signing-secret-returned-once-by-yoco>

4. Register **one** Checkout API webhook in Yoco (use the secret key):

   POST https://payments.yoco.com/api/webhooks
   {"name":"mongalo-staging","url":"https://YOUR-HTTPS-DOMAIN/payment/yoco/webhook","events":["payment.succeeded"]}

5. Store the returned `secret` as `YOCO_WEBHOOK_SECRET` in the server's environment.
   Do not log or publish the secret. Test/live webhook secrets can differ.
6. Run `php artisan optimize:clear`, then `php artisan test`,
   then `php artisan view:cache` and `php artisan route:list`.
7. Complete one test digital book, one hardcopy, one mixed cart and one cancelled checkout.
   Verify the exact paid order and that webhook replay sends one confirmation.
8. Confirm all paid transitions happen only after a signed webhook and a verified
   Yoco API lookup with matching checkout ID, original order, amount and ZAR currency.
9. Only then change to **live** credentials and a verified live HTTPS domain.
   To stop creating new PayFast checkouts, set `PAYFAST_ACTIVE=false`.
   Existing PayFast orders and ITNs must still be reconciled separately.

## Known limitations and operational requirements

- This patch does not change PayFast code, and does not migrate historical PayFast orders.
- It does not automatically retry with PayFast if Yoco is down (fail closed).
- It does not mark orders paid from a browser redirect or an unsigned webhook.
- Refund and chargeback reconciliation in Yoco still requires operator handling.
- Failed or expired checkouts stay unresolved until reviewed or reconciled.
- An HTTP staging domain cannot receive production HTTPS webhooks; enable TLS first.
- Yoco returns `redirectUrl`, `id`, `externalId`, `amount` in cents and `currency`.
- Checkout retried in same order reuses the saved checkout ID. A previously completed
  or expired Yoco checkout is not silently replaced by a new charge.
- Before switching merchants, rotate PayFast account passwords and keys as required by
  its security notice, review affected merchants/transactions and notify stakeholders.

## Official references

https://developer.yoco.com/api-reference/checkout-api/checkout/create-checkout
https://developer.yoco.com/api-reference/checkout-api/checkout/get-checkout
https://developer.yoco.com/guides/online-payments/webhooks/verifying-the-events
https://developer.yoco.com/api-reference/checkout-api/webhooks/register-webhook
