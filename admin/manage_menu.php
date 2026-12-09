<?php
/**
 * CanteenQ Admin — Menu items.
 * SYLLABUS Experiment 8 (PHP + MySQL CRUD):
 *   DISPLAY  → the table below (SELECT)
 *   INSERT   → add_item.php
 *   UPDATE   → edit_item.php, and the availability switch here
 *   DELETE   → the bin button here
 */
require_once __DIR__ . '/../includes/admin_layout.php';
require_once __DIR__ . '/../includes/upload.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    admin_post_guard();
    $id = input_id($_POST, 'id');
    $stmt = db()->prepare('SELECT item_name, image FROM menu_items WHERE id = ?');
    $stmt->execute([$id ?? 0]);
    $row = $stmt->fetch();

    if (!$row) {
        set_flash('That item no longer exists.', 'error');
    } elseif (($_POST['action'] ?? '') === 'toggle') {
        // UPDATE: flip availability (1 → 0 or 0 → 1)
        db()->prepare('UPDATE menu_items SET is_available = 1 - is_available WHERE id = ?')->execute([$id]);
        set_flash('Availability updated for "' . $row['item_name'] . '".', 'success');
    } elseif (($_POST['action'] ?? '') === 'delete') {
        // DELETE: past orders keep their copy of the name and price (order_items snapshot).
        db()->prepare('DELETE FROM menu_items WHERE id = ?')->execute([$id]);
        delete_uploaded_image($row['image']);
        set_flash('"' . $row['item_name'] . '" deleted from the menu.', 'success');
    }
    $back = (string) ($_POST['back'] ?? '');
    redirect('admin/manage_menu.php' . (preg_match('/^\?[\w=&%+.-]*$/', $back) ? $back : ''));
}

/* ---------- DISPLAY with filters ---------- */
$canteenId = input_id($_GET, 'canteen');
$stock     = in_array($_GET['stock'] ?? '', ['in', 'out'], true) ? $_GET['stock'] : '';
$search    = trim(mb_substr((string) ($_GET['q'] ?? ''), 0, 50));

$where = ['1 = 1']; $params = [];
if ($canteenId)       { $where[] = 'm.canteen_id = ?'; $params[] = $canteenId; }
if ($stock === 'in')  { $where[] = 'm.is_available = 1'; }
if ($stock === 'out') { $where[] = 'm.is_available = 0'; }
if ($search !== '')   { $where[] = 'm.item_name LIKE ?'; $params[] = '%' . $search . '%'; }

$stmt = db()->prepare(
    'SELECT m.*, c.name AS canteen_name, cat.category_name, cat.icon
     FROM menu_items m
     JOIN canteens c     ON c.id = m.canteen_id
     JOIN categories cat ON cat.id = m.category_id
     WHERE ' . implode(' AND ', $where) . '
     ORDER BY c.id, cat.sort_order, m.item_name'
);
$stmt->execute($params);
$items = $stmt->fetchAll();

$canteens = db()->query('SELECT id, name FROM canteens ORDER BY id')->fetchAll();
$queryString = '?' . http_build_query(array_filter(['canteen' => $canteenId, 'stock' => $stock, 'q' => $search]));

admin_start('Menu items', 'menu');
?>
<form class="admin-filters" method="get">
    <select name="canteen" onchange="this.form.submit()" aria-label="Canteen">
        <option value="">All canteens</option>
        <?php foreach ($canteens as $c): ?>
            <option value="<?= (int) $c['id'] ?>" <?= $canteenId === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
        <?php endforeach; ?>
    </select>
    <select name="stock" onchange="this.form.submit()" aria-label="Availability">
        <option value="">In &amp; out of stock</option>
        <option value="in" <?= $stock === 'in' ? 'selected' : '' ?>>Available</option>
        <option value="out" <?= $stock === 'out' ? 'selected' : '' ?>>Out of stock</option>
    </select>
    <input type="search" name="q" value="<?= e($search) ?>" placeholder="Search items" maxlength="50" aria-label="Search">
    <button class="btn btn-ghost btn-sm" type="submit">Filter</button>
    <a class="btn btn-primary btn-sm push-right" href="<?= url('admin/add_item.php' . ($canteenId ? '?canteen=' . $canteenId : '')) ?>"><svg class="icon"><use href="#i-plus"/></svg>Add item</a>
</form>

<p class="muted"><?= count($items) ?> item<?= count($items) === 1 ? '' : 's' ?></p>

<div class="panel table-wrap">
    <table class="admin-table admin-table--menu">
        <thead><tr><th>Item</th><th>Canteen / Category</th><th>Price</th><th>Available</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($items as $m): ?>
            <tr class="<?= $m['is_available'] ? '' : 'is-off' ?>">
                <td>
                    <div class="item-cell">
                        <img src="<?= food_image($m['image'], $m['icon']) ?>" alt="">
                        <div>
                            <strong><span class="veg-mark<?= $m['is_veg'] ? '' : ' veg-mark--non' ?>"></span> <?= e($m['item_name']) ?></strong>
                            <?php if ($m['is_bestseller']): ?><span class="best-tag">★ Bestseller</span><?php endif; ?>
                            <small><?= e($m['description']) ?></small>
                        </div>
                    </div>
                </td>
                <td><?= e($m['canteen_name']) ?><br><small class="muted"><?= e($m['category_name']) ?></small></td>
                <td><b><?= inr($m['price']) ?></b></td>
                <td>
                    <form method="post">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
                        <input type="hidden" name="action" value="toggle">
                        <input type="hidden" name="back" value="<?= e($queryString) ?>">
                        <label class="switch" title="Toggle availability">
                            <input type="checkbox" data-autosubmit <?= $m['is_available'] ? 'checked' : '' ?>>
                            <span class="switch-track"></span><span class="visually-hidden">Available</span>
                        </label>
                        <noscript><button class="btn btn-ghost btn-sm">Toggle</button></noscript>
                    </form>
                </td>
                <td class="row-actions">
                    <a class="btn-icon" href="<?= url('admin/edit_item.php?id=' . (int) $m['id']) ?>" title="Edit" aria-label="Edit <?= e($m['item_name']) ?>"><svg class="icon"><use href="#i-edit"/></svg></a>
                    <form method="post" data-confirm="Delete &quot;<?= e($m['item_name']) ?>&quot; from the menu? Past orders keep their record.">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
                        <input type="hidden" name="back" value="<?= e($queryString) ?>">
                        <button class="btn-icon btn-icon--danger" name="action" value="delete" title="Delete" aria-label="Delete <?= e($m['item_name']) ?>"><svg class="icon"><use href="#i-trash"/></svg></button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$items): ?>
            <tr><td colspan="5" class="muted" style="text-align:center;padding:32px">No items match these filters.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>
<?php admin_end(); ?>
