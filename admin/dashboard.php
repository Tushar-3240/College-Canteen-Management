<?php
/**
 * CanteenQ Admin — Dashboard: today's numbers, live crowd per canteen,
 * order status breakdown, best-selling items and the visitor counter.
 */
require_once __DIR__ . '/../includes/admin_layout.php';

$today = date('Y-m-d 00:00:00');

// Today's headline numbers (cancelled orders don't count as revenue).
$stmt = db()->prepare(
    "SELECT COUNT(*)                                                         AS orders_today,
            COALESCE(SUM(CASE WHEN status <> 'Cancelled' THEN total_amount END), 0) AS revenue_today,
            SUM(status IN ('Placed','Accepted','Preparing','Ready for Pickup'))     AS active_now,
            SUM(status = 'Cancelled')                                               AS cancelled_today
     FROM orders WHERE created_at >= ?"
);
$stmt->execute([$today]);
$kpi = $stmt->fetch();
$validOrders = (int) $kpi['orders_today'] - (int) $kpi['cancelled_today'];
$avgOrder = $validOrders > 0 ? $kpi['revenue_today'] / $validOrders : 0;

$counts = db()->query(
    "SELECT (SELECT COUNT(*) FROM users WHERE role = 'student')        AS students,
            (SELECT COUNT(*) FROM menu_items)                          AS items,
            (SELECT COUNT(*) FROM menu_items WHERE is_available = 0)   AS out_of_stock,
            (SELECT COUNT(*) FROM orders)                              AS orders_all"
)->fetch();

// Status breakdown for today
$stmt = db()->prepare('SELECT status, COUNT(*) AS n FROM orders WHERE created_at >= ? GROUP BY status');
$stmt->execute([$today]);
$byStatus = array_column($stmt->fetchAll(), 'n', 'status');

// Orders and revenue per canteen today
$stmt = db()->prepare(
    "SELECT c.id, COUNT(o.id) AS n, COALESCE(SUM(CASE WHEN o.status <> 'Cancelled' THEN o.total_amount END), 0) AS revenue
     FROM canteens c LEFT JOIN orders o ON o.canteen_id = c.id AND o.created_at >= ?
     GROUP BY c.id"
);
$stmt->execute([$today]);
$perCanteen = [];
foreach ($stmt->fetchAll() as $r) $perCanteen[$r['id']] = $r;

// Best sellers (all time, not cancelled)
$top = db()->query(
    "SELECT oi.item_name, SUM(oi.quantity) AS qty, SUM(oi.subtotal) AS revenue
     FROM order_items oi JOIN orders o ON o.id = oi.order_id
     WHERE o.status <> 'Cancelled'
     GROUP BY oi.item_name ORDER BY qty DESC, revenue DESC LIMIT 5"
)->fetchAll();
$topMax = $top ? max(array_column($top, 'qty')) : 1;

$recent   = fetch_orders('1 = 1', [], 'o.created_at DESC, o.id DESC', 6);
$canteens = get_canteens();
$visits   = visit_stats();

admin_start('Dashboard', 'dashboard');
?>
<div class="kpis">
    <div class="kpi"><span class="kpi-icon"><svg class="icon"><use href="#i-receipt"/></svg></span><div><strong><?= (int) $kpi['orders_today'] ?></strong><span>Orders today</span></div></div>
    <div class="kpi"><span class="kpi-icon kpi-icon--green"><svg class="icon"><use href="#i-rupee"/></svg></span><div><strong><?= inr($kpi['revenue_today']) ?></strong><span>Sales today (avg <?= inr(round($avgOrder)) ?>)</span></div></div>
    <div class="kpi"><span class="kpi-icon kpi-icon--amber"><svg class="icon"><use href="#i-chef"/></svg></span><div><strong><?= (int) $kpi['active_now'] ?></strong><span>Orders in progress</span></div></div>
    <div class="kpi"><span class="kpi-icon kpi-icon--blue"><svg class="icon"><use href="#i-users"/></svg></span><div><strong><?= (int) $visits['total'] ?></strong><span>Website visits (<?= (int) $visits['today'] ?> today)</span></div></div>
</div>

