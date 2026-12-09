<?php
/** Shared footer. $pageJs (optional) = array of extra JS files in assets/js/ */
require_once __DIR__ . '/db.php';
$pageJs = $pageJs ?? [];
$footerCanteens = db()->query('SELECT id, name FROM canteens ORDER BY id')->fetchAll();
?>
</main>

<footer class="site-footer">
    <div class="container footer-grid">
        <div class="footer-brand">
            <a class="brand brand--light" href="<?= url('index.php') ?>">
                <img src="<?= url('assets/images/logo-mark.svg') ?>" alt="" class="brand-mark" width="36" height="36">
                <span class="brand-word">Canteen<span>Q</span></span>
            </a>
            <p><?= e(SITE_TAGLINE) ?></p>
            <p class="footer-muted"><svg class="icon"><use href="#i-pin"/></svg> Made for the <?= e(COLLEGE_NAME) ?> campus</p>
        </div>

        <div>
            <h3 class="footer-title">Canteens</h3>
            <ul class="footer-links">
                <?php foreach ($footerCanteens as $fc): ?>
                    <li><a href="<?= url('menu.php?id=' . (int) $fc['id']) ?>"><?= e($fc['name']) ?></a></li>
                <?php endforeach; ?>
            </ul>
        </div>

        <div>
            <h3 class="footer-title">CanteenQ</h3>
            <ul class="footer-links">
                <li><a href="<?= url('dashboard.php') ?>">Explore Canteens</a></li>
                <li><a href="<?= url('my_orders.php') ?>">My Orders</a></li>
                <li><a href="<?= url('index.php#about') ?>">About</a></li>
                <li><a href="<?= url('practicals/index.php') ?>">Lab Demonstrations</a></li>
            </ul>
        </div>

        <div>
            <h3 class="footer-title">Good to know</h3>
            <ul class="footer-links footer-links--plain">
                <li>Pay at the counter — cash or UPI</li>
                <li>Cancel within <?= CANCEL_WINDOW_MINUTES ?> minutes of ordering</li>
                <li>Crowd levels are estimated from live orders</li>
            </ul>
        </div>
    </div>
    <div class="container footer-bottom">
        <span>© <?= date('Y') ?> CanteenQ · Web Technology Laboratory mini-project</span>
        <span>Built with HTML, CSS, JavaScript, PHP &amp; MySQL</span>
    </div>
</footer>

<!-- "Switch canteen?" dialog used by cart.js (native <dialog>, no library) -->
<dialog class="modal" id="cartConflict" aria-labelledby="conflictTitle">
    <h3 id="conflictTitle">Items already in cart</h3>
    <p>Your cart has items from <b data-conflict-from></b>. Do you want to clear it and add items from <b data-conflict-to></b> instead?</p>
    <div class="modal-actions">
        <button type="button" class="btn btn-ghost" data-conflict-no>No, keep cart</button>
        <button type="button" class="btn btn-primary" data-conflict-yes>Yes, start fresh</button>
    </div>
</dialog>

<script src="<?= asset('js/main.js') ?>"></script>
<script src="<?= asset('js/cart.js') ?>"></script>
<script src="<?= asset('js/live_updates.js') ?>"></script>
<?php foreach ($pageJs as $js): ?>
    <script src="<?= asset('js/' . $js) ?>"></script>
<?php endforeach; ?>
</body>
</html>
