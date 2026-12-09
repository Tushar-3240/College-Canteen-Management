<?php
/**
 * CanteenQ — functions that read data from MySQL.
 * Pages call these instead of writing SQL inline, so each query lives in one place.
 */
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

/**
 * All canteens with their categories and current crowd estimate.
 * Pass $id to get just one canteen (returns [] if it doesn't exist).
 */
function get_canteens(?int $id = null): array
{
    // Count today's orders per canteen by status.
    // Old orders that were never closed (e.g. yesterday's) are ignored so
    // they can't make a canteen look busy forever.
    $sql = "SELECT c.*,
                   COALESCE(o.active_orders, 0) AS active_orders,
                   COALESCE(o.ready_orders, 0)  AS ready_orders
            FROM canteens c
            LEFT JOIN (
                SELECT canteen_id,
                       SUM(status IN ('Placed', 'Accepted', 'Preparing')) AS active_orders,
                       SUM(status = 'Ready for Pickup')                  AS ready_orders
                FROM orders
                WHERE created_at >= :today
                  AND status IN ('Placed', 'Accepted', 'Preparing', 'Ready for Pickup')
                GROUP BY canteen_id
            ) o ON o.canteen_id = c.id";
    $params = [':today' => date('Y-m-d 00:00:00')];

    if ($id !== null) {
        $sql .= ' WHERE c.id = :id';
        $params[':id'] = $id;
    }
    $sql .= ' ORDER BY c.id';

    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $canteens = $stmt->fetchAll();
    if (!$canteens) return [];

    // Category names per canteen (one query for all canteens).
    $catRows = db()->query('SELECT canteen_id, category_name FROM categories ORDER BY canteen_id, sort_order, category_name')->fetchAll();
    $catsByCanteen = [];
    foreach ($catRows as $row) {
        $catsByCanteen[$row['canteen_id']][] = $row['category_name'];
    }

    foreach ($canteens as &$c) {
        $c['id']         = (int) $c['id'];
        $c['categories'] = $catsByCanteen[$c['id']] ?? [];
        $c['hours']      = $c['opening_hours'];
        $c['crowd']      = crowd_info(
            (int) $c['active_orders'],
            (int) $c['ready_orders'],
            (int) $c['capacity'],
            (int) $c['avg_prep_minutes']
        );
    }
    unset($c);
    return $canteens;
}

/** The canteen with the shortest estimated wait (used for "Best pick right now"). */
function quickest_canteen(array $canteens): ?array
{
    $best = null;
    foreach ($canteens as $c) {
        if (!$c['is_open']) continue;
        if ($best === null || $c['crowd']['wait_minutes'] < $best['crowd']['wait_minutes']) $best = $c;
    }
    return $best;
}

/** Bestseller items that are in stock, for the "Popular right now" row. */
function get_popular_items(int $limit = 8): array
{
    $stmt = db()->prepare(
        "SELECT m.id, m.item_name AS name, m.description AS `desc`, m.price, m.image,
                m.is_veg AS veg, m.is_bestseller AS bestseller,
                m.canteen_id, c.name AS canteen, c.is_open, cat.icon AS art
         FROM menu_items m
         JOIN canteens   c   ON c.id = m.canteen_id
         JOIN categories cat ON cat.id = m.category_id
         WHERE m.is_bestseller = 1 AND m.is_available = 1
         ORDER BY m.id
         LIMIT :lim"
    );
    $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);   // LIMIT needs a real integer
    $stmt->execute();
    return $stmt->fetchAll();
}

/**
 * "What are you craving?" shortcuts, built from the categories in the
 * database — one circle per category name (e.g. Beverages appears once).
 */
function get_craving_categories(): array
{
    return db()->query(
        'SELECT category_name AS label, MIN(icon) AS art, category_name AS q
         FROM categories
         GROUP BY category_name
         ORDER BY MIN(sort_order), category_name'
    )->fetchAll();
}

/**
 * A canteen's full menu grouped by category:
 * [ ['id'=>…, 'category_name'=>…, 'icon'=>…, 'items'=>[…]], … ]
 * Empty categories are left out.
 */
function get_menu(int $canteenId): array
{
    $stmt = db()->prepare('SELECT id, category_name, icon FROM categories WHERE canteen_id = ? ORDER BY sort_order, category_name');
    $stmt->execute([$canteenId]);
    $categories = [];
    foreach ($stmt->fetchAll() as $cat) {
        $cat['items'] = [];
        $categories[(int) $cat['id']] = $cat;
    }

    $stmt = db()->prepare(
        'SELECT id, category_id, item_name, description, price, image, is_veg, is_bestseller, is_available
         FROM menu_items WHERE canteen_id = ?
         ORDER BY is_available DESC, is_bestseller DESC, item_name'
    );
    $stmt->execute([$canteenId]);
    foreach ($stmt->fetchAll() as $item) {
        $catId = (int) $item['category_id'];
        if (isset($categories[$catId])) {
            $item['icon'] = $categories[$catId]['icon'];
            $categories[$catId]['items'][] = $item;
        }
    }
    return array_values(array_filter($categories, fn($c) => count($c['items']) > 0));
}

/**
 * SYLLABUS — Experiment 5: PHP visitor counter.
 * Each new browser session counts as one visit and is saved as a row in the
 * site_visits table (so the count survives server restarts — a plain PHP
 * variable would reset on every request).
 */
function record_visit(): void
{
    if (!empty($_SESSION['visit_counted'])) return;          // already counted this session
    $_SESSION['visit_counted'] = true;
    try {
        $ipHash = hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? '') . DB_NAME);   // store a hash, not the IP
        db()->prepare('INSERT INTO site_visits (visited_at, ip_hash) VALUES (?, ?)')
            ->execute([date('Y-m-d H:i:s'), $ipHash]);
    } catch (PDOException $e) {
        error_log('Visit not recorded: ' . $e->getMessage());   // never break the page for a counter
    }
}

/** Total visits, today's visits and unique visitors. */
function visit_stats(): array
{
    return db()->query(
        "SELECT COUNT(*) AS total,
                SUM(visited_at >= '" . date('Y-m-d 00:00:00') . "') AS today,
                COUNT(DISTINCT ip_hash) AS unique_visitors
         FROM site_visits"
    )->fetch();
}
