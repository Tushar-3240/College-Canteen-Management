<?php
/**
 * CanteenQ — Order placed! Shows the token prominently.
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/order_view.php';
require_login();

// Only the student who placed the order can see it.
$token  = (string) ($_GET['token'] ?? '');
$orders = preg_match('/^CQ-\d{8}-\d{3,}$/', $token)
    ? fetch_orders('o.token_id = ? AND o.user_id = ?', [$token, current_user()['id']], 'o.id', 1)
    : [];
if (!$orders) {
    set_flash('We couldn\'t find that order.', 'error');
    redirect('my_orders.php');
}
$order = $orders[0];

$pageTitle = 'Order placed · ' . $order['token_id'] . ' — CanteenQ';
$pageCss   = ['checkout.css', 'orders.css'];
$pageJs    = ['order_live.js'];
require __DIR__ . '/includes/header.php';
?>
<section class="section">
    <div class="container narrow">
        <div class="success-hero">
            <div class="success-check" aria-hidden="true">
                <svg viewBox="0 0 52 52"><circle cx="26" cy="26" r="24"/><path d="m15 27 7 7 15-16"/></svg>
            </div>
            <h1>Order placed!</h1>
            <p>Show this token at the <strong><?= e($order['canteen_name']) ?></strong> counter when it's ready.
               Estimated time: about <?= (int) $order['avg_prep_minutes'] ?>–<?= (int) $order['avg_prep_minutes'] * 2 ?> minutes.</p>
        </div>

        <?php render_order_ticket($order, true); ?>

        <div class="success-links">
            <a class="btn btn-primary" href="<?= url('my_orders.php') ?>">View all my orders</a>
            <a class="btn btn-ghost" href="<?= url('dashboard.php') ?>">Order something else</a>
        </div>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
