<?php
/**
 * Vehicle Exit Processing
 * EWU Smart Parking Management System
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_login('Security');

$pageTitle = 'Vehicle Exit';
$pageSubtitle = 'Record exit and complete checked-in bookings';

$bookingId = (int) (post('booking_id') ?? get('booking_id') ?? 0);

/**
 * Load checked-in (or any) booking with open log.
 */
function load_exit_booking(int $bookingId): ?array
{
    if ($bookingId <= 0) {
        return null;
    }
    $stmt = db()->prepare(
        "SELECT b.booking_id, b.user_id, b.vehicle_id, b.slot_id,
                b.booking_date, b.start_time, b.end_time, b.booking_status, b.notes,
                u.full_name, u.ewu_id, u.role, u.phone,
                v.registration_number, v.brand, v.model,
                s.slot_number, s.slot_type, s.status AS slot_status,
                f.floor_name,
                l.log_id, l.entry_time, l.exit_time, l.remarks
         FROM bookings b
         INNER JOIN users u ON u.user_id = b.user_id
         INNER JOIN vehicles v ON v.vehicle_id = b.vehicle_id
         INNER JOIN parking_slots s ON s.slot_id = b.slot_id
         INNER JOIN parking_floors f ON f.floor_id = s.floor_id
         LEFT JOIN entry_exit_logs l ON l.booking_id = b.booking_id AND l.exit_time IS NULL
         WHERE b.booking_id = ?
         LIMIT 1"
    );
    $stmt->execute([$bookingId]);
    $row = $stmt->fetch();
    return $row ?: null;
}

