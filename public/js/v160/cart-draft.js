/* Same-browser cart draft recovery. Stores selections only, never order/customer data. */
(function () {
    'use strict';

    const DRAFT_KEY = 'mongalo_cart_draft_v1';
    const CHECKOUT_KEY = 'mongalo_checkout_ref_v1';
    const MAX_AGE = 48 * 60 * 60 * 1000;
    const MAX_ITEMS = 40;

    function selection(item) {
        const bookId = Number(item && item.book_id);
        const edition = item && item.edition;
        const quantity = edition === 'digital' ? 1 : Number(item && item.quantity);
        if (!Number.isSafeInteger(bookId) || bookId < 1
            || !['digital', 'hardcopy'].includes(edition)
            || !Number.isInteger(quantity) || quantity < 1 || quantity > 20) return null;
        return { book_id: bookId, edition: edition, quantity: quantity, key: bookId + ':' + edition };
    }

    function selections(cart) {
        if (!cart || !Array.isArray(cart.items)) return [];
        return cart.items.slice(0, MAX_ITEMS).map(selection).filter(Boolean);
    }

    function readDraft() {
        try {
            const draft = JSON.parse(window.localStorage.getItem(DRAFT_KEY) || 'null');
            const now = Date.now();
            if (!draft || draft.version !== 1 || !Array.isArray(draft.items)
                || draft.items.length > MAX_ITEMS || !Number.isFinite(draft.expires_at)
                || draft.expires_at <= now || draft.expires_at > now + MAX_AGE + 60000) {
                window.localStorage.removeItem(DRAFT_KEY);
                return [];
            }
            const items = draft.items.map(selection).filter(Boolean);
            if (items.length !== draft.items.length) {
                window.localStorage.removeItem(DRAFT_KEY);
                return [];
            }
            return items;
        } catch (_error) {
            return [];
        }
    }

    function writeDraft(items) {
        try {
            if (!items.length) {
                window.localStorage.removeItem(DRAFT_KEY);
                return;
            }
            window.localStorage.setItem(DRAFT_KEY, JSON.stringify({
                version: 1,
                expires_at: Date.now() + MAX_AGE,
                items: items.slice(0, MAX_ITEMS).map(function (item) {
                    return { book_id: item.book_id, edition: item.edition, quantity: item.quantity };
                }),
            }));
        } catch (_error) {
            // Browsers can disable storage; the normal session cart still works.
        }
    }

    function clearDraft() {
        try { window.localStorage.removeItem(DRAFT_KEY); } catch (_error) {}
    }

    function create(root, csrfToken, refreshCart) {
        const panel = document.getElementById('cartDraftRecovery');
        const restoreButton = document.getElementById('cartDraftRestore');
        const discardButton = document.getElementById('cartDraftDiscard');
        const feedback = document.getElementById('cartDraftMessage');
        let current = { items: [] };
        let restoring = false;

        function missingSelections() {
            const existing = new Set(selections(current).map(function (item) { return item.key; }));
            return readDraft().filter(function (item) { return !existing.has(item.key); });
        }

        function updateNotice(cart) {
            current = cart;
            if (panel) panel.hidden = missingSelections().length === 0;
        }

        function fetched(cart) {
            // Never replace a saved draft with an empty cart from an expired session.
            if (!readDraft().length && selections(cart).length) writeDraft(selections(cart));
            updateNotice(cart);
        }

        function changed(cart, removedKey) {
            // Preserve a draft's missing items when a new session adds another book.
            const map = new Map(readDraft().map(function (item) { return [item.key, item]; }));
            const fresh = selections(cart);
            if (removedKey && !fresh.some(function (item) { return item.key === removedKey; })) {
                map.delete(removedKey);
            }
            fresh.forEach(function (item) { map.set(item.key, item); });
            writeDraft(Array.from(map.values()));
            updateNotice(cart);
        }

        function checkout(data) {
            if (!data || !data.success) return;
            if (data.free) {
                clearDraft();
                try { window.sessionStorage.removeItem(CHECKOUT_KEY); } catch (_error) {}
            } else if (typeof data.order_number === 'string') {
                // The order reference stays in TAB sessionStorage, not persistent localStorage.
                try { window.sessionStorage.setItem(CHECKOUT_KEY, data.order_number); } catch (_error) {}
            }
        }

        if (discardButton) {
            discardButton.addEventListener('click', function () {
                clearDraft();
                if (feedback) feedback.textContent = '';
                updateNotice(current);
            });
        }

        if (restoreButton) {
            restoreButton.addEventListener('click', async function () {
                if (restoring) return;
                const draft = readDraft();
                if (!draft.length) { updateNotice(current); return; }
                const warning = 'Restoring saved book selections creates a new editable cart, NOT a retry of the old order. If an earlier payment may have succeeded, check it before making another payment. Continue?';
                if (!window.confirm(warning)) return;
                restoring = true;
                restoreButton.disabled = true;
                if (feedback) feedback.textContent = 'Checking saved books...';
                try {
                    // Always refresh first. Partial or repeated restorations must not add duplicates.
                    const before = await refreshCart();
                    if (!before || !before.success || !before.cart) throw new Error('Cart unavailable');
                    const existing = new Set(selections(before.cart).map(function (item) { return item.key; }));
                    let unavailable = 0;
                    for (const item of draft) {
                        if (existing.has(item.key)) continue;
                        const response = await fetch(root.dataset.cartAddUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': csrfToken(),
                                'Accept': 'application/json',
                            },
                            body: JSON.stringify({
                                book_id: item.book_id, edition: item.edition, quantity: item.quantity,
                            }),
                        });
                        const result = await response.json();
                        if (response.ok && result.success) existing.add(item.key);
                        else unavailable++;
                    }
                    const after = await refreshCart();
                    if (!after || !after.success || !after.cart) throw new Error('Cart unavailable');
                    // Restore is explicit: keep only what the server actually accepted.
                    writeDraft(selections(after.cart));
                    updateNotice(after.cart);
                    if (feedback) feedback.textContent = unavailable
                        ? 'Some saved books are no longer available. Review your cart before checking out.'
                        : 'Saved items restored. Check quantities and current prices before checkout.';
                } catch (_error) {
                    if (feedback) feedback.textContent = 'Could not restore the full cart. Check your connection and try again. No payment was made.';
                } finally {
                    restoring = false;
                    restoreButton.disabled = false;
                }
            });
        }

        return { fetched: fetched, changed: changed, checkout: checkout };
    }

    window.MongaloCartDraft = { create: create };
})();
