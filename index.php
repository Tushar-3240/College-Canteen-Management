<?php
/**
 * CanteenQ — Landing page.
 * Canteens, crowd levels, craving shortcuts and popular items all come from MySQL.
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/data.php';
require_once __DIR__ . '/includes/components.php';

$canteens = get_canteens();
$cravings = get_craving_categories();
$popular  = get_popular_items();
$quickest = quickest_canteen($canteens);   // shortest estimated wait right now

$pageTitle = 'CanteenQ — Smart Campus Food Ordering';
$pageJs    = ['text_grow.js'];
require __DIR__ . '/includes/header.php';
?>

<!-- ============ HERO ============ -->
<section class="hero">
    <div class="container hero-grid">
        <div>
            <!-- Experiment 2: this line "grows" in via assets/js/text_grow.js -->
            <span class="promo-pill" data-text-grow><b>NEW</b> Order ahead &amp; skip the counter queue</span>

            <h1>Good Food. <span>Less Waiting.</span> More Living.</h1>
            <p class="hero-sub">Your favourite campus meals, ready when you are. Check how busy each canteen is, order from your phone and pick up with your token.</p>

            <form class="hero-search" action="<?= url('dashboard.php') ?>" method="get" role="search">
                <svg class="icon"><use href="#i-search"/></svg>
                <label for="heroSearch" class="visually-hidden">Search canteens or food</label>
                <input id="heroSearch" type="search" name="q" maxlength="60"
                       placeholder="Search for coffee, dosa, pastries…" autocomplete="off">
                <button class="btn btn-primary btn-sm" type="submit">Search</button>
            </form>

            <div class="hero-actions">
                <a class="btn btn-primary" href="<?= url('dashboard.php') ?>">
                    Explore Canteens <svg class="icon"><use href="#i-arrow"/></svg>
                </a>
                <a class="btn btn-ghost" href="#how">How it works</a>
            </div>

            <div class="hero-note">
                <span><svg class="icon"><use href="#i-wallet"/></svg>Pay at the counter</span>
                <span><svg class="icon"><use href="#i-ticket"/></svg>Token for every order</span>
                <span><svg class="icon"><use href="#i-bell"/></svg>Alert when it's ready</span>
            </div>
        </div>

        <div class="hero-visual" aria-hidden="true">
            <div class="hero-photo hero-photo--a"><img src="<?= url('assets/images/canteens/food-court.jpg') ?>" alt="" data-fallback="F"></div>
            <div class="hero-photo hero-photo--b"><img src="<?= url('assets/images/canteens/bake-n-bites.jpg') ?>" alt="" data-fallback="B"></div>
            <div class="hero-photo hero-photo--c"><img src="<?= url('assets/images/food/coffee.svg') ?>" alt=""></div>

            <div class="float-card float-card--token">
                <span class="float-icon"><svg class="icon"><use href="#i-ticket"/></svg></span>
                <span><small>Your token</small><strong>CQ-<?= date('Ymd') ?>-014</strong></span>
            </div>
            <div class="float-card float-card--ready">
                <span class="float-icon float-icon--ok"><svg class="icon"><use href="#i-bell"/></svg></span>
                <span><strong>Ready for pickup!</strong><small>Kaapi Kuteera counter</small></span>
            </div>
        </div>
    </div>
</section>

<!-- ============ LIVE CROWD STRIP ============ -->
<section class="section--tight">
    <div class="container">
        <div class="live-strip">
            <div class="live-strip-title">
                <strong><span class="crowd-dot crowd--low"></span> Right now on campus</strong>
                <small>Estimated from live orders · <span data-crowd-updated>updates every 15 s</span></small>
            </div>
            <?php foreach ($canteens as $c): $cr = $c['crowd']; ?>
                <a class="live-item crowd--<?= e($cr['level']) ?>" href="<?= url('menu.php?id=' . (int) $c['id']) ?>" data-live-canteen="<?= (int) $c['id'] ?>">
                    <span>
                        <b><?= e($c['name']) ?></b>
                        <small data-strip-sub><?= $c['is_open'] ? e($cr['label']) . ' · ~' . (int) $cr['wait_minutes'] . ' min' : 'Closed now' ?></small>
                    </span>
                    <span class="live-pct" data-strip-pct><?= $c['is_open'] ? (int) $cr['percent'] . '%' : '—' ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ============ CRAVINGS ============ -->
<section class="section">
    <div class="container">
        <div class="section-head">
            <div>
                <h2>What are you craving?</h2>
                <p class="section-sub">Jump straight to the canteens that serve it.</p>
            </div>
        </div>
        <div class="craving-row">
            <?php foreach ($cravings as $cv): ?>
                <a class="craving" href="<?= url('dashboard.php?q=' . urlencode($cv['q'])) ?>">
                    <div class="craving-img"><img src="<?= url('assets/images/food/' . $cv['art'] . '.svg') ?>" alt="" loading="lazy"></div>
                    <span><?= e($cv['label']) ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ============ CANTEENS ============ -->
<section class="section" id="canteens">
    <div class="container">
        <div class="section-head">
            <div>
                <span class="eyebrow">Our canteens</span>
                <h2>Three canteens, one app</h2>
                <?php if ($quickest): ?>
                    <p class="section-sub">Quickest right now: <strong><?= e($quickest['name']) ?></strong> — about <?= (int) $quickest['crowd']['wait_minutes'] ?> min.</p>
                <?php endif; ?>
            </div>
            <a class="link-arrow" href="<?= url('dashboard.php') ?>">Compare all <svg class="icon"><use href="#i-arrow"/></svg></a>
        </div>
        <div class="canteen-grid">
            <?php foreach ($canteens as $c) render_canteen_card($c); ?>
        </div>
    </div>
</section>

<!-- ============ POPULAR ITEMS ============ -->
<section class="section">
    <div class="container">
        <div class="section-head">
            <div>
                <span class="eyebrow">Campus favourites</span>
                <h2>Popular right now</h2>
            </div>
            <a class="link-arrow" href="<?= url('dashboard.php') ?>">See all menus <svg class="icon"><use href="#i-arrow"/></svg></a>
        </div>
        <div class="food-scroller">
            <?php foreach ($popular as $item) render_food_card($item); ?>
        </div>
    </div>
</section>

<!-- ============ HOW IT WORKS ============ -->
<section class="section" id="how">
    <div class="container">
        <div class="section-head">
            <div>
                <span class="eyebrow">How CanteenQ works</span>
                <h2>From craving to counter in four steps</h2>
            </div>
        </div>
        <div class="steps">
            <div class="step">
                <div class="step-icon"><svg class="icon"><use href="#i-compass"/></svg></div>
                <h3>Pick a canteen</h3>
                <p>Compare crowd levels and wait times, then open the menu that suits you.</p>
            </div>
            <div class="step">
                <div class="step-icon"><svg class="icon"><use href="#i-cart"/></svg></div>
                <h3>Fill your cart</h3>
                <p>Add dishes, adjust quantities and see your bill update instantly.</p>
            </div>
            <div class="step">
                <div class="step-icon"><svg class="icon"><use href="#i-ticket"/></svg></div>
                <h3>Get your token</h3>
                <p>Place the order and receive a unique token like CQ-<?= date('Ymd') ?>-001.</p>
            </div>
            <div class="step">
                <div class="step-icon"><svg class="icon"><use href="#i-bell"/></svg></div>
                <h3>Pick up &amp; pay</h3>
                <p>Track it live. When it's ready, show the token and pay at the counter.</p>
            </div>
        </div>
    </div>
</section>

<!-- ============ WHY CANTEENQ ============ -->
<section class="section">
    <div class="container">
        <div class="why">
            <div>
                <span class="eyebrow">Why CanteenQ?</span>
                <h2>Spend your break eating, not queueing</h2>
                <p>Between back-to-back lectures, fifteen minutes in a queue is your whole break. CanteenQ shows you where it's quiet and has your food ready when you arrive.</p>
                <a class="btn btn-primary" href="<?= url('dashboard.php') ?>">Start ordering</a>
            </div>
            <div class="why-list">
                <div class="why-item">
                    <svg class="icon"><use href="#i-bolt"/></svg>
                    <h3>Live crowd meter</h3>
                    <p>Estimated from live orders, so you know which counter is free.</p>
                </div>
                <div class="why-item">
                    <svg class="icon"><use href="#i-clock"/></svg>
                    <h3>Honest wait times</h3>
                    <p>Prep time adjusted for how busy the kitchen is right now.</p>
                </div>
                <div class="why-item">
                    <svg class="icon"><use href="#i-bell"/></svg>
                    <h3>Ready alerts</h3>
                    <p>Your order page updates by itself and tells you when to walk over.</p>
                </div>
                <div class="why-item">
                    <svg class="icon"><use href="#i-wallet"/></svg>
                    <h3>No online payment</h3>
                    <p>Pay at the counter. Changed your mind? Cancel within <?= CANCEL_WINDOW_MINUTES ?> minutes.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ============ ABOUT ============ -->
<section class="section" id="about">
    <div class="container about">
        <div class="about-photo">
            <img src="<?= url('assets/images/canteens/kaapi-kuteera.jpg') ?>" alt="Kaapi Kuteera café on campus" loading="lazy" data-fallback="K">
        </div>
        <div>
            <span class="eyebrow">About</span>
            <h2>Built for our campus</h2>
            <p>CanteenQ connects students with the three canteens on campus — Food Court, Bake n Bites and Kaapi Kuteera. Menus, prices and availability are managed by the canteen staff, and every order gets a token you can show at the counter.</p>
            <p>It's our Web Technology Laboratory mini-project, built with plain HTML, CSS, JavaScript, PHP and MySQL.</p>
            <a class="link-arrow" href="<?= url('practicals/index.php') ?>">See the lab demonstrations <svg class="icon"><use href="#i-arrow"/></svg></a>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
