<?php
/**
 * CanteenQ — Explore Canteens (canteen dashboard).
 * Shows all three canteens with their crowd meter. Search and sorting run in
 * the browser (assets/js/dashboard.js). Live AJAX refresh is added in Stage 6.
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/data.php';
require_once __DIR__ . '/includes/components.php';

$canteens = get_canteens();

// Search text from the landing page (?q=coffee). Trimmed and length-limited.
$q = trim(mb_substr($_GET['q'] ?? '', 0, 60));

// Recommendation: open canteen with the least waiting time right now.
$best = quickest_canteen($canteens);

$pageTitle = 'Explore Canteens — CanteenQ';
$pageCss   = ['dashboard.css'];
$pageJs    = ['dashboard.js'];
require __DIR__ . '/includes/header.php';
?>

<section class="dash-hero">
    <div class="container">
        <span class="eyebrow">Explore canteens</span>
        <h1 class="dash-title">Where should you eat right now?</h1>
        <p class="section-sub">Crowd levels are <strong>estimated from live orders</strong> at each canteen, compared with how many orders its kitchen can handle at once.</p>

        <?php if ($best): ?>
        <a class="best-pick crowd--<?= e($best['crowd']['level']) ?>" href="<?= url('menu.php?id=' . (int) $best['id']) ?>">
            <span class="best-pick-icon"><svg class="icon"><use href="#i-bolt"/></svg></span>
            <span class="best-pick-text">
                <small>Best pick right now</small>
                <strong><?= e($best['name']) ?> — about <?= (int) $best['crowd']['wait_minutes'] ?> min wait</strong>
            </span>
            <span class="best-pick-go">Order <svg class="icon"><use href="#i-arrow"/></svg></span>
        </a>
        <?php endif; ?>
    </div>
</section>

<section class="section--tight">
    <div class="container">
        <div class="dash-toolbar">
            <label class="dash-search">
                <svg class="icon"><use href="#i-search"/></svg>
                <span class="visually-hidden">Search canteens or food categories</span>
                <input type="search" id="canteenSearch" value="<?= e($q) ?>" maxlength="60"
                       placeholder="Search canteens or food — e.g. coffee, cakes" autocomplete="off">
            </label>
            <div class="dash-sort" role="group" aria-label="Sort canteens">
                <span class="dash-sort-label">Sort by</span>
                <button class="chip is-active" type="button" data-sort="wait">Shortest wait</button>
                <button class="chip" type="button" data-sort="crowd">Least crowded</button>
                <button class="chip" type="button" data-sort="name">A – Z</button>
            </div>
        </div>

        <div class="crowd-legend" aria-label="Crowd level legend">
            <span class="crowd-pill crowd--low"><span class="crowd-dot"></span>Low &lt;30%</span>
            <span class="crowd-pill crowd--moderate"><span class="crowd-dot"></span>Moderate 30–59%</span>
            <span class="crowd-pill crowd--high"><span class="crowd-dot"></span>High 60–84%</span>
            <span class="crowd-pill crowd--very-busy"><span class="crowd-dot"></span>Very Busy 85%+</span>
            <span class="sample-badge"><span class="crowd-dot crowd--low"></span> Live · <span data-crowd-updated>updates every 15 s</span></span>
        </div>

        <div class="canteen-grid" id="canteenGrid">
            <?php foreach ($canteens as $c) render_canteen_card($c); ?>
        </div>

        <div class="empty-state" id="noResults" hidden>
            <img src="<?= url('assets/images/food/snacks.svg') ?>" alt="" width="200" style="margin:0 auto 16px;border-radius:20px">
            <h3>No canteen matches "<span id="noResultsTerm"></span>"</h3>
            <p>Try something like coffee, meals, cakes or sandwiches.</p>
            <button class="btn btn-ghost btn-sm" type="button" id="clearSearch">Clear search</button>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
