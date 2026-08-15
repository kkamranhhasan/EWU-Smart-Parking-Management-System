<?php
/**
 * Student — Booking History
 * EWU Smart Parking Management System
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_login('Student');

$userId = current_user_id();
$page = max(1, (int) get('page', 1));

$countSql = "SELECT COUNT(*) FROM bookings b
             WHERE b.user_id = ?
               AND b.booking_status IN ('Completed', 'Cancelled')";

$dataSql = "SELECT b.booking_id, b.booking_date, b.start_time, b.end_time, b.booking_status,
                   b.cancelled_at, b.cancel_reason, b.created_at, b.updated_at,
                   v.registration_number, s.slot_number, f.floor_name
            FROM bookings b
            INNER JOIN vehicles v ON v.vehicle_id = b.vehicle_id
            INNER JOIN parking_slots s ON s.slot_id = b.slot_id
            INNER JOIN parking_floors f ON f.floor_id = s.floor_id
            WHERE b.user_id = ?
              AND b.booking_status IN ('Completed', 'Cancelled')
            ORDER BY b.booking_date DESC, b.start_time DESC";

$pager = paginate($countSql, $dataSql, [$userId], $page, 10);

$pageTitle = 'Booking History';
$pageSubtitle = 'Completed and cancelled reservations';
require dirname(__DIR__) . '/includes/header.php';
?>

<div class="card-panel">
    <div class="card-panel-header">
        <h5><i class="bi bi-clock-history me-2"></i>History</h5>
        <span class="text-muted small"><?= (int) $pager['total'] ?> record(s)</span>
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
                        <th>Updated</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$pager['data']): ?>
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">No history yet.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($pager['data'] as $b): ?>
                        <tr>
                            <td><?= (int) $b['booking_id'] ?></td>
                            <td class="fw-semibold"><?= e($b['registration_number']) ?></td>
                            <td><?= e($b['floor_name'] . ' · ' . $b['slot_number']) ?></td>
                            <td><?= e(format_date($b['booking_date'])) ?></td>
                            <td><?= e(format_time($b['start_time'])) ?> – <?= e(format_time($b['end_time'])) ?></td>
                            <td>
                                <?= status_badge($b['booking_status']) ?>
                                <?php if ($b['booking_status'] === 'Cancelled' && !empty($b['cancel_reason'])): ?>
                                    <div class="small text-muted"><?= e($b['cancel_reason']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td><?= e(format_datetime($b['updated_at'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php if ($pager['pages'] > 1): ?>
        <div class="card-panel-body border-top">
            <?php render_pagination($pager, url('student/history.php')); ?>
        </div>
    <?php endif; ?>
</div>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
