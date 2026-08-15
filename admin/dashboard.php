<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_login('Admin');

$pageTitle = 'Admin Dashboard';
$pageSubtitle = 'Overview of campus parking operations';

$pdo = db();

$usersByRole = $pdo->query(
    "SELECT role, COUNT(*) AS cnt FROM users GROUP BY role"
)->fetchAll(PDO::FETCH_KEY_PAIR);

$totalUsers     = array_sum(array_map('intval', $usersByRole));
$students       = (int) ($usersByRole['Student'] ?? 0);
$faculty        = (int) ($usersByRole['Faculty'] ?? 0);
$security       = (int) ($usersByRole['Security'] ?? 0);
$admins         = (int) ($usersByRole['Admin'] ?? 0);

$usersByStatus = $pdo->query(
    "SELECT status, COUNT(*) AS cnt FROM users GROUP BY status"
)->fetchAll(PDO::FETCH_KEY_PAIR);

$pendingUsers  = (int) ($usersByStatus['Pending'] ?? 0);
$activeUsers   = (int) ($usersByStatus['Active'] ?? 0);
$rejectedUsers = (int) ($usersByStatus['Rejected'] ?? 0);
$inactiveUsers = (int) ($usersByStatus['Inactive'] ?? 0);

$totalVehicles  = (int) $pdo->query('SELECT COUNT(*) FROM vehicles')->fetchColumn();

$slotStats = $pdo->query(
    "SELECT status, COUNT(*) AS cnt FROM parking_slots GROUP BY status"
)->fetchAll(PDO::FETCH_KEY_PAIR);

$totalSlots     = array_sum(array_map('intval', $slotStats));
$availableSlots = (int) ($slotStats['Available'] ?? 0);
$occupiedSlots  = (int) ($slotStats['Occupied'] ?? 0);
$reservedSlots  = (int) ($slotStats['Reserved'] ?? 0);
$maintenanceSlots = (int) ($slotStats['Maintenance'] ?? 0);

$todayBookings = (int) $pdo->query(
    "SELECT COUNT(*) FROM bookings WHERE booking_date = CURDATE()"
)->fetchColumn();

$pendingBookings = (int) $pdo->query(
    "SELECT COUNT(*) FROM bookings WHERE booking_status = 'Pending'"
)->fetchColumn();

$approvedBookings = (int) $pdo->query(
    "SELECT COUNT(*) FROM bookings WHERE booking_status = 'Approved'"
)->fetchColumn();

$bookingStatusCounts = $pdo->query(
    "SELECT booking_status, COUNT(*) AS cnt FROM bookings GROUP BY booking_status"
)->fetchAll(PDO::FETCH_KEY_PAIR);

$recentBookings = $pdo->query(
    "SELECT b.booking_id, b.booking_date, b.start_time, b.end_time, b.booking_status,
            u.full_name, u.ewu_id, v.registration_number, s.slot_number, f.floor_name
     FROM bookings b
     INNER JOIN users u ON u.user_id = b.user_id
     INNER JOIN vehicles v ON v.vehicle_id = b.vehicle_id
     INNER JOIN parking_slots s ON s.slot_id = b.slot_id
     INNER JOIN parking_floors f ON f.floor_id = s.floor_id
     ORDER BY b.created_at DESC
     LIMIT 8"
)->fetchAll();

$todayParking = $pdo->query(
    "SELECT b.booking_id, b.start_time, b.end_time, b.booking_status,
            u.full_name, u.role, v.registration_number, s.slot_number, f.floor_name
     FROM bookings b
     INNER JOIN users u ON u.user_id = b.user_id
     INNER JOIN vehicles v ON v.vehicle_id = b.vehicle_id
     INNER JOIN parking_slots s ON s.slot_id = b.slot_id
     INNER JOIN parking_floors f ON f.floor_id = s.floor_id
     WHERE b.booking_date = CURDATE()
       AND b.booking_status IN ('Approved', 'Checked In', 'Pending')
     ORDER BY b.start_time ASC"
)->fetchAll();

$slotChartLabels = json_encode(array_keys($slotStats) ?: ['Available']);
$slotChartData   = json_encode(array_values(array_map('intval', $slotStats)) ?: [0]);

$statusOrder = ['Pending', 'Approved', 'Checked In', 'Completed', 'Cancelled'];
$barLabels = [];
$barData = [];
foreach ($statusOrder as $st) {
    $barLabels[] = $st;
    $barData[] = (int) ($bookingStatusCounts[$st] ?? 0);
}
$barLabelsJson = json_encode($barLabels);
$barDataJson   = json_encode($barData);

