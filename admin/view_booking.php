<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_login('Admin');

$pageTitle = 'Booking Details';
$id = (int) get('id', 0);

$stmt = db()->prepare(
    "SELECT b.*,
            u.full_name, u.ewu_id, u.email, u.phone, u.role,
            v.registration_number, v.brand, v.model, v.colour,
            c.category_name,
            s.slot_number, s.slot_type, s.status AS slot_status,
            f.floor_name,
            a.full_name AS approver_name
     FROM bookings b
     INNER JOIN users u ON u.user_id = b.user_id
     INNER JOIN vehicles v ON v.vehicle_id = b.vehicle_id
     INNER JOIN vehicle_categories c ON c.category_id = v.category_id
     INNER JOIN parking_slots s ON s.slot_id = b.slot_id
     INNER JOIN parking_floors f ON f.floor_id = s.floor_id
     LEFT JOIN users a ON a.user_id = b.approved_by
     WHERE b.booking_id = ?
     LIMIT 1"
);
$stmt->execute([$id]);
$b = $stmt->fetch();

if (!$b) {
    set_flash('danger', 'Booking not found.');
    redirect(url('admin/bookings.php'));
}

$logs = db()->prepare(
    "SELECT l.*, u.full_name AS checked_by_name
     FROM entry_exit_logs l
     INNER JOIN users u ON u.user_id = l.checked_by
     WHERE l.booking_id = ?
     ORDER BY l.log_id"
);
$logs->execute([$id]);
$entryLogs = $logs->fetchAll();

$hist = db()->prepare(
    "SELECT h.*, u.full_name AS actor_name
     FROM parking_history h
     LEFT JOIN users u ON u.user_id = h.action_by
     WHERE h.booking_id = ?
     ORDER BY h.action_time ASC, h.history_id ASC"
);
$hist->execute([$id]);
$history = $hist->fetchAll();

$pageActions = '<a href="' . e(url('admin/bookings.php')) . '" class="btn btn-ewu-outline btn-sm">'
    . '<i class="bi bi-arrow-left me-1"></i>Back</a>';

