<?php
/**
 * Split-screen layout shared by login.php and register.php.
 * Left: food photo + why CanteenQ.  Right: the form (printed by the page).
 */
require_once __DIR__ . '/auth.php';

function auth_layout_start(string $title): void
{
    $flash = take_flash();
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#F47B35">
    <title><?= e($title) ?> — CanteenQ</title>
    <link rel="icon" href="<?= asset('images/favicon.svg') ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= asset('css/style.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/auth.css') ?>">
</head>
<body class="auth-body" data-base="<?= e(base_url()) ?>">

<svg width="0" height="0" style="position:absolute" aria-hidden="true">
    <symbol id="i-eye" viewBox="0 0 24 24"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z" fill="none" stroke="currentColor" stroke-width="1.8"/><circle cx="12" cy="12" r="3" fill="none" stroke="currentColor" stroke-width="1.8"/></symbol>
    <symbol id="i-eye-off" viewBox="0 0 24 24"><path d="M3 3l18 18M10.6 5.1A10.8 10.8 0 0 1 12 5c6.5 0 10 7 10 7a17 17 0 0 1-3.2 4.1M6.6 6.6C3.7 8.4 2 12 2 12s3.5 7 10 7a9.7 9.7 0 0 0 5.4-1.6M9.9 9.9a3 3 0 0 0 4.2 4.2" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></symbol>
    <symbol id="i-check" viewBox="0 0 24 24"><path d="m5 12 5 5 9-10" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></symbol>
    <symbol id="i-arrow-left" viewBox="0 0 24 24"><path d="M19 12H5m6 6-6-6 6-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></symbol>
    <symbol id="i-bolt" viewBox="0 0 24 24"><path d="M13 2 4 14h7l-1 8 9-12h-7z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></symbol>
    <symbol id="i-ticket" viewBox="0 0 24 24"><path d="M3 8a2 2 0 0 0 0 4v0a2 2 0 0 0 0 4v2h18v-2a2 2 0 0 1 0-4 2 2 0 0 1 0-4V6H3z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></symbol>
    <symbol id="i-bell" viewBox="0 0 24 24"><path d="M6 16V11a6 6 0 0 1 12 0v5l2 2H4z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="M10 20a2 2 0 0 0 4 0" fill="none" stroke="currentColor" stroke-width="1.8"/></symbol>
</svg>

<div class="toast-stack" id="toastStack" aria-live="polite"></div>
<?php if ($flash): ?>
    <div id="flashData" hidden data-type="<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
<?php endif; ?>

<div class="auth-split">
    <aside class="auth-visual" aria-hidden="true">
        <img src="<?= url('assets/images/canteens/kaapi-kuteera-wide.jpg') ?>" alt="" class="auth-visual-bg">
        <div class="auth-visual-inner">
            <a class="brand brand--light" href="<?= url('index.php') ?>" tabindex="-1">
                <img src="<?= url('assets/images/logo-mark.svg') ?>" alt="" class="brand-mark" width="40" height="40">
                <span class="brand-word">Canteen<span>Q</span></span>
            </a>
            <div class="auth-pitch">
                <h2>Good food.<br>Less waiting.</h2>
                <ul>
                    <li><svg class="icon"><use href="#i-bolt"/></svg>See which canteen is quiet right now</li>
                    <li><svg class="icon"><use href="#i-ticket"/></svg>Order ahead, get a token</li>
                    <li><svg class="icon"><use href="#i-bell"/></svg>Know the moment it's ready</li>
                </ul>
            </div>
            <div class="auth-plates">
                <img src="<?= url('assets/images/food/coffee.svg') ?>" alt="">
                <img src="<?= url('assets/images/food/south-indian.svg') ?>" alt="">
                <img src="<?= url('assets/images/food/pastry.svg') ?>" alt="">
            </div>
        </div>
    </aside>

    <main class="auth-main" id="main">
        <a class="auth-back" href="<?= url('index.php') ?>"><svg class="icon"><use href="#i-arrow-left"/></svg>Back to CanteenQ</a>
        <div class="auth-card">
<?php
}

function auth_layout_end(): void
{ ?>
        </div>
    </main>
</div>

<script src="<?= asset('js/main.js') ?>"></script>
<script src="<?= asset('js/validation.js') ?>"></script>
</body>
</html>
<?php
}

/**
 * One form field with a floating label, an icon-free clean look and an error line.
 * $type: text | email | password
 */
function auth_field(string $name, string $label, string $type, string $value, string $error,
                    string $autocomplete, array $attrs = []): void
{
    $id = 'f-' . $name;
    $extra = '';
    foreach ($attrs as $k => $v) $extra .= ' ' . $k . '="' . e($v) . '"';
    ?>
    <div class="field<?= $error ? ' has-error' : '' ?>">
        <input id="<?= $id ?>" name="<?= e($name) ?>" type="<?= e($type) ?>" placeholder=" "
               value="<?= $type === 'password' ? '' : e($value) ?>" autocomplete="<?= e($autocomplete) ?>"
               aria-describedby="<?= $id ?>-err" <?= $error ? 'aria-invalid="true"' : '' ?><?= $extra ?>>
        <label for="<?= $id ?>"><?= e($label) ?></label>
        <?php if ($type === 'password'): ?>
            <button type="button" class="pw-toggle" data-pw-toggle="<?= $id ?>" aria-label="Show password">
                <svg class="icon"><use href="#i-eye"/></svg>
            </button>
        <?php endif; ?>
        <p class="field-error" id="<?= $id ?>-err"><?= e($error) ?></p>
    </div>
<?php }
