const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const path = require('node:path');

const source = fs.readFileSync(path.resolve(__dirname, '../../public/js/v160/cart-draft.js'), 'utf8');

function harness() {
    const stored = new Map();
    const tab = new Map();
    const localStorage = {
        getItem: (key) => stored.get(key) ?? null,
        setItem: (key, value) => stored.set(key, value),
        removeItem: (key) => stored.delete(key),
    };
    const sessionStorage = {
        getItem: (key) => tab.get(key) ?? null,
        setItem: (key, value) => tab.set(key, value),
        removeItem: (key) => tab.delete(key),
    };
    const nodes = Object.fromEntries(['cartDraftRecovery', 'cartDraftRestore', 'cartDraftDiscard', 'cartDraftMessage'].map((id) => [id, {
        hidden: true, disabled: false, textContent: '', handlers: {},
        addEventListener(event, callback) { this.handlers[event] = callback; },
    }]));
    let cart = { items: [] };
    let confirm = true;
    let posts = [];
    const window = { localStorage, sessionStorage, confirm: () => confirm };
    const document = { getElementById: (id) => nodes[id] ?? null };
    const context = {
        window, document, console, Date, Set, Map, Number, JSON,
        fetch: async (_url, params) => {
            const item = JSON.parse(params.body);
            posts.push(item);
            const key = item.book_id + ':' + item.edition;
            if (!cart.items.some((x) => x.key === key)) {
                cart.items.push({ ...item, key });
            }
            return { ok: true, json: async () => ({ success: true }) };
        },
    };
    vm.runInNewContext(source, context);
    const draft = window.MongaloCartDraft.create(
        { dataset: { cartAddUrl: '/cart/add' } },
        () => 'csrf-in-current-session',
        async () => ({ success: true, cart }),
    );
    return {
        stored, tab, nodes, draft,
        setCart: (value) => { cart = value; },
        setConfirm: (value) => { confirm = value; },
        posts: () => posts,
        restore: () => nodes.cartDraftRestore.handlers.click(),
    };
}

test('draft holds only validated book selections, not personal or payment data', () => {
    const h = harness();
    h.draft.changed({ items: [{ book_id: 3, edition: 'hardcopy', quantity: 2,
        key: '3:hardcopy', buyer_email: 'private@example.test', order_number: 'ORD-SECRET', unit_price: 150 }] });
    const raw = h.stored.get('mongalo_cart_draft_v1');
    const parsed = JSON.parse(raw);
    assert.deepEqual(Object.keys(parsed).sort(), ['expires_at', 'items', 'version']);
    assert.deepEqual(Object.keys(parsed.items[0]).sort(), ['book_id', 'edition', 'quantity']);
    assert.equal(raw.includes('private@example.test'), false);
    assert.equal(raw.includes('ORD-SECRET'), false);
    h.draft.fetched({ items: [] });
    assert.equal(h.stored.has('mongalo_cart_draft_v1'), true, 'empty session never erases saved draft');
    assert.equal(h.nodes.cartDraftRecovery.hidden, false);
});

test('restoration adds only missing books and is safe when clicked twice', async () => {
    const h = harness();
    h.draft.changed({ items: [
        { book_id: 3, edition: 'digital', quantity: 1 },
        { book_id: 5, edition: 'hardcopy', quantity: 2 },
    ] });
    h.setCart({ items: [{ book_id: 3, edition: 'digital', quantity: 1, key: '3:digital' }] });
    h.draft.fetched({ items: [{ book_id: 3, edition: 'digital', quantity: 1, key: '3:digital' }] });
    await h.restore();
    await h.restore();
    assert.equal(h.posts().length, 1);
    assert.equal(h.posts()[0].book_id, 5);
    assert.equal(h.posts()[0].quantity, 2);
});

test('saved draft is cleared on completed free request, but pending checkout is not', () => {
    const h = harness();
    h.draft.changed({ items: [{ book_id: 3, edition: 'digital', quantity: 1 }] });
    h.draft.checkout({ success: true, free: false, order_number: 'ORD-EXAMPLE' });
    assert.equal(h.stored.has('mongalo_cart_draft_v1'), true);
    assert.equal(h.tab.get('mongalo_checkout_ref_v1'), 'ORD-EXAMPLE');
    h.draft.checkout({ success: true, free: true });
    assert.equal(h.stored.has('mongalo_cart_draft_v1'), false);
    assert.equal(h.tab.has('mongalo_checkout_ref_v1'), false);
});

test('expired browser drafts are ignored and cannot be restored', async () => {
    const h = harness();
    h.stored.set('mongalo_cart_draft_v1', JSON.stringify({
        version: 1, expires_at: Date.now() - 1000,
        items: [{ book_id: 3, edition: 'digital', quantity: 1 }],
    }));
    h.draft.fetched({ items: [] });
    assert.equal(h.nodes.cartDraftRecovery.hidden, true);
    await h.restore();
    assert.equal(h.posts().length, 0);
});

test('a saved draft accepts thirty hardcopies but rejects quantity above thirty', () => {
    const h = harness();
    h.draft.changed({ items: [
        { book_id: 2, edition: 'hardcopy', quantity: 30 },
        { book_id: 3, edition: 'hardcopy', quantity: 31 },
    ] });
    const draft = JSON.parse(h.stored.get('mongalo_cart_draft_v1'));
    assert.equal(draft.items.length, 1);
    assert.equal(draft.items[0].quantity, 30);
});

test('completed digital resend does not restore that item from the saved draft', () => {
    const h = harness();
    h.draft.changed({ items: [
        { book_id: 2, edition: 'digital', quantity: 1 },
        { book_id: 3, edition: 'hardcopy', quantity: 2 },
    ] });
    h.draft.changed({ items: [
        { book_id: 3, edition: 'hardcopy', quantity: 2 },
    ] }, '2:digital');
    const draft = JSON.parse(h.stored.get('mongalo_cart_draft_v1'));
    assert.equal(draft.items.length, 1);
    assert.equal(draft.items[0].book_id, 3);
});
