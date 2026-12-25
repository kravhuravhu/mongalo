# Patch 32: Refund status safety gate

## Why this change is necessary

The existing Admin > Order detail dropdown treated selecting **Refunded** as if
money had been returned. It never called or verified either payment provider.
A transaction reference on its own is proof of neither a refund nor a refund
amount. This was reported by QA.

## Interim safe behavior

- Admin cannot mark an order `refunded` via the order status form or by forging a
  PUT request. HTTP/AJAX clients receive 422; the order stays at its current status.
- Existing historical `refunded` records remain visible but the generic admin
  form cannot reverse them. Reconcile those records against the provider.
- Unrelated status operations remain intact. This is not a provider refund API.
- PayFast and Yoco gateway implementations are untouched.
- There are no schema changes or database migrations.

## Correct operational workflow

1. Identify the original gateway and its transaction ID using the order record.
2. Open that gateway's authenticated merchant portal.
3. Confirm the original captured amount, currency, customer, and gateway
   transaction match the order, then initiate the refund in the provider portal.
4. Obtain provider confirmation of the refund's final state, not just a pending
   request or a customer return URL. Record the reference in your restricted
   financial/audit system and reconcile settlement and bank movement.
5. Do not select `refunded` in Mongalo. The application cannot yet verify or
   persist provider refund evidence, so leave the existing payment status in
   place until a separately tested provider-verified reconciliation path exists.
6. Escalate shipments or collections that are already underway. Do not treat
   an in-progress refund as justification to release products or downloads.

## QA retest

- On a paid order with a transaction ID, try PUT payment_status=refunded:
  status must not change; AJAX returns 422.
- On a historically refunded order, try PUT payment_status=paid:
  status must not change; AJAX returns 422.
- Confirm Refund is absent from the editable dropdown; historical refunded
  status is displayed read-only.
- Confirm a pending -> failed update still works.
- Test payment processing callbacks separately. No refund request, money
  movement, provider refund verification, customer email, or gateway API is
  performed by this patch.

## Residual risk / follow-on

This intentionally stops falsely claiming a completed refund, but does **not**
solve provider reconciliation. Implement a separate flow that authenticates
with the provider, checks the original payment ID, refund ID, ZAR amount,
final refund state, idempotency, and audit trail before recording `refunded`.
Without that evidence, no automatic or manual status change is safe.
