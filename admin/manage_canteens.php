<?php
/**
 * CanteenQ Admin — Canteens: capacity and prep time (used by the crowd meter),
 * opening hours, descriptions, and open/closed for orders.
 */
require_once __DIR__ . '/../includes/admin_layout.php';

$errors = []; $failedId = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    admin_post_guard();
    $id = input_id($_POST, 'id');
    $f = [
        'tagline'          => trim((string) ($_POST['tagline'] ?? '')),
        'description'      => trim(preg_replace('/\s+/', ' ', (string) ($_POST['description'] ?? ''))),
        'opening_hours'    => trim((string) ($_POST['opening_hours'] ?? '')),
        'capacity'         => filter_var($_POST['capacity'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 500]]),
        'avg_prep_minutes' => filter_var($_POST['avg_prep_minutes'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 120]]),
        'is_open'          => isset($_POST['is_open']) ? 1 : 0,
    ];
    if (!$id)                                  $errors['form'] = 'Invalid canteen.';
    if ($f['capacity'] === false)              $errors['capacity'] = 'Capacity must be a whole number from 1 to 500.';
    if ($f['avg_prep_minutes'] === false)      $errors['avg_prep_minutes'] = 'Prep time must be 1–120 minutes.';
    if (mb_strlen($f['tagline']) > 120)        $errors['tagline'] = 'Tagline: 120 characters max.';
    if (mb_strlen($f['description']) > 500)    $errors['description'] = 'Description: 500 characters max.';
    if (mb_strlen($f['opening_hours']) > 60)   $errors['opening_hours'] = 'Hours: 60 characters max.';

    if (!$errors) {
        $stmt = db()->prepare('UPDATE canteens SET tagline = ?, description = ?, opening_hours = ?, capacity = ?, avg_prep_minutes = ?, is_open = ? WHERE id = ?');
        $stmt->execute([$f['tagline'], $f['description'], $f['opening_hours'], $f['capacity'], $f['avg_prep_minutes'], $f['is_open'], $id]);
        set_flash('Canteen settings saved.', 'success');
        redirect('admin/manage_canteens.php#canteen-' . $id);
    }
    $failedId = $id;
}

$canteens = get_canteens();
admin_start('Canteens', 'canteens', ['validation.js']);
?>
<div class="notice notice--info">
    <strong>How the crowd meter uses these numbers:</strong>
    crowd % = (orders Placed + Accepted + Preparing + ½ × Ready) ÷ <b>capacity</b> × 100 ·
    estimated wait = <b>prep time</b> × (1 + crowd% ÷ 100).
</div>

<?php if (isset($errors['form'])): ?><div class="notice notice--error"><?= e($errors['form']) ?></div><?php endif; ?>

<div class="canteen-settings">
<?php foreach ($canteens as $c):
    $cr = $c['crowd'];
    $mine = $failedId === $c['id'];
    $val = fn($k) => $mine && isset($_POST[$k]) ? (string) $_POST[$k] : (string) $c[$k];
    $err = fn($k) => $mine && isset($errors[$k]) ? '<p class="field-error">' . e($errors[$k]) . '</p>' : ''; ?>
    <form class="panel canteen-form" id="canteen-<?= (int) $c['id'] ?>" method="post" novalidate data-validate>
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
        <div class="canteen-form-head">
            <img src="<?= url('assets/images/canteens/' . $c['image']) ?>" alt="">
            <div>
                <h2><?= e($c['name']) ?></h2>
                <span class="crowd-pill crowd--<?= e($cr['level']) ?>"><span class="crowd-dot"></span><?= (int) $cr['percent'] ?>% · <?= e($cr['label']) ?> · ~<?= (int) $cr['wait_minutes'] ?> min</span>
            </div>
            <label class="switch push-right"><input type="checkbox" name="is_open" <?= $c['is_open'] ? 'checked' : '' ?>><span class="switch-track"></span>Taking orders</label>
        </div>

        <div class="form-cols">
            <div class="afield<?= $err('capacity') ? ' has-error' : '' ?>">
                <label for="cap-<?= (int) $c['id'] ?>">Capacity <small>(orders handled comfortably at once)</small></label>
                <input type="number" id="cap-<?= (int) $c['id'] ?>" name="capacity" min="1" max="500" value="<?= e($val('capacity')) ?>" data-rule="range:1-500">
                <p class="field-error" id="cap-<?= (int) $c['id'] ?>-err"></p><?= $err('capacity') ?>
            </div>
            <div class="afield<?= $err('avg_prep_minutes') ? ' has-error' : '' ?>">
                <label for="prep-<?= (int) $c['id'] ?>">Average prep time <small>(minutes)</small></label>
                <input type="number" id="prep-<?= (int) $c['id'] ?>" name="avg_prep_minutes" min="1" max="120" value="<?= e($val('avg_prep_minutes')) ?>" data-rule="range:1-120">
                <p class="field-error" id="prep-<?= (int) $c['id'] ?>-err"></p><?= $err('avg_prep_minutes') ?>
            </div>
            <div class="afield">
                <label for="hrs-<?= (int) $c['id'] ?>">Opening hours</label>
                <input type="text" id="hrs-<?= (int) $c['id'] ?>" name="opening_hours" maxlength="60" value="<?= e($val('opening_hours')) ?>">
                <?= $err('opening_hours') ?>
            </div>
        </div>
        <div class="afield">
            <label for="tag-<?= (int) $c['id'] ?>">Tagline</label>
            <input type="text" id="tag-<?= (int) $c['id'] ?>" name="tagline" maxlength="120" value="<?= e($val('tagline')) ?>">
            <?= $err('tagline') ?>
        </div>
        <div class="afield">
            <label for="desc-<?= (int) $c['id'] ?>">Description</label>
            <textarea id="desc-<?= (int) $c['id'] ?>" name="description" rows="2" maxlength="500"><?= e($val('description')) ?></textarea>
            <?= $err('description') ?>
        </div>
        <div class="form-actions">
            <a class="btn btn-ghost btn-sm" href="<?= url('admin/manage_menu.php?canteen=' . (int) $c['id']) ?>">Edit menu</a>
            <button class="btn btn-primary btn-sm" type="submit">Save <?= e($c['name']) ?></button>
        </div>
    </form>
<?php endforeach; ?>
</div>
<?php admin_end(); ?>
