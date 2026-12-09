<?php
/**
 * CanteenQ — Cart.
 * The cart is stored in the browser (localStorage), so this page is drawn by
 * assets/js/cart_page.js. It asks the server (api/validate_cart.php) for the
 * real prices and availability before letting you continue.
 */
require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Cart — CanteenQ';
$pageCss   = ['checkout.css'];
$pageJs    = ['cart_page.js'];
require __DIR__ . '/includes/header.php';
?>
<section class="section section--cart">
    <div class="container">
        <h1 class="page-title">Your cart</h1>

        <!-- Shown while the server check runs -->
        <div class="cart-loading" id="cartLoading">
            <div class="skeleton" style="height:120px"></div>
            <div class="skeleton" style="height:260px"></div>
        </div>

        <!-- Empty cart -->
        <div class="empty-state panel" id="cartEmpty" hidden>
            <img src="<?= url('assets/images/food/coffee.svg') ?>" alt="" width="220" class="empty-art">
            <h3>Your cart is empty</h3>
            <p>Good food is always cooking! Go ahead, order some yummy items from a canteen.</p>
            <a class="btn btn-primary" href="<?= url('dashboard.php') ?>">See canteens near you</a>
        </div>

        <div class="checkout-grid" id="cartFull" hidden>
            <div class="panel cart-panel">
                <a class="cart-canteen" id="cartCanteen" href="#">
                    <img src="" alt="" id="cartCanteenImg">
                    <span>
                        <strong id="cartCanteenName"></strong>
                        <small id="cartCanteenWait"></small>
                    </span>
                </a>

                <div id="cartProblems"></div>
                <ul class="cart-lines" id="cartLines"></ul>

                <div class="cart-actions">
                    <a class="link-arrow" id="addMore" href="#">+ Add more items</a>
                    <button type="button" class="btn-text" id="clearCart">Clear cart</button>
                </div>
            </div>

            <aside class="panel bill-panel">
                <h2 class="bill-title">Bill details</h2>
                <dl class="bill">
                    <div><dt>Item total (<span id="billCount">0</span> items)</dt><dd id="billItems">₹0</dd></div>
                    <div><dt>Packaging</dt><dd class="free">FREE</dd></div>
                    <div><dt>Platform fee</dt><dd class="free">FREE</dd></div>
                    <div class="bill-total"><dt>To pay</dt><dd id="billTotal">₹0</dd></div>
                </dl>
                <div class="pay-note">
                    <svg class="icon"><use href="#i-wallet"/></svg>
                    <span><strong>Pay at the counter</strong><small>Cash or UPI when you collect your order</small></span>
                </div>

                <?php if (is_logged_in()): ?>
                    <a class="btn btn-primary btn-block" id="toCheckout" href="<?= url('checkout.php') ?>">Proceed to checkout</a>
                <?php else: ?>
                    <a class="btn btn-primary btn-block" href="<?= url('login.php?next=' . urlencode(url('checkout.php'))) ?>">Sign in to place your order</a>
                    <p class="bill-fine">New here? <a href="<?= url('register.php?next=' . urlencode(url('checkout.php'))) ?>">Create an account</a> — it takes 30 seconds.</p>
                <?php endif; ?>
                <p class="bill-fine">You can cancel within <?= CANCEL_WINDOW_MINUTES ?> minutes of ordering, before the kitchen starts preparing.</p>
            </aside>
        </div>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
