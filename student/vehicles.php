<?php
/**
 * Student Vehicles List
 * EWU Smart Parking Management System
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_login('Student');

$userId = current_user_id();

$stmt = db()->prepare(
    "SELECT v.vehicle_id, v.registration_number, v.brand, v.model, v.colour,
            v.registration_date, v.status, v.created_at, c.category_name
     FROM vehicles v
     INNER JOIN vehicle_categories c ON c.category_id = v.category_id
     WHERE v.user_id = ?
     ORDER BY v.created_at DESC"
);
$stmt->execute([$userId]);
$vehicles = $stmt->fetchAll();

$pageTitle = 'My Vehicles';
$pageSubtitle = 'Manage your registered vehicles';
$pageActions = '<a href="' . url('student/add_vehicle.php') . '" class="btn btn-ewu">
    <i class="bi bi-plus-lg me-1"></i> Register Vehicle</a>';
require dirname(__DIR__) . '/includes/header.php';
?>

<div class="card-panel">
    <div class="card-panel-header">
        <h5><i class="bi bi-car-front me-2"></i>Registered Vehicles</h5>
        <span class="badge bg-primary"><?= count($vehicles) ?></span>
    </div>
    <div class="card-panel-body p-0">
        <div class="table-responsive">
            <table class="table table-hover datatable mb-0 align-middle">
                <thead>
                    <tr>
                        <th>Registration</th>
                        <th>Category</th>
                        <th>Brand / Model</th>
                        <th>Colour</th>
                        <th>Reg. Date</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$vehicles): ?>
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">
                            No vehicles registered.
                            <a href="<?= url('student/add_vehicle.php') ?>">Add one now</a>.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($vehicles as $v): ?>
                        <tr>
                            <td class="fw-semibold"><?= e($v['registration_number']) ?></td>
                            <td><?= e($v['category_name']) ?></td>
                            <td><?= e(trim(($v['brand'] ?? '') . ' ' . ($v['model'] ?? '')) ?: '—') ?></td>
                            <td><?= e($v['colour'] ?? '—') ?></td>
                            <td><?= e(format_date($v['registration_date'])) ?></td>
                            <td><?= status_badge($v['status']) ?></td>
                            <td class="text-end text-nowrap">
                                <a href="<?= url('student/edit_vehicle.php?id=' . (int) $v['vehicle_id']) ?>"
                                   class="btn btn-sm btn-outline-primary" title="Edit">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <form method="post" action="<?= url('student/delete_vehicle.php') ?>"
                                      class="d-inline" data-confirm="Delete this vehicle?">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="vehicle_id" value="<?= (int) $v['vehicle_id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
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
