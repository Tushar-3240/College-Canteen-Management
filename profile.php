<?php
/**
 * CanteenQ — Profile (logged-in users only).
 */
require_once __DIR__ . '/includes/auth.php';
require_login();

$user = current_user();

// Fresh details from the database (member since + order counts).
$stmt = db()->prepare(
    "SELECT u.created_at,
            (SELECT COUNT(*) FROM orders o WHERE o.user_id = u.id)                          AS total_orders,
            (SELECT COUNT(*) FROM orders o WHERE o.user_id = u.id AND o.status = 'Completed') AS completed_orders
     FROM users u WHERE u.id = ?"
);
$stmt->execute([$user['id']]);
$info = $stmt->fetch();

$pageTitle = 'Your profile — CanteenQ';
require __DIR__ . '/includes/header.php';
?>
<section class="section">
    <div class="container narrow">
        <div class="profile-card">
            <div class="profile-top">
                <span class="avatar avatar--lg"><?= e(mb_strtoupper(mb_substr($user['name'], 0, 1))) ?></span>
                <div>
                    <h1 class="profile-name"><?= e($user['name']) ?></h1>
                    <p class="profile-email"><?= e($user['email']) ?></p>
                    <span class="tag"><?= $user['role'] === 'admin' ? 'Canteen administrator' : 'Student' ?></span>
                </div>
            </div>

            <div class="profile-stats">
                <div><strong><?= (int) $info['total_orders'] ?></strong><span>Orders placed</span></div>
                <div><strong><?= (int) $info['completed_orders'] ?></strong><span>Picked up</span></div>
                <div><strong><?= e(date('M Y', strtotime($info['created_at']))) ?></strong><span>Member since</span></div>
            </div>

            <nav class="profile-links">
                <a href="<?= url('my_orders.php') ?>"><svg class="icon"><use href="#i-bag"/></svg>My Orders<svg class="icon arrow"><use href="#i-arrow"/></svg></a>
                <a href="<?= url('dashboard.php') ?>"><svg class="icon"><use href="#i-compass"/></svg>Explore canteens<svg class="icon arrow"><use href="#i-arrow"/></svg></a>
                <?php if ($user['role'] === 'admin'): ?>
                    <a href="<?= url('admin/dashboard.php') ?>"><svg class="icon"><use href="#i-chef"/></svg>Admin dashboard<svg class="icon arrow"><use href="#i-arrow"/></svg></a>
                <?php endif; ?>
            </nav>

            <form action="<?= url('logout.php') ?>" method="post">
                <?= csrf_field() ?>
                <button class="btn btn-ghost btn-block" type="submit"><svg class="icon"><use href="#i-logout"/></svg>Log out</button>
            </form>
        </div>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
