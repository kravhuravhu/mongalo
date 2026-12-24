PATCH 25 - EDITABLE CART AFTER A CANCELLED CHECKOUT

Expected behavior:
1. A paid checkout retains the browser cart until the payment is confirmed. Return to the
   Books page after cancelling; the items and quantities should still be there.
2. The cancellation page has two distinct actions:
   - Retry payment: same order and original items, no new order.
   - Edit cart / Add more books: merge original items into the current session cart,
     open the Books cart and prefill contact / shipping / collection fields.
3. An edited cart is repriced using currently available books and delivery settings. A
   new checkout creates a new order. The original pending order must NOT be modified.
4. A confirmed successful payment clears the original cart only if it was not edited
   in the meantime. Subsequent cart edits must remain in the session.
5. A previously completed (paid) order must never be restored for checkout.

IMPORTANT FINANCIAL CAVEAT:
A gateway cancellation redirect alone does not prove that no money was charged.
The earlier order may remain pending and could settle later via a delayed webhook.
Before paying for an edited cart, customers should confirm they were not charged.
Staff must reconcile any outstanding older payment before dispatching or refunding.
No code in this patch changes payment statuses based on a client redirect.

RETEST:
- Cancel checkout with paid + free books; go Home, then Books: cart remains populated.
- Click Edit cart / Add more books on cancellation: cart opens with old entries.
- Add one new book and change a quantity. Confirm the new total is server-calculated.
- Confirm buyer name, email, phone and collection/delivery details are prefilled.
- Retry payment instead: the existing order reference remains unchanged.
- Complete a sandbox payment: original unmodified cart is cleared; edited cart is not.
- Repeat with a paid order arriving via delayed notification; avoid a duplicate charge.
- Try another browser session / paid order: restore must be rejected.

No Payfast gateway code or database schema changes.
