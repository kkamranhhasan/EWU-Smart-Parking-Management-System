<?php
/**
 * Entry / Exit History
 * EWU Smart Parking Management System
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_login('Security');

$pageTitle = 'Entry / Exit History';
$pageSubtitle = 'Filter gate logs by date or registration';

$dateFrom = trim((string) get('date_from', ''));
$dateTo   = trim((string) get('date_to', ''));
$reg      = trim((string) get('reg', ''));
$page     = max(1, (int) get('page', 1));

$where  = ['1=1'];
$params = [];

if ($dateFrom !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
    $where[]  = 'DATE(COALESCE(l.entry_time, l.created_at)) >= ?';
    $params[] = $dateFrom;
}
if ($dateTo !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
    $where[]  = 'DATE(COALESCE(l.entry_time, l.created_at)) <= ?';
    $params[] = $dateTo;
}
if ($reg !== '') {
    $where[]  = 'v.registration_number LIKE ?';
    $params[] = '%' . $reg . '%';
}

$whereSql = implode(' AND ', $where);

$countSql = "SELECT COUNT(*)
             FROM entry_exit_logs l
             INNER JOIN bookings b ON b.booking_id = l.booking_id
             INNER JOIN vehicles v ON v.vehicle_id = b.vehicle_id
             INNER JOIN users u ON u.user_id = b.user_id
             WHERE {$whereSql}";

$dataSql = "SELECT l.log_id, l.entry_time, l.exit_time, l.remarks, l.created_at,
                   b.booking_id, b.booking_date, b.booking_status,
                   v.registration_number, v.brand, v.model,
                   u.full_name, u.ewu_id, u.role,
                   s.slot_number, f.floor_name,
                   sec.full_name AS security_name
            FROM entry_exit_logs l
            INNER JOIN bookings b ON b.booking_id = l.booking_id
            INNER JOIN vehicles v ON v.vehicle_id = b.vehicle_id
            INNER JOIN users u ON u.user_id = b.user_id
            INNER JOIN parking_slots s ON s.slot_id = b.slot_id
            INNER JOIN parking_floors f ON f.floor_id = s.floor_id
            LEFT JOIN users sec ON sec.user_id = l.checked_by
            WHERE {$whereSql}
            ORDER BY COALESCE(l.entry_time, l.created_at) DESC";

$pager = paginate($countSql, $dataSql, $params, $page, 15);

$queryParams = array_filter([
    'date_from' => $dateFrom,
    'date_to'   => $dateTo,
    'reg'       => $reg,
], static fn($v) => $v !== '');
$baseUrl = url('security/history.php') . ($queryParams ? '?' . http_build_query($queryParams) : '');

require dirname(__DIR__) . '/includes/header.php';
?>

<div class="card-panel mb-4">
    <div class="card-panel-header">
        <h5><i class="bi bi-funnel me-2"></i>Filters</h5>
    </div>
    <div class="card-panel-body">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label class="form-label" for="date_from">From Date</label>
                <input type="date" class="form-control" id="date_from" name="date_from" value="<?= e($dateFrom) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label" for="date_to">To Date</label>
                <input type="date" class="form-control" id="date_to" name="date_to" value="<?= e($dateTo) ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label" for="reg">Registration</label>
                <input type="text" class="form-control" id="reg" name="reg"
                       value="<?= e($reg) ?>" placeholder="Partial registration number">
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-ewu flex-grow-1">Filter</button>
                <a href="<?= url('security/history.php') ?>" class="btn btn-ewu-outline">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card-panel">
    <div class="card-panel-header">
        <h5>Log Records</h5>
        <span class="badge bg-secondary"><?= (int) $pager['total'] ?> total</span>
    </div>
    <div class="card-panel-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead>
                <tr>
                    <th>Log</th>
                    <th>Vehicle / Owner</th>
                    <th>Slot</th>
                    <th>Booking</th>
                    <th>Entry</th>
                    <th>Exit</th>
                    <th>Checked By</th>
                    <th>Remarks</th>
                </tr>
                </thead>
                <tbody>
                <?php if (empty($pager['data'])): ?>
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">No logs found for the selected filters.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($pager['data'] as $row): ?>
                        <tr>
                            <td>#<?= (int) $row['log_id'] ?></td>
                            <td>
                                <strong><?= e($row['registration_number']) ?></strong>
                                <div class="small text-muted"><?= e($row['full_name']) ?> (<?= e($row['ewu_id']) ?>)</div>
                            </td>
                            <td>
                                <?= e($row['slot_number']) ?>
                                <div class="small text-muted"><?= e($row['floor_name']) ?></div>
                            </td>
                            <td>
                                #<?= (int) $row['booking_id'] ?><br>
                                <?= status_badge($row['booking_status']) ?>
                            </td>
                            <td><?= format_datetime($row['entry_time']) ?></td>
                            <td><?= format_datetime($row['exit_time']) ?></td>
                            <td><?= e($row['security_name'] ?? '—') ?></td>
                            <td class="small"><?= e($row['remarks'] ?? '—') ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php if ($pager['pages'] > 1): ?>
            <div class="p-3 border-top">
                <?php render_pagination($pager, $baseUrl); ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
