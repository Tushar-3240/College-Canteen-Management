<?php
/**
 * API: place an order.
 * POST JSON { items: [ {id, qty}, … ], notes: "…" }   + header X-CSRF-Token
 *
 * Steps (all checked on the server — the browser is never trusted):
 *   1. Logged-in user + valid CSRF token
 *   2. Clean and validate the cart lines and the note
 *   3. Look up real prices and availability in MySQL
 *   4. One canteen only, canteen open, student not over the active-order limit
 *   5. In ONE transaction: token number → order row → order item rows
 *      If anything fails, rollBack() undoes everything — no half-saved orders.
 */
require_once __DIR__ . '/../includes/api.php';
require_once __DIR__ . '/../includes/orders.php';

require_post_with_csrf();
$user = require_api_login();

if ($user['role'] === 'admin') {
    json_error('Admin accounts manage orders — please use a student account to order.', 403);
}

$body  = read_json();
$lines = clean_cart_lines($body['items'] ?? null);
if ($lines === null) json_error('Your cart looks invalid. Please clear it and add items again.');

// Optional note: plain text, max 150 characters, no control characters.
$notes = trim(preg_replace('/[\x00-\x1F\x7F]+/u', ' ', (string) ($body['notes'] ?? '')));
if (mb_strlen($notes) > 150) json_error('The note for the kitchen can be at most 150 characters.');
$notes = $notes === '' ? null : $notes;

[$rows, $problems, $total, $canteenId] = price_cart($lines);
if ($problems)   json_error($problems[0]['message'], 409);
if (!$canteenId) json_error('Your cart is empty.');

$canteen = db()->prepare('SELECT id, name, is_open FROM canteens WHERE id = ?');
$canteen->execute([$canteenId]);
$canteen = $canteen->fetch();
if (!$canteen['is_open']) json_error($canteen['name'] . ' is not taking orders right now.', 409);

if (count_active_orders($user['id']) >= MAX_ACTIVE_ORDERS) {
    json_error('You already have ' . MAX_ACTIVE_ORDERS . ' orders in progress. Please collect them before ordering more.', 429);
}

$pdo = db();
try {
    $pdo->beginTransaction();

    $token = make_token(next_token_number());
    $now   = date('Y-m-d H:i:s');

    $pdo->prepare(
        'INSERT INTO orders (user_id, canteen_id, token_id, total_amount, status, payment_method, notes, created_at, updated_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
    )->execute([$user['id'], $canteenId, $token, $total, 'Placed', 'Pay at Counter', $notes, $now, $now]);
    $orderId = (int) $pdo->lastInsertId();

    $insertItem = $pdo->prepare(
        'INSERT INTO order_items (order_id, menu_item_id, item_name, quantity, price, subtotal) VALUES (?, ?, ?, ?, ?, ?)'
    );
    foreach ($lines as $itemId => $qty) {
        $row = $rows[$itemId];
        $insertItem->execute([$orderId, $itemId, $row['item_name'], $qty, $row['price'], round($row['price'] * $qty, 2)]);
    }

    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('Place order failed: ' . $e->getMessage());
    json_error('We could not place your order. Nothing was charged — please try again.', 500);
}

json_out([
    'ok'       => true,
    'token'    => $token,
    'total'    => $total,
    'redirect' => url('order_success.php?token=' . urlencode($token)),
]);
