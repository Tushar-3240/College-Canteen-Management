/**
 * Admin orders board — refreshes every 20 seconds so new orders and student
 * cancellations show up. Pauses while you're reading details or typing.
 */
(function () {
    const box = document.getElementById('autoRefresh');
    const counter = document.getElementById('refreshIn');
    const bar = document.querySelector('[data-max-id]');
    if (!box || !counter) return;

    // Remember the on/off choice between reloads.
    box.checked = localStorage.getItem('cq_admin_refresh') !== 'off';
    box.addEventListener('change', () => localStorage.setItem('cq_admin_refresh', box.checked ? 'on' : 'off'));

    // Tell the admin when new orders arrived since the last refresh.
    const maxId = Number(bar.dataset.maxId);
    const seen = Number(sessionStorage.getItem('cq_admin_max_id') || maxId);
    if (maxId > seen) {
        const n = maxId - seen;
        CQ.toast('🔔 ' + n + ' new order' + (n > 1 ? 's' : '') + ' received', 'success', 6000);
        document.title = '(' + n + ') New orders — CanteenQ Admin';
    }
    sessionStorage.setItem('cq_admin_max_id', maxId);

    let left = 20;
    setInterval(() => {
        const busy = document.querySelector('details[open]') ||
                     ['INPUT', 'SELECT', 'TEXTAREA'].includes(document.activeElement?.tagName) && document.activeElement !== box;
        if (!box.checked || busy || document.hidden) { counter.textContent = '—'; return; }
        left--;
        counter.textContent = left;
        if (left <= 0) location.reload();
    }, 1000);
})();
