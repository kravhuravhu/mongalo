# Patch 33: Turnstile checkout recovery UAT

Scope: Free resource requests, mixed carts and single-book checkout modals.
No database changes, migrations or payment-provider modifications.

## Smoke tests

1. Load /books in a fresh session. Add a free printed resource and open the cart. Complete the Turnstile check and submit exactly once. Confirm one free order and one confirmation response.
2. With no completed Turnstile challenge, submit a free request. The browser should display a clear verification message without contacting /cart/checkout; the cart and buyer fields must remain.
3. Leave the cart modal open longer than five minutes, submit, then complete a fresh check when prompted. Tokens expire after five minutes and cannot be reused.
4. Submit a valid human-check token with an invalid phone or missing address. When the server returns validation error, correct the field, wait for a fresh token, and retry. There must be no duplicate order.
5. Click the Refresh verification control in the cart, then in Buy Now. Each action must reset only its own form widget.
6. Double-click Submit Request or press Enter rapidly. Only one checkout request should start while a request is pending.
7. Force network failure after POST. Confirm the page warns that the outcome is uncertain; check order status before another checkout. Do not automatically retry with the old token.
8. Check both payment provider choices remain unchanged and continue to validate server-side. Confirm paid checkout still requires Turnstile.
9. With JS disabled, POST to both /cart/checkout and /payment/initiate without `cf-turnstile-response`. Both should return HTTP 422 and create no order; server-side validation stays required.
10. Test on the actual Cloudflare-authorized staging hostname. An ngrok domain may need to be added to the Turnstile widget's allowed hostnames.

## Test commands

```sh
php artisan config:clear
DB_CONNECTION=sqlite DB_DATABASE=:memory: DB_URL= php artisan test --filter=CartTurnstileRecoveryTest
DB_CONNECTION=sqlite DB_DATABASE=:memory: DB_URL= php artisan test
php artisan config:cache
php artisan view:cache
git diff --check
```

Cloudflare verification remains mandatory on the backend. No changes were made to PayFast or Yoco.
