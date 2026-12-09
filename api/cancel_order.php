<?php
/**
 * API: a student cancels their own order.
 * POST JSON { id }  + X-CSRF-Token
 * Allowed only within CANCEL_WINDOW_MINUTES of placing AND before preparation
 * starts (status Placed or Accepted). The rule is checked inside the UPDATE
 * itself, so it can't be bypassed even if two requests arrive together.
 */
require_once __DIR__ . '/../includes/api.php';
require_once __DIR__ . '/../includes/orders.php';

require_post_with_csrf();
$user = require_api_login();

$id = filter_var(read_json()['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$id) json_error('Invalid order.');

$cutoff = date('Y-m-d H:i:s', time() - CANCEL_WINDOW_MINUTES * 60);
$stmt = db()->prepare(
    "UPDATE orders SET status = 'Cancelled', updated_at = ?
     WHERE id = ? AND user_id = ? AND status IN ('Placed', 'Accepted') AND created_at >= ?"
);
$stmt->execute([date('Y-m-d H:i:s'), $id, $user['id'], $cutoff]);

if ($stmt->rowCount() === 1) {
    json_out(['ok' => true, 'message' => 'Your order has been cancelled.']);
}

// Explain why it couldn't be cancelled.
$check = db()->prepare('SELECT status FROM orders WHERE id = ? AND user_id = ?');
$check->execute([$id, $user['id']]);
$status = $check->fetchColumn();
if ($status === false)             json_error('Order not found.', 404);
if ($status === 'Cancelled')       json_error('This order is already cancelled.', 409);
if (!in_array($status, ['Placed', 'Accepted'], true)) {
    json_error('The kitchen has already started on this order, so it can\'t be cancelled.', 409);
}
json_error('The ' . CANCEL_WINDOW_MINUTES . '-minute cancellation window has passed.', 409);
