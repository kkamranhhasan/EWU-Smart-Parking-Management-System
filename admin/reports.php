<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_login('Admin');

$pageTitle = 'Reports';
$pageSubtitle = 'Daily, monthly, and usage analytics';

$report = trim((string) get('report', 'daily'));
$validReports = ['daily', 'monthly', 'vehicle', 'student', 'faculty', 'usage'];
if (!in_array($report, $validReports, true)) {
    $report = 'daily';
}

$date = trim((string) get('date', date('Y-m-d')));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    $date = date('Y-m-d');
}
$month = trim((string) get('month', date('Y-m')));
if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
    $month = date('Y-m');
}
$dateFrom = trim((string) get('date_from', date('Y-m-01')));
$dateTo = trim((string) get('date_to', date('Y-m-d')));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
    $dateFrom = date('Y-m-01');
}
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
    $dateTo = date('Y-m-d');
}

$rows = [];
$summary = [];
$reportTitle = '';

switch ($report) {
    case 'daily':
        $reportTitle = 'Daily Parking Report — ' . format_date($date);
        $stmt = db()->prepare(
            "SELECT b.booking_id, u.full_name, u.ewu_id, u.role, v.registration_number,
                    f.floor_name, s.slot_number, b.start_time, b.end_time, b.booking_status
             FROM bookings b
             INNER JOIN users u ON u.user_id = b.user_id
             INNER JOIN vehicles v ON v.vehicle_id = b.vehicle_id
             INNER JOIN parking_slots s ON s.slot_id = b.slot_id
             INNER JOIN parking_floors f ON f.floor_id = s.floor_id
             WHERE b.booking_date = ?
             ORDER BY b.start_time, b.booking_id"
        );
        $stmt->execute([$date]);
        $rows = $stmt->fetchAll();
        $summary = [
            'Total' => count($rows),
            'Pending' => count(array_filter($rows, fn($r) => $r['booking_status'] === 'Pending')),
            'Approved' => count(array_filter($rows, fn($r) => $r['booking_status'] === 'Approved')),
            'Checked In' => count(array_filter($rows, fn($r) => $r['booking_status'] === 'Checked In')),
            'Completed' => count(array_filter($rows, fn($r) => $r['booking_status'] === 'Completed')),
            'Cancelled' => count(array_filter($rows, fn($r) => $r['booking_status'] === 'Cancelled')),
        ];
        break;

    case 'monthly':
        $reportTitle = 'Monthly Parking Report — ' . date('F Y', strtotime($month . '-01'));
        $stmt = db()->prepare(
            "SELECT b.booking_date, b.booking_status, COUNT(*) AS cnt
             FROM bookings b
             WHERE DATE_FORMAT(b.booking_date, '%Y-%m') = ?
             GROUP BY b.booking_date, b.booking_status
             ORDER BY b.booking_date, b.booking_status"
        );
        $stmt->execute([$month]);
        $rows = $stmt->fetchAll();

        $tot = db()->prepare(
            "SELECT booking_status, COUNT(*) AS cnt FROM bookings
             WHERE DATE_FORMAT(booking_date, '%Y-%m') = ?
             GROUP BY booking_status"
        );
        $tot->execute([$month]);
        foreach ($tot->fetchAll() as $t) {
            $summary[$t['booking_status']] = (int) $t['cnt'];
        }
        $summary['Total'] = array_sum($summary);
        break;

    case 'vehicle':
        $reportTitle = 'Vehicle Report — ' . format_date($dateFrom) . ' to ' . format_date($dateTo);
        $stmt = db()->prepare(
            "SELECT v.registration_number, v.brand, v.model, c.category_name,
                    u.full_name, u.ewu_id, COUNT(b.booking_id) AS booking_count
             FROM vehicles v
             INNER JOIN users u ON u.user_id = v.user_id
             INNER JOIN vehicle_categories c ON c.category_id = v.category_id
             LEFT JOIN bookings b ON b.vehicle_id = v.vehicle_id
                  AND b.booking_date BETWEEN ? AND ?
             GROUP BY v.vehicle_id
             ORDER BY booking_count DESC, v.registration_number"
        );
        $stmt->execute([$dateFrom, $dateTo]);
        $rows = $stmt->fetchAll();
        $summary = ['Vehicles' => count($rows), 'Bookings in range' => array_sum(array_column($rows, 'booking_count'))];
        break;

    case 'student':
        $reportTitle = 'Student Parking Report — ' . format_date($dateFrom) . ' to ' . format_date($dateTo);
        $stmt = db()->prepare(
            "SELECT u.ewu_id, u.full_name, u.email,
                    COUNT(b.booking_id) AS booking_count,
                    SUM(b.booking_status = 'Completed') AS completed_count,
                    SUM(b.booking_status = 'Cancelled') AS cancelled_count
             FROM users u
             LEFT JOIN bookings b ON b.user_id = u.user_id AND b.booking_date BETWEEN ? AND ?
             WHERE u.role = 'Student'
             GROUP BY u.user_id
             ORDER BY booking_count DESC, u.full_name"
        );
        $stmt->execute([$dateFrom, $dateTo]);
        $rows = $stmt->fetchAll();
        $summary = ['Students' => count($rows), 'Total bookings' => (int) array_sum(array_column($rows, 'booking_count'))];
        break;

    case 'faculty':
        $reportTitle = 'Faculty Parking Report — ' . format_date($dateFrom) . ' to ' . format_date($dateTo);
        $stmt = db()->prepare(
            "SELECT u.ewu_id, u.full_name, u.email,
                    COUNT(b.booking_id) AS booking_count,
                    SUM(b.booking_status = 'Completed') AS completed_count,
                    SUM(b.booking_status = 'Cancelled') AS cancelled_count
             FROM users u
             LEFT JOIN bookings b ON b.user_id = u.user_id AND b.booking_date BETWEEN ? AND ?
             WHERE u.role = 'Faculty'
             GROUP BY u.user_id
             ORDER BY booking_count DESC, u.full_name"
        );
        $stmt->execute([$dateFrom, $dateTo]);
        $rows = $stmt->fetchAll();
        $summary = ['Faculty' => count($rows), 'Total bookings' => (int) array_sum(array_column($rows, 'booking_count'))];
        break;

    case 'usage':
        $reportTitle = 'Parking Usage Report — ' . format_date($dateFrom) . ' to ' . format_date($dateTo);
        $stmt = db()->prepare(
            "SELECT f.floor_name, s.slot_number, s.slot_type,
                    COUNT(b.booking_id) AS booking_count,
                    SUM(b.booking_status IN ('Approved','Checked In','Completed')) AS used_count
             FROM parking_slots s
             INNER JOIN parking_floors f ON f.floor_id = s.floor_id
             LEFT JOIN bookings b ON b.slot_id = s.slot_id AND b.booking_date BETWEEN ? AND ?
             GROUP BY s.slot_id
             ORDER BY booking_count DESC, f.floor_level, s.slot_number"
        );
        $stmt->execute([$dateFrom, $dateTo]);
        $rows = $stmt->fetchAll();
        $summary = [
            'Slots' => count($rows),
            'Total bookings' => (int) array_sum(array_column($rows, 'booking_count')),
        ];
        break;
}

