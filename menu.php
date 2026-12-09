<?php
/**
 * CanteenQ — one canteen's menu (loaded from MySQL).
 * Search, veg-only, bestseller and sort run in the browser (assets/js/menu.js);
 * ADD / quantity buttons and the cart live in assets/js/cart.js.
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/data.php';
require_once __DIR__ . '/includes/components.php';

// Validate the canteen id from the URL (must be a positive whole number).
$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$canteen = $id ? (get_canteens($id)[0] ?? null) : null;

if (!$canteen) {
    http_response_code(404);
    $pageTitle = 'Canteen not found — CanteenQ';
    require __DIR__ . '/includes/header.php'; ?>
    <section class="section"><div class="container narrow">
        <div class="empty-state panel">
            <img src="<?= url('assets/images/food/snacks.svg') ?>" alt="" width="220" class="empty-art">
            <h3>We couldn't find that canteen</h3>
            <p>The link may be old or mistyped.</p>
            <a class="btn btn-primary" href="<?= url('dashboard.php') ?>">See all canteens</a>
        </div>
    </div></section>
    <?php require __DIR__ . '/includes/footer.php';
    exit;
}

$menu    = get_menu($canteen['id']);
$crowd   = $canteen['crowd'];
$isOpen  = (bool) $canteen['is_open'];
$itemCount = array_sum(array_map(fn($c) => count($c['items']), $menu));

$pageTitle = $canteen['name'] . ' menu — CanteenQ';
$pageCss   = ['menu.css'];
$pageJs    = ['menu.js'];
require __DIR__ . '/includes/header.php';
?>

<div class="container">
    <nav class="crumbs" aria-label="Breadcrumb">
        <a href="<?= url('index.php') ?>">Home</a><span>/</span>
        <a href="<?= url('dashboard.php') ?>">Canteens</a><span>/</span>
        <span aria-current="page"><?= e($canteen['name']) ?></span>
    </nav>

    <!-- ===== Canteen header ===== -->
    <header class="menu-hero canteen-card-live" data-canteen-id="<?= (int) $canteen['id'] ?>">
        <div class="menu-hero-photo">
            <img src="<?= url('assets/images/canteens/' . $canteen['image']) ?>" alt="<?= e($canteen['name']) ?>" data-fallback="<?= e($canteen['name']) ?>">
        </div>
        <div class="menu-hero-info">
            <h1><?= e($canteen['name']) ?></h1>
            <p class="menu-hero-tag"><?= e($canteen['tagline']) ?></p>
            <div class="menu-hero-meta">
                <?php if ($isOpen): render_crowd_pill($crowd); else: ?>
                    <span class="crowd-pill closed-pill">Closed now</span>
                <?php endif; ?>
                <span><svg class="icon"><use href="#i-clock"/></svg>~<b data-crowd-wait><?= (int) $crowd['wait_minutes'] ?></b> min wait</span>
                <span><svg class="icon"><use href="#i-chef"/></svg><b data-crowd-active><?= (int) $crowd['active_orders'] ?></b> active orders</span>
                <span><svg class="icon"><use href="#i-pin"/></svg><?= e($canteen['opening_hours']) ?></span>
            </div>
        </div>
        <?php render_gauge($crowd); ?>
    </header>

    <?php if (!$isOpen): ?>
        <div class="notice notice--warning">
            <strong><?= e($canteen['name']) ?> isn't taking orders right now.</strong> You can still browse the menu.
        </div>
    <?php endif; ?>

    <!-- ===== Toolbar: search, filters, sort ===== -->
    <div class="menu-toolbar" id="menuToolbar">
        <label class="menu-search">
            <svg class="icon"><use href="#i-search"/></svg>
            <span class="visually-hidden">Search this menu</span>
            <input type="search" id="menuSearch" placeholder="Search in <?= e($canteen['name']) ?>" maxlength="50" autocomplete="off">
        </label>
        <div class="menu-filters">
            <label class="switch" title="Show only vegetarian dishes">
                <input type="checkbox" id="vegOnly">
                <span class="switch-track"><span class="veg-mark"></span></span>
                Veg only
            </label>
            <button type="button" class="chip" id="bestOnly" aria-pressed="false">★ Bestseller</button>
            <label class="menu-sort">
                <span class="visually-hidden">Sort</span>
                <select id="menuSort">
                    <option value="relevance">Sort: Relevance</option>
                    <option value="price-asc">Price: Low to High</option>
                    <option value="price-desc">Price: High to Low</option>
                    <option value="name">Name: A – Z</option>
                </select>
            </label>
        </div>
    </div>

    <div class="menu-layout">
        <!-- ===== Category navigation ===== -->
        <nav class="menu-cats" aria-label="Menu categories">
            <?php foreach ($menu as $cat): ?>
                <a href="#cat-<?= (int) $cat['id'] ?>" data-cat-link="cat-<?= (int) $cat['id'] ?>">
                    <?= e($cat['category_name']) ?> <span><?= count($cat['items']) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>

        <!-- ===== Items ===== -->
        <div class="menu-list" id="menuList"
             data-canteen-id="<?= (int) $canteen['id'] ?>"
             data-canteen-name="<?= e($canteen['name']) ?>"
             data-canteen-open="<?= $isOpen ? '1' : '0' ?>">

            <?php if (!$menu): ?>
                <div class="empty-state"><h3>No items on this menu yet</h3><p>Please check back soon.</p></div>
            <?php endif; ?>

            <?php foreach ($menu as $cat): ?>
                <section class="menu-section" id="cat-<?= (int) $cat['id'] ?>" data-section>
                    <h2><?= e($cat['category_name']) ?> <small>(<span data-section-count><?= count($cat['items']) ?></span>)</small></h2>

                    <?php foreach ($cat['items'] as $i => $item):
                        $available = (int) $item['is_available'] === 1; ?>
                        <article class="menu-item<?= $available ? '' : ' is-unavailable' ?>"
                                 data-item
                                 data-id="<?= (int) $item['id'] ?>"
                                 data-name="<?= e($item['item_name']) ?>"
                                 data-price="<?= e($item['price']) ?>"
                                 data-veg="<?= (int) $item['is_veg'] ?>"
                                 data-best="<?= (int) $item['is_bestseller'] ?>"
                                 data-available="<?= $available ? 1 : 0 ?>"
                                 data-order="<?= $i ?>"
                                 data-search="<?= e(strtolower($item['item_name'] . ' ' . $item['description'] . ' ' . $cat['category_name'])) ?>">
                            <div class="menu-item-text">
                                <div class="menu-item-badges">
                                    <span class="veg-mark<?= $item['is_veg'] ? '' : ' veg-mark--non' ?>" title="<?= $item['is_veg'] ? 'Vegetarian' : 'Non-vegetarian' ?>"></span>
                                    <?php if ($item['is_bestseller']): ?><span class="best-tag">★ Bestseller</span><?php endif; ?>
                                </div>
                                <h3><?= e($item['item_name']) ?></h3>
                                <p class="menu-item-price"><?= inr($item['price']) ?></p>
                                <p class="menu-item-desc"><?= e($item['description']) ?></p>
                                <?php if (!$available): ?><p class="menu-item-oos">Currently unavailable</p><?php endif; ?>
                            </div>
                            <div class="menu-item-media">
                                <img src="<?= food_image($item['image'], $item['icon']) ?>" alt="<?= e($item['item_name']) ?>" loading="lazy" data-fallback="<?= e($item['item_name']) ?>">
                                <div class="add-slot" data-add-slot>
                                    <?php if ($available && $isOpen): ?>
                                        <button type="button" class="add-btn" data-add>ADD</button>
                                    <?php else: ?>
                                        <button type="button" class="add-btn" disabled><?= $available ? 'CLOSED' : 'SOLD OUT' ?></button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </section>
            <?php endforeach; ?>

            <div class="empty-state" id="menuEmpty" hidden>
                <img src="<?= url('assets/images/food/' . ($menu[0]['icon'] ?? 'meals') . '.svg') ?>" alt="" width="180" class="empty-art">
                <h3>No dishes match your filters</h3>
                <p>Try a different search or turn off a filter.</p>
                <button type="button" class="btn btn-ghost btn-sm" id="menuReset">Reset filters</button>
            </div>
        </div>
    </div>
</div>

<!-- Sticky "View cart" bar (filled by cart.js) -->
<a class="cart-bar" id="cartBar" href="<?= url('cart.php') ?>" hidden>
    <span><b data-bar-count>0 items</b> | <b data-bar-total>₹0</b><small data-bar-from></small></span>
    <span class="cart-bar-go">View Cart <svg class="icon"><use href="#i-cart"/></svg></span>
</a>

<?php require __DIR__ . '/includes/footer.php'; ?>
