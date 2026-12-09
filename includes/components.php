<?php
/**
 * Reusable HTML pieces (so the same card looks identical on every page).
 */
require_once __DIR__ . '/functions.php';

/** Half-circle crowd gauge. The arc length uses pathLength="100" so % maps directly. */
function render_gauge(array $crowd): void
{ ?>
    <div class="gauge crowd--<?= e($crowd['level']) ?>" data-gauge>
        <svg viewBox="0 0 84 48" aria-hidden="true">
            <path class="gauge-track" d="M7 42 A35 35 0 0 1 77 42" pathLength="100"/>
            <path class="gauge-fill"  d="M7 42 A35 35 0 0 1 77 42" pathLength="100"
                  data-percent="<?= (int) $crowd['percent'] ?>"
                  style="stroke-dasharray: <?= (int) $crowd['percent'] ?> 100"/>
        </svg>
        <div class="gauge-value" data-crowd-percent><?= (int) $crowd['percent'] ?><small>%</small></div>
        <div class="gauge-caption">Crowd</div>
    </div>
<?php }

/** Coloured "● Moderate" pill. */
function render_crowd_pill(array $crowd): void
{ ?>
    <span class="crowd-pill crowd--<?= e($crowd['level']) ?>" data-crowd-pill>
        <span class="crowd-dot"></span><span data-crowd-label><?= e($crowd['label']) ?></span>
    </span>
<?php }

/** Canteen card used on the landing page and the Explore Canteens dashboard. */
function render_canteen_card(array $c): void
{
    $crowd  = $c['crowd'];
    $isOpen = !empty($c['is_open']);
    $searchText = strtolower($c['name'] . ' ' . $c['tagline'] . ' ' . implode(' ', $c['categories']));
    ?>
    <article class="canteen-card<?= $isOpen ? '' : ' is-closed' ?>"
             data-canteen-id="<?= (int) $c['id'] ?>"
             data-name="<?= e($c['name']) ?>"
             data-wait="<?= (int) $crowd['wait_minutes'] ?>"
             data-crowd="<?= (int) $crowd['percent'] ?>"
             data-search="<?= e($searchText) ?>">
        <a class="canteen-media" href="<?= url('menu.php?id=' . (int) $c['id']) ?>" tabindex="-1" aria-hidden="true">
            <img src="<?= url('assets/images/canteens/' . $c['image']) ?>"
                 alt="<?= e($c['name']) ?> canteen" loading="lazy" data-fallback="<?= e($c['name']) ?>">
            <?php if ($isOpen): render_crowd_pill($crowd); else: ?>
                <span class="crowd-pill closed-pill">Closed now</span>
            <?php endif; ?>
            <span class="canteen-hours"><?= e($c['hours']) ?></span>
            <span class="canteen-media-text">
                <svg class="icon"><use href="#i-clock"/></svg>
                <?php if ($isOpen): ?>
                    <span>~<span data-crowd-wait><?= (int) $crowd['wait_minutes'] ?></span> min wait</span>
                <?php else: ?>
                    <span>Not taking orders</span>
                <?php endif; ?>
            </span>
        </a>

        <div class="canteen-body">
            <div class="canteen-top">
                <div>
                    <h3 class="canteen-name">
                        <a href="<?= url('menu.php?id=' . (int) $c['id']) ?>"><?= e($c['name']) ?></a>
                    </h3>
                    <p class="canteen-tagline"><?= e($c['tagline']) ?></p>
                </div>
                <?php render_gauge($crowd); ?>
            </div>

            <p class="canteen-desc"><?= e($c['description']) ?></p>

            <div class="canteen-cats">
                <?php foreach ($c['categories'] as $cat): ?>
                    <span><?= e($cat) ?></span>
                <?php endforeach; ?>
            </div>

            <div class="canteen-stats">
                <div class="stat">
                    <span class="stat-value"><span data-crowd-wait><?= (int) $crowd['wait_minutes'] ?></span> min</span>
                    <span class="stat-label">Est. wait</span>
                </div>
                <div class="stat">
                    <span class="stat-value"><?= (int) $c['avg_prep_minutes'] ?> min</span>
                    <span class="stat-label">Avg. prep</span>
                </div>
                <div class="stat">
                    <span class="stat-value" data-crowd-active><?= (int) $crowd['active_orders'] ?></span>
                    <span class="stat-label">Active orders</span>
                </div>
            </div>

            <a class="btn <?= $isOpen ? 'btn-primary' : 'btn-ghost' ?> btn-block" href="<?= url('menu.php?id=' . (int) $c['id']) ?>">
                <?= $isOpen ? 'View Menu' : 'View Menu (closed now)' ?> <svg class="icon"><use href="#i-arrow"/></svg>
            </a>
        </div>
    </article>
<?php }

/** Food item card for the landing page "Popular right now" row (ADD works like on the menu). */
function render_food_card(array $item): void
{
    $canOrder = !empty($item['is_open']);
    ?>
    <article class="food-card" data-item
             data-id="<?= (int) $item['id'] ?>"
             data-name="<?= e($item['name']) ?>"
             data-price="<?= e($item['price']) ?>"
             data-veg="<?= (int) $item['veg'] ?>"
             data-canteen-id="<?= (int) $item['canteen_id'] ?>"
             data-canteen-name="<?= e($item['canteen']) ?>">
        <a class="food-media" href="<?= url('menu.php?id=' . (int) $item['canteen_id']) ?>" tabindex="-1">
            <img src="<?= food_image($item['image'] ?? null, $item['art']) ?>"
                 alt="<?= e($item['name']) ?>" loading="lazy" data-fallback="<?= e($item['name']) ?>">
            <?php if (!empty($item['bestseller'])): ?>
                <span class="tag">★ Bestseller</span>
            <?php endif; ?>
        </a>
        <div class="food-body">
            <div class="food-title">
                <span class="veg-mark<?= $item['veg'] ? '' : ' veg-mark--non' ?>"
                      title="<?= $item['veg'] ? 'Vegetarian' : 'Non-vegetarian' ?>"></span>
                <h3 class="food-name"><?= e($item['name']) ?></h3>
            </div>
            <p class="food-from"><?= e($item['canteen']) ?></p>
            <p class="food-desc"><?= e($item['desc']) ?></p>
            <div class="food-foot">
                <span class="price"><?= inr($item['price']) ?></span>
                <div class="add-slot add-slot--inline" data-add-slot>
                    <?php if ($canOrder): ?>
                        <button type="button" class="add-btn" data-add>ADD</button>
                    <?php else: ?>
                        <button type="button" class="add-btn" disabled>CLOSED</button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </article>
<?php }
