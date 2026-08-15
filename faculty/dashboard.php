<?php
/**
 * Faculty Dashboard
 * EWU Smart Parking Management System
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_login('Faculty');

$userId = current_user_id();
$pdo = db();

$stmt = $pdo->prepare('SELECT COUNT(*) FROM vehicles WHERE user_id = ? AND status = \'Active\'');
$stmt->execute([$userId]);
$vehicleCount = (int) $stmt->fetchColumn();

$stmt = $pdo->prepare(
    "SELECT COUNT(*) FROM bookings WHERE user_id = ? AND booking_status = 'Pending'"
);
$stmt->execute([$userId]);
$pendingCount = (int) $stmt->fetchColumn();

$stmt = $pdo->prepare(
    "SELECT COUNT(*) FROM bookings WHERE user_id = ? AND booking_status = 'Approved'"
);
$stmt->execute([$userId]);
$approvedCount = (int) $stmt->fetchColumn();

$stmt = $pdo->prepare(
    "SELECT COUNT(*) FROM bookings
     WHERE user_id = ? AND booking_date = CURDATE()
       AND booking_status IN ('Pending', 'Approved', 'Checked In')"
);
$stmt->execute([$userId]);
$todayCount = (int) $stmt->fetchColumn();

$stmt = $pdo->prepare(
    "SELECT b.booking_id, b.booking_date, b.start_time, b.end_time, b.booking_status,
            v.registration_number, s.slot_number, f.floor_name
     FROM bookings b
     INNER JOIN vehicles v ON v.vehicle_id = b.vehicle_id
     INNER JOIN parking_slots s ON s.slot_id = b.slot_id
     INNER JOIN parking_floors f ON f.floor_id = s.floor_id
     WHERE b.user_id = ?
     ORDER BY b.created_at DESC
     LIMIT 8"
);
$stmt->execute([$userId]);
$recentBookings = $stmt->fetchAll();

$pageTitle = 'Dashboard';
$pageSubtitle = 'Welcome back, ' . current_name();
require dirname(__DIR__) . '/includes/header.php';
?>

<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="stat-card" style="--accent:#2d7dd2">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="stat-value"><?= $vehicleCount ?></div>
                    <div class="stat-label">My Vehicles</div>
                </div>
                <div class="stat-icon"><i class="bi bi-car-front"></i></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="stat-card" style="--accent:#f59e0b">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="stat-value"><?= $pendingCount ?></div>
                    <div class="stat-label">Pending Bookings</div>
                </div>
                <div class="stat-icon"><i class="bi bi-hourglass-split"></i></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="stat-card" style="--accent:#16a34a">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="stat-value"><?= $approvedCount ?></div>
                    <div class="stat-label">Approved</div>
                </div>
                <div class="stat-icon"><i class="bi bi-check2-circle"></i></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="stat-card" style="--accent:#7c3aed">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="stat-value"><?= $todayCount ?></div>
                    <div class="stat-label">Today's Bookings</div>
                </div>
                <div class="stat-icon"><i class="bi bi-calendar-day"></i></div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card-panel">
            <div class="card-panel-header">
                <h5><i class="bi bi-clock-history me-2"></i>Recent Bookings</h5>
                <a href="<?= url('faculty/bookings.php') ?>" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
            <div class="card-panel-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0 align-middle">
                        <thead>
                            <tr>
                                <th>Vehicle</th>
                                <th>Slot</th>
                                <th>Date</th>
                                <th>Time</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (!$recentBookings): ?>
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">No bookings yet.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($recentBookings as $b): ?>
                                <tr>
                                    <td><?= e($b['registration_number']) ?></td>
                                    <td><?= e($b['floor_name'] . ' · ' . $b['slot_number']) ?></td>
                                    <td><?= e(format_date($b['booking_date'])) ?></td>
                                    <td><?= e(format_time($b['start_time'])) ?> – <?= e(format_time($b['end_time'])) ?></td>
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

    <div class="col-lg-4">
        <div class="card-panel">
            <div class="card-panel-header">
                <h5><i class="bi bi-lightning me-2"></i>Quick Links</h5>
            </div>
            <div class="card-panel-body d-grid gap-2">
                <a href="<?= url('faculty/book.php') ?>" class="btn btn-ewu">
                    <i class="bi bi-plus-circle me-1"></i> Book a Slot
                </a>
                <a href="<?= url('faculty/vehicles.php') ?>" class="btn btn-outline-primary">
                    <i class="bi bi-car-front me-1"></i> My Vehicles
                </a>
                <a href="<?= url('faculty/add_vehicle.php') ?>" class="btn btn-outline-secondary">
                    <i class="bi bi-plus-lg me-1"></i> Register Vehicle
                </a>
                <a href="<?= url('faculty/bookings.php') ?>" class="btn btn-outline-secondary">
                    <i class="bi bi-calendar3 me-1"></i> Active Bookings
                </a>
                <a href="<?= url('faculty/history.php') ?>" class="btn btn-outline-secondary">
                    <i class="bi bi-clock-history me-1"></i> Booking History
                </a>
                <a href="<?= url('faculty/profile.php') ?>" class="btn btn-outline-secondary">
                    <i class="bi bi-person me-1"></i> Edit Profile
                </a>
            </div>
        </div>
    </div>
</div>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
