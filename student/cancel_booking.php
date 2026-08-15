<?php
/**
 * Student — Cancel Booking
 * EWU Smart Parking Management System
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_login('Student');

if (!is_post()) {
    set_flash('danger', 'Invalid request method.');
    redirect(url('student/bookings.php'));
}

require_csrf();

$userId = current_user_id();
$bookingId = (int) post('booking_id', 0);

if ($bookingId <= 0) {
    set_flash('danger', 'Invalid booking.');
    redirect(url('student/bookings.php'));
}

$pdo = db();

$stmt = $pdo->prepare(
    "SELECT booking_id, user_id, vehicle_id, slot_id, booking_status
     FROM bookings
     WHERE booking_id = ? AND user_id = ? LIMIT 1"
);
$stmt->execute([$bookingId, $userId]);
$booking = $stmt->fetch();

if (!$booking) {
    set_flash('danger', 'Booking not found.');
    redirect(url('student/bookings.php'));
}

if ($booking['booking_status'] !== 'Pending') {
    set_flash('danger', 'Only pending bookings can be cancelled.');
    redirect(url('student/bookings.php'));
}

$upd = $pdo->prepare(
    "UPDATE bookings
     SET booking_status = 'Cancelled', cancelled_at = NOW(), cancel_reason = 'Cancelled by user'
     WHERE booking_id = ? AND user_id = ? AND booking_status = 'Pending'"
);
$upd->execute([$bookingId, $userId]);

if ($upd->rowCount() === 0) {
    set_flash('danger', 'Unable to cancel booking.');
    redirect(url('student/bookings.php'));
}

add_history(
    $bookingId,
    (int) $booking['user_id'],
    (int) $booking['vehicle_id'],
    (int) $booking['slot_id'],
    'Cancelled',
    $userId,
    'Cancelled by student'
);

set_flash('success', 'Booking cancelled successfully.');
redirect(url('student/bookings.php'));
