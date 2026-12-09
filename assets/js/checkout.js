/**
 * Checkout — shows the server-checked order and places it with fetch() (AJAX).
 * SYLLABUS Exp. 3: the note and the confirmation tick-box are validated here
 * before sending; PHP validates them again.
 */
(function () {
    const $ = id => document.getElementById(id);
    const form = $('checkoutForm'), placeBtn = $('placeBtn');
    const notes = $('coNotes'), notesErr = $('coNotesErr'), notesCount = $('coNotesCount');
    const confirmBox = $('coConfirm'), confirmErr = $('coConfirmErr');
    let ready = false;

    function cartItems() {
        return Object.values(CQ.cart.load().items).map(l => ({ id: l.id, qty: l.qty }));
    }

    /** Get the real prices from the server and draw the summary. */
    async function load() {
        const items = cartItems();
        if (!items.length) { location.href = CQ.url('cart.php'); return; }
        try {
            const res = await fetch(CQ.url('api/validate_cart.php'), {
                method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ items })
            });
            const data = await res.json();
            if (!data.ok) throw new Error(data.error);

            $('coCanteenName').textContent = data.canteen.name;
            $('coCanteenImg').src = data.canteen.image;
            const readyAt = new Date(Date.now() + data.canteen.wait * 60000);
            $('coReady').textContent = 'Estimated ready by ' + readyAt.toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' })
                + ' (~' + data.canteen.wait + ' min, ' + data.canteen.crowd.label.toLowerCase() + ' crowd)';

            let count = 0;
            $('coItems').innerHTML = data.lines.map(l => {
                count += l.qty;
                return `<li><span class="veg-mark${l.veg ? '' : ' veg-mark--non'}"></span>
                        <span class="co-item-name">${CQ.esc(l.name)} <small>× ${l.qty}</small>${l.available ? '' : ' <em>Sold out</em>'}</span>
                        <span>${CQ.cart.money(l.subtotal)}</span></li>`;
            }).join('');
            $('coCount').textContent = count;
            $('coItemsTotal').textContent = CQ.cart.money(data.total);
            $('coTotal').textContent = CQ.cart.money(data.total);
            placeBtn.textContent = 'Place order · ' + CQ.cart.money(data.total);

            $('coProblems').innerHTML = data.problems.map(p => `<div class="notice notice--error">${CQ.esc(p.message)}</div>`).join('');
            ready = data.can_order;
            placeBtn.disabled = !ready;

            $('coLoading').hidden = true;
            form.hidden = false;
        } catch (err) {
            $('coLoading').innerHTML = '<div class="notice notice--error">Could not load your order. <a href="' + CQ.url('cart.php') + '">Return to cart</a>.</div>';
        }
    }

    /** Client-side validation (Experiment 3). */
    function validate() {
        let ok = true;
        const n = notes.value.trim();
        notesErr.textContent = '';
        if (n.length > 150) { notesErr.textContent = 'Please keep the note under 150 characters.'; ok = false; }
        else if (/[<>]/.test(n)) { notesErr.textContent = 'Please don\'t use < or > in the note.'; ok = false; }

        confirmErr.textContent = confirmBox.checked ? '' : 'Please confirm you will collect and pay at the counter.';
        if (!confirmBox.checked) ok = false;
        return ok;
    }

    notes.addEventListener('input', () => { notesCount.textContent = notes.value.length + ' / 150'; });
    confirmBox.addEventListener('change', () => { if (confirmBox.checked) confirmErr.textContent = ''; });

    form.addEventListener('submit', async e => {
        e.preventDefault();
        if (!ready || !validate()) return;

        placeBtn.disabled = true;
        placeBtn.textContent = 'Placing your order…';
        try {
            const res = await fetch(CQ.url('api/place_order.php'), {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CQ.csrf },
                body: JSON.stringify({ items: cartItems(), notes: notes.value.trim() })
            });
            const data = await res.json();
            if (!data.ok) throw new Error(data.error || 'Could not place the order.');

            CQ.cart.clear();                     // order saved → empty the cart
            location.href = data.redirect;       // confirmation page with the token
        } catch (err) {
            CQ.toast(err.message, 'error', 5000);
            placeBtn.disabled = false;
            load();                              // refresh prices / availability
        }
    });

    load();
})();
