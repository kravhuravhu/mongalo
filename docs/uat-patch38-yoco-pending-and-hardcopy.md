# Patch 38: Yoco pending checkout reconciliation and hardcopy UI

## Root cause and scope

The current Yoco browser return only redirects to /payment/success without querying Yoco.
If the signed webhook is not delivered, the order stays pending although the buyer may
have completed checkout. The prior test webhook used an ngrok URL, so confirm the
current registered webhook URL before enabling real traffic.

This patch does not initiate a new payment, edit gateway credentials, add SQL tables,
or modify PayFast. It treats a Yoco browser redirect as untrusted. Completion requires
a server-side GET of the Yoco checkout, matching checkout ID, Mongalo order number,
ZAR amount, `status=completed` and a nonempty `paymentId`.

## Immediate live diagnosis (safe, read-only)

From the staging Laravel project, with the configured test secret:

```bash
php artisan tinker --execute='
$o = App\Models\Order::where("order_number", "ORD-2026-TCQ6K2TU")->firstOrFail();
$g = app(App\Services\PaymentGateways\YocoGateway::class);
$c = $g->fetchCheckout((string) $o->transaction_id);
dump([
  "local_status" => $o->payment_status,
  "provider_status" => $c["status"] ?? "unavailable",
  "provider_verified" => is_array($c) && $g->belongsToOrder($c, $o)
    && ($c["id"] ?? null) === $o->transaction_id
    && ($c["status"] ?? null) === "completed"
    && !empty($c["paymentId"]),
]);
'
```

Do not share payment keys or raw provider responses. If Yoco says completed and
verified, the new return/status endpoint can safely mark the order paid. If Yoco
still says created/processing, wait for a real confirmation and do not mark Paid
manually. If unavailable, investigate API credentials/outbound HTTPS.

## Verify webhook subscription

The test webhook should target:
`https://staging.bloodwaterspirit.com/payment/yoco/webhook`

List subscriptions with a test secret key via Yoco Checkout API:

```bash
read -rsp 'Yoco test secret: ' YOCO_KEY; echo
curl -fsS -H "Authorization: Bearer $YOCO_KEY" https://payments.yoco.com/api/webhooks
unset YOCO_KEY
```

Confirm the `mode=test`, URL, and `payment.succeeded` event. If still on an
old ngrok URL, PATCH the existing subscription to the staging HTTPS URL,
retaining all payment and refund event types. Do not create duplicate webhooks
or rotate the `whsec_` secret without updating staging's environment.

## Apply and regression tests

```bash
git apply --check 38-yoco-confirmation-return-and-hardcopy-ui.patch
git apply 38-yoco-confirmation-return-and-hardcopy-ui.patch
php artisan config:clear
DB_CONNECTION=sqlite DB_DATABASE=:memory: DB_URL= php artisan test --filter=YocoWebhookTest
DB_CONNECTION=sqlite DB_DATABASE=:memory: DB_URL= php artisan test
php artisan view:cache
php artisan config:cache
git diff --check
```

## Browser QA

1. Confirm a Yoco test checkout through its hosted payment page. On return,
   the server verifies via Yoco before showing Paid. If API is still pending,
   the page remains Pending and offers a same-session 'Check payment status' POST.
2. Click the button after Yoco reports completed. Verify one paid transition and
   at most one customer confirmation; repeated webhook/return attempts must not
   duplicate notifications.
3. Test an uncompleted and an amount-mismatched checkout. Neither may be marked Paid.
4. Test from a different browser/session. A caller cannot manually recheck somebody
   else's order.
5. Hardcopy-only pending page shows a shipping-on-hold message, no disabled download.
   Admin hardcopy-only order must not show download tokens or refresh/revoke actions.
6. Mixed and digital orders still show item download links after provider-confirmed
   payment; legacy digital-only orders retain their legacy token controls.
7. Verify staging's actual Yoco webhook URL and that it is reachable by Yoco.

If a customer has already been charged but the DB remains pending, verify directly
with the provider and do not submit a second payment.
