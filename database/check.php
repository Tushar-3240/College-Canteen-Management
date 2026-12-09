<?php
/**
 * CanteenQ — setup check.
 * Open http://localhost/CanteenQ/database/check.php after importing the SQL file.
 * It tests the database connection and counts the rows in each table.
 *
 * Only works from the same computer (localhost), so it can't leak details
 * if the site is ever put on a real server.
 */
$remote = $_SERVER['REMOTE_ADDR'] ?? '';
if (!in_array($remote, ['127.0.0.1', '::1'], true)) {
    http_response_code(403);
    exit('Setup check is only available on localhost.');
}

require_once __DIR__ . '/../includes/config.php';

$checks = [];   // each: [label, passed?, detail]

// 1. PHP version and extensions
$checks[] = ['PHP version 7.4 or newer', version_compare(PHP_VERSION, '7.4.0', '>='), 'You have PHP ' . PHP_VERSION];
$checks[] = ['PDO MySQL extension', extension_loaded('pdo_mysql'), extension_loaded('pdo_mysql') ? 'Loaded' : 'Enable extension=pdo_mysql in php.ini'];

// 2. Database connection (we connect here directly so we can show the error)
$pdo = null;
try {
    $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS,
                   [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $version = $pdo->query('SELECT VERSION()')->fetchColumn();
    $checks[] = ['Connect to ' . DB_NAME, true, 'Server version ' . $version];
} catch (PDOException $e) {
    $hint = 'Is MySQL started in XAMPP? Did you import database/canteenq_db.sql?';
    $checks[] = ['Connect to ' . DB_NAME, false, $e->getMessage() . ' — ' . $hint];
}

// 3. Tables and row counts
$tables = ['users', 'canteens', 'categories', 'menu_items', 'orders', 'order_items', 'token_counters', 'site_visits', 'page_hits'];
$counts = [];
if ($pdo) {
    foreach ($tables as $t) {
        try {
            $counts[$t] = (int) $pdo->query("SELECT COUNT(*) FROM `$t`")->fetchColumn();  // names are from our fixed list
            $checks[] = ["Table `$t`", true, $counts[$t] . ' rows'];
        } catch (PDOException $e) {
            $checks[] = ["Table `$t`", false, 'Missing — import database/upgrade_existing_install.sql (keeps your data) or re-import canteenq_db.sql'];
        }
    }
    if (isset($counts['canteens'])) {
        $checks[] = ['Starter data loaded', $counts['canteens'] === 3 && ($counts['menu_items'] ?? 0) > 0,
                     ($counts['canteens'] ?? 0) . ' canteens, ' . ($counts['menu_items'] ?? 0) . ' menu items'];
    }
    // Admin account (created in Stage 3 with create_admin.php)
    if (isset($counts['users'])) {
        $admins = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
        $checks[] = ['Administrator account', $admins > 0, $admins > 0 ? "$admins admin(s)" : 'Not created yet (Stage 3: run database/create_admin.php)'];
    }
}

$allOk = !in_array(false, array_column($checks, 1), true);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>CanteenQ — Setup check</title>
    <style>
        body { font-family: system-ui, "Segoe UI", sans-serif; background: #FFF9F2; color: #292522; margin: 0; padding: 40px 16px; }
        .box { max-width: 720px; margin: 0 auto; background: #fff; border-radius: 16px; padding: 28px; box-shadow: 0 6px 18px rgba(64,38,18,.09); }
        h1 { margin: 0 0 6px; font-size: 1.5rem; }
        .summary { padding: 12px 16px; border-radius: 10px; font-weight: 600; margin: 16px 0 20px; }
        .ok { background: #E6F6EC; color: #17773F; }
        .bad { background: #FDE6E3; color: #B02A1F; }
        table { width: 100%; border-collapse: collapse; font-size: .95rem; }
        td { padding: 10px 8px; border-top: 1px solid #EFE4D8; vertical-align: top; }
        td:first-child { width: 32px; font-size: 1.1rem; }
        td:last-child { color: #6E625A; }
        a { color: #C94C24; font-weight: 600; }
    </style>
</head>
<body>
<div class="box">
    <h1>CanteenQ setup check</h1>
    <div class="summary <?= $allOk ? 'ok' : 'bad' ?>">
        <?= $allOk ? 'Everything looks good. ' : 'Something needs attention — see the red rows below.' ?>
        <?php if ($allOk): ?><a href="../index.php">Open CanteenQ →</a><?php endif; ?>
    </div>
    <table>
        <?php foreach ($checks as [$label, $ok, $detail]): ?>
            <tr>
                <td><?= $ok ? '✅' : '❌' ?></td>
                <td><strong><?= htmlspecialchars($label) ?></strong></td>
                <td><?= htmlspecialchars($detail) ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
</div>
</body>
</html>
