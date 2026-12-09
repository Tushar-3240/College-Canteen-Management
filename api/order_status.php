<?php
/**
 * API: current status of the logged-in student's orders (used by AJAX polling).
 * GET ?ids=12,15        → those orders (only if they belong to this user)
 * GET (no ids)          → all of today's unfinished orders of this user
 */
require_once __DIR__ . '/../includes/api.php';
require_once __DIR__ . '/../includes/orders.php';

$user = require_api_login();

$ids = array_values(array_filter(array_map('intval', explode(',', (string) ($_GET['ids'] ?? ''))), fn($id) => $id > 0));
$ids = array_slice(array_unique($ids), 0, 50);

if ($ids) {
    $in = implode(',', array_fill(0, count($ids), '?'));
    $stmt = db()->prepare("SELECT id, token_id, status, created_at, updated_at FROM orders WHERE user_id = ? AND id IN ($in)");
    $stmt->execute(array_merge([$user['id']], $ids));
} else {
    $stmt = db()->prepare("SELECT id, token_id, status, created_at, updated_at FROM orders
                           WHERE user_id = ? AND created_at >= ? AND status IN ('Placed','Accepted','Preparing','Ready for Pickup')");
    $stmt->execute([$user['id'], date('Y-m-d 00:00:00')]);
}

json_out([
    'ok'     => true,
    'orders' => array_map('order_public', $stmt->fetchAll()),
    'time'   => date('H:i:s'),
]);
