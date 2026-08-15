<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_login('Admin');

if (!is_post()) {
    set_flash('danger', 'Invalid request method.');
    redirect(url('admin/floors.php'));
}

require_csrf();

$id = (int) post('floor_id', 0);

$chk = db()->prepare('SELECT floor_id, floor_name FROM parking_floors WHERE floor_id = ? LIMIT 1');
$chk->execute([$id]);
$floor = $chk->fetch();

if (!$floor) {
    set_flash('danger', 'Floor not found.');
    redirect(url('admin/floors.php'));
}

$slots = db()->prepare('SELECT COUNT(*) FROM parking_slots WHERE floor_id = ?');
$slots->execute([$id]);
if ((int) $slots->fetchColumn() > 0) {
    set_flash('danger', 'Cannot delete floor: parking slots exist on this floor.');
    redirect(url('admin/floors.php'));
}

try {
    $del = db()->prepare('DELETE FROM parking_floors WHERE floor_id = ?');
    $del->execute([$id]);
    set_flash('success', 'Floor deleted.');
} catch (PDOException $e) {
    set_flash('danger', 'Could not delete floor.');
}

redirect(url('admin/floors.php'));
