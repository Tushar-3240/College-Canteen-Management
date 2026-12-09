/**
 * CanteenQ — code shared by every page.
 *  - header shadow on scroll
 *  - cart badge count (the cart itself is built in Stage 4)
 *  - toast notifications:  CQ.toast('Saved!', 'success')
 *  - image fallbacks when a photo is missing
 *  - crowd gauge animation
 */
const CQ = {
    base: document.body.dataset.base || '',
    userId: document.body.dataset.user || '',
    csrf: (document.querySelector('meta[name="csrf-token"]') || {}).content || '',
    CART_KEY: 'canteenq_cart',

    /** Build a URL inside the project folder. */
    url(path) {
        return this.base + '/' + path.replace(/^\//, '');
    },

    /** Read the cart saved in localStorage: { canteenId, items: { id: {qty, ...} } } */
    getCart() {
        try {
            const cart = JSON.parse(localStorage.getItem(this.CART_KEY));
            return cart && cart.items ? cart : { canteenId: null, items: {} };
        } catch (err) {
            return { canteenId: null, items: {} };
        }
    },

    /** Total number of items in the cart (sum of quantities). */
    cartCount() {
        const items = this.getCart().items;
        let count = 0;
        for (const id in items) count += Number(items[id].qty) || 0;
        return count;
    },

    /** Update every cart badge on the page (desktop header + mobile tab bar). */
    refreshCartBadge(bump = false) {
        const count = this.cartCount();
        document.querySelectorAll('[data-cart-count]').forEach(badge => {
            badge.textContent = count;
            badge.hidden = count === 0;
            if (bump) {
                badge.classList.remove('bump');
                void badge.offsetWidth;          // restart the CSS animation
                badge.classList.add('bump');
            }
        });
    },

    /** Make text safe to put inside HTML built in JavaScript (prevents XSS). */
    esc(text) {
        return String(text ?? '').replace(/[&<>"']/g, ch =>
            ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[ch]);
    },

    /** Small notification in the corner. type: info | success | error | warning */
    toast(message, type = 'info', ms = 3200) {
        const stack = document.getElementById('toastStack');
        if (!stack) return;
        const el = document.createElement('div');
        el.className = 'toast toast--' + type;
        el.setAttribute('role', 'status');
        el.textContent = message;
        stack.appendChild(el);
        setTimeout(() => {
            el.classList.add('is-leaving');
            el.addEventListener('animationend', () => el.remove());
        }, ms);
    }
};

/* Header gets a shadow once the page is scrolled. */
(function headerShadow() {
    const header = document.getElementById('siteHeader');
    if (!header) return;
    const update = () => header.classList.toggle('is-scrolled', window.scrollY > 8);
    window.addEventListener('scroll', update, { passive: true });
    update();
})();

/* If an image fails to load, show a coloured tile with the first letter instead. */
document.querySelectorAll('img[data-fallback]').forEach(img => {
    const swap = () => {
        const box = document.createElement('div');
        box.className = 'img-fallback ' + (img.className || '');
        box.style.width = '100%';
        box.style.height = '100%';
        box.textContent = (img.dataset.fallback || '?').charAt(0).toUpperCase();
        box.setAttribute('aria-label', img.alt);
        img.replaceWith(box);
    };
    if (img.complete && img.naturalWidth === 0) swap();
    else img.addEventListener('error', swap);
});

/* Crowd gauges fill from 0 to their value once visible. */
(function animateGauges() {
    const fills = document.querySelectorAll('.gauge-fill[data-percent]');
    fills.forEach(f => f.style.strokeDasharray = '0 100');
    const fill = el => el.style.strokeDasharray = el.dataset.percent + ' 100';

    if (!('IntersectionObserver' in window)) { fills.forEach(fill); return; }
    const io = new IntersectionObserver(entries => {
        entries.forEach(entry => {
            if (entry.isIntersecting) { fill(entry.target); io.unobserve(entry.target); }
        });
    }, { threshold: 0.4 });
    fills.forEach(f => io.observe(f));
})();

/* Show the one-time flash message sent by PHP (e.g. "Welcome back!"). */
(function showFlash() {
    const flash = document.getElementById('flashData');
    if (flash) CQ.toast(flash.textContent, flash.dataset.type || 'info', 4000);
})();

/* Close the account dropdown when clicking anywhere else. */
document.addEventListener('click', e => {
    document.querySelectorAll('details.account-menu[open]').forEach(menu => {
        if (!menu.contains(e.target)) menu.removeAttribute('open');
    });
});

/* Keep cart badges in sync — also when the cart changes in another tab. */
CQ.refreshCartBadge();
window.addEventListener('storage', e => { if (e.key === CQ.CART_KEY) CQ.refreshCartBadge(true); });
