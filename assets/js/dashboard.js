/**
 * Explore Canteens — search and sort the canteen cards in the browser.
 * Each card carries data-* attributes (name, wait, crowd, search text),
 * so no extra server request is needed.
 */
(function () {
    const grid    = document.getElementById('canteenGrid');
    const input   = document.getElementById('canteenSearch');
    const empty   = document.getElementById('noResults');
    const term    = document.getElementById('noResultsTerm');
    const clear   = document.getElementById('clearSearch');
    const buttons = document.querySelectorAll('[data-sort]');
    if (!grid || !input) return;

    let sortBy = 'wait';

    /** Show only cards whose text contains every word typed. */
    function applyFilter() {
        const words = input.value.toLowerCase().trim().split(/\s+/).filter(Boolean);
        let visible = 0;
        grid.querySelectorAll('.canteen-card').forEach(card => {
            const haystack = card.dataset.search;
            const match = words.every(w => haystack.includes(w));
            card.hidden = !match;
            if (match) visible++;
        });
        empty.hidden = visible > 0;
        term.textContent = input.value.trim();
    }

    /** Re-order the cards: by wait time, crowd %, or name. */
    function applySort() {
        const cards = Array.from(grid.querySelectorAll('.canteen-card'));
        cards.sort((a, b) => {
            if (sortBy === 'name')  return a.dataset.name.localeCompare(b.dataset.name);
            if (sortBy === 'crowd') return a.dataset.crowd - b.dataset.crowd;
            return a.dataset.wait - b.dataset.wait;                 // default: wait
        });
        cards.forEach(card => grid.appendChild(card));           // appendChild moves the node
    }

    buttons.forEach(btn => btn.addEventListener('click', () => {
        buttons.forEach(b => b.classList.toggle('is-active', b === btn));
        sortBy = btn.dataset.sort;
        applySort();
    }));

    input.addEventListener('input', applyFilter);
    clear.addEventListener('click', () => { input.value = ''; applyFilter(); input.focus(); });

    // Live crowd numbers changed (live_updates.js) → keep the chosen order correct.
    document.addEventListener('cq:crowd-updated', applySort);

    applySort();
    applyFilter();
})();