$exportParams = http_build_query([
    'report' => $report,
    'date' => $date,
    'month' => $month,
    'date_from' => $dateFrom,
    'date_to' => $dateTo,
    'export' => 'excel',
]);
$printUrl = url('reports/' . $report . '.php?' . http_build_query([
    'date' => $date,
    'month' => $month,
    'date_from' => $dateFrom,
    'date_to' => $dateTo,
]));

$pageActions = '<button type="button" class="btn btn-ewu-outline btn-sm" onclick="window.print()">'
    . '<i class="bi bi-printer me-1"></i>Print</button> '
    . '<a href="' . e(url('reports/export_excel.php?' . $exportParams)) . '" class="btn btn-ewu btn-sm">'
    . '<i class="bi bi-file-earmark-excel me-1"></i>Export Excel</a>';

require dirname(__DIR__) . '/includes/header.php';
?>

<style>
@media print {
    .sidebar, .top-navbar, .page-actions, .app-footer, .no-print { display: none !important; }
    .main-content { margin-left: 0 !important; }
    .content-area { padding: 0 !important; }
}
</style>

<div class="card-panel mb-4 no-print">
    <div class="card-panel-body">
        <ul class="nav nav-pills flex-wrap gap-2 mb-3">
            <?php
            $tabs = [
                'daily' => 'Daily',
                'monthly' => 'Monthly',
                'vehicle' => 'Vehicle',
                'student' => 'Student',
                'faculty' => 'Faculty',
                'usage' => 'Usage',
            ];
            foreach ($tabs as $key => $label):
                $active = $report === $key ? 'active' : '';
                ?>
                <li class="nav-item">
                    <a class="nav-link <?= $active ?>" href="<?= e(url('admin/reports.php?report=' . $key)) ?>"><?= e($label) ?></a>
                </li>
            <?php endforeach; ?>
        </ul>

        <form method="get" class="row g-2 align-items-end">
            <input type="hidden" name="report" value="<?= e($report) ?>">
            <?php if ($report === 'daily'): ?>
                <div class="col-md-4">
                    <label class="form-label">Date</label>
                    <input type="date" name="date" class="form-control" value="<?= e($date) ?>">
                </div>
            <?php elseif ($report === 'monthly'): ?>
                <div class="col-md-4">
                    <label class="form-label">Month</label>
                    <input type="month" name="month" class="form-control" value="<?= e($month) ?>">
                </div>
            <?php else: ?>
                <div class="col-md-3">
                    <label class="form-label">From</label>
                    <input type="date" name="date_from" class="form-control" value="<?= e($dateFrom) ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">To</label>
                    <input type="date" name="date_to" class="form-control" value="<?= e($dateTo) ?>">
                </div>
            <?php endif; ?>
            <div class="col-md-3">
                <button type="submit" class="btn btn-ewu">Generate</button>
                <a href="<?= e($printUrl) ?>" target="_blank" class="btn btn-ewu-outline">Open Print View</a>
            </div>
        </form>
    </div>