if (is_post()) {
    require_csrf();
    $bookingId = (int) post('booking_id', 0);
    $remarks = trim((string) post('remarks', ''));
    $booking = load_exit_booking($bookingId);

    if (!$booking) {
        set_flash('danger', 'Booking not found.');
        redirect(url('security/exit.php'));
    }

    if ($booking['booking_status'] !== 'Checked In') {
        set_flash('danger', 'Only Checked In bookings can be exited. Current status: ' . $booking['booking_status'] . '.');
        redirect(url('security/exit.php?booking_id=' . $bookingId));
    }

    if (empty($booking['log_id'])) {
        set_flash('danger', 'No open entry log found for this booking.');
        redirect(url('security/exit.php?booking_id=' . $bookingId));
    }

    // Calculate fine if exiting past booking end time
    $bookingEndTs = strtotime($booking['booking_date'] . ' ' . $booking['end_time']);
    $nowTs        = time();
    $fineAmount   = 0.00;
    $overtimeInfo = '';

    if ($nowTs > $bookingEndTs) {
        $diffSecs        = $nowTs - $bookingEndTs;
        $overtimeMinutes = (int) ceil($diffSecs / 60);
        $overtimeHours   = (int) ceil($overtimeMinutes / 60);
        $fineAmount      = (float) ($overtimeHours * 20);
        $overtimeInfo    = "Overtime: {$overtimeMinutes} mins late. Fine: ৳" . number_format($fineAmount, 2);
    }

    $pdo = db();
    try {
        $pdo->beginTransaction();

        $exitRemarks = $remarks !== '' ? $remarks : null;
        if ($overtimeInfo !== '') {
            $exitRemarks = ($exitRemarks !== null ? $exitRemarks . ' | ' : '') . $overtimeInfo;
        }

        $updLog = $pdo->prepare(
            'UPDATE entry_exit_logs
             SET exit_time = NOW(),
                 fine_amount = ?,
                 remarks = CASE
                     WHEN ? IS NULL THEN remarks
                     WHEN remarks IS NULL OR remarks = \'\' THEN ?
                     ELSE CONCAT(remarks, \' | Exit: \', ?)
                 END,
                 checked_by = ?
             WHERE log_id = ? AND exit_time IS NULL'
        );
        $updLog->execute([
            $fineAmount,
            $exitRemarks,
            $exitRemarks,
            $exitRemarks,
            current_user_id(),
            (int) $booking['log_id'],
        ]);
        if ($updLog->rowCount() === 0) {
            throw new RuntimeException('Could not update entry/exit log.');
        }

        $updBooking = $pdo->prepare(
            "UPDATE bookings SET booking_status = 'Completed', fine_amount = ? WHERE booking_id = ? AND booking_status = 'Checked In'"
        );
        $updBooking->execute([$fineAmount, $bookingId]);
        if ($updBooking->rowCount() === 0) {
            throw new RuntimeException('Could not complete booking.');
        }

        $updSlot = $pdo->prepare(
            "UPDATE parking_slots SET status = 'Available' WHERE slot_id = ?"
        );
        $updSlot->execute([(int) $booking['slot_id']]);

        add_history(
            $bookingId,
            (int) $booking['user_id'],
            (int) $booking['vehicle_id'],
            (int) $booking['slot_id'],
            'Exited',
            current_user_id(),
            'Vehicle exited campus' . ($fineAmount > 0 ? ' (Late exit fine: ৳' . number_format($fineAmount, 2) . ')' : '') . ($remarks !== '' ? ': ' . $remarks : '')
        );

        add_history(
            $bookingId,
            (int) $booking['user_id'],
            (int) $booking['vehicle_id'],
            (int) $booking['slot_id'],
            'Completed',
            current_user_id(),
            'Parking session completed' . ($fineAmount > 0 ? ' with fine ৳' . number_format($fineAmount, 2) : '')
        );

        $pdo->commit();
        $msg = 'Exit recorded for ' . $booking['registration_number'] . '. Booking completed.';
        if ($fineAmount > 0) {
            $msg .= ' Overtime fine of ৳' . number_format($fineAmount, 2) . ' applied.';
        }
        set_flash('success', $msg);
        redirect(url('security/dashboard.php'));
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        set_flash('danger', 'Exit failed: ' . $e->getMessage());
        redirect(url('security/exit.php?booking_id=' . $bookingId));
    }
}

$booking = load_exit_booking($bookingId);

// Calculate overtime for UI display
$isOvertimeDisplay = false;
$overtimeMinsDisplay = 0;
$displayFine = 0.00;

if ($booking && $booking['booking_status'] === 'Checked In') {
    $bEndTs = strtotime($booking['booking_date'] . ' ' . $booking['end_time']);
    $nTs    = time();
    if ($nTs > $bEndTs) {
        $isOvertimeDisplay = true;
        $overtimeMinsDisplay = (int) ceil(($nTs - $bEndTs) / 60);
        $hrs = (int) ceil($overtimeMinsDisplay / 60);
        $displayFine = (float) ($hrs * 20);
    }
}

$checkedInList = [];
if (!$booking) {
    $listStmt = db()->prepare(
        "SELECT b.booking_id, b.booking_date, b.start_time, b.end_time,
                v.registration_number, u.full_name,
                s.slot_number, f.floor_name, l.entry_time
         FROM bookings b
         INNER JOIN vehicles v ON v.vehicle_id = b.vehicle_id
         INNER JOIN users u ON u.user_id = b.user_id
         INNER JOIN parking_slots s ON s.slot_id = b.slot_id
         INNER JOIN parking_floors f ON f.floor_id = s.floor_id
         LEFT JOIN entry_exit_logs l ON l.booking_id = b.booking_id AND l.exit_time IS NULL
         WHERE b.booking_status = 'Checked In'
         ORDER BY l.entry_time ASC"
    );
    $listStmt->execute();
    $checkedInList = $listStmt->fetchAll();
}

require dirname(__DIR__) . '/includes/header.php';
?>

<?php if (!$booking): ?>
    <div class="card-panel">
        <div class="card-panel-header">
            <h5>Select Checked-In Vehicle</h5>
            <a href="<?= url('security/search.php') ?>" class="btn btn-sm btn-ewu-outline">
                <i class="bi bi-search me-1"></i>Search
            </a>
        </div>
        <div class="card-panel-body">
            <form method="GET" class="row g-2 align-items-end mb-4">
                <div class="col-md-8">
                    <label class="form-label" for="booking_id">Booking ID</label>
                    <input type="number" min="1" class="form-control" id="booking_id" name="booking_id" required>
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-ewu w-100">Load Booking</button>
                </div>
            </form>

            <?php if (empty($checkedInList)): ?>
                <p class="text-muted mb-0">No vehicles currently checked in.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                        <tr>
                            <th>ID</th>
                            <th>Vehicle</th>
                            <th>Owner</th>
                            <th>Slot</th>
                            <th>Entry</th>
                            <th></th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($checkedInList as $row): ?>
                            <tr>
                                <td>#<?= (int) $row['booking_id'] ?></td>
                                <td><?= e($row['registration_number']) ?></td>
                                <td><?= e($row['full_name']) ?></td>
                                <td><?= e($row['slot_number']) ?> <span class="text-muted small">(<?= e($row['floor_name']) ?>)</span></td>
                                <td><?= format_datetime($row['entry_time']) ?></td>
                                <td>
                                    <a href="<?= url('security/exit.php?booking_id=' . (int) $row['booking_id']) ?>"
                                       class="btn btn-sm btn-danger">Select</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
<?php else: ?>
    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card-panel">
                <div class="card-panel-header">
                    <h5>Booking #<?= (int) $booking['booking_id'] ?></h5>
                    <?= status_badge($booking['booking_status']) ?>
                </div>
                <div class="card-panel-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-4">Vehicle</dt>
                        <dd class="col-sm-8">
                            <strong><?= e($booking['registration_number']) ?></strong>
                            <div class="small text-muted"><?= e(trim(($booking['brand'] ?? '') . ' ' . ($booking['model'] ?? ''))) ?></div>
                        </dd>
                        <dt class="col-sm-4">Owner</dt>
                        <dd class="col-sm-8">
                            <?= e($booking['full_name']) ?>
                            <div class="small text-muted"><?= e($booking['ewu_id']) ?> · <?= e($booking['role']) ?></div>
                        </dd>
                        <dt class="col-sm-4">Slot</dt>
                        <dd class="col-sm-8">
                            <strong><?= e($booking['slot_number']) ?></strong>
                            (<?= e($booking['floor_name']) ?>)
                            <?= status_badge($booking['slot_status']) ?>
                        </dd>
                        <dt class="col-sm-4">Schedule</dt>
                        <dd class="col-sm-8">
                            <?= format_date($booking['booking_date']) ?> ·
                            <?= format_time($booking['start_time']) ?>–<?= format_time($booking['end_time']) ?>
                        </dd>
                        <dt class="col-sm-4">Entry Time</dt>
                        <dd class="col-sm-8"><?= format_datetime($booking['entry_time']) ?></dd>
                    </dl>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card-panel">
                <div class="card-panel-header">
                    <h5>Confirm Exit</h5>
                </div>
                <div class="card-panel-body">
                    <?php if ($booking['booking_status'] !== 'Checked In'): ?>
                        <div class="alert alert-warning mb-0">
                            This booking is <strong><?= e($booking['booking_status']) ?></strong>.
                            Only <strong>Checked In</strong> bookings can be exited.
                            <?php if ($booking['booking_status'] === 'Approved'): ?>
                                <a href="<?= url('security/entry.php?booking_id=' . (int) $booking['booking_id']) ?>">Go to Entry</a>
                            <?php endif; ?>
                        </div>
                    <?php elseif (empty($booking['log_id'])): ?>
                        <div class="alert alert-danger mb-0">No open entry log found for this booking.</div>
                    <?php else: ?>
                        <?php if ($isOvertimeDisplay): ?>
                            <div class="alert alert-danger mb-3">
                                <div class="d-flex align-items-center mb-1">
                                    <i class="bi bi-exclamation-triangle-fill fs-4 me-2"></i>
                                    <strong class="fs-6">Overtime Fine Applicable!</strong>
                                </div>
                                <div class="small mb-2">
                                    Scheduled end: <strong><?= format_time($booking['end_time']) ?></strong>.<br>
                                    Exiting <strong><?= $overtimeMinsDisplay ?> mins</strong> past end time.
                                </div>
                                <div class="p-2 bg-white text-danger border border-danger rounded text-center">
                                    <span class="text-muted small">Calculated Overtime Fine:</span><br>
                                    <strong class="fs-4">৳ <?= number_format($displayFine, 2) ?></strong>
                                </div>
                            </div>
                        <?php endif; ?>
                        <p class="text-muted">Confirm the vehicle is leaving. Slot will be marked Available and booking Completed.</p>
                        <form method="POST">
                            <?= csrf_field() ?>
                            <input type="hidden" name="booking_id" value="<?= (int) $booking['booking_id'] ?>">
                            <div class="mb-3">
                                <label class="form-label" for="remarks">Exit Remarks (optional)</label>
                                <input type="text" class="form-control" id="remarks" name="remarks" maxlength="255">
                            </div>
                            <button type="submit" class="btn btn-danger w-100 btn-lg"
                                    onclick="return confirm('Confirm vehicle exit and complete this booking?');">
                                <i class="bi bi-box-arrow-right me-1"></i>Confirm Exit &amp; Complete
                            </button>
                            <a href="<?= url('security/dashboard.php') ?>" class="btn btn-ewu-outline w-100 mt-2">Cancel</a>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
