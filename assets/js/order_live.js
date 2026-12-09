/**
 * Order pages (confirmation, tracking, My Orders):
 *  - AJAX polling of api/order_status.php to update each order without reloading
 *  - big alert when an order becomes "Ready for Pickup"
 *  - cancel button with a live countdown (5-minute window)
 *  - reorder button
 */
(function () {
    const tickets = Array.from(document.querySelectorAll('[data-order]'));
    if (!tickets.length) return;

    const POLL_MS = 10000;
    const STEPS = ['Placed', 'Accepted', 'Preparing', 'Ready for Pickup', 'Completed'];
    const MESSAGES = {
        'Placed': 'Order sent — waiting for the canteen to accept it.',
        'Accepted': 'The canteen has accepted your order.',
        'Preparing': 'Your food is being prepared.',
        'Ready for Pickup': 'Your order is ready! Show your token at the counter.',
        'Completed': 'Picked up. Enjoy your meal!',
        'Cancelled': 'This order was cancelled.'
    };
    const cls = s => s.toLowerCase().replace(/ /g, '-');

    /** Update one ticket on the page to a new status. */
    function applyStatus(ticket, order) {
        const old = ticket.dataset.status;
        ticket.dataset.cancelLeft = order.cancel_left;
        if (old === order.status) return;

        ticket.dataset.status = order.status;
        ticket.className = ticket.className.replace(/state--[\w-]+/, 'state--' + cls(order.status));

        const badge = ticket.querySelector('[data-status-badge]');
        badge.textContent = order.status;
        badge.className = 'status-badge status--' + cls(order.status);
        ticket.querySelector('[data-status-msg]').textContent = MESSAGES[order.status] || '';

        // Progress tracker
        const step = STEPS.indexOf(order.status);
        const bar = ticket.querySelector('[data-progress]');
        bar.classList.toggle('is-cancelled', order.status === 'Cancelled');
        bar.style.setProperty('--step', Math.max(0, step));
        bar.querySelectorAll('li').forEach((li, i) => {
            li.className = i < step ? 'done' : (i === step ? 'current' : '');
        });

        ticket.querySelector('[data-ready-banner]').hidden = order.status !== 'Ready for Pickup';

        if (order.status === 'Ready for Pickup') readyAlert(order.token);
        else if (order.status === 'Cancelled') CQ.toast('Order ' + order.token + ' was cancelled.', 'warning', 5000);
        else CQ.toast(order.token + ': ' + order.status, 'info');

        // Finished orders can't change any more; show Reorder after a reload.
        if (order.status === 'Completed' || order.status === 'Cancelled') {
            ticket.querySelector('[data-cancel]').hidden = true;
        }
    }

    /** The "your food is ready" moment: banner, toast, vibration, tab title. */
    function readyAlert(token) {
        CQ.toast('🔔 ' + token + ' is ready for pickup!', 'success', 8000);
        if (navigator.vibrate) navigator.vibrate([200, 100, 200]);
        const original = document.title;
        let flips = 0;
        const t = setInterval(() => {
            document.title = flips % 2 ? original : '🔔 Ready for pickup!';
            if (++flips > 11) { clearInterval(t); document.title = original; }
        }, 1000);
    }

    /** Ask the server for the latest statuses (AJAX polling). */
    async function poll() {
        if (document.hidden) return;                          // don't poll in background tabs
        const active = tickets.filter(t => !['Completed', 'Cancelled'].includes(t.dataset.status));
        if (!active.length) return;
        try {
            const ids = active.map(t => t.dataset.order).join(',');
            const res = await fetch(CQ.url('api/order_status.php?ids=' + ids), { headers: { Accept: 'application/json' } });
            if (res.status === 401) { location.reload(); return; }
            const data = await res.json();
            if (!data.ok) return;
            data.orders.forEach(o => {
                const ticket = document.querySelector('[data-order="' + o.id + '"]');
                if (ticket) applyStatus(ticket, o);
            });
        } catch (e) { /* network blip — try again next time */ }
    }

    /* ---------- Cancel with countdown ---------- */
    function tickCountdowns() {
        tickets.forEach(t => {
            const btn = t.querySelector('[data-cancel]');
            let left = Number(t.dataset.cancelLeft) || 0;
            if (left > 0 && ['Placed', 'Accepted'].includes(t.dataset.status)) {
                left--;
                t.dataset.cancelLeft = left;
                const m = Math.floor(left / 60), s = String(left % 60).padStart(2, '0');
                btn.querySelector('[data-cancel-timer]').textContent = '(' + m + ':' + s + ')';
                btn.hidden = left <= 0;
            } else {
                btn.hidden = true;
            }
        });
    }

    document.addEventListener('click', async e => {
        const cancelBtn = e.target.closest('[data-cancel]');
        if (cancelBtn) {
            const ticket = cancelBtn.closest('[data-order]');
            if (!confirm('Cancel this order? The canteen will be told not to prepare it.')) return;
            cancelBtn.disabled = true;
            try {
                const res = await fetch(CQ.url('api/cancel_order.php'), {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CQ.csrf },
                    body: JSON.stringify({ id: Number(ticket.dataset.order) })
                });
                const data = await res.json();
                if (!data.ok) throw new Error(data.error);
                applyStatus(ticket, { status: 'Cancelled', token: ticket.querySelector('.ticket-token').textContent, cancel_left: 0 });
            } catch (err) {
                CQ.toast(err.message, 'error', 5000);
                cancelBtn.disabled = false;
                poll();
            }
        }

        const reorderBtn = e.target.closest('[data-reorder]');
        if (reorderBtn) reorder(reorderBtn);
    });

    /** Put a past order's items back in the cart (with today's prices from the server). */
    async function reorder(btn) {
        const lines = JSON.parse(btn.dataset.lines || '[]');
        if (!lines.length) { CQ.toast('These items are no longer on the menu.', 'warning'); return; }
        const current = CQ.cart.load();
        if (CQ.cart.totals(current).count > 0 && !confirm('This will replace the items currently in your cart. Continue?')) return;
        try {
            const res = await fetch(CQ.url('api/validate_cart.php'), {
                method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ items: lines })
            });
            const data = await res.json();
            if (!data.ok) throw new Error(data.error);
            const available = data.lines.filter(l => l.available);
            if (!available.length) { CQ.toast('Those items are sold out right now.', 'warning'); return; }
            CQ.cart.replace(Number(btn.dataset.canteenId), btn.dataset.canteenName, available);
            location.href = CQ.url('cart.php');
        } catch (err) {
            CQ.toast(err.message || 'Could not reorder.', 'error');
        }
    }

    tickCountdowns();
    setInterval(tickCountdowns, 1000);
    setInterval(poll, POLL_MS);
    document.addEventListener('visibilitychange', () => { if (!document.hidden) poll(); });
})();
