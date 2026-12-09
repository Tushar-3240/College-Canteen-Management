<?php
/** CanteenQ Admin — edit a menu item (UPDATE). The form lives in includes/admin_item_form.php. */
require_once __DIR__ . '/../includes/admin_item_form.php';

$id = input_id($_GET, 'id');
$stmt = db()->prepare('SELECT m.*, c.icon FROM menu_items m JOIN categories c ON c.id = m.category_id WHERE m.id = ?');
$stmt->execute([$id ?? 0]);
$item = $stmt->fetch();
if (!$item) {
    set_flash('That menu item no longer exists.', 'error');
    redirect('admin/manage_menu.php');
}
item_form_page($item);