</div>

<div class="card-panel" id="reportPrintArea">
    <div class="card-panel-header">
        <h5><?= e($reportTitle) ?></h5>
        <small class="text-muted">Generated <?= e(format_datetime(date('Y-m-d H:i:s'))) ?></small>
    </div>
    <div class="card-panel-body">
        <?php if ($summary): ?>
            <div class="d-flex flex-wrap gap-3 mb-3">
                <?php foreach ($summary as $label => $val): ?>
                    <div class="border rounded px-3 py-2">
                        <div class="small text-muted"><?= e((string) $label) ?></div>
                        <div class="fw-bold fs-5"><?= e((string) $val) ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="table-responsive">
            <table class="table table-bordered table-sm align-middle mb-0">
                <thead>
                <?php if ($report === 'daily'): ?>
                    <tr>
                        <th>#</th><th>User</th><th>Role</th><th>Vehicle</th><th>Slot</th><th>Time</th><th>Status</th>
                    </tr>
                <?php elseif ($report === 'monthly'): ?>
                    <tr><th>Date</th><th>Status</th><th>Count</th></tr>
                <?php elseif ($report === 'vehicle'): ?>
                    <tr><th>Registration</th><th>Owner</th><th>Category</th><th>Brand/Model</th><th>Bookings</th></tr>
                <?php elseif ($report === 'student' || $report === 'faculty'): ?>
                    <tr><th>EWU ID</th><th>Name</th><th>Email</th><th>Bookings</th><th>Completed</th><th>Cancelled</th></tr>
                <?php else: ?>
                    <tr><th>Floor</th><th>Slot</th><th>Type</th><th>Bookings</th><th>Used</th></tr>
                <?php endif; ?>
                </thead>
                <tbody>
                <?php if (!$rows): ?>
                    <tr><td colspan="8" class="text-center text-muted py-4">No data for the selected filters.</td></tr>
                <?php else: ?>
                    <?php foreach ($rows as $r): ?>
                        <tr>
                        <?php if ($report === 'daily'): ?>
                            <td><?= (int) $r['booking_id'] ?></td>
                            <td><?= e($r['full_name']) ?> <small class="text-muted">(<?= e($r['ewu_id']) ?>)</small></td>
                            <td><?= e($r['role']) ?></td>
                            <td><?= e($r['registration_number']) ?></td>
                            <td><?= e($r['floor_name']) ?> / <?= e($r['slot_number']) ?></td>
                            <td><?= e(format_time($r['start_time'])) ?>–<?= e(format_time($r['end_time'])) ?></td>
                            <td><?= status_badge($r['booking_status']) ?></td>
                        <?php elseif ($report === 'monthly'): ?>
                            <td><?= e(format_date($r['booking_date'])) ?></td>
                            <td><?= status_badge($r['booking_status']) ?></td>
                            <td><?= (int) $r['cnt'] ?></td>
                        <?php elseif ($report === 'vehicle'): ?>
                            <td><?= e($r['registration_number']) ?></td>
                            <td><?= e($r['full_name']) ?> (<?= e($r['ewu_id']) ?>)</td>
                            <td><?= e($r['category_name']) ?></td>
                            <td><?= e(trim(($r['brand'] ?? '') . ' ' . ($r['model'] ?? '')) ?: '—') ?></td>
                            <td><?= (int) $r['booking_count'] ?></td>
                        <?php elseif ($report === 'student' || $report === 'faculty'): ?>
                            <td><?= e($r['ewu_id']) ?></td>
                            <td><?= e($r['full_name']) ?></td>
                            <td><?= e($r['email']) ?></td>
                            <td><?= (int) $r['booking_count'] ?></td>
                            <td><?= (int) $r['completed_count'] ?></td>
                            <td><?= (int) $r['cancelled_count'] ?></td>
                        <?php else: ?>
                            <td><?= e($r['floor_name']) ?></td>
                            <td><?= e($r['slot_number']) ?></td>
                            <td><?= e($r['slot_type']) ?></td>
                            <td><?= (int) $r['booking_count'] ?></td>
                            <td><?= (int) $r['used_count'] ?></td>
                        <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="mt-3 no-print">
            <p class="text-muted small mb-2">Standalone report pages (iframe / print):</p>
            <div class="d-flex flex-wrap gap-2">
                <?php foreach ($tabs as $key => $label): ?>
                    <a class="btn btn-sm btn-outline-secondary" target="_blank"
                       href="<?= e(url('reports/' . $key . '.php?' . http_build_query([
                           'date' => $date, 'month' => $month, 'date_from' => $dateFrom, 'date_to' => $dateTo,
                       ]))) ?>"><?= e($label) ?></a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<iframe class="d-none" id="reportFrame" src="<?= e($printUrl) ?>" title="Report print view"></iframe>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