require dirname(__DIR__) . '/includes/header.php';
?>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card-panel mb-4">
            <div class="card-panel-header">
                <h5>Booking #<?= (int) $b['booking_id'] ?></h5>
                <?= status_badge($b['booking_status']) ?>
            </div>
            <div class="card-panel-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="text-muted small">User</div>
                        <div class="fw-semibold"><?= e($b['full_name']) ?></div>
                        <div><?= e($b['ewu_id']) ?> · <?= e($b['role']) ?></div>
                        <div class="small"><?= e($b['email']) ?><?= $b['phone'] ? ' · ' . e($b['phone']) : '' ?></div>
                    </div>
                    <div class="col-md-6">
                        <div class="text-muted small">Vehicle</div>
                        <div class="fw-semibold"><?= e($b['registration_number']) ?></div>
                        <div><?= e($b['category_name']) ?> · <?= e(trim(($b['brand'] ?? '') . ' ' . ($b['model'] ?? '')) ?: '—') ?></div>
                        <div class="small">Colour: <?= e($b['colour'] ?? '—') ?></div>
                    </div>
                    <div class="col-md-6">
                        <div class="text-muted small">Slot</div>
                        <div class="fw-semibold"><?= e($b['floor_name']) ?> / <?= e($b['slot_number']) ?></div>
                        <div>Type: <?= e($b['slot_type']) ?> · <?= status_badge($b['slot_status']) ?></div>
                    </div>
                    <div class="col-md-6">
                        <div class="text-muted small">Schedule</div>
                        <div class="fw-semibold"><?= e(format_date($b['booking_date'])) ?></div>
                        <div><?= e(format_time($b['start_time'])) ?> – <?= e(format_time($b['end_time'])) ?></div>
                    </div>
                    <div class="col-md-6">
                        <div class="text-muted small">Created</div>
                        <div><?= e(format_datetime($b['created_at'])) ?></div>
                    </div>
                    <div class="col-md-6">
                        <div class="text-muted small">Approval</div>
                        <div>
                            <?php if ($b['approved_by']): ?>
                                <?= e($b['approver_name'] ?? '—') ?> · <?= e(format_datetime($b['approved_at'])) ?>
                            <?php else: ?>
                                —
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php if ($b['notes']): ?>
                        <div class="col-12">
                            <div class="text-muted small">Notes</div>
                            <div><?= e($b['notes']) ?></div>
                        </div>
                    <?php endif; ?>
                    <?php if ($b['cancel_reason']): ?>
                        <div class="col-12">
                            <div class="text-muted small">Cancel Reason</div>
                            <div><?= e($b['cancel_reason']) ?> (<?= e(format_datetime($b['cancelled_at'])) ?>)</div>
                        </div>
                    <?php endif; ?>
                </div>

                <?php if ($b['booking_status'] === 'Pending'): ?>
                    <hr>
                    <div class="d-flex gap-2">
                        <form method="post" action="<?= e(url('admin/approve_booking.php')) ?>"
                              onsubmit="return confirm('Approve this booking?');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="booking_id" value="<?= (int) $b['booking_id'] ?>">
                            <button type="submit" class="btn btn-ewu"><i class="bi bi-check-lg me-1"></i>Approve</button>
                        </form>
                        <form method="post" action="<?= e(url('admin/cancel_booking.php')) ?>" class="d-flex gap-2"
                              onsubmit="return confirm('Cancel this booking?');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="booking_id" value="<?= (int) $b['booking_id'] ?>">
                            <input type="text" name="cancel_reason" class="form-control form-control-sm" placeholder="Reason (optional)">
                            <button type="submit" class="btn btn-outline-danger">Cancel</button>
                        </form>
                    </div>
                <?php elseif (in_array($b['booking_status'], ['Approved', 'Checked In'], true)): ?>
                    <hr>
                    <form method="post" action="<?= e(url('admin/cancel_booking.php')) ?>" class="d-flex gap-2"
                          onsubmit="return confirm('Cancel this booking?');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="booking_id" value="<?= (int) $b['booking_id'] ?>">
                        <input type="text" name="cancel_reason" class="form-control" placeholder="Cancel reason (optional)" style="max-width:280px">
                        <button type="submit" class="btn btn-outline-danger"><i class="bi bi-x-lg me-1"></i>Cancel Booking</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <div class="card-panel">
            <div class="card-panel-header"><h5>Entry / Exit Logs</h5></div>
            <div class="card-panel-body p-0">
                <div class="table-responsive">
                    <table class="table mb-0 align-middle">
                        <thead>
                            <tr>
                                <th>Checked By</th>
                                <th>Entry</th>
                                <th>Exit</th>
                                <th>Remarks</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (!$entryLogs): ?>
                            <tr><td colspan="4" class="text-center text-muted py-3">No entry/exit records.</td></tr>
                        <?php else: ?>
                            <?php foreach ($entryLogs as $l): ?>
                                <tr>
                                    <td><?= e($l['checked_by_name']) ?></td>
                                    <td><?= e(format_datetime($l['entry_time'])) ?></td>
                                    <td><?= e(format_datetime($l['exit_time'])) ?></td>
                                    <td><?= e($l['remarks'] ?? '—') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card-panel">
            <div class="card-panel-header"><h5>History Timeline</h5></div>
            <div class="card-panel-body">
                <?php if (!$history): ?>
                    <p class="text-muted mb-0">No history yet.</p>
                <?php else: ?>
                    <ul class="list-unstyled mb-0">
                        <?php foreach ($history as $h): ?>
                            <li class="mb-3 pb-3 border-bottom">
                                <div class="d-flex justify-content-between">
                                    <strong><?= e($h['action']) ?></strong>
                                    <small class="text-muted"><?= e(format_datetime($h['action_time'])) ?></small>
                                </div>
                                <div class="small text-muted">
                                    By <?= e($h['actor_name'] ?? 'System') ?>
                                    <?php if ($h['details']): ?> · <?= e($h['details']) ?><?php endif; ?>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