$pageActions = '<a href="' . e(url('admin/pending_users.php')) . '" class="btn btn-warning btn-sm me-2">'
    . '<i class="bi bi-person-check me-1"></i>Pending Registrations (' . $pendingUsers . ')</a>'
    . '<a href="' . e(url('admin/bookings.php?status=Pending')) . '" class="btn btn-ewu btn-sm">'
    . '<i class="bi bi-check2-square me-1"></i>Pending Bookings</a>';

require dirname(__DIR__) . '/includes/header.php';
?>

<div class="row g-3 mb-4">
    <div class="col-6 col-md-4 col-xl-3">
        <a href="<?= e(url('admin/pending_users.php')) ?>" class="text-decoration-none">
            <div class="stat-card" style="--accent:#f59e0b; position:relative;">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stat-value text-warning"><?= $pendingUsers ?></div>
                        <div class="stat-label fw-bold">Pending Registrations</div>
                    </div>
                    <div class="stat-icon text-warning"><i class="bi bi-person-hourglass"></i></div>
                </div>
                <div class="small text-muted mt-2">Active <?= $activeUsers ?> · Rejected <?= $rejectedUsers ?></div>
            </div>
        </a>
    </div>
    <div class="col-6 col-md-4 col-xl-3">
        <div class="stat-card" style="--accent:#2d7dd2">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="stat-value"><?= $totalUsers ?></div>
                    <div class="stat-label">Total Users</div>
                </div>
                <div class="stat-icon"><i class="bi bi-people"></i></div>
            </div>
            <div class="small text-muted mt-2">S <?= $students ?> · F <?= $faculty ?> · Sec <?= $security ?> · A <?= $admins ?></div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-3">
        <div class="stat-card" style="--accent:#0d9488">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="stat-value"><?= $totalVehicles ?></div>
                    <div class="stat-label">Vehicles</div>
                </div>
                <div class="stat-icon"><i class="bi bi-car-front"></i></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-3">
        <div class="stat-card" style="--accent:#16a34a">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="stat-value"><?= $availableSlots ?></div>
                    <div class="stat-label">Slots Available</div>
                </div>
                <div class="stat-icon"><i class="bi bi-grid-3x3-gap"></i></div>
            </div>
            <div class="small text-muted mt-2">of <?= $totalSlots ?> total</div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-3">
        <div class="stat-card" style="--accent:#dc2626">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="stat-value"><?= $occupiedSlots ?></div>
                    <div class="stat-label">Slots Occupied</div>
                </div>
                <div class="stat-icon"><i class="bi bi-p-circle-fill"></i></div>
            </div>
            <div class="small text-muted mt-2">Reserved <?= $reservedSlots ?> · Maint <?= $maintenanceSlots ?></div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-3">
        <div class="stat-card" style="--accent:#c9a227">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="stat-value"><?= $todayBookings ?></div>
                    <div class="stat-label">Today's Bookings</div>
                </div>
                <div class="stat-icon"><i class="bi bi-calendar-day"></i></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-3">
        <div class="stat-card" style="--accent:#ea580c">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="stat-value"><?= $pendingBookings ?></div>
                    <div class="stat-label">Pending Bookings</div>
                </div>
                <div class="stat-icon"><i class="bi bi-hourglass-split"></i></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-3">
        <div class="stat-card" style="--accent:#2563eb">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="stat-value"><?= $approvedBookings ?></div>
                    <div class="stat-label">Approved Bookings</div>
                </div>
                <div class="stat-icon"><i class="bi bi-check-circle"></i></div>
            </div>
        </div>
    </div>
</div>

