<?php
/**
 * CanteenQ — helpers for the JSON endpoints in api/.
 *
 * Every API answer has the same shape:
 *   success: { "ok": true,  ...data }
 *   failure: { "ok": false, "error": "message for the user" }
 */
require_once __DIR__ . '/auth.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');            // always fresh data for AJAX polling

/** Send a JSON answer and stop. */
function json_out(array $data, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function json_error(string $message, int $status = 400): void
{
    json_out(['ok' => false, 'error' => $message], $status);
}

/** Read the JSON body sent by fetch(). Returns [] if it's missing or invalid. */
function read_json(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || strlen($raw) > 20000) return [];      // refuse huge bodies
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

/** Endpoint that changes data: must be POST and carry the CSRF token. */
function require_post_with_csrf(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_error('Method not allowed.', 405);
    verify_csrf();
}

/** Endpoint for logged-in users only. */
function require_api_login(): array
{
    $user = current_user();
    if (!$user) json_error('Please sign in to continue.', 401);
    return $user;
}

/**
 * Clean up a cart sent from the browser into [menu_item_id => quantity].
 * Rejects anything that isn't a positive whole number. Returns null if invalid.
 */
function clean_cart_lines($items): ?array
{
    if (!is_array($items) || count($items) === 0 || count($items) > 30) return null;
    $lines = [];
    foreach ($items as $line) {
        $id  = filter_var($line['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $qty = filter_var($line['qty'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => MAX_QTY_PER_ITEM]]);
        if ($id === false || $qty === false) return null;
        $lines[$id] = ($lines[$id] ?? 0) + $qty;
        if ($lines[$id] > MAX_QTY_PER_ITEM) return null;
    }
    return $lines;
}
