<?php
/**
 * Faculty — Edit Vehicle
 * EWU Smart Parking Management System
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_login('Faculty');

$userId = current_user_id();
$pdo = db();
$vehicleId = (int) get('id', 0);

$stmt = $pdo->prepare('SELECT * FROM vehicles WHERE vehicle_id = ? AND user_id = ? LIMIT 1');
$stmt->execute([$vehicleId, $userId]);
$vehicle = $stmt->fetch();

if (!$vehicle) {
    set_flash('danger', 'Vehicle not found or you do not own it.');
    redirect(url('faculty/vehicles.php'));
}

$categories = $pdo->query(
    "SELECT category_id, category_name FROM vehicle_categories
     WHERE status = 'Active' ORDER BY category_name"
)->fetchAll();

if (is_post()) {
    require_csrf();

    $categoryId = (int) post('category_id', 0);
    $registration = strtoupper(trim((string) post('registration_number', '')));
    $brand = trim((string) post('brand', ''));
    $model = trim((string) post('model', ''));
    $colour = trim((string) post('colour', ''));
    $regDate = trim((string) post('registration_date', ''));

    if ($categoryId <= 0 || $registration === '') {
        set_flash('danger', 'Category and registration number are required.');
        redirect(url('faculty/edit_vehicle.php?id=' . $vehicleId));
    }

    $dup = $pdo->prepare(
        'SELECT vehicle_id FROM vehicles WHERE registration_number = ? AND vehicle_id <> ? LIMIT 1'
    );
    $dup->execute([$registration, $vehicleId]);
    if ($dup->fetch()) {
        set_flash('danger', 'This registration number is already registered.');
        redirect(url('faculty/edit_vehicle.php?id=' . $vehicleId));
    }

    if ($regDate !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $regDate)) {
        set_flash('danger', 'Invalid registration date.');
        redirect(url('faculty/edit_vehicle.php?id=' . $vehicleId));
    }

    $own = $pdo->prepare('SELECT vehicle_id FROM vehicles WHERE vehicle_id = ? AND user_id = ?');
    $own->execute([$vehicleId, $userId]);
    if (!$own->fetch()) {
        set_flash('danger', 'You can only edit your own vehicles.');
        redirect(url('faculty/vehicles.php'));
    }

    $upd = $pdo->prepare(
        'UPDATE vehicles
         SET category_id = ?, registration_number = ?, brand = ?, model = ?,
             colour = ?, registration_date = ?
         WHERE vehicle_id = ? AND user_id = ?'
    );
    $upd->execute([
        $categoryId,
        $registration,
        $brand !== '' ? $brand : null,
        $model !== '' ? $model : null,
        $colour !== '' ? $colour : null,
        $regDate !== '' ? $regDate : null,
        $vehicleId,
        $userId,
    ]);

    set_flash('success', 'Vehicle updated successfully.');
    redirect(url('faculty/vehicles.php'));
}

$pageTitle = 'Edit Vehicle';
$pageSubtitle = $vehicle['registration_number'];
$pageActions = '<a href="' . url('faculty/vehicles.php') . '" class="btn btn-outline-secondary">
    <i class="bi bi-arrow-left me-1"></i> Back</a>';
require dirname(__DIR__) . '/includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card-panel">
            <div class="card-panel-header">
                <h5><i class="bi bi-pencil-square me-2"></i>Edit Vehicle</h5>
            </div>
            <div class="card-panel-body">
                <form method="post" class="needs-validation" novalidate>
                    <?= csrf_field() ?>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="category_id">Category</label>
                            <select class="form-select" id="category_id" name="category_id" required>
                                <?php foreach ($categories as $c): ?>
                                    <option value="<?= (int) $c['category_id'] ?>"
                                        <?= (int) $vehicle['category_id'] === (int) $c['category_id'] ? 'selected' : '' ?>>
                                        <?= e($c['category_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label" for="registration_number">Registration Number</label>
                            <input type="text" class="form-control" id="registration_number"
                                   name="registration_number" required maxlength="30"
                                   value="<?= e($vehicle['registration_number']) ?>">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label" for="brand">Brand</label>
                            <input type="text" class="form-control" id="brand" name="brand"
                                   maxlength="50" value="<?= e($vehicle['brand'] ?? '') ?>">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label" for="model">Model</label>
                            <input type="text" class="form-control" id="model" name="model"
                                   maxlength="50" value="<?= e($vehicle['model'] ?? '') ?>">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label" for="colour">Colour</label>
                            <input type="text" class="form-control" id="colour" name="colour"
                                   maxlength="30" value="<?= e($vehicle['colour'] ?? '') ?>">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label" for="registration_date">Registration Date</label>
                            <input type="date" class="form-control" id="registration_date"
                                   name="registration_date"
                                   value="<?= e($vehicle['registration_date'] ?? '') ?>">
                        </div>
                    </div>

                    <div class="mt-4 d-flex gap-2">
                        <button type="submit" class="btn btn-ewu">
                            <i class="bi bi-check-lg me-1"></i> Update Vehicle
                        </button>
                        <a href="<?= url('faculty/vehicles.php') ?>" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