<div class="admin-grid">
    <section class="panel admin-card admin-card--wide">
        <div class="admin-card-head">
            <h2>Canteens right now</h2>
            <a class="link-arrow" href="<?= url('admin/manage_canteens.php') ?>">Capacity settings <svg class="icon"><use href="#i-arrow"/></svg></a>
        </div>
        <div class="canteen-rows">
            <?php foreach ($canteens as $c): $cr = $c['crowd']; $pc = $perCanteen[$c['id']] ?? ['n' => 0, 'revenue' => 0]; ?>
                <div class="canteen-row crowd--<?= e($cr['level']) ?>">
                    <img src="<?= url('assets/images/canteens/' . $c['image']) ?>" alt="">
                    <div class="canteen-row-main">
                        <strong><?= e($c['name']) ?> <?php if (!$c['is_open']): ?><span class="status-badge status--cancelled">Closed</span><?php endif; ?></strong>
                        <div class="meter"><span style="width: <?= (int) $cr['percent'] ?>%"></span></div>
                        <small><?= (int) $cr['percent'] ?>% · <?= e($cr['label']) ?> · <?= (int) $cr['active_orders'] ?> active / capacity <?= (int) $c['capacity'] ?> · ~<?= (int) $cr['wait_minutes'] ?> min wait</small>
                    </div>
                    <div class="canteen-row-num"><strong><?= (int) $pc['n'] ?></strong><small>orders · <?= inr($pc['revenue']) ?></small></div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="panel admin-card">
        <h2>Today by status</h2>
        <ul class="status-list">
            <?php foreach (array_merge(ORDER_FLOW, ['Cancelled']) as $st): ?>
                <li><?php render_admin_badge($st); ?><b><?= (int) ($byStatus[$st] ?? 0) ?></b></li>
            <?php endforeach; ?>
        </ul>
    </section>

    <section class="panel admin-card">
        <h2>Best sellers</h2>
        <?php if (!$top): ?>
            <p class="muted">No orders yet — best sellers will appear here.</p>
        <?php else: ?>
            <ol class="bars">
                <?php foreach ($top as $t): ?>
                    <li>
                        <span class="bars-label"><?= e($t['item_name']) ?></span>
                        <span class="bars-track"><span style="width: <?= round($t['qty'] / $topMax * 100) ?>%"></span></span>
                        <b><?= (int) $t['qty'] ?></b>
                    </li>
                <?php endforeach; ?>
            </ol>
        <?php endif; ?>
    </section>

    <section class="panel admin-card">
        <h2>Catalogue &amp; users</h2>
        <ul class="status-list">
            <li><span>Registered students</span><b><?= (int) $counts['students'] ?></b></li>
            <li><span>Menu items</span><b><?= (int) $counts['items'] ?></b></li>
            <li><span>Out of stock</span><b><?= (int) $counts['out_of_stock'] ?></b></li>
            <li><span>Orders (all time)</span><b><?= (int) $counts['orders_all'] ?></b></li>
            <li><span>Unique visitors</span><b><?= (int) $visits['unique_visitors'] ?></b></li>
        </ul>
    </section>

    <section class="panel admin-card admin-card--wide">
        <div class="admin-card-head">
            <h2>Latest orders</h2>
            <a class="link-arrow" href="<?= url('admin/orders.php') ?>">Manage orders <svg class="icon"><use href="#i-arrow"/></svg></a>
        </div>
        <?php if (!$recent): ?>
            <p class="muted">No orders yet. Once students order, they appear here.</p>
        <?php else: ?>
            <div class="table-wrap"><table class="admin-table">
                <thead><tr><th>Token</th><th>Student</th><th>Canteen</th><th>Items</th><th>Total</th><th>Status</th><th>Time</th></tr></thead>
                <tbody>
                <?php foreach ($recent as $o): ?>
                    <tr>
                        <td><b><?= e($o['token_id']) ?></b></td>
                        <td><?= e($o['user_name']) ?></td>
                        <td><?= e($o['canteen_name']) ?></td>
                        <td><?= (int) $o['item_count'] ?></td>
                        <td><?= inr($o['total_amount']) ?></td>
                        <td><?php render_admin_badge($o['status']); ?></td>
                        <td><?= e(date('d M, g:i A', strtotime($o['created_at']))) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
        <?php endif; ?>
    </section>
</div>
<?php admin_end(); ?>
