<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_login('Admin');

$pageTitle = 'Bookings';
$pageSubtitle = 'Approve, cancel, and review parking reservations';

$status = trim((string) get('status', ''));
$dateFrom = trim((string) get('date_from', ''));
$dateTo = trim((string) get('date_to', ''));
$page = max(1, (int) get('page', 1));

$validStatuses = ['Pending', 'Approved', 'Checked In', 'Completed', 'Cancelled'];

$where = ['1=1'];
$params = [];

if ($status !== '' && in_array($status, $validStatuses, true)) {
    $where[] = 'b.booking_status = ?';
    $params[] = $status;
}
if ($dateFrom !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
    $where[] = 'b.booking_date >= ?';
    $params[] = $dateFrom;
}
if ($dateTo !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
    $where[] = 'b.booking_date <= ?';
    $params[] = $dateTo;
}

$whereSql = implode(' AND ', $where);
$countSql = "SELECT COUNT(*) FROM bookings b WHERE {$whereSql}";
$dataSql  = "SELECT b.booking_id, b.booking_date, b.start_time, b.end_time, b.booking_status, b.created_at,
                    u.full_name, u.ewu_id, u.role,
                    v.registration_number,
                    s.slot_number, f.floor_name
             FROM bookings b
             INNER JOIN users u ON u.user_id = b.user_id
             INNER JOIN vehicles v ON v.vehicle_id = b.vehicle_id
             INNER JOIN parking_slots s ON s.slot_id = b.slot_id
             INNER JOIN parking_floors f ON f.floor_id = s.floor_id
             WHERE {$whereSql}
             ORDER BY b.booking_date DESC, b.start_time DESC, b.booking_id DESC";

$pager = paginate($countSql, $dataSql, $params, $page, 12);

$queryParams = array_filter([
    'status' => $status !== '' ? $status : null,
    'date_from' => $dateFrom !== '' ? $dateFrom : null,
    'date_to' => $dateTo !== '' ? $dateTo : null,
]);
$baseUrl = url('admin/bookings.php') . ($queryParams ? '?' . http_build_query($queryParams) : '');

require dirname(__DIR__) . '/includes/header.php';
?>

<div class="card-panel mb-4">
    <div class="card-panel-body">
        <form method="get" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label">Status</label>
                <select name="status" class="form-select">
                    <option value="">All statuses</option>
                    <?php foreach ($validStatuses as $s): ?>
                        <option value="<?= e($s) ?>" <?= $status === $s ? 'selected' : '' ?>><?= e($s) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">From Date</label>
                <input type="date" name="date_from" class="form-control" value="<?= e($dateFrom) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label">To Date</label>
                <input type="date" name="date_to" class="form-control" value="<?= e($dateTo) ?>">
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-ewu flex-fill">Filter</button>
                <a href="<?= e(url('admin/bookings.php')) ?>" class="btn btn-ewu-outline">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card-panel">
    <div class="card-panel-header">
        <h5>Bookings <span class="badge bg-secondary"><?= (int) $pager['total'] ?></span></h5>
    </div>
    <div class="card-panel-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>User</th>
                        <th>Vehicle</th>
                        <th>Slot</th>
                        <th>Date / Time</th>
                        <th>Status</th>
                        <th width="220">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$pager['data']): ?>
                    <tr><td colspan="7" class="text-center text-muted py-4">No bookings found.</td></tr>
                <?php else: ?>
                    <?php foreach ($pager['data'] as $b): ?>
                        <tr>
                            <td>
                                <a href="<?= e(url('admin/view_booking.php?id=' . $b['booking_id'])) ?>">
                                    #<?= (int) $b['booking_id'] ?>
                                </a>
                            </td>
                            <td>
                                <div class="fw-semibold"><?= e($b['full_name']) ?></div>
                                <small class="text-muted"><?= e($b['ewu_id']) ?> · <?= e($b['role']) ?></small>
                            </td>
                            <td><?= e($b['registration_number']) ?></td>
                            <td><?= e($b['floor_name']) ?> / <?= e($b['slot_number']) ?></td>
                            <td>
                                <?= e(format_date($b['booking_date'])) ?><br>
                                <small class="text-muted"><?= e(format_time($b['start_time'])) ?>–<?= e(format_time($b['end_time'])) ?></small>
                            </td>
                            <td><?= status_badge($b['booking_status']) ?></td>
                            <td>
                                <div class="d-flex flex-wrap gap-1">
                                    <a href="<?= e(url('admin/view_booking.php?id=' . $b['booking_id'])) ?>" class="btn btn-sm btn-outline-secondary" title="View">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <?php if ($b['booking_status'] === 'Pending'): ?>
                                        <form method="post" action="<?= e(url('admin/approve_booking.php')) ?>" class="d-inline"
                                              onsubmit="return confirm('Approve this booking?');">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="booking_id" value="<?= (int) $b['booking_id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-success"><i class="bi bi-check-lg"></i> Approve</button>
                                        </form>
                                        <form method="post" action="<?= e(url('admin/cancel_booking.php')) ?>" class="d-inline"
                                              onsubmit="return confirm('Cancel this booking?');">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="booking_id" value="<?= (int) $b['booking_id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-x-lg"></i></button>
                                        </form>
                                    <?php elseif (in_array($b['booking_status'], ['Approved', 'Checked In'], true)): ?>
                                        <form method="post" action="<?= e(url('admin/cancel_booking.php')) ?>" class="d-inline"
                                              onsubmit="return confirm('Cancel this booking?');">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="booking_id" value="<?= (int) $b['booking_id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-x-lg"></i> Cancel</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <div class="card-panel-body border-top">
        <?php render_pagination($pager, $baseUrl); ?>
    </div>
</div>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
