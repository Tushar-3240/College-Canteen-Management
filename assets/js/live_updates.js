/**
 * CanteenQ — live updates on every page (AJAX polling with fetch()).
 *
 * 1. Crowd meter: if the page shows canteen crowd info, ask
 *    api/crowd_status.php every 15 seconds and update the numbers, colours
 *    and gauges in place — no page reload.
 * 2. "Your order is ready" alert: for a signed-in student with orders in
 *    progress, check every 20 seconds on any page, and pop up a toast when
 *    one becomes Ready for Pickup. (Order pages do their own, faster polling.)
 */
(function () {
    const LEVELS = ['low', 'moderate', 'high', 'very-busy'];

    /* ================= 1. Crowd meter ================= */
    const hasCrowd = document.querySelector('[data-canteen-id] [data-crowd-percent], [data-canteen-id] [data-crowd-wait], [data-live-canteen]');

    function setLevel(el, level) {
        LEVELS.forEach(l => el.classList.remove('crowd--' + l));
        el.classList.add('crowd--' + level);
    }

    function updateCanteen(c) {
        // Canteen cards, menu header, landing strip — anything tagged with this canteen id.
        document.querySelectorAll('[data-canteen-id="' + c.id + '"], [data-live-canteen="' + c.id + '"]').forEach(box => {
            if (box.matches('[data-item]')) return;                     // food cards also carry canteen ids
            box.querySelectorAll('[data-crowd-wait]').forEach(el => { el.textContent = c.wait_minutes; });
            box.querySelectorAll('[data-crowd-active]').forEach(el => { el.textContent = c.active_orders; });
            box.querySelectorAll('[data-crowd-percent]').forEach(el => { el.innerHTML = c.percent + '<small>%</small>'; });
            box.querySelectorAll('[data-crowd-label]').forEach(el => { el.textContent = c.label; });
            box.querySelectorAll('[data-crowd-pill], [data-gauge]').forEach(el => setLevel(el, c.level));
            box.querySelectorAll('.gauge-fill').forEach(el => {
                el.dataset.percent = c.percent;
                el.style.strokeDasharray = c.percent + ' 100';
            });
            if (box.matches('[data-live-canteen]')) {
                setLevel(box, c.level);
                const pct = box.querySelector('[data-strip-pct]');
                const sub = box.querySelector('[data-strip-sub]');
                if (pct) pct.textContent = c.is_open ? c.percent + '%' : '—';
                if (sub) sub.textContent = c.is_open ? c.label + ' · ~' + c.wait_minutes + ' min' : 'Closed now';
            }
            // Explore page sorts by these values
            if (box.dataset.wait !== undefined) { box.dataset.wait = c.wait_minutes; box.dataset.crowd = c.percent; }
        });
    }

    async function pollCrowd() {
        if (document.hidden) return;
        try {
            const res = await fetch(CQ.url('api/crowd_status.php'), { headers: { Accept: 'application/json' } });
            const data = await res.json();
            if (!data.ok) return;
            data.canteens.forEach(updateCanteen);
            document.querySelectorAll('[data-crowd-updated]').forEach(el => { el.textContent = 'Updated ' + data.time; });
            document.dispatchEvent(new CustomEvent('cq:crowd-updated', { detail: data.canteens }));
        } catch (e) { /* offline — keep the last values */ }
    }

    if (hasCrowd) {
        setInterval(pollCrowd, 15000);
        document.addEventListener('visibilitychange', () => { if (!document.hidden) pollCrowd(); });
    }

    /* ================= 2. Ready-for-pickup alert anywhere ================= */
    const onOrderPage = document.querySelector('[data-order]');
    if (CQ.userId && !onOrderPage && document.body.dataset.activeOrders > 0) {
        const known = {};                                    // order id → last status we saw
        async function pollOrders() {
            if (document.hidden) return;
            try {
                const res = await fetch(CQ.url('api/order_status.php'), { headers: { Accept: 'application/json' } });
                if (!res.ok) return;
                const data = await res.json();
                (data.orders || []).forEach(o => {
                    if (known[o.id] && known[o.id] !== o.status && o.status === 'Ready for Pickup') {
                        CQ.toast('🔔 Order ' + o.token + ' is ready for pickup!', 'success', 9000);
                        if (navigator.vibrate) navigator.vibrate([200, 100, 200]);
                    }
                    known[o.id] = o.status;
                });
            } catch (e) { /* ignore */ }
        }
        pollOrders();
        setInterval(pollOrders, 20000);
    }
})();
