<?php
/**
 * CanteenQ — Checkout (logged-in students).
 * Shows the server-checked order summary, an optional note for the kitchen,
 * Pay at Counter, and the Place Order button (assets/js/checkout.js).
 */
require_once __DIR__ . '/includes/auth.php';
require_login();

if (is_admin()) {
    set_flash('Admin accounts manage orders — sign in with a student account to order.', 'warning');
    redirect('admin/dashboard.php');
}

$pageTitle = 'Checkout — CanteenQ';
$pageCss   = ['checkout.css'];
$pageJs    = ['checkout.js'];
require __DIR__ . '/includes/header.php';
?>
<section class="section section--cart">
    <div class="container">
        <a class="link-arrow back-link" href="<?= url('cart.php') ?>">← Back to cart</a>
        <h1 class="page-title">Checkout</h1>

        <div class="cart-loading" id="coLoading">
            <div class="skeleton" style="height:160px"></div>
            <div class="skeleton" style="height:200px"></div>
        </div>

        <form class="checkout-grid" id="checkoutForm" hidden novalidate>
            <div class="checkout-main">
                <div class="panel co-step">
                    <div class="co-step-head"><span class="co-num">1</span><h2>Pickup from</h2></div>
                    <div class="cart-canteen cart-canteen--static">
                        <img src="" alt="" id="coCanteenImg">
                        <span><strong id="coCanteenName"></strong><small id="coReady"></small></span>
                    </div>
                </div>

                <div class="panel co-step">
                    <div class="co-step-head"><span class="co-num">2</span><h2>Your order</h2></div>
                    <ul class="co-items" id="coItems"></ul>
                    <div class="field-plain">
                        <label for="coNotes">Note for the kitchen <small>(optional)</small></label>
                        <textarea id="coNotes" maxlength="150" rows="2" placeholder="e.g. Less spicy, no onion, extra chutney"></textarea>
                        <div class="field-foot"><span class="field-error" id="coNotesErr"></span><span id="coNotesCount">0 / 150</span></div>
                    </div>
                </div>

                <div class="panel co-step">
                    <div class="co-step-head"><span class="co-num">3</span><h2>Payment</h2></div>
                    <label class="pay-option">
                        <input type="radio" name="payment" value="counter" checked>
                        <span class="pay-option-box">
                            <svg class="icon"><use href="#i-wallet"/></svg>
                            <span><strong>Pay at the counter</strong><small>Show your token, pay by cash or UPI, collect your food</small></span>
                        </span>
                    </label>
                    <label class="confirm-check">
                        <input type="checkbox" id="coConfirm">
                        <span>I'll collect this order from the counter and pay there.</span>
                    </label>
                    <p class="field-error" id="coConfirmErr"></p>
                </div>
            </div>

            <aside class="panel bill-panel">
                <h2 class="bill-title">Bill details</h2>
                <dl class="bill">
                    <div><dt>Item total (<span id="coCount">0</span> items)</dt><dd id="coItemsTotal">₹0</dd></div>
                    <div><dt>Packaging</dt><dd class="free">FREE</dd></div>
                    <div class="bill-total"><dt>To pay at counter</dt><dd id="coTotal">₹0</dd></div>
                </dl>
                <div id="coProblems"></div>
                <button type="submit" class="btn btn-primary btn-block btn-place" id="placeBtn">Place order</button>
                <p class="bill-fine">Prices are confirmed by the canteen's system when you place the order. You can cancel within <?= CANCEL_WINDOW_MINUTES ?> minutes, before preparation starts.</p>
            </aside>
        </form>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
