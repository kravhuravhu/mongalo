# Patch 27: Customer-selected payment gateways

Apply on top of Patch 26, before committing that patch. No SQL or migrations.

## Behavior

- Paid single-book purchases and paid or mixed carts offer every currently enabled gateway: PayFast and Yoco.
- Both available: neither preselected. User must choose before checkout.
- Only one available: it is selected automatically; the backend also accepts an absent choice.
- Neither available: paid checkout is disabled, with an explanatory message. Free-only carts can still be submitted.
- Disabled, fabricated, or missing choices (when two are available) are rejected by the server before creating an order.
- A checkout is tied to the selected provider in `orders.payment_method`. Existing PayFast or Yoco payment and webhook verification paths remain unchanged.
- Payment retries remain bound to the provider recorded on the original order; they do not let a buyer switch providers after starting an order.

## Manual staging verification

1. Configure PayFast and Yoco, with both explicitly enabled and test/sandbox credentials. Confirm that both choices show up in the single-book and multi-book forms.
2. Submit each provider from the single-book and cart flow. Verify `payment_method`, checkout URL, and pending order before processing a test payment.
3. Uncheck the radio selection using browser dev tools or send no gateway field. The server must reject paid checkout with HTTP 422 when both gateways are available.
4. Disable PayFast with `PAYFAST_ACTIVE=false`, clear Laravel config caches, reload `/books`. Confirm only Yoco is shown and PayFast submissions are rejected.
5. Disable Yoco too. Confirm a free-only cart still submits but paid checkout is blocked.
6. Confirm failed, duplicate, and late webhooks never release books until authenticated and verified. Confirm `php artisan test` passes.

## Security and operations

- Do not display a provider when its availability check says it is disabled or not configured. PayFast relies on its existing availability implementation; verify PayFast merchant credentials as part of staging.
- Do not present PayFast as a customer option if there is credible evidence its merchant credentials are compromised. Set `PAYFAST_ACTIVE=false` in that case.
- Yoco remains opt-in until HTTPS and test webhook verification are complete.
- This patch does not change gateway code, payment verification, card processing, fees, or settlement.
