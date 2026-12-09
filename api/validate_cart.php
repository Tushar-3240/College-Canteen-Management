<?php
/**
 * API: check a cart against the database.
 * POST JSON { items: [ {id, qty}, … ] }
 * Answers with the REAL current names, prices and availability, plus any problems
 * (item removed, sold out, mixed canteens, canteen closed).
 * Read-only, so it doesn't need a login or CSRF token.
 */
require_once __DIR__ . '/../includes/api.php';
require_once __DIR__ . '/../includes/orders.php';
require_once __DIR__ . '/../includes/data.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_error('Method not allowed.', 405);

$lines = clean_cart_lines(read_json()['items'] ?? null);
if ($lines === null) json_error('Your cart looks invalid. Please clear it and add items again.');

[$rows, $problems, $total, $canteenId] = price_cart($lines);

$out = [];
foreach ($lines as $id => $qty) {
    if (!isset($rows[$id])) continue;
    $r = $rows[$id];
    $out[] = [
        'id'        => (int) $r['id'],
        'name'      => $r['item_name'],
        'price'     => (float) $r['price'],
        'veg'       => (int) $r['is_veg'],
        'available' => (bool) $r['is_available'],
        'qty'       => $qty,
        'subtotal'  => round($r['price'] * $qty, 2),
        'image'     => food_image($r['image'], $r['icon']),
    ];
}

$canteen = null;
if ($canteenId) {
    $c = get_canteens($canteenId)[0];
    $canteen = [
        'id'      => $c['id'],
        'name'    => $c['name'],
        'is_open' => (bool) $c['is_open'],
        'wait'    => $c['crowd']['wait_minutes'],
        'crowd'   => $c['crowd'],
        'image'   => url('assets/images/canteens/' . $c['image']),
    ];
    if (!$c['is_open']) {
        $problems[] = ['id' => null, 'reason' => 'closed', 'message' => $c['name'] . ' is not taking orders right now.'];
    }
}

json_out([
    'ok'       => true,
    'canteen'  => $canteen,
    'lines'    => $out,
    'problems' => $problems,
    'total'    => $total,
    'can_order'=> count($problems) === 0 && count($out) > 0,
]);
