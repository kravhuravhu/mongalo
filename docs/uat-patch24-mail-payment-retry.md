# Patch 24 staging checks: mail transport and pending-order retry

## Admin registration email

1. On staging run `php artisan admin:mail-check`. It only reports presence/format of the admin recipient, sender, and delivery driver, not actual email addresses or credentials.
2. If the check reports invalid configuration, verify `ADMIN_EMAIL`, `MAIL_FROM_ADDRESS`, `MAIL_MAILER`, the mail provider's approved sender domain, and any sandbox/test-recipient restrictions. Clear config cache after editing staging settings.
3. Register one fresh free-event attendee. Confirm one booking is saved, attendee confirmation is accepted, and admin notification is accepted in Admin > Settings > Notifications. Then verify both test inboxes.
4. If the admin alert fails again, inspect your provider console for the timestamp of that message. The application log now has failure class, numeric provider code if supplied by the exception, recipient/sender validation booleans, and mail driver. This is safe operational metadata, not the provider's raw error body.
5. Do not retry the attendee registration to resend only the admin alert: a new POST may produce a duplicate booking. Do not assume that mail transport acceptance means inbox delivery.

## Cancelled sandbox checkout

1. In one browser session, submit a cart containing multiple paid/free items (record each title and quantity) to sandbox Payfast.
2. Cancel payment. The failure page should list every item and show "Retry payment for this order" for a still-pending Payfast order.
3. Retry: the same original order number and amount should appear in checkout. No new order should be created. All items, including free items, must remain attached to that order. The cart itself is not restored for editing.
4. Open the retry URL in a fresh browser session or private tab. It must return 403. A paid order must not start another payment.
5. If the gateway payment was actually completed despite the customer cancellation, the system must defer to the verified payment state. Do not mark an order failed merely because a customer clicked Cancel.
6. Test gateway-unavailable checkout: the cart should stay intact, and no new order should be saved.

The Payfast gateway implementation and branding templates are unchanged. There are no SQL or migration changes.
