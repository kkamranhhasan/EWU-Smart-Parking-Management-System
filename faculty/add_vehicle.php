<?php
/**
 * Faculty — Register Vehicle
 * EWU Smart Parking Management System
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_login('Faculty');

$userId = current_user_id();
$pdo = db();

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
        redirect(url('faculty/add_vehicle.php'));
    }

    $catCheck = $pdo->prepare(
        "SELECT category_id FROM vehicle_categories WHERE category_id = ? AND status = 'Active'"
    );
    $catCheck->execute([$categoryId]);
    if (!$catCheck->fetch()) {
        set_flash('danger', 'Invalid vehicle category.');
        redirect(url('faculty/add_vehicle.php'));
    }

    $dup = $pdo->prepare('SELECT vehicle_id FROM vehicles WHERE registration_number = ? LIMIT 1');
    $dup->execute([$registration]);
    if ($dup->fetch()) {
        set_flash('danger', 'This registration number is already registered.');
        redirect(url('faculty/add_vehicle.php'));
    }

    if ($regDate !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $regDate)) {
        set_flash('danger', 'Invalid registration date.');
        redirect(url('faculty/add_vehicle.php'));
    }

    $ins = $pdo->prepare(
        'INSERT INTO vehicles
         (user_id, category_id, registration_number, brand, model, colour, registration_date)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $ins->execute([
        $userId,
        $categoryId,
        $registration,
        $brand !== '' ? $brand : null,
        $model !== '' ? $model : null,
        $colour !== '' ? $colour : null,
        $regDate !== '' ? $regDate : null,
    ]);

    set_flash('success', 'Vehicle registered successfully.');
    redirect(url('faculty/vehicles.php'));
}

$pageTitle = 'Register Vehicle';
$pageSubtitle = 'Add a new vehicle to your account';
$pageActions = '<a href="' . url('faculty/vehicles.php') . '" class="btn btn-outline-secondary">
    <i class="bi bi-arrow-left me-1"></i> Back</a>';
require dirname(__DIR__) . '/includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card-panel">
            <div class="card-panel-header">
                <h5><i class="bi bi-plus-circle me-2"></i>Vehicle Details</h5>
            </div>
            <div class="card-panel-body">
                <form method="post" class="needs-validation" novalidate>
                    <?= csrf_field() ?>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="category_id">Category</label>
                            <select class="form-select" id="category_id" name="category_id" required>
                                <option value="">Select category</option>
                                <?php foreach ($categories as $c): ?>
                                    <option value="<?= (int) $c['category_id'] ?>">
                                        <?= e($c['category_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label" for="registration_number">Registration Number</label>
                            <input type="text" class="form-control" id="registration_number"
                                   name="registration_number" required maxlength="30"
                                   placeholder="e.g. DHAKA METRO GA 11-1234"
                                   value="<?= e((string) post('registration_number', '')) ?>">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label" for="brand">Brand</label>
                            <input type="text" class="form-control" id="brand" name="brand"
                                   maxlength="50" placeholder="Toyota"
                                   value="<?= e((string) post('brand', '')) ?>">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label" for="model">Model</label>
                            <input type="text" class="form-control" id="model" name="model"
                                   maxlength="50" placeholder="Corolla"
                                   value="<?= e((string) post('model', '')) ?>">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label" for="colour">Colour</label>
                            <input type="text" class="form-control" id="colour" name="colour"
                                   maxlength="30" placeholder="White"
                                   value="<?= e((string) post('colour', '')) ?>">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label" for="registration_date">Registration Date</label>
                            <input type="date" class="form-control" id="registration_date"
                                   name="registration_date"
                                   value="<?= e((string) post('registration_date', '')) ?>">
                        </div>
                    </div>

                    <div class="mt-4 d-flex gap-2">
                        <button type="submit" class="btn btn-ewu">
                            <i class="bi bi-check-lg me-1"></i> Save Vehicle
                        </button>
                        <a href="<?= url('faculty/vehicles.php') ?>" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
