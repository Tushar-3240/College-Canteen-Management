/**
 * Menu page — search, veg-only, bestseller filter, sorting and the
 * category list that highlights the section you're looking at.
 * Everything works on the items already on the page (no server calls).
 */
(function () {
    const list     = document.getElementById('menuList');
    if (!list) return;
    const search   = document.getElementById('menuSearch');
    const vegOnly  = document.getElementById('vegOnly');
    const bestOnly = document.getElementById('bestOnly');
    const sortSel  = document.getElementById('menuSort');
    const empty    = document.getElementById('menuEmpty');
    const reset    = document.getElementById('menuReset');
    const sections = list.querySelectorAll('[data-section]');
    const links    = document.querySelectorAll('[data-cat-link]');

    /** Hide items that don't match, then hide sections left with no items. */
    function applyFilters() {
        // SYLLABUS Exp. 3: validate the search input — trim, limit length, ignore symbols.
        const term = search.value.toLowerCase().replace(/[^\p{L}\p{N} ]/gu, ' ').trim().slice(0, 50);
        const words = term.split(/\s+/).filter(Boolean);
        let shown = 0;

        sections.forEach(section => {
            let inSection = 0;
            section.querySelectorAll('[data-item]').forEach(item => {
                const match =
                    words.every(w => item.dataset.search.includes(w)) &&
                    (!vegOnly.checked || item.dataset.veg === '1') &&
                    (bestOnly.getAttribute('aria-pressed') !== 'true' || item.dataset.best === '1');
                item.hidden = !match;
                if (match) inSection++;
            });
            section.hidden = inSection === 0;
            section.querySelector('[data-section-count]').textContent = inSection;
            const link = document.querySelector('[data-cat-link="' + section.id + '"]');
            if (link) {
                link.classList.toggle('is-empty', inSection === 0);
                link.querySelector('span').textContent = inSection;
            }
            shown += inSection;
        });
        empty.hidden = shown > 0;
    }

    /** Re-order items inside each section. Out-of-stock items always go last. */
    function applySort() {
        const mode = sortSel.value;
        sections.forEach(section => {
            const items = Array.from(section.querySelectorAll('[data-item]'));
            items.sort((a, b) => {
                const avail = b.dataset.available - a.dataset.available;
                if (avail !== 0) return avail;
                if (mode === 'price-asc')  return a.dataset.price - b.dataset.price;
                if (mode === 'price-desc') return b.dataset.price - a.dataset.price;
                if (mode === 'name')       return a.dataset.name.localeCompare(b.dataset.name);
                return a.dataset.order - b.dataset.order;            // original order
            });
            items.forEach(item => section.appendChild(item));
        });
    }

    search.addEventListener('input', applyFilters);
    vegOnly.addEventListener('change', applyFilters);
    bestOnly.addEventListener('click', () => {
        bestOnly.setAttribute('aria-pressed', bestOnly.getAttribute('aria-pressed') === 'true' ? 'false' : 'true');
        applyFilters();
    });
    sortSel.addEventListener('change', applySort);
    reset.addEventListener('click', () => {
        search.value = ''; vegOnly.checked = false; bestOnly.setAttribute('aria-pressed', 'false');
        applyFilters();
    });

    /* Highlight the category currently on screen. */
    if ('IntersectionObserver' in window) {
        const io = new IntersectionObserver(entries => {
            entries.forEach(entry => {
                if (!entry.isIntersecting) return;
                links.forEach(l => l.classList.toggle('is-active', l.dataset.catLink === entry.target.id));
                const active = document.querySelector('[data-cat-link="' + entry.target.id + '"]');
                // On phones the category bar scrolls sideways — keep the active one visible.
                if (active && active.parentElement.scrollWidth > active.parentElement.clientWidth) {
                    active.parentElement.scrollTo({ left: active.offsetLeft - 16, behavior: 'smooth' });
                }
            });
        }, { rootMargin: '-35% 0px -60% 0px' });
        sections.forEach(s => io.observe(s));
    }
})();
