<?php
/**
 * Vehicle Entry Processing
 * EWU Smart Parking Management System
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_login('Security');

$pageTitle = 'Vehicle Entry';
$pageSubtitle = 'Confirm and record campus entry for an approved booking';

$bookingId = (int) (post('booking_id') ?? get('booking_id') ?? 0);
$booking = null;

/**
 * Load booking with related details.
 */
function load_entry_booking(int $bookingId): ?array
{
    if ($bookingId <= 0) {
        return null;
    }
    $stmt = db()->prepare(
        "SELECT b.booking_id, b.user_id, b.vehicle_id, b.slot_id,
                b.booking_date, b.start_time, b.end_time, b.booking_status, b.notes,
                u.full_name, u.ewu_id, u.role, u.phone, u.email,
                v.registration_number, v.brand, v.model, v.colour,
                s.slot_number, s.slot_type, s.status AS slot_status,
                f.floor_name
         FROM bookings b
         INNER JOIN users u ON u.user_id = b.user_id
         INNER JOIN vehicles v ON v.vehicle_id = b.vehicle_id
         INNER JOIN parking_slots s ON s.slot_id = b.slot_id
         INNER JOIN parking_floors f ON f.floor_id = s.floor_id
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
    $booking = load_entry_booking($bookingId);

    if (!$booking) {
        set_flash('danger', 'Booking not found.');
        redirect(url('security/search.php'));
    }

    if ($booking['booking_status'] !== 'Approved') {
        set_flash('danger', 'Only Approved bookings can be checked in. Current status: ' . $booking['booking_status'] . '.');
        redirect(url('security/entry.php?booking_id=' . $bookingId));
    }

    // ── TIME CHECK ────────────────────────────────────────────────────────────
    // Entry blocked before booking start_time. Exit can happen anytime.
    $nowDate      = date('Y-m-d');
    $nowTime      = date('H:i:s');
    $bookingDate  = $booking['booking_date'];
    $bookingStart = $booking['start_time'];
    $bookingEnd   = $booking['end_time'];

    if ($nowDate !== $bookingDate) {
        set_flash('danger',
            'Entry denied. This booking is scheduled for '
            . date('d M Y', strtotime($bookingDate))
            . '. Entry is only allowed on the booking date.'
        );
        redirect(url('security/entry.php?booking_id=' . $bookingId));
    }

    if ($nowTime < $bookingStart) {
        set_flash('danger',
            'Entry denied. Booking has not started yet. '
            . 'Entry is allowed between ' . date('h:i A', strtotime($bookingStart))
            . ' and ' . date('h:i A', strtotime($bookingEnd)) . '.'
        );
        redirect(url('security/entry.php?booking_id=' . $bookingId));
    }

    if ($nowTime > $bookingEnd) {
        set_flash('danger',
            'Entry denied. Booking time has expired. '
            . 'The slot was booked from ' . date('h:i A', strtotime($bookingStart))
            . ' to ' . date('h:i A', strtotime($bookingEnd)) . '.'
        );
        redirect(url('security/entry.php?booking_id=' . $bookingId));
    }
    // ─────────────────────────────────────────────────────────────────────────

    $openLog = db()->prepare(
        'SELECT log_id FROM entry_exit_logs WHERE booking_id = ? AND exit_time IS NULL LIMIT 1'
    );
    $openLog->execute([$bookingId]);
    if ($openLog->fetch()) {
        set_flash('warning', 'This booking already has an open entry log.');
        redirect(url('security/exit.php?booking_id=' . $bookingId));
    }

    $pdo = db();
    try {
        $pdo->beginTransaction();

        $ins = $pdo->prepare(
            'INSERT INTO entry_exit_logs (booking_id, checked_by, entry_time, remarks)
             VALUES (?, ?, NOW(), ?)'
        );
        $ins->execute([
            $bookingId,
            current_user_id(),
            $remarks !== '' ? $remarks : null,
        ]);

        $updBooking = $pdo->prepare(
            "UPDATE bookings SET booking_status = 'Checked In' WHERE booking_id = ? AND booking_status = 'Approved'"
        );
        $updBooking->execute([$bookingId]);
        if ($updBooking->rowCount() === 0) {
            throw new RuntimeException('Could not update booking status.');
        }

        $updSlot = $pdo->prepare(
            "UPDATE parking_slots SET status = 'Occupied' WHERE slot_id = ?"
        );
        $updSlot->execute([(int) $booking['slot_id']]);

        add_history(
            $bookingId,
            (int) $booking['user_id'],
            (int) $booking['vehicle_id'],
            (int) $booking['slot_id'],
            'Entered',
            current_user_id(),
            'Vehicle entered campus' . ($remarks !== '' ? ': ' . $remarks : '')
        );

        $pdo->commit();
        set_flash('success', 'Entry recorded for ' . $booking['registration_number'] . '. Booking checked in.');
        redirect(url('security/dashboard.php'));
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        set_flash('danger', 'Entry failed: ' . $e->getMessage());
        redirect(url('security/entry.php?booking_id=' . $bookingId));
    }
}

$booking = load_entry_booking($bookingId);

// Compute whether entry is allowed (only blocked before start_time or wrong date)
$withinWindow = false;
$windowMessage = '';
if ($booking && $booking['booking_status'] === 'Approved') {
    $nowDate = date('Y-m-d');
    $nowTime = date('H:i:s');
    $bDate   = $booking['booking_date'];
    $bStart  = $booking['start_time'];
    $bEnd    = $booking['end_time'];

    if ($nowDate !== $bDate) {
        $windowMessage = 'Entry not allowed today. This booking is scheduled for '
            . date('d M Y', strtotime($bDate)) . '.';
    } elseif ($nowTime < $bStart) {
        $diff = strtotime($bDate . ' ' . $bStart) - time();
        $mins = (int) ceil($diff / 60);
        $windowMessage = 'Entry not allowed yet. Booking starts at '
            . date('h:i A', strtotime($bStart))
            . ' (in ' . $mins . ' minute' . ($mins !== 1 ? 's' : '') . ').';
    } elseif ($nowTime > $bEnd) {
        $windowMessage = 'Entry denied. Booking window has expired ('
            . date('h:i A', strtotime($bStart)) . ' – ' . date('h:i A', strtotime($bEnd)) . ').';
    } else {
        $withinWindow  = true;
        $windowMessage = 'Entry allowed. Booking time: '
            . date('h:i A', strtotime($bStart)) . ' – ' . date('h:i A', strtotime($bEnd)) . '.';
    }
}

// List today's approved bookings when no ID provided
$todayApproved = [];
if (!$booking) {
    $listStmt = db()->prepare(
        "SELECT b.booking_id, b.booking_date, b.start_time, b.end_time,
                v.registration_number, u.full_name, s.slot_number, f.floor_name
         FROM bookings b
         INNER JOIN vehicles v ON v.vehicle_id = b.vehicle_id
         INNER JOIN users u ON u.user_id = b.user_id
         INNER JOIN parking_slots s ON s.slot_id = b.slot_id
         INNER JOIN parking_floors f ON f.floor_id = s.floor_id
         WHERE b.booking_status = 'Approved' AND b.booking_date = CURDATE()
         ORDER BY b.start_time ASC"
    );
    $listStmt->execute();
    $todayApproved = $listStmt->fetchAll();
}

require dirname(__DIR__) . '/includes/header.php';
?>

<?php if (!$booking): ?>
    <div class="card-panel mb-4">
        <div class="card-panel-header">
            <h5>Select Booking for Entry</h5>
            <a href="<?= url('security/search.php') ?>" class="btn btn-sm btn-ewu-outline">
                <i class="bi bi-search me-1"></i>Search by Registration
            </a>
        </div>
        <div class="card-panel-body">
            <form method="GET" class="row g-2 align-items-end mb-4">
                <div class="col-md-8">
                    <label class="form-label" for="booking_id">Booking ID</label>
                    <input type="number" min="1" class="form-control" id="booking_id" name="booking_id"
                           placeholder="Enter booking ID" required>
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-ewu w-100">Load Booking</button>
                </div>
            </form>

            <h6 class="mb-3">Today's Approved Bookings</h6>
            <?php if (empty($todayApproved)): ?>
                <p class="text-muted mb-0">No approved bookings for today.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead>
                        <tr>
                            <th>ID</th>
                            <th>Vehicle</th>
                            <th>Owner</th>
                            <th>Slot</th>
                            <th>Time</th>
                            <th></th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($todayApproved as $row): ?>
                            <tr>
                                <td>#<?= (int) $row['booking_id'] ?></td>
                                <td><?= e($row['registration_number']) ?></td>
                                <td><?= e($row['full_name']) ?></td>
                                <td><?= e($row['slot_number']) ?> <span class="text-muted small">(<?= e($row['floor_name']) ?>)</span></td>
                                <td><?= format_time($row['start_time']) ?>–<?= format_time($row['end_time']) ?></td>
                                <td>
                                    <a href="<?= url('security/entry.php?booking_id=' . (int) $row['booking_id']) ?>"
                                       class="btn btn-sm btn-success">Select</a>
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
                            <div class="small text-muted">
                                <?= e(trim(($booking['brand'] ?? '') . ' ' . ($booking['model'] ?? ''))) ?>
                                <?php if ($booking['colour']): ?> · <?= e($booking['colour']) ?><?php endif; ?>
                            </div>
                        </dd>
                        <dt class="col-sm-4">Owner</dt>
                        <dd class="col-sm-8">
                            <?= e($booking['full_name']) ?>
                            <div class="small text-muted"><?= e($booking['ewu_id']) ?> · <?= e($booking['role']) ?></div>
                            <div class="small"><?= e($booking['phone'] ?? '') ?> · <?= e($booking['email']) ?></div>
                        </dd>
                        <dt class="col-sm-4">Slot</dt>
                        <dd class="col-sm-8">
                            <strong><?= e($booking['slot_number']) ?></strong>
                            (<?= e($booking['floor_name']) ?> · <?= e($booking['slot_type']) ?>)
                            <?= status_badge($booking['slot_status']) ?>
                        </dd>
                        <dt class="col-sm-4">Schedule</dt>
                        <dd class="col-sm-8">
                            <?= format_date($booking['booking_date']) ?><br>
                            <?= format_time($booking['start_time']) ?> – <?= format_time($booking['end_time']) ?>
                        </dd>
                        <?php if ($booking['notes']): ?>
                            <dt class="col-sm-4">Notes</dt>
                            <dd class="col-sm-8"><?= e($booking['notes']) ?></dd>
                        <?php endif; ?>
                    </dl>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card-panel">
                <div class="card-panel-header">
                    <h5>Confirm Entry</h5>
                </div>
                <div class="card-panel-body">
                    <?php if ($booking['booking_status'] !== 'Approved'): ?>
                        <div class="alert alert-warning mb-0">
                            This booking is <strong><?= e($booking['booking_status']) ?></strong>.
                            Only <strong>Approved</strong> bookings can be checked in.
                            <?php if ($booking['booking_status'] === 'Checked In'): ?>
                                <a href="<?= url('security/exit.php?booking_id=' . (int) $booking['booking_id']) ?>">Go to Exit</a>
                            <?php endif; ?>
                        </div>
                    <?php elseif (!$withinWindow): ?>
                        <div class="alert alert-danger mb-3">
                            <i class="bi bi-clock-fill me-2"></i>
                            <strong>Entry Blocked</strong><br>
                            <?= e($windowMessage) ?>
                        </div>
                        <div class="alert alert-info mb-0 small">
                            <i class="bi bi-info-circle me-1"></i>
                            <strong>Booking Window:</strong>
                            <?= e(date('d M Y', strtotime($booking['booking_date']))) ?>
                            &nbsp;<?= e(date('h:i A', strtotime($booking['start_time']))) ?>
                            &ndash; <?= e(date('h:i A', strtotime($booking['end_time']))) ?>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-success mb-3 small">
                            <i class="bi bi-clock me-1"></i><?= e($windowMessage) ?>
                        </div>
                        <p class="text-muted">Confirm that the vehicle matches the booking details, then record entry.</p>
                        <form method="POST">
                            <?= csrf_field() ?>
                            <input type="hidden" name="booking_id" value="<?= (int) $booking['booking_id'] ?>">
                            <div class="mb-3">
                                <label class="form-label" for="remarks">Remarks (optional)</label>
                                <input type="text" class="form-control" id="remarks" name="remarks"
                                       maxlength="255" placeholder="e.g. Gate A entry">
                            </div>
                            <button type="submit" class="btn btn-success w-100 btn-lg"
                                    onclick="return confirm('Confirm vehicle entry for this booking?');">
                                <i class="bi bi-box-arrow-in-right me-1"></i>Confirm Entry &amp; Check In
                            </button>
                            <a href="<?= url('security/search.php') ?>" class="btn btn-ewu-outline w-100 mt-2">Cancel</a>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
