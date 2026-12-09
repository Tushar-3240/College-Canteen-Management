<?php
/**
 * CanteenQ Admin — Orders board.
 * Filter by canteen / status / token, open an order's details, and move it
 * through Placed → Accepted → Preparing → Ready for Pickup → Completed (or cancel).
 * The page refreshes itself every 20 s so new orders appear.
 */
require_once __DIR__ . '/../includes/admin_layout.php';

/* ---------- Handle a status change (POST → update → redirect back) ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    admin_post_guard();
    $orderId  = input_id($_POST, 'order_id');
    $expected = (string) ($_POST['expected'] ?? '');          // status the admin saw on screen
    $action   = (string) ($_POST['action'] ?? '');

    if ($orderId && in_array($expected, ACTIVE_STATUSES, true)) {
        $newStatus = $action === 'cancel' ? 'Cancelled' : ($action === 'advance' ? next_status($expected) : null);
        if ($newStatus) {
            // "AND status = ?" makes sure nobody changed it in the meantime (no double-advancing).
            $stmt = db()->prepare('UPDATE orders SET status = ?, updated_at = ? WHERE id = ? AND status = ?');
            $stmt->execute([$newStatus, date('Y-m-d H:i:s'), $orderId, $expected]);
            if ($stmt->rowCount() === 1) {
                $token = db()->prepare('SELECT token_id FROM orders WHERE id = ?');
                $token->execute([$orderId]);
                set_flash($token->fetchColumn() . ' → ' . $newStatus, $newStatus === 'Cancelled' ? 'warning' : 'success');
            } else {
                set_flash('That order was already updated — the list has been refreshed.', 'warning');
            }
        }
    } else {
        set_flash('Invalid request.', 'error');
    }
    $back = $_POST['back'] ?? '';
    redirect('admin/orders.php' . (preg_match('/^\?[\w=&%+.-]*$/', $back) ? $back : ''));
}

/* ---------- Filters ---------- */
$views = [
    'active'    => ['In progress', "o.status IN ('Placed','Accepted','Preparing','Ready for Pickup')"],
    'new'       => ['New',         "o.status = 'Placed'"],
    'ready'     => ['Ready',       "o.status = 'Ready for Pickup'"],
    'completed' => ['Completed',   "o.status = 'Completed'"],
    'cancelled' => ['Cancelled',   "o.status = 'Cancelled'"],
    'all'       => ['All',         '1 = 1'],
];
$view      = isset($views[$_GET['view'] ?? '']) ? $_GET['view'] : 'active';
$canteenId = input_id($_GET, 'canteen');
$range     = ($_GET['range'] ?? 'today') === 'all' ? 'all' : 'today';
$search    = strtoupper(trim(mb_substr((string) ($_GET['q'] ?? ''), 0, 20)));

$where  = [$views[$view][1]];
$params = [];
if ($canteenId)        { $where[] = 'o.canteen_id = ?'; $params[] = $canteenId; }
if ($range === 'today') { $where[] = 'o.created_at >= ?'; $params[] = date('Y-m-d 00:00:00'); }
if ($search !== '')    { $where[] = 'o.token_id LIKE ?'; $params[] = '%' . $search . '%'; }

// Oldest first for work in progress (first come, first served); newest first otherwise.
$order  = in_array($view, ['active', 'new', 'ready'], true) ? 'o.created_at ASC, o.id ASC' : 'o.created_at DESC, o.id DESC';
$orders = fetch_orders(implode(' AND ', $where), $params, $order, 200);

$canteens = db()->query('SELECT id, name FROM canteens ORDER BY id')->fetchAll();
$queryString = '?' . http_build_query(array_filter(['view' => $view, 'canteen' => $canteenId, 'range' => $range, 'q' => $search]));
$maxId = (int) db()->query('SELECT COALESCE(MAX(id), 0) FROM orders')->fetchColumn();

admin_start('Orders', 'orders', ['admin_orders.js']);
?>
<form class="admin-filters" method="get" action="">
    <div class="seg" role="tablist">
        <?php foreach ($views as $key => [$label]): ?>
            <a href="?<?= e(http_build_query(array_filter(['view' => $key, 'canteen' => $canteenId, 'range' => $range, 'q' => $search]))) ?>"
               class="<?= $view === $key ? 'is-active' : '' ?>"><?= e($label) ?></a>
        <?php endforeach; ?>
    </div>
    <input type="hidden" name="view" value="<?= e($view) ?>">
    <select name="canteen" onchange="this.form.submit()" aria-label="Canteen">
        <option value="">All canteens</option>
        <?php foreach ($canteens as $c): ?>
            <option value="<?= (int) $c['id'] ?>" <?= $canteenId === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
        <?php endforeach; ?>
    </select>
    <select name="range" onchange="this.form.submit()" aria-label="Date range">
        <option value="today" <?= $range === 'today' ? 'selected' : '' ?>>Today</option>
        <option value="all" <?= $range === 'all' ? 'selected' : '' ?>>All dates</option>
    </select>
    <input type="search" name="q" value="<?= e($search) ?>" placeholder="Token e.g. 007" maxlength="20" aria-label="Search token">
    <button class="btn btn-ghost btn-sm" type="submit">Filter</button>
