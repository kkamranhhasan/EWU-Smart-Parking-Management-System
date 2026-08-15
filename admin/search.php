<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_login('Admin');

$pageTitle = 'Search';
$pageSubtitle = 'Find users, vehicles, and bookings';

$q = trim((string) get('q', ''));
$users = [];
$vehicles = [];
$bookings = [];

if ($q !== '') {
    $like = '%' . $q . '%';

    $uStmt = db()->prepare(
        "SELECT user_id, ewu_id, full_name, email, phone, role, status
         FROM users
         WHERE ewu_id LIKE ? OR full_name LIKE ? OR email LIKE ? OR phone LIKE ?
         ORDER BY full_name
         LIMIT 25"
    );
    $uStmt->execute([$like, $like, $like, $like]);
    $users = $uStmt->fetchAll();

    $vStmt = db()->prepare(
        "SELECT v.vehicle_id, v.registration_number, v.brand, v.model, v.status,
                u.full_name, u.ewu_id, c.category_name
         FROM vehicles v
         INNER JOIN users u ON u.user_id = v.user_id
         INNER JOIN vehicle_categories c ON c.category_id = v.category_id
         WHERE v.registration_number LIKE ? OR v.brand LIKE ? OR v.model LIKE ?
               OR u.full_name LIKE ? OR u.ewu_id LIKE ?
         ORDER BY v.registration_number
         LIMIT 25"
    );
    $vStmt->execute([$like, $like, $like, $like, $like]);
    $vehicles = $vStmt->fetchAll();

    $bStmt = db()->prepare(
        "SELECT b.booking_id, b.booking_date, b.start_time, b.end_time, b.booking_status,
                u.full_name, u.ewu_id, v.registration_number, s.slot_number, f.floor_name
         FROM bookings b
         INNER JOIN users u ON u.user_id = b.user_id
         INNER JOIN vehicles v ON v.vehicle_id = b.vehicle_id
         INNER JOIN parking_slots s ON s.slot_id = b.slot_id
         INNER JOIN parking_floors f ON f.floor_id = s.floor_id
         WHERE u.ewu_id LIKE ? OR u.full_name LIKE ? OR u.email LIKE ?
               OR v.registration_number LIKE ? OR s.slot_number LIKE ?
               OR CAST(b.booking_id AS CHAR) = ?
         ORDER BY b.booking_date DESC
         LIMIT 25"
    );
    $bStmt->execute([$like, $like, $like, $like, $like, $q]);
    $bookings = $bStmt->fetchAll();
}

require dirname(__DIR__) . '/includes/header.php';
?>

<div class="card-panel mb-4">
    <div class="card-panel-body">
        <form method="get" class="row g-2 align-items-end">
            <div class="col-md-9">
                <label class="form-label">Search query</label>
                <input type="search" name="q" class="form-control form-control-lg" value="<?= e($q) ?>"
                       placeholder="EWU ID, name, email, registration number, booking ID..." autofocus>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-ewu w-100 btn-lg"><i class="bi bi-search me-1"></i>Search</button>
            </div>
        </form>
    </div>
</div>

<?php if ($q === ''): ?>
    <div class="alert alert-info mb-0">Enter a keyword to search across users, vehicles, and bookings.</div>
<?php else: ?>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card-panel h-100">
            <div class="card-panel-header">
                <h5><i class="bi bi-people me-2"></i>Users (<?= count($users) ?>)</h5>
            </div>
            <div class="card-panel-body p-0">
                <?php if (!$users): ?>
                    <p class="text-muted p-3 mb-0">No users matched.</p>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($users as $u): ?>
                            <a href="<?= e(url('admin/edit_user.php?id=' . $u['user_id'])) ?>" class="list-group-item list-group-item-action">
                                <div class="fw-semibold"><?= e($u['full_name']) ?></div>
                                <small class="text-muted"><?= e($u['ewu_id']) ?> · <?= e($u['email']) ?> · <?= e($u['role']) ?></small>
                                <div><?= status_badge($u['status']) ?></div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card-panel h-100">
            <div class="card-panel-header">
                <h5><i class="bi bi-car-front me-2"></i>Vehicles (<?= count($vehicles) ?>)</h5>
            </div>
            <div class="card-panel-body p-0">
                <?php if (!$vehicles): ?>
                    <p class="text-muted p-3 mb-0">No vehicles matched.</p>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($vehicles as $v): ?>
                            <a href="<?= e(url('admin/edit_vehicle.php?id=' . $v['vehicle_id'])) ?>" class="list-group-item list-group-item-action">
                                <div class="fw-semibold"><?= e($v['registration_number']) ?></div>
                                <small class="text-muted"><?= e($v['full_name']) ?> (<?= e($v['ewu_id']) ?>) · <?= e($v['category_name']) ?></small>
                                <div><?= status_badge($v['status']) ?></div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card-panel h-100">
            <div class="card-panel-header">
                <h5><i class="bi bi-calendar-check me-2"></i>Bookings (<?= count($bookings) ?>)</h5>
            </div>
            <div class="card-panel-body p-0">
                <?php if (!$bookings): ?>
                    <p class="text-muted p-3 mb-0">No bookings matched.</p>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($bookings as $b): ?>
                            <a href="<?= e(url('admin/view_booking.php?id=' . $b['booking_id'])) ?>" class="list-group-item list-group-item-action">
                                <div class="d-flex justify-content-between">
                                    <span class="fw-semibold">#<?= (int) $b['booking_id'] ?> · <?= e($b['full_name']) ?></span>
                                    <?= status_badge($b['booking_status']) ?>
                                </div>
                                <small class="text-muted">
                                    <?= e($b['registration_number']) ?> · <?= e($b['floor_name']) ?>/<?= e($b['slot_number']) ?><br>
                                    <?= e(format_date($b['booking_date'])) ?> · <?= e(format_time($b['start_time'])) ?>–<?= e(format_time($b['end_time'])) ?>
                                </small>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php endif; ?>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
