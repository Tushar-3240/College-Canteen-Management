<?php
/**
 * CanteenQ — Track one order live (status updates every few seconds by AJAX).
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/order_view.php';
require_login();

$token  = (string) ($_GET['token'] ?? '');
$orders = preg_match('/^CQ-\d{8}-\d{3,}$/', $token)
    ? fetch_orders('o.token_id = ? AND o.user_id = ?', [$token, current_user()['id']], 'o.id', 1)
    : [];
if (!$orders) {
    set_flash('We couldn\'t find that order.', 'error');
    redirect('my_orders.php');
}
$order = $orders[0];

$pageTitle = 'Track ' . $order['token_id'] . ' — CanteenQ';
$pageCss   = ['checkout.css', 'orders.css'];
$pageJs    = ['order_live.js'];
require __DIR__ . '/includes/header.php';
?>
<section class="section">
    <div class="container narrow">
        <a class="link-arrow back-link" href="<?= url('my_orders.php') ?>">← All orders</a>
        <h1 class="page-title">Track your order</h1>
        <p class="live-note"><span class="crowd-dot crowd--low"></span> Live — this page updates by itself</p>
        <?php render_order_ticket($order, true); ?>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
