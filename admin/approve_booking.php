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

$stmt = db()->prepare(
    'SELECT booking_id, user_id, vehicle_id, slot_id, booking_status
     FROM bookings WHERE booking_id = ? LIMIT 1'
);
$stmt->execute([$bookingId]);
$booking = $stmt->fetch();

if (!$booking) {
    set_flash('danger', 'Booking not found.');
    redirect(url('admin/bookings.php'));
}

if ($booking['booking_status'] !== 'Pending') {
    set_flash('warning', 'Only pending bookings can be approved.');
    redirect(url('admin/bookings.php'));
}

$pdo = db();
$pdo->beginTransaction();

try {
    $upd = $pdo->prepare(
        "UPDATE bookings
         SET booking_status = 'Approved', approved_by = ?, approved_at = NOW()
         WHERE booking_id = ? AND booking_status = 'Pending'"
    );
    $upd->execute([current_user_id(), $bookingId]);

    if ($upd->rowCount() === 0) {
        throw new RuntimeException('Booking could not be approved.');
    }

    $slot = $pdo->prepare("UPDATE parking_slots SET status = 'Reserved' WHERE slot_id = ? AND status <> 'Occupied'");
    $slot->execute([(int) $booking['slot_id']]);

    add_history(
        $bookingId,
        (int) $booking['user_id'],
        (int) $booking['vehicle_id'],
        (int) $booking['slot_id'],
        'Approved',
        current_user_id(),
        'Approved by ' . current_name()
    );

    $pdo->commit();
    set_flash('success', 'Booking #' . $bookingId . ' approved.');
} catch (Throwable $e) {
    $pdo->rollBack();
    set_flash('danger', 'Failed to approve booking.');
}

redirect(url('admin/bookings.php'));
