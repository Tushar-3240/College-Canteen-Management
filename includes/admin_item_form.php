<?php
/**
 * Add / Edit menu item — shared by admin/add_item.php and admin/edit_item.php.
 * SYLLABUS Experiment 8 (PHP + database): INSERT and UPDATE live here;
 * DELETE and DISPLAY are in admin/manage_menu.php.
 */
require_once __DIR__ . '/admin_layout.php';
require_once __DIR__ . '/upload.php';

/**
 * @param array|null $item  existing row when editing, null when adding
 */
function item_form_page(?array $item): void
{
    $isEdit = $item !== null;
    $canteens = db()->query('SELECT id, name FROM canteens ORDER BY id')->fetchAll();
    $categories = db()->query('SELECT id, canteen_id, category_name FROM categories ORDER BY canteen_id, sort_order, category_name')->fetchAll();

    $v = [
        'canteen_id'    => $item['canteen_id'] ?? (input_id($_GET, 'canteen') ?? ''),
        'category_id'   => $item['category_id'] ?? '',
        'new_category'  => '',
        'item_name'     => $item['item_name'] ?? '',
        'description'   => $item['description'] ?? '',
        'price'         => isset($item['price']) ? rtrim(rtrim((string) $item['price'], '0'), '.') : '',
        'is_veg'        => (int) ($item['is_veg'] ?? 1),
        'is_bestseller' => (int) ($item['is_bestseller'] ?? 0),
        'is_available'  => (int) ($item['is_available'] ?? 1),
    ];
    $errors = [];

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        admin_post_guard();

        $v['canteen_id']    = input_id($_POST, 'canteen_id') ?? '';
        $v['category_id']   = input_id($_POST, 'category_id') ?? '';
        $v['new_category']  = trim(preg_replace('/\s+/', ' ', (string) ($_POST['new_category'] ?? '')));
        $v['item_name']     = trim(preg_replace('/\s+/', ' ', (string) ($_POST['item_name'] ?? '')));
        $v['description']   = trim(preg_replace('/\s+/', ' ', (string) ($_POST['description'] ?? '')));
        $v['price']         = trim((string) ($_POST['price'] ?? ''));
        $v['is_veg']        = ($_POST['is_veg'] ?? '1') === '0' ? 0 : 1;
        $v['is_bestseller'] = isset($_POST['is_bestseller']) ? 1 : 0;
        $v['is_available']  = isset($_POST['is_available']) ? 1 : 0;

        // ---- Server-side validation ----
        $canteenIds = array_map('intval', array_column($canteens, 'id'));
        if (!in_array((int) $v['canteen_id'], $canteenIds, true)) $errors['canteen_id'] = 'Choose a canteen.';

        if ($v['new_category'] !== '') {
            if (mb_strlen($v['new_category']) < 2 || mb_strlen($v['new_category']) > 60) $errors['new_category'] = 'Category name must be 2–60 characters.';
        } else {
            $ok = false;
            foreach ($categories as $c) {
                if ((int) $c['id'] === (int) $v['category_id'] && (int) $c['canteen_id'] === (int) $v['canteen_id']) $ok = true;
            }
            if (!$ok) $errors['category_id'] = 'Choose a category from this canteen, or type a new one.';
        }

        if (mb_strlen($v['item_name']) < 2 || mb_strlen($v['item_name']) > 100) $errors['item_name'] = 'Item name must be 2–100 characters.';
        if (mb_strlen($v['description']) > 255) $errors['description'] = 'Description must be 255 characters or fewer.';
        if (!preg_match('/^\d{1,4}(\.\d{1,2})?$/', $v['price']) || (float) $v['price'] < 1 || (float) $v['price'] > 5000) {
            $errors['price'] = 'Enter a price between ₹1 and ₹5000, e.g. 45 or 45.50.';
        }

        // Same name twice in one canteen would confuse students.
        if (!isset($errors['item_name']) && !isset($errors['canteen_id'])) {
            $dup = db()->prepare('SELECT id FROM menu_items WHERE canteen_id = ? AND LOWER(item_name) = LOWER(?) AND id <> ?');
            $dup->execute([$v['canteen_id'], $v['item_name'], $item['id'] ?? 0]);
            if ($dup->fetchColumn()) $errors['item_name'] = 'This canteen already has an item with that name.';
        }

        // Image (optional)
        $newImage = null;
        if (!$errors) {
            [$newImage, $imgError] = save_uploaded_image($_FILES['image'] ?? []);
            if ($imgError) $errors['image'] = $imgError;
        }

        if (!$errors) {
            $pdo = db();
            try {
                $pdo->beginTransaction();

                // New category? Create it (or reuse one with the same name).
                if ($v['new_category'] !== '') {
                    $find = $pdo->prepare('SELECT id FROM categories WHERE canteen_id = ? AND LOWER(category_name) = LOWER(?)');
                    $find->execute([$v['canteen_id'], $v['new_category']]);
                    $catId = $find->fetchColumn();
                    if (!$catId) {
                        $pdo->prepare("INSERT INTO categories (canteen_id, category_name, icon, sort_order) VALUES (?, ?, 'meals', 9)")
                            ->execute([$v['canteen_id'], $v['new_category']]);
                        $catId = $pdo->lastInsertId();
                    }
                    $v['category_id'] = (int) $catId;
                }

                $image = $item['image'] ?? null;
                if ($newImage) { delete_uploaded_image($image); $image = $newImage; }
                elseif ($isEdit && isset($_POST['remove_image'])) { delete_uploaded_image($image); $image = null; }

                $data = [$v['canteen_id'], $v['category_id'], $v['item_name'], $v['description'], $v['price'],
                         $image, $v['is_veg'], $v['is_bestseller'], $v['is_available']];

                if ($isEdit) {
                    // UPDATE (Experiment 8)
                    $pdo->prepare('UPDATE menu_items SET canteen_id = ?, category_id = ?, item_name = ?, description = ?, price = ?,
                                   image = ?, is_veg = ?, is_bestseller = ?, is_available = ? WHERE id = ?')
                        ->execute(array_merge($data, [$item['id']]));
                    $message = '"' . $v['item_name'] . '" updated.';
                } else {
                    // INSERT (Experiment 8)
                    $pdo->prepare('INSERT INTO menu_items (canteen_id, category_id, item_name, description, price, image, is_veg, is_bestseller, is_available, created_at)
                                   VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
                        ->execute(array_merge($data, [date('Y-m-d H:i:s')]));
                    $message = '"' . $v['item_name'] . '" added to the menu.';
                }
                $pdo->commit();
                set_flash($message, 'success');
                redirect('admin/manage_menu.php?canteen=' . (int) $v['canteen_id']);
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                if ($newImage) delete_uploaded_image($newImage);
                error_log('Save item failed: ' . $e->getMessage());
                $errors['form'] = 'Could not save the item. Please check the values and try again.';
            }
        }
    }

    admin_start($isEdit ? 'Edit item' : 'Add menu item', 'menu', ['validation.js', 'admin_item.js']);
    $err = fn($k) => isset($errors[$k]) ? '<p class="field-error" id="f-' . $k . '-err">' . e($errors[$k]) . '</p>' : '<p class="field-error" id="f-' . $k . '-err"></p>';
    ?>
    <a class="link-arrow back-link" href="<?= url('admin/manage_menu.php' . ($v['canteen_id'] ? '?canteen=' . (int) $v['canteen_id'] : '')) ?>">← Back to menu items</a>

    <?php if (isset($errors['form'])): ?><div class="notice notice--error"><?= e($errors['form']) ?></div><?php endif; ?>
    <?php if ($errors && !isset($errors['form'])): ?><div class="notice notice--error">Please fix the highlighted fields.</div><?php endif; ?>

    <form class="panel admin-form" method="post" enctype="multipart/form-data" novalidate data-validate>
        <?= csrf_field() ?>
        <div class="form-cols">
            <div class="afield<?= isset($errors['canteen_id']) ? ' has-error' : '' ?>">
                <label for="f-canteen_id">Canteen</label>
                <select id="f-canteen_id" name="canteen_id" data-rule="required">
                    <option value="">Choose…</option>
                    <?php foreach ($canteens as $c): ?>
                        <option value="<?= (int) $c['id'] ?>" <?= (int) $v['canteen_id'] === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= $err('canteen_id') ?>
            </div>

            <div class="afield<?= isset($errors['category_id']) || isset($errors['new_category']) ? ' has-error' : '' ?>">
                <label for="f-category_id">Category</label>
                <select id="f-category_id" name="category_id">
                    <option value="">Choose…</option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= (int) $c['id'] ?>" data-canteen="<?= (int) $c['canteen_id'] ?>" <?= (int) $v['category_id'] === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['category_name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <input type="text" name="new_category" id="f-new_category" value="<?= e($v['new_category']) ?>" maxlength="60" placeholder="…or type a new category name" class="mt">
                <?= $err('category_id') ?><?= $err('new_category') ?>
            </div>
        </div>

        <div class="afield<?= isset($errors['item_name']) ? ' has-error' : '' ?>">
            <label for="f-item_name">Item name</label>
            <input type="text" id="f-item_name" name="item_name" value="<?= e($v['item_name']) ?>" maxlength="100" data-rule="item-name" required>
            <?= $err('item_name') ?>
        </div>

        <div class="afield<?= isset($errors['description']) ? ' has-error' : '' ?>">
            <label for="f-description">Description <small>(optional, up to 255 characters)</small></label>
            <textarea id="f-description" name="description" rows="2" maxlength="255" data-rule="max:255"><?= e($v['description']) ?></textarea>
            <?= $err('description') ?>
        </div>

        <div class="form-cols">
            <div class="afield<?= isset($errors['price']) ? ' has-error' : '' ?>">
                <label for="f-price">Price (₹)</label>
                <input type="text" inputmode="decimal" id="f-price" name="price" value="<?= e($v['price']) ?>" maxlength="7" data-rule="price" placeholder="e.g. 45">
                <?= $err('price') ?>
            </div>
            <div class="afield">
                <span class="afield-label">Type</span>
                <div class="radio-row">
                    <label><input type="radio" name="is_veg" value="1" <?= $v['is_veg'] ? 'checked' : '' ?>> <span class="veg-mark"></span> Veg</label>
                    <label><input type="radio" name="is_veg" value="0" <?= !$v['is_veg'] ? 'checked' : '' ?>> <span class="veg-mark veg-mark--non"></span> Non-veg</label>
                </div>
            </div>
        </div>

        <div class="form-cols">
            <label class="switch"><input type="checkbox" name="is_available" <?= $v['is_available'] ? 'checked' : '' ?>><span class="switch-track"></span>Available to order</label>
            <label class="switch"><input type="checkbox" name="is_bestseller" <?= $v['is_bestseller'] ? 'checked' : '' ?>><span class="switch-track"></span>Mark as bestseller</label>
        </div>

        <div class="afield<?= isset($errors['image']) ? ' has-error' : '' ?>">
            <label for="f-image">Photo <small>(optional · JPG, PNG or WebP · max 2 MB)</small></label>
            <div class="image-pick">
                <img id="imgPreview" src="<?= $isEdit ? food_image($item['image'], $item['icon'] ?? 'meals') : url('assets/images/food/meals.svg') ?>" alt="Preview">
                <div>
                    <input type="file" id="f-image" name="image" accept="image/jpeg,image/png,image/webp">
                    <?php if ($isEdit && $item['image']): ?>
                        <label class="remove-img"><input type="checkbox" name="remove_image"> Remove current photo (use the category illustration)</label>
                    <?php endif; ?>
                    <p class="muted">Without a photo, the category illustration is shown.</p>
                </div>
            </div>
            <?= $err('image') ?>
        </div>

        <div class="form-actions">
            <a class="btn btn-ghost" href="<?= url('admin/manage_menu.php') ?>">Cancel</a>
            <button class="btn btn-primary" type="submit"><?= $isEdit ? 'Save changes' : 'Add item' ?></button>
        </div>
    </form>
    <?php
    admin_end();
}
