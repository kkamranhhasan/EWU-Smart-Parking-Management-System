<?php
/**
 * Faculty — Active Bookings
 * EWU Smart Parking Management System
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_login('Faculty');

$userId = current_user_id();

$stmt = db()->prepare(
    "SELECT b.booking_id, b.booking_date, b.start_time, b.end_time, b.booking_status,
            b.notes, b.created_at, v.registration_number, s.slot_number, f.floor_name
     FROM bookings b
     INNER JOIN vehicles v ON v.vehicle_id = b.vehicle_id
     INNER JOIN parking_slots s ON s.slot_id = b.slot_id
     INNER JOIN parking_floors f ON f.floor_id = s.floor_id
     WHERE b.user_id = ?
       AND b.booking_status IN ('Pending', 'Approved', 'Checked In')
     ORDER BY b.booking_date ASC, b.start_time ASC"
);
$stmt->execute([$userId]);
$bookings = $stmt->fetchAll();

$pageTitle = 'My Bookings';
$pageSubtitle = 'Active parking reservations';
$pageActions = '<a href="' . url('faculty/book.php') . '" class="btn btn-ewu">
    <i class="bi bi-plus-circle me-1"></i> New Booking</a>';
require dirname(__DIR__) . '/includes/header.php';
?>

<div class="card-panel">
    <div class="card-panel-header">
        <h5><i class="bi bi-calendar3 me-2"></i>Active Bookings</h5>
        <span class="badge bg-primary"><?= count($bookings) ?></span>
    </div>
    <div class="card-panel-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Vehicle</th>
                        <th>Slot</th>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Status</th>
                        <th>Booked On</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$bookings): ?>
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">
                            No active bookings.
                            <a href="<?= url('faculty/book.php') ?>">Book a slot</a>.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($bookings as $b): ?>
                        <tr>
                            <td><?= (int) $b['booking_id'] ?></td>
                            <td class="fw-semibold"><?= e($b['registration_number']) ?></td>
                            <td><?= e($b['floor_name'] . ' · ' . $b['slot_number']) ?></td>
                            <td><?= e(format_date($b['booking_date'])) ?></td>
                            <td><?= e(format_time($b['start_time'])) ?> – <?= e(format_time($b['end_time'])) ?></td>
                            <td><?= status_badge($b['booking_status']) ?></td>
                            <td><?= e(format_datetime($b['created_at'])) ?></td>
                            <td class="text-end">
                                <?php if ($b['booking_status'] === 'Pending'): ?>
                                    <form method="post" action="<?= url('faculty/cancel_booking.php') ?>"
                                          class="d-inline" data-confirm="Cancel this booking?">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="booking_id" value="<?= (int) $b['booking_id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger">
                                            <i class="bi bi-x-circle me-1"></i> Cancel
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span class="text-muted small">—</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
