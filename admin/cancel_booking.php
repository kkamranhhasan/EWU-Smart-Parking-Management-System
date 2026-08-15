<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_login('Admin');

if (!is_post()) {
    set_flash('danger', 'Invalid request method.');
    redirect(url('admin/bookings.php'));
}

require_csrf();

$bookingId = (int) post('booking_id', 0);
$reason = trim((string) post('cancel_reason', ''));

$stmt = db()->prepare(
    'SELECT b.booking_id, b.user_id, b.vehicle_id, b.slot_id, b.booking_status, s.status AS slot_status
     FROM bookings b
     INNER JOIN parking_slots s ON s.slot_id = b.slot_id
     WHERE b.booking_id = ? LIMIT 1'
);
$stmt->execute([$bookingId]);
$booking = $stmt->fetch();

if (!$booking) {
    set_flash('danger', 'Booking not found.');
    redirect(url('admin/bookings.php'));
}

if (in_array($booking['booking_status'], ['Cancelled', 'Completed'], true)) {
    set_flash('warning', 'This booking cannot be cancelled.');
    redirect(url('admin/bookings.php'));
}

$pdo = db();
$pdo->beginTransaction();

try {
    $upd = $pdo->prepare(
        "UPDATE bookings
         SET booking_status = 'Cancelled', cancelled_at = NOW(), cancel_reason = ?
         WHERE booking_id = ?"
    );
    $upd->execute([
        $reason !== '' ? $reason : 'Cancelled by admin',
        $bookingId,
    ]);

    if ($booking['slot_status'] === 'Reserved') {
        $slot = $pdo->prepare("UPDATE parking_slots SET status = 'Available' WHERE slot_id = ? AND status = 'Reserved'");
        $slot->execute([(int) $booking['slot_id']]);
    }

    add_history(
        $bookingId,
        (int) $booking['user_id'],
        (int) $booking['vehicle_id'],
        (int) $booking['slot_id'],
        'Cancelled',
        current_user_id(),
        $reason !== '' ? $reason : 'Cancelled by ' . current_name()
    );

    $pdo->commit();
    set_flash('success', 'Booking #' . $bookingId . ' cancelled.');
} catch (Throwable $e) {
    $pdo->rollBack();
    set_flash('danger', 'Failed to cancel booking.');
}

$ref = $_SERVER['HTTP_REFERER'] ?? url('admin/bookings.php');
redirect($ref);
