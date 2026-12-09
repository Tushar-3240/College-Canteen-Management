<?php
/**
 * CanteenQ — My Orders: current orders on top (live), past orders below.
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/order_view.php';
require_login();

$orders  = fetch_orders('o.user_id = ?', [current_user()['id']], 'o.created_at DESC, o.id DESC', 50);
$current = array_values(array_filter($orders, fn($o) => in_array($o['status'], ACTIVE_STATUSES, true)));
$past    = array_values(array_filter($orders, fn($o) => !in_array($o['status'], ACTIVE_STATUSES, true)));

$pageTitle = 'My Orders — CanteenQ';
$pageCss   = ['checkout.css', 'orders.css'];
$pageJs    = ['order_live.js'];
require __DIR__ . '/includes/header.php';
?>
<section class="section">
    <div class="container narrow">
        <span class="eyebrow">Your orders</span>
        <h1 class="page-title">My Orders</h1>

        <?php if (!$orders): ?>
            <div class="empty-state panel">
                <img src="<?= url('assets/images/food/meals.svg') ?>" alt="" width="220" class="empty-art">
                <h3>No orders yet</h3>
                <p>When you place an order, its token and live status will show up here.</p>
                <a class="btn btn-primary" href="<?= url('dashboard.php') ?>">Explore canteens</a>
            </div>
        <?php endif; ?>

        <?php if ($current): ?>
            <h2 class="orders-heading">In progress <span class="live-note"><span class="crowd-dot crowd--low"></span> Live</span></h2>
            <div class="ticket-list">
                <?php foreach ($current as $o) render_order_ticket($o); ?>
            </div>
        <?php endif; ?>

        <?php if ($past): ?>
            <h2 class="orders-heading">Past orders</h2>
            <div class="ticket-list">
                <?php foreach ($past as $o) render_order_ticket($o); ?>
            </div>
        <?php endif; ?>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
