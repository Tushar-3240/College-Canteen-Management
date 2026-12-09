/**
 * CanteenQ — shopping cart (runs on every page).
 *
 * SYLLABUS — Experiment 1 (JavaScript calculator): quantities, subtotals,
 * item count and the bill total are all calculated here in JavaScript.
 *
 * The cart is saved in the browser's localStorage so it survives page
 * changes and refreshes:
 *   { canteenId: 3, canteenName: "Kaapi Kuteera",
 *     items: { "45": { id: 45, name: "Filter Coffee", price: 20, veg: 1, qty: 2 } } }
 *
 * Prices here are ONLY for display. When the order is placed, PHP looks up
 * every price again in MySQL and ignores anything the browser sends.
 */
(function () {
    const MAX_QTY = 20;

    /* ---------------- Storage ---------------- */
    function load() { return CQ.getCart(); }

    function save(cart) {
        if (Object.keys(cart.items).length === 0) {      // empty cart → forget the canteen too
            cart = { canteenId: null, canteenName: null, items: {} };
        }
        try { localStorage.setItem(CQ.CART_KEY, JSON.stringify(cart)); } catch (e) { /* storage full or blocked */ }
        document.dispatchEvent(new CustomEvent('cq:cart-changed', { detail: cart }));
    }

    /* ---------------- Calculator (Experiment 1) ---------------- */
    function totals(cart) {
        let count = 0, total = 0;
        for (const id in cart.items) {
            const line = cart.items[id];
            const subtotal = line.price * line.qty;      // price × quantity
            count += line.qty;
            total += subtotal;
        }
        return { count, total: Math.round(total * 100) / 100 };
    }

    function money(n) {
        return '₹' + (Number.isInteger(n) ? n : n.toFixed(2));
    }

    /* ---------------- Cart operations ---------------- */
    function add(item) {
        const cart = load();
        const qty = (cart.items[item.id]?.qty || 0) + 1;
        if (qty > MAX_QTY) { CQ.toast('You can order up to ' + MAX_QTY + ' of one item.', 'warning'); return; }
        cart.canteenId = item.canteenId;
        cart.canteenName = item.canteenName;
        cart.items[item.id] = { id: item.id, name: item.name, price: item.price, veg: item.veg, qty };
        save(cart);
        CQ.refreshCartBadge(true);
    }

    function changeQty(id, delta) {
        const cart = load();
        const line = cart.items[id];
        if (!line) return;
        const qty = line.qty + delta;
        if (qty > MAX_QTY) { CQ.toast('You can order up to ' + MAX_QTY + ' of one item.', 'warning'); return; }
        if (qty <= 0) delete cart.items[id];
        else line.qty = qty;
        save(cart);
        CQ.refreshCartBadge(delta > 0);
    }

    function remove(id) {
        const cart = load();
        delete cart.items[id];
        save(cart);
        CQ.refreshCartBadge();
    }

    function clear() {
        save({ canteenId: null, canteenName: null, items: {} });
        CQ.refreshCartBadge();
    }

    /** Replace the whole item list (used by "Reorder" and when the server corrects prices). */
    function replace(canteenId, canteenName, lines) {
        const cart = { canteenId, canteenName, items: {} };
        lines.forEach(l => { cart.items[l.id] = { id: l.id, name: l.name, price: l.price, veg: l.veg, qty: Math.min(l.qty, MAX_QTY) }; });
        save(cart);
        CQ.refreshCartBadge(true);
    }

    CQ.cart = { load, save, totals, money, add, changeQty, remove, clear, replace };

    /* ---------------- "Switch canteen?" dialog ---------------- */
    const dialog = document.getElementById('cartConflict');
    let pendingItem = null;

    function askToSwitch(item, currentName) {
        if (!dialog || typeof dialog.showModal !== 'function') {          // very old browser fallback
            if (confirm('Your cart has items from ' + currentName + '. Clear it and add from ' + item.canteenName + '?')) {
                clear(); add(item);
            }
            return;
        }
        pendingItem = item;
        dialog.querySelector('[data-conflict-from]').textContent = currentName;
        dialog.querySelector('[data-conflict-to]').textContent = item.canteenName;
        dialog.showModal();
    }

    if (dialog) {
        dialog.querySelector('[data-conflict-yes]').addEventListener('click', () => {
            dialog.close();
            if (pendingItem) { clear(); add(pendingItem); CQ.toast('Started a new cart from ' + pendingItem.canteenName, 'success'); }
            pendingItem = null;
        });
        dialog.querySelector('[data-conflict-no]').addEventListener('click', () => { dialog.close(); pendingItem = null; });
    }

    /* ---------------- ADD buttons and steppers on item cards ---------------- */

    /** Read an item's details from its data-* attributes. */
    function itemFrom(el) {
        const holder = el.closest('[data-canteen-id][data-canteen-name]');
        return {
            id: Number(el.dataset.id),
            name: el.dataset.name,
            price: Number(el.dataset.price),
            veg: Number(el.dataset.veg),
            canteenId: Number(el.dataset.canteenId || holder?.dataset.canteenId),
            canteenName: el.dataset.canteenName || holder?.dataset.canteenName
        };
    }

    /** Show "ADD" or "− 2 +" in each item's slot, depending on the cart. */
    function renderSlots() {
        const cart = load();
        document.querySelectorAll('[data-item]').forEach(el => {
            const slot = el.querySelector('[data-add-slot]');
            if (!slot || slot.querySelector('[disabled]')) return;     // sold out / closed: leave as is
            const qty = cart.items[el.dataset.id]?.qty || 0;
            if (qty > 0) {
                slot.innerHTML =
                    '<div class="stepper" role="group" aria-label="Quantity">' +
                    '<button type="button" data-dec aria-label="Remove one">−</button>' +
                    '<span aria-live="polite">' + qty + '</span>' +
                    '<button type="button" data-inc aria-label="Add one">+</button></div>';
            } else if (!slot.querySelector('[data-add]')) {
                slot.innerHTML = '<button type="button" class="add-btn" data-add>ADD</button>';
            }
        });
    }

    /** One click handler for every ADD / + / − button on the page. */
    document.addEventListener('click', e => {
        const btn = e.target.closest('[data-add], [data-inc], [data-dec]');
        if (!btn) return;
        const el = btn.closest('[data-item]');
        if (!el) return;
        const item = itemFrom(el);

        if (btn.matches('[data-dec]')) { changeQty(item.id, -1); return; }

        const cart = load();
        const count = totals(cart).count;
        if (count > 0 && cart.canteenId && cart.canteenId !== item.canteenId) {
            askToSwitch(item, cart.canteenName);               // rule: one canteen per cart
            return;
        }
        if (btn.matches('[data-inc]')) changeQty(item.id, +1);
        else add(item);
    });

    /* ---------------- Sticky "View cart" bar ---------------- */
    function renderBar() {
        const bar = document.getElementById('cartBar');
        if (!bar) return;
        const cart = load();
        const t = totals(cart);
        bar.hidden = t.count === 0;
        bar.querySelector('[data-bar-count]').textContent = t.count + (t.count === 1 ? ' item' : ' items');
        bar.querySelector('[data-bar-total]').textContent = money(t.total);
        bar.querySelector('[data-bar-from]').textContent = cart.canteenName ? ' · from ' + cart.canteenName : '';
        document.body.classList.toggle('has-cart-bar', t.count > 0);
    }

    document.addEventListener('cq:cart-changed', () => { renderSlots(); renderBar(); });
    window.addEventListener('storage', e => { if (e.key === CQ.CART_KEY) { renderSlots(); renderBar(); } });
    renderSlots();
    renderBar();
})();
