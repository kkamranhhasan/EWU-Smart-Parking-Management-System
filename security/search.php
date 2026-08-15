<?php
/**
 * Security Vehicle Search
 * EWU Smart Parking Management System
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_login('Security');

$pageTitle = 'Search Vehicle';
$pageSubtitle = 'Verify registration and booking before entry or exit';

$query = trim((string) (get('q') ?? post('q') ?? ''));
$vehicles = [];
$bookings = [];

if ($query !== '') {
    $like = '%' . $query . '%';

    $vStmt = db()->prepare(
        "SELECT v.vehicle_id, v.registration_number, v.brand, v.model, v.colour, v.status,
                vc.category_name,
                u.user_id, u.full_name, u.ewu_id, u.role, u.phone, u.email
         FROM vehicles v
         INNER JOIN users u ON u.user_id = v.user_id
         INNER JOIN vehicle_categories vc ON vc.category_id = v.category_id
         WHERE v.registration_number LIKE ?
         ORDER BY v.registration_number
         LIMIT 25"
    );
    $vStmt->execute([$like]);
    $vehicles = $vStmt->fetchAll();

    $bStmt = db()->prepare(
        "SELECT b.booking_id, b.booking_date, b.start_time, b.end_time, b.booking_status, b.notes,
                v.registration_number, v.brand, v.model,
                u.full_name, u.ewu_id, u.role, u.phone,
                s.slot_number, s.slot_type, f.floor_name,
                l.log_id, l.entry_time, l.exit_time
         FROM bookings b
         INNER JOIN vehicles v ON v.vehicle_id = b.vehicle_id
         INNER JOIN users u ON u.user_id = b.user_id
         INNER JOIN parking_slots s ON s.slot_id = b.slot_id
         INNER JOIN parking_floors f ON f.floor_id = s.floor_id
         LEFT JOIN entry_exit_logs l ON l.booking_id = b.booking_id
            AND l.log_id = (
                SELECT MAX(l2.log_id) FROM entry_exit_logs l2 WHERE l2.booking_id = b.booking_id
            )
         WHERE v.registration_number LIKE ?
           AND b.booking_status IN ('Approved', 'Checked In')
           AND b.booking_date >= CURDATE()
         ORDER BY b.booking_date ASC, b.start_time ASC
         LIMIT 50"
    );
    $bStmt->execute([$like]);
    $bookings = $bStmt->fetchAll();
}

require dirname(__DIR__) . '/includes/header.php';
?>

<div class="card-panel mb-4">
    <div class="card-panel-header">
        <h5><i class="bi bi-search me-2"></i>Registration Search</h5>
    </div>
    <div class="card-panel-body">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-9">
                <label class="form-label" for="q">Registration Number</label>
                <input type="text" class="form-control form-control-lg" id="q" name="q"
                       value="<?= e($query) ?>"
                       placeholder="Enter full or partial registration number" autofocus required>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-ewu btn-lg w-100">
                    <i class="bi bi-search me-1"></i>Search
                </button>
            </div>
        </form>
    </div>
</div>

<?php if ($query !== ''): ?>

    <div class="card-panel mb-4">
        <div class="card-panel-header">
            <h5>Matching Vehicles</h5>
            <span class="badge bg-secondary"><?= count($vehicles) ?> found</span>
        </div>
        <div class="card-panel-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle">
                    <thead>
                    <tr>
                        <th>Registration</th>
                        <th>Vehicle</th>
                        <th>Category</th>
                        <th>Owner</th>
                        <th>Contact</th>
                        <th>Status</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($vehicles)): ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">No vehicles matched “<?= e($query) ?>”.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($vehicles as $v): ?>
                            <tr>
                                <td><strong><?= e($v['registration_number']) ?></strong></td>
                                <td><?= e(trim(($v['brand'] ?? '') . ' ' . ($v['model'] ?? ''))) ?>
                                    <?php if ($v['colour']): ?>
                                        <span class="text-muted small">(<?= e($v['colour']) ?>)</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= e($v['category_name']) ?></td>
                                <td>
                                    <?= e($v['full_name']) ?>
                                    <div class="small text-muted"><?= e($v['ewu_id']) ?> · <?= e($v['role']) ?></div>
                                </td>
                                <td>
                                    <div class="small"><?= e($v['phone'] ?? '—') ?></div>
                                    <div class="small text-muted"><?= e($v['email']) ?></div>
                                </td>
                                <td><?= status_badge($v['status']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card-panel">
        <div class="card-panel-header">
            <h5>Approved / Checked-In Bookings (Today & Upcoming)</h5>
            <span class="badge bg-secondary"><?= count($bookings) ?> found</span>
        </div>
        <div class="card-panel-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle">
                    <thead>
                    <tr>
                        <th>Booking</th>
                        <th>Vehicle / Owner</th>
                        <th>Slot</th>
                        <th>Schedule</th>
                        <th>Status</th>
                        <th>Log</th>
                        <th>Actions</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($bookings)): ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">
                                No approved or checked-in bookings for today or upcoming dates.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($bookings as $b): ?>
                            <tr>
                                <td>
                                    <strong>#<?= (int) $b['booking_id'] ?></strong>
                                    <?php if ($b['notes']): ?>
                                        <div class="small text-muted"><?= e($b['notes']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <strong><?= e($b['registration_number']) ?></strong>
                                    <div class="small"><?= e($b['full_name']) ?> (<?= e($b['ewu_id']) ?>)</div>
                                    <div class="small text-muted"><?= e($b['role']) ?> · <?= e($b['phone'] ?? '') ?></div>
                                </td>
                                <td>
                                    <strong><?= e($b['slot_number']) ?></strong>
                                    <div class="small text-muted"><?= e($b['floor_name']) ?> · <?= e($b['slot_type']) ?></div>
                                </td>
                                <td>
                                    <?= format_date($b['booking_date']) ?><br>
                                    <span class="small"><?= format_time($b['start_time']) ?> – <?= format_time($b['end_time']) ?></span>
                                </td>
                                <td><?= status_badge($b['booking_status']) ?></td>
                                <td class="small">
                                    <?php if ($b['entry_time']): ?>
                                        In: <?= format_datetime($b['entry_time']) ?><br>
                                    <?php endif; ?>
                                    <?php if ($b['exit_time']): ?>
                                        Out: <?= format_datetime($b['exit_time']) ?>
                                    <?php elseif ($b['entry_time']): ?>
                                        <span class="text-info">Still inside</span>
                                    <?php else: ?>
                                        —
                                    <?php endif; ?>
                                </td>
                                <td class="text-nowrap">
                                    <?php if ($b['booking_status'] === 'Approved'): ?>
                                        <a href="<?= url('security/entry.php?booking_id=' . (int) $b['booking_id']) ?>"
                                           class="btn btn-sm btn-success">
                                            <i class="bi bi-box-arrow-in-right me-1"></i>Entry
                                        </a>
                                    <?php elseif ($b['booking_status'] === 'Checked In'): ?>
                                        <a href="<?= url('security/exit.php?booking_id=' . (int) $b['booking_id']) ?>"
                                           class="btn btn-sm btn-danger">
                                            <i class="bi bi-box-arrow-right me-1"></i>Exit
                                        </a>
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

<?php endif; ?>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
