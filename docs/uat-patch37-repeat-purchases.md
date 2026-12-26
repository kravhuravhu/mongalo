# Patch 37 - Repeat purchases, digital access reminders and checkout limits

Base: `preprod/v1.6` at `0b6011dbd603e7c68e67640af7d56d324a99d0b4`.

## Rules

- An already-paid digital copy with an unexpired download link and the same buyer email is **never charged for a second time** through Buy Now or cart checkout. A branded reminder is sent only to the address recorded on the original order. The existing token/order number are never returned to the browser.
- For a mixed cart, the system resends links for previously purchased digital copies, removes those digital lines from the editable cart, and **stops**. The user reviews and submits the remaining items separately. No automatic checkout of the other items occurs.
- A valid repeat paid hardcopy order is allowed: the quantity may be 1-30 for a single-book checkout; cart quantity is capped at **30 units total**, across all lines. Each paid hardcopy line contributes quantity x its current unit price, with delivery charged once per order.
- At most **15 completed paid orders** are permitted for the same case-normalized buyer email over a rolling five calendar months. Pending, failed, free and refunded orders do not count as completed sales. A different email is a different identity: this is not a verified person-level limit.
- Digital access reminders are limited to three per buyer email/book per hour. Turnstile validation is still required on both checkout endpoints. A mail transport failure must **never** trigger a replacement charge.
- If a digital purchase has expired or was refunded, it is not reused. Customers can buy it again (subject to the paid-order limit).
- No SQL/migrations, PayFast/Yoco gateway implementation changes, or payment-status changes.

## PayFast sandbox 400

PayFast documents `Merchant is unable to receive payments from the same account` as merchant self-payment. Use an independent **buyer** email/account when testing; do not use the merchant's PayFast login as the payer. This provider restriction is unrelated to Mongalo's repeat-purchase logic.

Official help: https://support.payfast.help/portal/en/kb/articles/why-am-i-getting-a-merchant-is-unable-to-receive-payments-from-the-same-account-error-20-9-2022

## Automated tests

```bash
php artisan config:clear
DB_CONNECTION=sqlite DB_DATABASE=:memory: DB_URL= php artisan test --filter=RepeatPurchaseLimitsTest
DB_CONNECTION=sqlite DB_DATABASE=:memory: DB_URL= php artisan test
node --check public/js/v160/library.js
node --check public/js/v160/cart-draft.js
node --test tests/js/cart-draft.test.cjs
php artisan config:cache
php artisan view:cache
git diff --check
```

## Browser staging retest

1. Complete a paid digital order, then buy the same digital book with the same email before link expiry. No new order or gateway redirect; the original email receives a reminder with its **previous** link. Test a second email: it must not obtain the first buyer's token.
2. Repeat with a mixed cart (owned digital + new hardcopy). The owned digital is removed and the reminder sent; the hardcopy stays for review and a separate payment confirmation.
3. After expiration, the old link must no longer be reused. Retest a newly paid order using an independent PayFast buyer account or Yoco test flow.
4. Order 30 hardcopies via Buy Now. Check quantity 30 in `order_items`, accurate unit price, subtotal and one shipping charge. Quantity 31 must be refused. Repeat a hardcopy purchase and confirm it creates another independent order.
5. Put 20 hardcopies of book A and 10 of B into the cart. Incrementing either must refuse; reducing one allows adding another unit.
6. After 15 paid orders over the past 5 months with the same email, further paid checkout must be blocked. Old or failed orders must not block. Note that 15 is a count of completed sales, not pending attempts.
7. Try repeated digital reminders: more than three for the same book/email/hour must not send additional messages or open payment.
8. Test free-only cart flow, Turnstile retry, cancellation/editable cart and existing Yoco/PayFast webhooks again.

## Limitations / operational notes

- The rolling cap identifies buyers by their submitted **email**, not a verified account or person; aliases can bypass it. Concurrent pending checkouts can settle beyond the cap. If a strict legally enforceable per-person cap is needed, add verified accounts and a transactional reservation table in a future phase.
- Email acceptance does not prove inbox delivery. The original SMTP configuration and file storage must be operating for downloaded links to work.
- Keep recovery SQL and test databases isolated. Do not run Laravel tests on production MySQL.
- Existing unresolved gateway transactions are not retroactively cancelled or refunded by this patch.
