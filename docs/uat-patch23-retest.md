# Patch 23 - UAT regression checks

Use test accounts and fresh attendee emails. Do not retry a successful booking to diagnose an email failure.

## 1. Registration verification (report page 2)

- Open an upcoming event; submit a new attendee after completing Cloudflare verification.
- Click "Not you? Register someone else" and submit a different attendee without refreshing the page.
- Confirm one unique registration ID and exactly one occupied seat per successful submission.
- Trigger a validation error, then complete a newly presented Turnstile challenge and retry.
- Double-click Submit. Only one request should run at a time.

## 2. Admin event notification (report page 3)

- Confirm the booking exists independently of mail delivery.
- Compare event_confirmation and admin_event_registration in notification attempts.
- If only the Admin alert failed with UnexpectedResponseException, check staging config('app.admin_email'),
  the mail provider delivery/rejection logs and recipient validation; the exception class alone is insufficient.
- Do not resend the attendee confirmation unnecessarily or duplicate the booking.
- A valid provider response and both actual inbox deliveries are required before closing this item.

## 3. Overdue shipments (report page 4)

- Open the dashboard Shipments waiting 48h+ card.
- The Orders screen should activate the Overdue 48h+ filter and show only paid hardcopy orders
  awaiting shipment/address created 48 or more hours ago.
- Compare exact order IDs, not just displayed totals; time elapsing during testing can change counts.

## 4. Recurring event dates (report page 5)

- In Admin > Events > Upcoming, confirm the next future occurrence is shown, not the series start.
- Compare the next session active seat count with Admin > Events > Registrations > that occurrence.
- Confirm the series registration total is labeled separately and excludes nothing (historical total).
- Add one booking for a later date; the next session seat count should remain unchanged.

## 5. Cancelled-payment details (report pages 6 and 7)

- Cancel a test mixed-cart checkout and confirm the page lists every title and quantity.
- The action is now accurately labeled Return to Books; it does not restore a saved cart.
- True cart restoration remains a separate checkout feature requiring price and availability revalidation.

## 6. Collection payment state (report page 8)

- Find a pending or cancelled checkout's free items in Admin > Free Collections.
- The row should explicitly say Payment unresolved, not Awaiting batch.
- The order cannot be selected/sent, and cannot inflate the eligible pending counter.
- Gateway reconciliation and safe cancellation status updates are NOT implemented in this patch.

## Deployment

Run `php artisan test`, `php artisan view:cache`, `php artisan view:clear`, and `git diff --check`.
This patch does not change Payfast, email delivery configuration, SQL, or Laravel migrations.
