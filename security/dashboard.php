<?php
/**
 * Security Dashboard
 * EWU Smart Parking Management System
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_login('Security');

$pageTitle = 'Security Dashboard';
$pageSubtitle = 'Gate operations overview for today';

$today = date('Y-m-d');

$entriesStmt = db()->prepare(
    'SELECT COUNT(*) FROM entry_exit_logs
     WHERE entry_time IS NOT NULL AND DATE(entry_time) = ?'
);
$entriesStmt->execute([$today]);
$todayEntries = (int) $entriesStmt->fetchColumn();

$exitsStmt = db()->prepare(
    'SELECT COUNT(*) FROM entry_exit_logs
     WHERE exit_time IS NOT NULL AND DATE(exit_time) = ?'
);
$exitsStmt->execute([$today]);
$todayExits = (int) $exitsStmt->fetchColumn();

$parkedStmt = db()->prepare(
    "SELECT COUNT(*) FROM bookings WHERE booking_status = 'Checked In'"
);
$parkedStmt->execute();
$currentlyParked = (int) $parkedStmt->fetchColumn();

$availStmt = db()->prepare(
    "SELECT COUNT(*) FROM parking_slots WHERE status = 'Available'"
);
$availStmt->execute();
$availableSlots = (int) $availStmt->fetchColumn();

$occStmt = db()->prepare(
    "SELECT COUNT(*) FROM parking_slots WHERE status = 'Occupied'"
);
$occStmt->execute();
$occupiedSlots = (int) $occStmt->fetchColumn();

$liveStmt = db()->prepare(
    "SELECT b.booking_id, b.booking_date, b.start_time, b.end_time, b.booking_status,
            u.full_name, u.ewu_id, u.role,
            v.registration_number, v.brand, v.model,
            s.slot_number, f.floor_name,
            l.entry_time, l.log_id
     FROM bookings b
     INNER JOIN users u ON u.user_id = b.user_id
     INNER JOIN vehicles v ON v.vehicle_id = b.vehicle_id
     INNER JOIN parking_slots s ON s.slot_id = b.slot_id
     INNER JOIN parking_floors f ON f.floor_id = s.floor_id
     LEFT JOIN entry_exit_logs l ON l.booking_id = b.booking_id AND l.exit_time IS NULL
     WHERE b.booking_status = 'Checked In'
     ORDER BY l.entry_time DESC, b.booking_id DESC"
);
$liveStmt->execute();
$liveVehicles = $liveStmt->fetchAll();

require dirname(__DIR__) . '/includes/header.php';
?>

<div class="row g-3 mb-4">
    <div class="col-6 col-md-4 col-xl">
        <div class="stat-card" style="--accent:#16a34a">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="stat-value"><?= $todayEntries ?></div>
                    <div class="stat-label">Today's Entries</div>
                </div>
                <div class="stat-icon"><i class="bi bi-box-arrow-in-right"></i></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl">
        <div class="stat-card" style="--accent:#dc2626">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="stat-value"><?= $todayExits ?></div>
                    <div class="stat-label">Today's Exits</div>
                </div>
                <div class="stat-icon"><i class="bi bi-box-arrow-right"></i></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl">
        <div class="stat-card" style="--accent:#0ea5e9">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="stat-value"><?= $currentlyParked ?></div>
                    <div class="stat-label">Currently Parked</div>
                </div>
                <div class="stat-icon"><i class="bi bi-car-front-fill"></i></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-6 col-xl">
        <div class="stat-card" style="--accent:#22c55e">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="stat-value"><?= $availableSlots ?></div>
                    <div class="stat-label">Available Slots</div>
                </div>
                <div class="stat-icon"><i class="bi bi-grid-3x3-gap"></i></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-6 col-xl">
        <div class="stat-card" style="--accent:#f59e0b">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="stat-value"><?= $occupiedSlots ?></div>
                    <div class="stat-label">Occupied Slots</div>
                </div>
                <div class="stat-icon"><i class="bi bi-p-circle-fill"></i></div>
            </div>
        </div>
    </div>
</div>

<div class="card-panel mb-4">
    <div class="card-panel-header">
        <h5><i class="bi bi-search me-2"></i>Quick Vehicle Search</h5>
    </div>
    <div class="card-panel-body">
        <form method="GET" action="<?= url('security/search.php') ?>" class="row g-2 align-items-end">
            <div class="col-md-8">
                <label class="form-label" for="q">Registration Number</label>
                <input type="text" class="form-control" id="q" name="q"
                       placeholder="e.g. DHAKA-METRO-GA-11-1234" required>
            </div>
            <div class="col-md-4">
                <button type="submit" class="btn btn-ewu w-100">
                    <i class="bi bi-search me-1"></i>Search
                </button>
            </div>
        </form>
    </div>
</div>

<div class="card-panel">
    <div class="card-panel-header">
        <h5><i class="bi bi-broadcast me-2"></i>Live Checked-In Vehicles</h5>
        <a href="<?= url('security/live_status.php') ?>" class="btn btn-sm btn-ewu-outline">Live Slot Map</a>
    </div>
    <div class="card-panel-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead>
                <tr>
                    <th>Vehicle</th>
                    <th>Owner</th>
                    <th>Slot</th>
                    <th>Booking</th>
                    <th>Entry Time</th>
                    <th>Action</th>
                </tr>
                </thead>
                <tbody>
                <?php if (empty($liveVehicles)): ?>
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">No vehicles currently checked in.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($liveVehicles as $row): ?>
                        <tr>
                            <td>
                                <strong><?= e($row['registration_number']) ?></strong>
                                <div class="small text-muted"><?= e(trim(($row['brand'] ?? '') . ' ' . ($row['model'] ?? ''))) ?></div>
                            </td>
                            <td>
                                <?= e($row['full_name']) ?>
                                <div class="small text-muted"><?= e($row['ewu_id']) ?> · <?= e($row['role']) ?></div>
                            </td>
                            <td>
                                <strong><?= e($row['slot_number']) ?></strong>
                                <div class="small text-muted"><?= e($row['floor_name']) ?></div>
                            </td>
                            <td>
                                #<?= (int) $row['booking_id'] ?><br>
                                <span class="small"><?= format_date($row['booking_date']) ?>
                                    <?= format_time($row['start_time']) ?>–<?= format_time($row['end_time']) ?></span>
                            </td>
                            <td><?= format_datetime($row['entry_time']) ?></td>
                            <td>
                                <a href="<?= url('security/exit.php?booking_id=' . (int) $row['booking_id']) ?>"
                                   class="btn btn-sm btn-danger">
                                    <i class="bi bi-box-arrow-right me-1"></i>Exit
                                </a>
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
