/**
 * Cart page — draws the cart from localStorage, then asks the server for the
 * real prices and availability (api/validate_cart.php) using fetch() (AJAX).
 */
(function () {
    const $ = id => document.getElementById(id);
    const loading = $('cartLoading'), empty = $('cartEmpty'), full = $('cartFull');
    const linesEl = $('cartLines'), problemsEl = $('cartProblems');
    const toCheckout = $('toCheckout');
    let serverState = null;          // last answer from the server
    let timer = null;

    /** Draw the cart lines and the bill (Experiment 1: JavaScript calculations). */
    function render() {
        const cart = CQ.cart.load();
        const ids = Object.keys(cart.items);
        loading.hidden = true;
        empty.hidden = ids.length > 0;
        full.hidden = ids.length === 0;
        if (!ids.length) return;

        const unavailable = new Set((serverState?.lines || []).filter(l => !l.available).map(l => String(l.id)));
        const images = {};
        (serverState?.lines || []).forEach(l => { images[l.id] = l.image; });

        linesEl.innerHTML = ids.map(id => {
            const line = cart.items[id];
            const subtotal = line.price * line.qty;                         // price × quantity
            const bad = unavailable.has(String(id));
            return `
            <li class="cart-line${bad ? ' is-bad' : ''}" data-item data-id="${line.id}" data-name="${CQ.esc(line.name)}"
                data-price="${line.price}" data-veg="${line.veg}"
                data-canteen-id="${cart.canteenId}" data-canteen-name="${CQ.esc(cart.canteenName)}">
                <span class="veg-mark${line.veg ? '' : ' veg-mark--non'}"></span>
                <div class="cart-line-name">
                    <strong>${CQ.esc(line.name)}</strong>
                    <small>${CQ.cart.money(line.price)} each</small>
                    ${bad ? '<em>Sold out — please remove it</em>' : ''}
                </div>
                <div class="add-slot" data-add-slot>
                    <div class="stepper"><button type="button" data-dec aria-label="Remove one">−</button><span>${line.qty}</span><button type="button" data-inc aria-label="Add one">+</button></div>
                </div>
                <span class="cart-line-sub">${CQ.cart.money(subtotal)}</span>
                <button type="button" class="cart-line-remove" data-remove="${line.id}" aria-label="Remove ${CQ.esc(line.name)}">
                    <svg class="icon"><use href="#i-x"/></svg>
                </button>
            </li>`;
        }).join('');

        const t = CQ.cart.totals(cart);
        $('billCount').textContent = t.count;
        $('billItems').textContent = CQ.cart.money(t.total);
        $('billTotal').textContent = CQ.cart.money(t.total);

        // Canteen header
        $('cartCanteenName').textContent = cart.canteenName || '';
        $('cartCanteen').href = CQ.url('menu.php?id=' + cart.canteenId);
        $('addMore').href = CQ.url('menu.php?id=' + cart.canteenId);
        if (serverState?.canteen) {
            $('cartCanteenImg').src = serverState.canteen.image;
            $('cartCanteenWait').textContent = serverState.canteen.is_open
                ? 'Ready in about ' + serverState.canteen.wait + ' min · ' + serverState.canteen.crowd.label + ' crowd'
                : 'Closed now';
        }

        // Problems from the server block checkout until fixed.
        const problems = serverState?.problems || [];
        problemsEl.innerHTML = problems.map(p => `<div class="notice notice--error">${CQ.esc(p.message)}</div>`).join('');
        if (toCheckout) {
            const blocked = !serverState || problems.length > 0;
            toCheckout.classList.toggle('is-disabled', blocked);
            toCheckout.setAttribute('aria-disabled', blocked ? 'true' : 'false');
        }
    }

    /** Ask the server for real prices; fix the local cart if anything changed. */
    async function validate() {
        const cart = CQ.cart.load();
        const items = Object.values(cart.items).map(l => ({ id: l.id, qty: l.qty }));
        if (!items.length) { serverState = null; render(); return; }
        try {
            const res = await fetch(CQ.url('api/validate_cart.php'), {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ items })
            });
            const data = await res.json();
            if (!data.ok) { CQ.toast(data.error, 'error'); return; }
            serverState = data;

            // Drop items that no longer exist; update names/prices that changed.
            let changed = false;
            const known = new Set(data.lines.map(l => String(l.id)));
            for (const id in cart.items) {
                if (!known.has(id)) { delete cart.items[id]; changed = true; }
            }
            data.lines.forEach(l => {
                const local = cart.items[l.id];
                if (local && (local.price !== l.price || local.name !== l.name)) {
                    local.price = l.price; local.name = l.name; changed = true;
                }
            });
            if (changed) {
                CQ.toast('Some prices or items changed — your cart has been updated.', 'warning');
                CQ.cart.save(cart);          // triggers cq:cart-changed → render()
                return;
            }
            render();
        } catch (err) {
            CQ.toast('Could not check your cart. Check your connection and try again.', 'error');
            render();
        }
    }

    document.addEventListener('click', e => {
        const rm = e.target.closest('[data-remove]');
        if (rm) CQ.cart.remove(rm.dataset.remove);
        if (e.target.closest('#clearCart') && confirm('Remove all items from your cart?')) CQ.cart.clear();
        if (e.target.closest('#toCheckout.is-disabled')) {
            e.preventDefault();
            CQ.toast('Please fix the items marked in red before checking out.', 'error');
        }
    });

    // Re-draw instantly on every change, re-check with the server shortly after.
    document.addEventListener('cq:cart-changed', () => {
        render();
        clearTimeout(timer);
        timer = setTimeout(validate, 350);
    });

    validate();
})();
