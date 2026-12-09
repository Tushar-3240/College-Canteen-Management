<?php
/**
 * CanteenQ — shared helper functions.
 */
require_once __DIR__ . '/config.php';

/**
 * Escape text before printing it into HTML (prevents XSS).
 * Use it for EVERY value that came from a user or the database.
 */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Work out the URL path of the project folder, e.g. "/CanteenQ".
 * Example: the browser asked for /CanteenQ/admin/orders.php, and that file
 * is "admin/orders.php" inside the project — so the base is "/CanteenQ".
 * This works whatever the folder is called.
 */
function base_url(): string
{
    static $base = null;
    if ($base !== null) return $base;

    if (BASE_URL_OVERRIDE !== null) {
        return $base = rtrim(BASE_URL_OVERRIDE, '/');
    }
    $projectDir = str_replace('\\', '/', realpath(__DIR__ . '/..'));
    $scriptFile = str_replace('\\', '/', realpath($_SERVER['SCRIPT_FILENAME'] ?? '') ?: '');
    $scriptUrl  = $_SERVER['SCRIPT_NAME'] ?? '';

    $base = '';
    if ($scriptFile !== '' && stripos($scriptFile, $projectDir) === 0) {
        $relative = substr($scriptFile, strlen($projectDir));          // "/admin/orders.php"
        $base = substr($scriptUrl, 0, strlen($scriptUrl) - strlen($relative));
    }
    return $base = rtrim($base, '/');
}

/** Build a link to a page inside the project: url('menu.php?id=1') */
function url(string $path = ''): string
{
    return base_url() . '/' . ltrim($path, '/');
}

/** Link to a file in assets/ with a version stamp so browsers reload changed CSS/JS. */
function asset(string $path): string
{
    $file = __DIR__ . '/../assets/' . ltrim($path, '/');
    $v = is_file($file) ? filemtime($file) : 1;
    return url('assets/' . ltrim($path, '/')) . '?v=' . $v;
}

/** Format a number as Indian Rupees, e.g. ₹120 or ₹45.50 */
function inr($amount): string
{
    $amount = (float) $amount;
    $decimals = (floor($amount) == $amount) ? 0 : 2;
    return '₹' . number_format($amount, $decimals);
}

/**
 * CROWD METER LOGIC (documented in README).
 *
 *   load     = active orders (Placed + Accepted + Preparing) × 1
 *            + orders Ready for Pickup × 0.5   (students waiting at the counter)
 *   crowd %  = load ÷ capacity × 100, capped at 100
 *   wait     = average prep time × (1 + crowd% ÷ 100)
 *              → an empty canteen = normal prep time, a full one = double
 *
 * capacity = how many orders the kitchen can handle comfortably at once
 *            (set per canteen by the admin).
 *
 * This is an ESTIMATE from live orders, not a head-count of people.
 */
function crowd_info(int $activeOrders, int $readyOrders, int $capacity, int $avgPrepMinutes): array
{
    $capacity = max(1, $capacity);
    $load     = $activeOrders + 0.5 * $readyOrders;
    $percent  = (int) min(100, round($load / $capacity * 100));
    $wait     = (int) round($avgPrepMinutes * (1 + $percent / 100));

    if ($percent < 30)      { $level = 'low';       $label = 'Low'; }
    elseif ($percent < 60)  { $level = 'moderate';  $label = 'Moderate'; }
    elseif ($percent < 85)  { $level = 'high';      $label = 'High'; }
    else                    { $level = 'very-busy'; $label = 'Very Busy'; }

    return [
        'percent'       => $percent,
        'level'         => $level,     // used as a CSS class: crowd--low etc.
        'label'         => $label,
        'wait_minutes'  => $wait,
        'active_orders' => $activeOrders,
    ];
}

/** Which page is open? Used to highlight the current nav link. */
function current_page(): string
{
    return basename($_SERVER['SCRIPT_NAME'] ?? '');
}

/** Picture for a food item: its own photo if set, otherwise the category illustration. */
function food_image(?string $image, string $categoryArt): string
{
    if ($image && is_file(__DIR__ . '/../assets/images/food/' . $image)) {
        return url('assets/images/food/' . $image);
    }
    return url('assets/images/food/' . $categoryArt . '.svg');
}