</form>

<div class="refresh-bar" data-max-id="<?= $maxId ?>">
    <span><span class="crowd-dot crowd--low"></span> Auto-refresh in <b id="refreshIn">20</b>s</span>
    <label class="switch"><input type="checkbox" id="autoRefresh" checked><span class="switch-track"></span>Auto-refresh</label>
</div>

<?php if (!$orders): ?>
    <div class="panel empty-state">
        <img src="<?= url('assets/images/food/coffee.svg') ?>" alt="" width="180" class="empty-art">
        <h3>No <?= $view === 'all' ? '' : e(strtolower($views[$view][0])) . ' ' ?>orders<?= $range === 'today' ? ' today' : '' ?></h3>
        <p>New orders appear here automatically.</p>
    </div>
<?php endif; ?>

<div class="order-board">
    <?php foreach ($orders as $o):
        $next = next_status($o['status']);
        $minutes = max(0, (int) floor((time() - strtotime($o['created_at'])) / 60)); ?>
        <article class="order-card state--<?= e(status_class($o['status'])) ?>">
            <header class="order-card-head">
                <div>
                    <strong class="order-token"><?= e($o['token_id']) ?></strong>
                    <small><?= e($o['canteen_name']) ?> · <?= e(date('g:i A', strtotime($o['created_at']))) ?>
                        <?= in_array($o['status'], ACTIVE_STATUSES, true) ? '· ' . $minutes . ' min ago' : '' ?></small>
                </div>
                <?php render_admin_badge($o['status']); ?>
            </header>

            <ul class="order-card-items">
                <?php foreach ($o['items'] as $it): ?>
                    <li><b><?= (int) $it['quantity'] ?> ×</b> <?= e($it['item_name']) ?></li>
                <?php endforeach; ?>
            </ul>
            <?php if ($o['notes']): ?><p class="order-card-note">“<?= e($o['notes']) ?>”</p><?php endif; ?>

            <details class="order-card-more">
                <summary>Details</summary>
                <dl>
                    <dt>Student</dt><dd><?= e($o['user_name']) ?> · <?= e($o['user_email']) ?></dd>
                    <dt>Placed</dt><dd><?= e(date('d M Y, g:i:s A', strtotime($o['created_at']))) ?></dd>
                    <dt>Last update</dt><dd><?= e(date('d M Y, g:i:s A', strtotime($o['updated_at']))) ?></dd>
                    <dt>Payment</dt><dd><?= e($o['payment_method']) ?></dd>
                </dl>
                <table class="admin-table admin-table--mini">
                    <?php foreach ($o['items'] as $it): ?>
                        <tr><td><?= e($it['item_name']) ?></td><td><?= (int) $it['quantity'] ?> × <?= inr($it['price']) ?></td><td><?= inr($it['subtotal']) ?></td></tr>
                    <?php endforeach; ?>
                </table>
            </details>

            <footer class="order-card-foot">
                <span class="order-total"><?= inr($o['total_amount']) ?> <small>at counter</small></span>
                <div class="order-card-actions">
                    <?php if (in_array($o['status'], ACTIVE_STATUSES, true)): ?>
                        <form method="post" data-confirm="Cancel order <?= e($o['token_id']) ?>?">
                            <?= csrf_field() ?>
                            <input type="hidden" name="order_id" value="<?= (int) $o['id'] ?>">
                            <input type="hidden" name="expected" value="<?= e($o['status']) ?>">
                            <input type="hidden" name="back" value="<?= e($queryString) ?>">
                            <button class="btn-icon btn-icon--danger" name="action" value="cancel" title="Cancel order" aria-label="Cancel order"><svg class="icon"><use href="#i-x"/></svg></button>
                        </form>
                    <?php endif; ?>
                    <?php if ($next): ?>
                        <form method="post">
                            <?= csrf_field() ?>
                            <input type="hidden" name="order_id" value="<?= (int) $o['id'] ?>">
                            <input type="hidden" name="expected" value="<?= e($o['status']) ?>">
                            <input type="hidden" name="back" value="<?= e($queryString) ?>">
                            <button class="btn btn-primary btn-sm btn-advance btn-advance--<?= e(status_class($next)) ?>" name="action" value="advance">
                                <?= $next === 'Completed' ? 'Picked up ✓' : 'Mark ' . e($next) ?>
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </footer>
        </article>
    <?php endforeach; ?>
</div>
<?php admin_end(); ?>
