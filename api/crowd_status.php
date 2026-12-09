<?php
/**
 * API: live crowd estimate for every canteen (polled by the crowd meters).
 * GET → { ok, canteens: [ {id, is_open, percent, level, label, wait_minutes, active_orders} ], time }
 * The calculation is crowd_info() in includes/functions.php.
 */
require_once __DIR__ . '/../includes/api.php';
require_once __DIR__ . '/../includes/data.php';

$out = [];
foreach (get_canteens() as $c) {
    $out[] = ['id' => $c['id'], 'name' => $c['name'], 'is_open' => (bool) $c['is_open']] + $c['crowd'];
}

json_out(['ok' => true, 'canteens' => $out, 'time' => date('H:i:s')]);
