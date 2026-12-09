<?php
/**
 * CanteenQ — order logic shared by the student pages, the APIs and the admin panel.
 */
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

/* ---------- Order statuses ---------- */

const ORDER_FLOW = ['Placed', 'Accepted', 'Preparing', 'Ready for Pickup', 'Completed'];   // normal path
const ACTIVE_STATUSES = ['Placed', 'Accepted', 'Preparing', 'Ready for Pickup'];

/** The step an admin can move an order to next (or null at the end / when cancelled). */
function next_status(string $status): ?string
{
    $i = array_search($status, ORDER_FLOW, true);
    return ($i !== false && $i < count(ORDER_FLOW) - 1) ? ORDER_FLOW[$i + 1] : null;
}

/** Position on the progress tracker: 0 = Placed … 4 = Completed, -1 = Cancelled. */
function status_step(string $status): int
{
    $i = array_search($status, ORDER_FLOW, true);
    return $i === false ? -1 : $i;
}

/** CSS-friendly name: "Ready for Pickup" → "ready-for-pickup" */
function status_class(string $status): string
{
    return strtolower(str_replace(' ', '-', $status));
}

/**
 * Can the student still cancel? Only within CANCEL_WINDOW_MINUTES of placing,
 * and only before the kitchen starts preparing (Placed or Accepted).
 * Returns seconds left (0 = can't cancel).
 */
function cancel_seconds_left(array $order): int
{
    if (!in_array($order['status'], ['Placed', 'Accepted'], true)) return 0;
    $deadline = strtotime($order['created_at']) + CANCEL_WINDOW_MINUTES * 60;
    return max(0, $deadline - time());
}

/* ---------- Prices: always from the database, never from the browser ---------- */

/**
 * Look up the real menu rows for the items in a cart.
 * $lines = [menu_item_id => quantity]
 * Returns [rows by id, list of problems, total in rupees, canteen_id or null].
 */
function price_cart(array $lines): array
{
    $ids = array_keys($lines);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));   // "?,?,?" — one per id
    $stmt = db()->prepare(
        "SELECT m.id, m.canteen_id, m.item_name, m.price, m.is_available, m.is_veg, m.image,
                cat.icon, c.name AS canteen_name, c.is_open
         FROM menu_items m
         JOIN categories cat ON cat.id = m.category_id
         JOIN canteens c     ON c.id = m.canteen_id
         WHERE m.id IN ($placeholders)"
    );
    $stmt->execute($ids);

    $rows = [];
    foreach ($stmt->fetchAll() as $row) $rows[(int) $row['id']] = $row;

    $problems = [];
    $canteenIds = [];
    $totalPaise = 0;                              // work in paise (whole numbers) to avoid rounding errors
    foreach ($lines as $id => $qty) {
        if (!isset($rows[$id])) {
            $problems[] = ['id' => $id, 'reason' => 'removed', 'message' => 'An item in your cart is no longer on the menu.'];
            continue;
        }
        $row = $rows[$id];
        $canteenIds[(int) $row['canteen_id']] = true;
        if (!(int) $row['is_available']) {
            $problems[] = ['id' => $id, 'reason' => 'unavailable', 'message' => $row['item_name'] . ' is currently unavailable.'];
        }
        $totalPaise += (int) round($row['price'] * 100) * $qty;
    }
    if (count($canteenIds) > 1) {
        $problems[] = ['id' => null, 'reason' => 'mixed', 'message' => 'A cart can only contain items from one canteen.'];
    }
    $canteenId = count($canteenIds) === 1 ? array_key_first($canteenIds) : null;
    return [$rows, $problems, $totalPaise / 100, $canteenId];
}

/* ---------- Tokens ---------- */

/**
 * Next token number for today, e.g. 1, 2, 3…
 * One atomic statement: if today's row exists it adds 1, otherwise it creates it.
 * LAST_INSERT_ID(x) remembers x for this connection, so two students ordering
 * at the same instant can never receive the same number.
 * Must be called inside the order transaction.
 */
function next_token_number(): int
{
    // [mysql-token-start]
    db()->prepare(
        'INSERT INTO token_counters (order_date, last_number) VALUES (?, LAST_INSERT_ID(1))
         ON DUPLICATE KEY UPDATE last_number = LAST_INSERT_ID(last_number + 1)'
    )->execute([date('Y-m-d')]);
    return (int) db()->query('SELECT LAST_INSERT_ID()')->fetchColumn();
    // [mysql-token-end]
}

/** Format: CQ-YYYYMMDD-NNN  (e.g. CQ-20261209-007) */
function make_token(int $number): string
{
    return 'CQ-' . date('Ymd') . '-' . str_pad((string) $number, 3, '0', STR_PAD_LEFT);
}

/* ---------- Reading orders ---------- */

/**
 * Orders with their items and canteen name.
 * $where / $params filter the orders, e.g. ('o.user_id = ?', [5]).
 */
function fetch_orders(string $where, array $params, string $orderBy = 'o.created_at DESC', int $limit = 100): array
{
    $stmt = db()->prepare(
        "SELECT o.*, c.name AS canteen_name, c.avg_prep_minutes, u.name AS user_name, u.email AS user_email
         FROM orders o
         JOIN canteens c ON c.id = o.canteen_id
         JOIN users u    ON u.id = o.user_id
         WHERE $where
         ORDER BY $orderBy
         LIMIT " . (int) $limit
    );
    $stmt->execute($params);
    $orders = $stmt->fetchAll();
    if (!$orders) return [];

    // Items for all these orders in one query.
    $ids = array_column($orders, 'id');
    $in  = implode(',', array_fill(0, count($ids), '?'));
    $itemStmt = db()->prepare(
        "SELECT oi.*, m.is_veg
         FROM order_items oi LEFT JOIN menu_items m ON m.id = oi.menu_item_id
         WHERE oi.order_id IN ($in) ORDER BY oi.id"
    );
    $itemStmt->execute($ids);
    $byOrder = [];
    foreach ($itemStmt->fetchAll() as $item) $byOrder[$item['order_id']][] = $item;

    foreach ($orders as &$o) {
        $o['items'] = $byOrder[$o['id']] ?? [];
        $o['item_count'] = array_sum(array_column($o['items'], 'quantity'));
    }
    unset($o);
    return $orders;
}

/** Number of unfinished orders a student has (used to limit spam orders). */
function count_active_orders(int $userId): int
{
    $stmt = db()->prepare("SELECT COUNT(*) FROM orders WHERE user_id = ? AND status IN ('Placed','Accepted','Preparing','Ready for Pickup') AND created_at >= ?");
    $stmt->execute([$userId, date('Y-m-d 00:00:00')]);
    return (int) $stmt->fetchColumn();
}

/** Small JSON-safe summary used by the status-polling API and the pages. */
function order_public(array $o): array
{
    return [
        'id'          => (int) $o['id'],
        'token'       => $o['token_id'],
        'status'      => $o['status'],
        'step'        => status_step($o['status']),
        'cancel_left' => cancel_seconds_left($o),
        'updated_at'  => $o['updated_at'],
    ];
}
