<?php
/**
 * Admin panel layout: sidebar + top bar. Every admin page does:
 *   require_once __DIR__ . '/../includes/admin_layout.php';   (checks admin role)
 *   admin_start('Orders', 'orders');  … page …  admin_end();
 */
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/data.php';
require_once __DIR__ . '/orders.php';
require_admin();

/** POST handlers in admin pages call this first. */
function admin_post_guard(): void
{
    verify_csrf();
}

function admin_start(string $title, string $active, array $js = []): void
{
    $GLOBALS['adminJs'] = $js;
    $user  = current_user();
    $flash = take_flash();
    $activeCount = (int) db()->query(
        "SELECT COUNT(*) FROM orders WHERE status IN ('Placed','Accepted','Preparing','Ready for Pickup') AND created_at >= '" . date('Y-m-d 00:00:00') . "'"
    )->fetchColumn();
    $nav = [
        ['dashboard',  'dashboard.php',        'Dashboard',  'i-home'],
        ['orders',     'orders.php',           'Orders',     'i-receipt'],
        ['menu',       'manage_menu.php',      'Menu items', 'i-chef'],
        ['canteens',   'manage_canteens.php',  'Canteens',   'i-compass'],
    ];
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <meta name="robots" content="noindex">
    <title><?= e($title) ?> — CanteenQ Admin</title>
    <link rel="icon" href="<?= asset('images/favicon.svg') ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= asset('css/style.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/orders.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/admin.css') ?>">
</head>
<body class="admin-body" data-base="<?= e(base_url()) ?>">
<?php include __DIR__ . '/icons.php'; ?>

<div class="toast-stack" id="toastStack" aria-live="polite"></div>
<?php if ($flash): ?>
    <div id="flashData" hidden data-type="<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
<?php endif; ?>

<div class="admin-shell">
    <aside class="admin-side">
        <a class="brand brand--light" href="<?= url('admin/dashboard.php') ?>">
            <img src="<?= url('assets/images/logo-mark.svg') ?>" alt="" class="brand-mark" width="34" height="34">
            <span class="brand-word">Canteen<span>Q</span></span>
        </a>
        <span class="admin-tag">Admin</span>
        <nav class="admin-nav" aria-label="Admin">
            <?php foreach ($nav as [$key, $file, $label, $icon]): ?>
                <a href="<?= url('admin/' . $file) ?>" class="<?= $active === $key ? 'is-active' : '' ?>">
                    <svg class="icon"><use href="#<?= $icon ?>"/></svg><?= e($label) ?>
                    <?php if ($key === 'orders' && $activeCount): ?><span class="nav-dot"><?= $activeCount ?></span><?php endif; ?>
                </a>
            <?php endforeach; ?>
            <hr>
            <a href="<?= url('practicals/index.php') ?>"><svg class="icon"><use href="#i-bolt"/></svg>Lab demonstrations</a>
            <a href="<?= url('index.php') ?>"><svg class="icon"><use href="#i-arrow"/></svg>View website</a>
        </nav>
        <div class="admin-me">
            <span class="avatar"><?= e(mb_strtoupper(mb_substr($user['name'], 0, 1))) ?></span>
            <span><strong><?= e($user['name']) ?></strong><small><?= e($user['email']) ?></small></span>
            <form action="<?= url('logout.php') ?>" method="post">
                <?= csrf_field() ?>
                <button type="submit" title="Log out" aria-label="Log out"><svg class="icon"><use href="#i-logout"/></svg></button>
            </form>
        </div>
    </aside>

    <main class="admin-main" id="main">
        <header class="admin-top">
            <h1><?= e($title) ?></h1>
            <span class="admin-clock"><?= e(date('D, d M Y')) ?></span>
        </header>
<?php
}

function admin_end(): void
{ ?>
    </main>
</div>
<script src="<?= asset('js/main.js') ?>"></script>
<script src="<?= asset('js/admin.js') ?>"></script>
<?php foreach ($GLOBALS['adminJs'] ?? [] as $js): ?>
    <script src="<?= asset('js/' . $js) ?>"></script>
<?php endforeach; ?>
</body>
</html>
<?php
}

/** Status badge (same colours as the student pages). */
function render_admin_badge(string $status): void
{
    echo '<span class="status-badge status--' . e(status_class($status)) . '">' . e($status) . '</span>';
}

/** Read a positive whole-number id from GET/POST, or null. */
function input_id(array $source, string $key): ?int
{
    $v = filter_var($source[$key] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    return $v === false ? null : $v;
}
