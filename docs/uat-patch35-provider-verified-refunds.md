# Patch 35: Provider-verified refund reconciliation (staging first)

## Safety and scope

- This patch **never creates or initiates a refund**, including when `--apply` is passed.
- It does not change PayFast or Yoco gateway implementations, URLs, credentials, or payment initiation.
- The generic Admin payment status dropdown remains unable to mark a refund.
- Only fully reconciled refunds change an order to `refunded`; partial refunds are tracked without changing `paid` to `refunded`.
- Historical `refunded` statuses without provider evidence remain visibly labeled as unverified records.
- The new evidence ledger stores no customer details, raw webhook bodies, API secrets, or card data.
- This patch uses **standalone SQL**, not a Laravel migration. Back up staging before running it.

## Deployment order

1. Apply the patch and run the complete Laravel suite on isolated SQLite `:memory:` before any database changes.
2. Back up the staging DB. Review and apply `database/sql/35_refund_reconciliations.sql` to the staging DB **only**.
3. Set `REFUND_RECONCILIATION_ENABLED=true` on staging and rebuild the config cache.
4. For Yoco, register/modify the *existing* signed webhook subscription to include `payment.succeeded`, `refund.succeeded` and `refund.failed` (not only refund events). Yoco's PATCH `/api/webhooks/{subscriptionId}` **replaces** the event list, and keeps the URL and signing secret. Do not paste keys in logs or chat. See https://developer.yoco.com/api-reference/checkout-api/webhooks/update-webhook.
5. Keep the webhook URL identical to `/payment/yoco/webhook` and the signing secret rotated/current.
6. For PayFast, configure your actual merchant credentials separately. `PAYFAST_ACTIVE=false` does not prevent this standalone **read-only** refund check; no payment is initiated.
7. Complete the cases below. Enable on production only when staging has passed and provider credentials / records are ready.

## Yoco test cases

- A signed `refund.succeeded` event with the right checkout ID, mode, currency and full amount must record one evidence row and mark a paid order `refunded`.
- Re-delivering the same event must not double count or create a second evidence row.
- A valid signed **partial** event must preserve order status `paid`, show the verified partial amount in Admin, and not revoke the full order.
- Additional distinct succeeded refunds aggregating to the whole amount should mark refunded.
- Unsigned events, wrong environment/currency, mismatched checkout/amount, failed refund events, and missing evidence table must never change order status.
- An Admin attempt to forge `payment_status=refunded` must still fail with 422.
- Test refund webhooks using the **provider's test environment** where supported; never improvise real money transfers for QA.

## PayFast: read-only CLI

The PayFast API documents `GET /process/query/{pf_payment_id}` and `GET /refunds/{pf_payment_id}`. These requests require merchant-id, passphrase-derived signature, version, and timestamp. Sandbox requests include `testing=true` **excluded from the signature**. The command performs **GET requests only**.

Preview one order (no database changes):

```bash
php artisan refunds:reconcile-payfast ORD-YOUR-EXISTING-ORDER
```

Only after separately confirming the provider has actually refunded the customer, reconcile the verified history:

```bash
php artisan refunds:reconcile-payfast ORD-YOUR-EXISTING-ORDER --apply
```

The `--apply` option records **provider-verified refund evidence** and sets a fully refunded order to `refunded`; it never instructs the provider to move money. If the original payment ID, merchant account, order number or amount do not match, the command refuses to change state. Unknown or differently formatted responses also fail closed. Partial cumulative snapshots are recorded but do not change the order to `refunded`.

Official PayFast API documentation: https://developers.payfast.co.za/api

## Required post-deployment checks

1. Verify the table exists and has indexes / foreign key, without exposing personal data.
2. Check the Admin order page distinguishes provider-verified refunds from pre-existing historical refund records.
3. Confirm refunded paid digital orders have download access disabled by existing rules.
4. Recheck previously fulfilled/shipped orders manually; refund recording does not undo shipment or collection.
5. Review partial refund handling before enabling refunds for mixed/physical orders. A partial refund is a financial adjustment, not necessarily a fulfillment cancellation.
6. Ensure Yoco event deliveries are only from the registered HTTPS endpoint and the test/live signing secrets never mix.
7. Leave production `REFUND_RECONCILIATION_ENABLED=false` until provider refunds and SQL have passed staging QA.

## Known limitations

- This workflow **reconciles**, but does not execute, provider refunds.
- PayFast reconciliation is manual via CLI, not an unattended scheduled job. The read-only GET responses must be tested with actual merchant credentials on staging before production use.
- Yoco refund events are passive: they require correct webhook event subscriptions and a valid signing secret.
- Historic refunded orders are not automatically backfilled with invented provider evidence.
- No separate payment state for a *partial* refund is introduced; the Admin order view shows verified partial amount while status remains `paid`.
- A provider may accept a refund request before the bank credits the customer. A provider-verified succeeded status is not a guarantee of funds already visible to the buyer.
