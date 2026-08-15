<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_login('Admin');

if (!is_post()) {
    set_flash('danger', 'Invalid request method.');
    redirect(url('admin/slots.php'));
}

require_csrf();

$id = (int) post('slot_id', 0);

$chk = db()->prepare('SELECT slot_id, floor_id, slot_number FROM parking_slots WHERE slot_id = ? LIMIT 1');
$chk->execute([$id]);
$slot = $chk->fetch();

if (!$slot) {
    set_flash('danger', 'Slot not found.');
    redirect(url('admin/slots.php'));
}

$bookings = db()->prepare('SELECT COUNT(*) FROM bookings WHERE slot_id = ?');
$bookings->execute([$id]);
if ((int) $bookings->fetchColumn() > 0) {
    set_flash('danger', 'Cannot delete slot: related bookings exist. Set status to Maintenance instead.');
    redirect(url('admin/slots.php'));
}

$history = db()->prepare('SELECT COUNT(*) FROM parking_history WHERE slot_id = ?');
$history->execute([$id]);
if ((int) $history->fetchColumn() > 0) {
    set_flash('danger', 'Cannot delete slot: parking history references it.');
    redirect(url('admin/slots.php'));
}

$pdo = db();
$pdo->beginTransaction();
try {
    $floorId = (int) $slot['floor_id'];
    $del = $pdo->prepare('DELETE FROM parking_slots WHERE slot_id = ?');
    $del->execute([$id]);

    $upd = $pdo->prepare(
        'UPDATE parking_floors SET total_slots = (
            SELECT COUNT(*) FROM parking_slots WHERE floor_id = ?
         ) WHERE floor_id = ?'
    );
    $upd->execute([$floorId, $floorId]);

    $pdo->commit();
    set_flash('success', 'Slot ' . $slot['slot_number'] . ' deleted.');
} catch (PDOException $e) {
    $pdo->rollBack();
    set_flash('danger', 'Could not delete slot.');
}

redirect(url('admin/slots.php'));
