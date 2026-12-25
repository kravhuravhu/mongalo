# Patch 30: mixed paid collections and buyer receipt states

Target: `preprod/v1.6` after email branding Patch 29A-29C.

## Collection QA

1. Place an order with a paid digital book and a free printed resource. Before payment,
   Free Collections must show `Payment unresolved (Pending)` and must not allow selection.
2. Complete a verified sandbox payment and refresh the admin Free Collections page.
   The same order should now show `Awaiting batch`, be selectable, and count once.
3. Send a collection batch to a controlled test inbox. Confirm the notification includes
   only free hardcopy lines, not paid books. After notification, repeat selection and verify
   it cannot be selected or collected twice.
4. A mixed order containing no free hardcopy cannot enter a collection batch. A mixed
   order awaiting paid hardcopy shipping is not automatically collection-eligible.
5. Admin Order Details must show the `Payment unresolved (Pending)` hold while unpaid.
   A collected handover requires a sent batch notification and verified payment.

## Buyer receipt QA

1. Paid hardcopy order: verify item line(s), shipping fee, order total, delivery/tracking
   information, and no generic digital download button unless the order includes an
   actual digital item.
2. Refunded order: shows `Refund Recorded`, no processing promise, no download access.
   This is a local status only; verify the actual provider refund separately.
3. Failed payment: shows `Payment Not Completed`, with no promised download.
4. Pending payment: still shows `Payment Processing` and no download.

## Still outstanding

This patch does not execute or verify provider refunds. The existing Admin `Refunded`
status is still a manual ledger edit and must never be treated as proof of funds return.
The mail provider `UnexpectedResponseException`, free-cart Turnstile retry, and
session-expired cancellation recovery are separate QA items.

## Test safely

Do not run PHPUnit with the production database configured. The tests create and drop
SQLite in-memory fixtures. Run from a terminal with production config cache cleared:

```bash
php artisan config:clear
DB_CONNECTION=sqlite DB_DATABASE=:memory: DB_URL= php artisan test
php artisan config:cache
php artisan view:cache
```

No PayFast/Yoco gateway code, SQL, or Laravel migrations are changed.