<div class="card-panel mb-4">
    <div class="card-panel-header">
        <h5><i class="bi bi-lightning-charge me-2"></i>Quick Actions</h5>
    </div>
    <div class="card-panel-body">
        <div class="d-flex flex-wrap gap-2">
            <a href="<?= e(url('admin/pending_users.php')) ?>" class="btn btn-warning btn-sm"><i class="bi bi-person-hourglass me-1"></i>Pending Registrations (<?= $pendingUsers ?>)</a>
            <a href="<?= e(url('admin/add_user.php')) ?>" class="btn btn-ewu btn-sm"><i class="bi bi-person-plus me-1"></i>Add User</a>
            <a href="<?= e(url('admin/add_vehicle.php')) ?>" class="btn btn-ewu-outline btn-sm"><i class="bi bi-car-front me-1"></i>Add Vehicle</a>
            <a href="<?= e(url('admin/add_slot.php')) ?>" class="btn btn-ewu-outline btn-sm"><i class="bi bi-plus-square me-1"></i>Add Slot</a>
            <a href="<?= e(url('admin/bookings.php?status=Pending')) ?>" class="btn btn-ewu-outline btn-sm"><i class="bi bi-clipboard-check me-1"></i>Review Bookings</a>
            <a href="<?= e(url('admin/search.php')) ?>" class="btn btn-ewu-outline btn-sm"><i class="bi bi-search me-1"></i>Search</a>
            <a href="<?= e(url('admin/reports.php')) ?>" class="btn btn-ewu-outline btn-sm"><i class="bi bi-bar-chart me-1"></i>Reports</a>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-5">
        <div class="card-panel h-100">
            <div class="card-panel-header">
                <h5><i class="bi bi-pie-chart me-2"></i>Slot Status</h5>
            </div>
            <div class="card-panel-body">
                <canvas id="slotPieChart" height="220"></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card-panel h-100">
            <div class="card-panel-header">
                <h5><i class="bi bi-bar-chart me-2"></i>Bookings by Status</h5>
            </div>
            <div class="card-panel-body">
                <canvas id="bookingBarChart" height="220"></canvas>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-xl-7">
        <div class="card-panel">
            <div class="card-panel-header">
                <h5><i class="bi bi-clock-history me-2"></i>Recent Bookings</h5>
                <a href="<?= e(url('admin/bookings.php')) ?>" class="btn btn-sm btn-ewu-outline">View All</a>
            </div>
            <div class="card-panel-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0 align-middle">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>User</th>
                                <th>Vehicle</th>
                                <th>Slot</th>
                                <th>Date</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (!$recentBookings): ?>
                            <tr><td colspan="6" class="text-center text-muted py-4">No bookings yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($recentBookings as $b): ?>
                                <tr>
                                    <td>
                                        <a href="<?= e(url('admin/view_booking.php?id=' . $b['booking_id'])) ?>">
                                            #<?= (int) $b['booking_id'] ?>
                                        </a>
                                    </td>
                                    <td>
                                        <div class="fw-semibold"><?= e($b['full_name']) ?></div>
                                        <small class="text-muted"><?= e($b['ewu_id']) ?></small>
                                    </td>
                                    <td><?= e($b['registration_number']) ?></td>
                                    <td><?= e($b['floor_name']) ?> / <?= e($b['slot_number']) ?></td>
                                    <td>
                                        <?= e(format_date($b['booking_date'])) ?><br>
                                        <small class="text-muted"><?= e(format_time($b['start_time'])) ?>–<?= e(format_time($b['end_time'])) ?></small>
                                    </td>
                                    <td><?= status_badge($b['booking_status']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-5">
        <div class="card-panel">
            <div class="card-panel-header">
                <h5><i class="bi bi-calendar-check me-2"></i>Today's Parking</h5>
            </div>
            <div class="card-panel-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0 align-middle">
                        <thead>
                            <tr>
                                <th>User</th>
                                <th>Slot</th>
                                <th>Time</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (!$todayParking): ?>
                            <tr><td colspan="4" class="text-center text-muted py-4">No parking scheduled today.</td></tr>
                        <?php else: ?>
                            <?php foreach ($todayParking as $t): ?>
                                <tr>
                                    <td>
                                        <div class="fw-semibold"><?= e($t['full_name']) ?></div>
                                        <small class="text-muted"><?= e($t['registration_number']) ?></small>
                                    </td>
                                    <td><?= e($t['slot_number']) ?></td>
                                    <td>
                                        <small><?= e(format_time($t['start_time'])) ?>–<?= e(format_time($t['end_time'])) ?></small>
                                    </td>
                                    <td><?= status_badge($t['booking_status']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
$extraScripts = <<<JS
<script>
(function(){
    const pieCtx = document.getElementById('slotPieChart');
    if (pieCtx) {
        new Chart(pieCtx, {
            type: 'pie',
            data: {
                labels: {$slotChartLabels},
                datasets: [{
                    data: {$slotChartData},
                    backgroundColor: ['#16a34a','#dc2626','#ea580c','#475569','#2d7dd2'],
                    borderWidth: 0
                }]
            },
            options: {
                plugins: { legend: { position: 'bottom' } },
                responsive: true,
                maintainAspectRatio: false
            }
        });
    }
    const barCtx = document.getElementById('bookingBarChart');
    if (barCtx) {
        new Chart(barCtx, {
            type: 'bar',
            data: {
                labels: {$barLabelsJson},
                datasets: [{
                    label: 'Bookings',
                    data: {$barDataJson},
                    backgroundColor: ['#ea580c','#16a34a','#0ea5e9','#64748b','#dc2626'],
                    borderRadius: 6,
                    maxBarThickness: 48
                }]
            },
            options: {
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, ticks: { precision: 0 } }
                },
                responsive: true,
                maintainAspectRatio: false
            }
        });
    }
})();
</script>
JS;

require dirname(__DIR__) . '/includes/footer.php';
