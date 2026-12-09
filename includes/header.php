<?php
/**
 * Shared page header + navigation.
 * Before including, a page may set:
 *   $pageTitle  — text for the browser tab
 *   $pageCss    — array of extra CSS files in assets/css/
 *   $bodyClass  — extra class on <body>
 */
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/data.php';

$pageTitle = $pageTitle ?? SITE_NAME;
$pageCss   = $pageCss ?? [];
$bodyClass = $bodyClass ?? '';
$page      = current_page();
$user      = current_user();
$flash     = take_flash();

// Students: today's unfinished orders (for the "ready" banner and live alerts).
$activeOrders = [];
if ($user && $user['role'] === 'student') {
    $stmt = db()->prepare("SELECT token_id, status, canteen_id FROM orders
                           WHERE user_id = ? AND created_at >= ? AND status IN ('Placed','Accepted','Preparing','Ready for Pickup')
                           ORDER BY id DESC");
    $stmt->execute([$user['id'], date('Y-m-d 00:00:00')]);
    $activeOrders = $stmt->fetchAll();
}
$readyOrders = array_filter($activeOrders, fn($o) => $o['status'] === 'Ready for Pickup');

// Experiment 5: count this visit (once per browser session, public pages only).
if (strpos($_SERVER['SCRIPT_NAME'] ?? '', '/admin/') === false) record_visit();

// Nav items: [file, label, icon id]
$navItems = [
    ['index.php',     'Home',             'i-home'],
    ['dashboard.php', 'Explore Canteens', 'i-compass'],
    ['my_orders.php', 'My Orders',        'i-bag'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="CanteenQ — order from your campus canteens, skip the queue and pick up with a token.">
    <meta name="theme-color" content="#F47B35">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <title><?= e($pageTitle) ?></title>
    <link rel="icon" href="<?= asset('images/favicon.svg') ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= asset('css/style.css') ?>">
    <?php foreach ($pageCss as $css): ?>
        <link rel="stylesheet" href="<?= asset('css/' . $css) ?>">
    <?php endforeach; ?>
</head>
<body class="<?= e($bodyClass) ?>" data-base="<?= e(base_url()) ?>" data-user="<?= $user ? (int) $user['id'] : '' ?>" data-active-orders="<?= count($activeOrders) ?>">

<?php include __DIR__ . '/icons.php'; ?>

<a class="skip-link" href="#main">Skip to content</a>

<header class="site-header" id="siteHeader">
    <div class="container header-inner">
        <a class="brand" href="<?= url('index.php') ?>" aria-label="CanteenQ home">
            <img src="<?= url('assets/images/logo-mark.svg') ?>" alt="" class="brand-mark" width="36" height="36">
            <span class="brand-word">Canteen<span>Q</span></span>
        </a>

        <nav class="main-nav" aria-label="Main">
            <?php foreach ($navItems as [$file, $label, $icon]): ?>
                <a href="<?= url($file) ?>" class="nav-link<?= $page === $file ? ' is-active' : '' ?>">
                    <svg class="icon"><use href="#<?= $icon ?>"/></svg><?= e($label) ?>
                    <?php if ($file === 'my_orders.php' && $activeOrders): ?><span class="nav-dot" title="<?= count($activeOrders) ?> in progress"><?= count($activeOrders) ?></span><?php endif; ?>
                </a>
            <?php endforeach; ?>
            <a href="<?= url('index.php#about') ?>" class="nav-link">
                <svg class="icon"><use href="#i-info"/></svg>About
            </a>
            <?php if ($user): ?>
                <!-- Account menu: <details> opens and closes without any JavaScript -->
                <details class="account-menu">
                    <summary class="nav-link">
                        <span class="avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($user['name'], 0, 1))) ?></span>
                        <?= e(explode(' ', $user['name'])[0]) ?>
                        <svg class="icon chevron" viewBox="0 0 24 24"><path d="m6 9 6 6 6-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                    </summary>
                    <div class="account-dropdown">
                        <div class="account-head">
                            <strong><?= e($user['name']) ?></strong>
                            <small><?= e($user['email']) ?></small>
                        </div>
                        <a href="<?= url('profile.php') ?>"><svg class="icon"><use href="#i-user"/></svg>Profile</a>
                        <a href="<?= url('my_orders.php') ?>"><svg class="icon"><use href="#i-bag"/></svg>My Orders</a>
                        <?php if ($user['role'] === 'admin'): ?>
                            <a href="<?= url('admin/dashboard.php') ?>"><svg class="icon"><use href="#i-chef"/></svg>Admin Dashboard</a>
                        <?php endif; ?>
                        <form action="<?= url('logout.php') ?>" method="post">
                            <?= csrf_field() ?>
                            <button type="submit"><svg class="icon"><use href="#i-logout"/></svg>Log out</button>
                        </form>
                    </div>
                </details>
            <?php else: ?>
                <a href="<?= url('login.php') ?>" class="nav-link<?= $page === 'login.php' ? ' is-active' : '' ?>">
                    <svg class="icon"><use href="#i-user"/></svg>Sign In
                </a>
            <?php endif; ?>
        </nav>

        <a href="<?= url('cart.php') ?>" class="cart-btn" aria-label="Cart">
            <svg class="icon"><use href="#i-cart"/></svg>
            <span class="cart-btn__label">Cart</span>
            <span class="cart-count" data-cart-count hidden>0</span>
        </a>
    </div>
</header>

<!-- Mobile bottom tab bar (shown on phones instead of the top links) -->
<nav class="tabbar" aria-label="Mobile">
    <a href="<?= url('index.php') ?>" class="<?= $page === 'index.php' ? 'is-active' : '' ?>"><svg class="icon"><use href="#i-home"/></svg>Home</a>
    <a href="<?= url('dashboard.php') ?>" class="<?= $page === 'dashboard.php' ? 'is-active' : '' ?>"><svg class="icon"><use href="#i-compass"/></svg>Explore</a>
    <a href="<?= url('my_orders.php') ?>" class="<?= $page === 'my_orders.php' ? 'is-active' : '' ?>"><svg class="icon"><use href="#i-bag"/></svg>Orders</a>
    <a href="<?= url('cart.php') ?>" class="tabbar-cart<?= $page === 'cart.php' ? ' is-active' : '' ?>"><svg class="icon"><use href="#i-cart"/></svg>Cart<span class="cart-count" data-cart-count hidden>0</span></a>
    <?php $accountPage = $user ? 'profile.php' : 'login.php'; ?>
    <a href="<?= url($accountPage) ?>" class="<?= in_array($page, ['login.php', 'register.php', 'profile.php'], true) ? 'is-active' : '' ?>"><svg class="icon"><use href="#i-user"/></svg><?= $user ? 'Account' : 'Sign In' ?></a>
</nav>

<?php if ($readyOrders && $page !== 'my_orders.php' && $page !== 'track_order.php' && $page !== 'order_success.php'): ?>
    <a class="ready-strip" href="<?= url('my_orders.php') ?>">
        <svg class="icon"><use href="#i-bell"/></svg>
        <span><b><?= count($readyOrders) === 1 ? 'Order ' . e(reset($readyOrders)['token_id']) . ' is' : count($readyOrders) . ' orders are' ?> ready for pickup!</b> Show your token at the counter.</span>
        <svg class="icon"><use href="#i-arrow"/></svg>
    </a>
<?php endif; ?>

<div class="toast-stack" id="toastStack" aria-live="polite"></div>
<?php if ($flash): ?>
    <!-- One-time message from the previous page; main.js shows it as a toast -->
    <div id="flashData" hidden data-type="<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
<?php endif; ?>

<main id="main">
