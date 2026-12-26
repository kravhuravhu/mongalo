# Patch 34: Expired-session cart recovery QA

## Scope

- Save selected book IDs, editions and quantities in browser localStorage for up to 48 hours.
- No names, emails, addresses, prices, order numbers, transaction IDs or tokens in localStorage.
- The existing POST /cart/add route rechecks book/edition availability and quantity; current prices are calculated on the server.
- This is a new editable cart, never a resumed/confirmed payment or a refund.
- No access to earlier orders is granted. The previous session-bound retry remains unchanged.
- Same origin/browser only; a different device, incognito session, cleared site data or changed ngrok domain has no saved draft.

## Staging retest

1. Using one browser, add a paid digital book, a free printed resource and a free digital item. Record all quantities. Do not complete checkout.
2. Expire the Laravel session (use a test session/cookie; do not clear all browser site storage), reload /books, and open the cart. The cart should be empty, with a **Saved book selections found** panel.
3. Click **Restore saved items** and accept the explicit earlier-payment warning. Confirm items return at current prices; enter buyer details again. The old order must not be modified.
4. Click Restore again or reload: quantities should never double. If a new session already contains another book, restore should preserve it and merge only missing saved items.
5. Remove an item, change quantities and confirm local draft follows the latest selection. **Discard saved items** should remove the browser draft, not delete the live session cart.
6. Make a free-only request and confirm its draft disappears after successful checkout. For a paid checkout, confirm the draft remains while payment is pending and clears only if the matching order reaches Paid in the same tab.
7. Remove an existing book or disable its edition, then restore: the server rejects that item and the interface notes unavailable items. No forged price or buyer field may be accepted from the draft.
8. Confirm browser storage contains only `version`, `expires_at`, `items`; each item has only `book_id`, `edition`, `quantity`.
9. Confirm a fresh/private browser cannot recover the old order by guessing its public order number. Existing /cart/restore/{order} remains session protected.
10. Run `node --test tests/js/cart-draft.test.cjs` and the isolated Laravel tests.

## Payment safety and limits

Drafts cannot tell whether the old order was charged. Users must check their bank or the signed customer order status link before paying again. The feature never auto-submits an order, contacts a gateway or calls a provider refund API.

No SQL, migrations or changes to payment gateway implementations.
