<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_login('Admin');

if (!is_post()) {
    set_flash('danger', 'Invalid request method.');
    redirect(url('admin/categories.php'));
}

require_csrf();

$id = (int) post('category_id', 0);

$chk = db()->prepare('SELECT category_id, category_name FROM vehicle_categories WHERE category_id = ? LIMIT 1');
$chk->execute([$id]);
$cat = $chk->fetch();

if (!$cat) {
    set_flash('danger', 'Category not found.');
    redirect(url('admin/categories.php'));
}

$vehicles = db()->prepare('SELECT COUNT(*) FROM vehicles WHERE category_id = ?');
$vehicles->execute([$id]);
if ((int) $vehicles->fetchColumn() > 0) {
    set_flash('danger', 'Cannot delete category: vehicles are assigned to it.');
    redirect(url('admin/categories.php'));
}

try {
    $del = db()->prepare('DELETE FROM vehicle_categories WHERE category_id = ?');
    $del->execute([$id]);
    set_flash('success', 'Category deleted.');
} catch (PDOException $e) {
    set_flash('danger', 'Could not delete category.');
}

redirect(url('admin/categories.php'));
