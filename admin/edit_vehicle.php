<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_login('Admin');

$pageTitle = 'Edit Vehicle';
$vehicleId = (int) get('id', 0);

$stmt = db()->prepare('SELECT * FROM vehicles WHERE vehicle_id = ? LIMIT 1');
$stmt->execute([$vehicleId]);
$vehicle = $stmt->fetch();

if (!$vehicle) {
    set_flash('danger', 'Vehicle not found.');
    redirect(url('admin/vehicles.php'));
}

$owners = db()->query(
    "SELECT user_id, ewu_id, full_name, role FROM users
     WHERE role IN ('Student','Faculty')
     ORDER BY full_name"
)->fetchAll();

$categories = db()->query(
    "SELECT category_id, category_name FROM vehicle_categories ORDER BY category_name"
)->fetchAll();

$errors = [];
$form = [
    'user_id' => (string) $vehicle['user_id'],
    'category_id' => (string) $vehicle['category_id'],
    'registration_number' => $vehicle['registration_number'],
    'brand' => (string) ($vehicle['brand'] ?? ''),
    'model' => (string) ($vehicle['model'] ?? ''),
    'colour' => (string) ($vehicle['colour'] ?? ''),
    'registration_date' => (string) ($vehicle['registration_date'] ?? ''),
    'status' => $vehicle['status'],
];

if (is_post()) {
    require_csrf();

    $form['user_id'] = (string) post('user_id', '');
    $form['category_id'] = (string) post('category_id', '');
    $form['registration_number'] = strtoupper(trim((string) post('registration_number', '')));
    $form['brand'] = trim((string) post('brand', ''));
    $form['model'] = trim((string) post('model', ''));
    $form['colour'] = trim((string) post('colour', ''));
    $form['registration_date'] = trim((string) post('registration_date', ''));
    $form['status'] = (string) post('status', 'Active');

    $userId = (int) $form['user_id'];
    $categoryId = (int) $form['category_id'];

    if ($userId <= 0) {
        $errors[] = 'Please select an owner.';
    }
    if ($categoryId <= 0) {
        $errors[] = 'Please select a category.';
    }
    if ($form['registration_number'] === '') {
        $errors[] = 'Registration number is required.';
    }
    if (!in_array($form['status'], ['Active', 'Inactive'], true)) {
        $errors[] = 'Invalid status.';
    }

    if (!$errors) {
        $chk = db()->prepare(
            'SELECT vehicle_id FROM vehicles WHERE registration_number = ? AND vehicle_id <> ? LIMIT 1'
        );
        $chk->execute([$form['registration_number'], $vehicleId]);
        if ($chk->fetch()) {
            $errors[] = 'Registration number already exists.';
        }
    }

    if (!$errors) {
        $upd = db()->prepare(
            'UPDATE vehicles SET user_id=?, category_id=?, registration_number=?, brand=?, model=?,
             colour=?, registration_date=?, status=? WHERE vehicle_id=?'
        );
        $upd->execute([
            $userId,
            $categoryId,
            $form['registration_number'],
            $form['brand'] !== '' ? $form['brand'] : null,
            $form['model'] !== '' ? $form['model'] : null,
            $form['colour'] !== '' ? $form['colour'] : null,
            $form['registration_date'] !== '' ? $form['registration_date'] : null,
            $form['status'],
            $vehicleId,
        ]);
        set_flash('success', 'Vehicle updated successfully.');
        redirect(url('admin/vehicles.php'));
    }
}

$pageActions = '<a href="' . e(url('admin/vehicles.php')) . '" class="btn btn-ewu-outline btn-sm">'
    . '<i class="bi bi-arrow-left me-1"></i>Back</a>';

require dirname(__DIR__) . '/includes/header.php';
?>

<div class="card-panel" style="max-width:760px">
    <div class="card-panel-header"><h5>Edit Vehicle #<?= (int) $vehicleId ?></h5></div>
    <div class="card-panel-body">
        <?php if ($errors): ?>
            <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
        <?php endif; ?>

        <form method="post" class="needs-validation" novalidate>
            <?= csrf_field() ?>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Owner <span class="text-danger">*</span></label>
                    <select name="user_id" class="form-select" required>
                        <?php foreach ($owners as $o): ?>
                            <option value="<?= (int) $o['user_id'] ?>" <?= (string) $o['user_id'] === $form['user_id'] ? 'selected' : '' ?>>
                                <?= e($o['full_name'] . ' (' . $o['ewu_id'] . ' · ' . $o['role'] . ')') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Category <span class="text-danger">*</span></label>
                    <select name="category_id" class="form-select" required>
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= (int) $c['category_id'] ?>" <?= (string) $c['category_id'] === $form['category_id'] ? 'selected' : '' ?>>
                                <?= e($c['category_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Registration Number <span class="text-danger">*</span></label>
                    <input type="text" name="registration_number" class="form-control" required value="<?= e($form['registration_number']) ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Brand</label>
                    <input type="text" name="brand" class="form-control" value="<?= e($form['brand']) ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Model</label>
                    <input type="text" name="model" class="form-control" value="<?= e($form['model']) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Colour</label>
                    <input type="text" name="colour" class="form-control" value="<?= e($form['colour']) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Registration Date</label>
                    <input type="date" name="registration_date" class="form-control" value="<?= e($form['registration_date']) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <option value="Active" <?= $form['status'] === 'Active' ? 'selected' : '' ?>>Active</option>
                        <option value="Inactive" <?= $form['status'] === 'Inactive' ? 'selected' : '' ?>>Inactive</option>
                    </select>
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-ewu"><i class="bi bi-save me-1"></i>Save Changes</button>
                </div>
            </div>
        </form>
    </div>
</div>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
