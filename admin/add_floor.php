<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_login('Admin');

$pageTitle = 'Add Floor';
$errors = [];
$form = [
    'floor_name' => '',
    'floor_level' => '0',
    'description' => '',
    'status' => 'Active',
];

if (is_post()) {
    require_csrf();
    $form['floor_name'] = trim((string) post('floor_name', ''));
    $form['floor_level'] = (string) post('floor_level', '0');
    $form['description'] = trim((string) post('description', ''));
    $form['status'] = (string) post('status', 'Active');

    if ($form['floor_name'] === '') {
        $errors[] = 'Floor name is required.';
    }
    if (!is_numeric($form['floor_level'])) {
        $errors[] = 'Floor level must be a number.';
    }
    if (!in_array($form['status'], ['Active', 'Inactive'], true)) {
        $errors[] = 'Invalid status.';
    }

    if (!$errors) {
        $chk = db()->prepare('SELECT floor_id FROM parking_floors WHERE floor_name = ? LIMIT 1');
        $chk->execute([$form['floor_name']]);
        if ($chk->fetch()) {
            $errors[] = 'Floor name already exists.';
        }
    }

    if (!$errors) {
        $stmt = db()->prepare(
            'INSERT INTO parking_floors (floor_name, floor_level, total_slots, description, status)
             VALUES (?, ?, 0, ?, ?)'
        );
        $stmt->execute([
            $form['floor_name'],
            (int) $form['floor_level'],
            $form['description'] !== '' ? $form['description'] : null,
            $form['status'],
        ]);
        set_flash('success', 'Floor created.');
        redirect(url('admin/floors.php'));
    }
}

$pageActions = '<a href="' . e(url('admin/floors.php')) . '" class="btn btn-ewu-outline btn-sm">'
    . '<i class="bi bi-arrow-left me-1"></i>Back</a>';

require dirname(__DIR__) . '/includes/header.php';
?>

<div class="card-panel" style="max-width:640px">
    <div class="card-panel-header"><h5>New Floor</h5></div>
    <div class="card-panel-body">
        <?php if ($errors): ?>
            <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
        <?php endif; ?>
        <form method="post" class="needs-validation" novalidate>
            <?= csrf_field() ?>
            <div class="mb-3">
                <label class="form-label">Floor Name <span class="text-danger">*</span></label>
                <input type="text" name="floor_name" class="form-control" required value="<?= e($form['floor_name']) ?>">
            </div>
            <div class="mb-3">
                <label class="form-label">Floor Level</label>
                <input type="number" name="floor_level" class="form-control" value="<?= e($form['floor_level']) ?>">
                <div class="form-text">Use negative values for basements (e.g. -1).</div>
            </div>
            <div class="mb-3">
                <label class="form-label">Description</label>
                <textarea name="description" class="form-control" rows="3"><?= e($form['description']) ?></textarea>
            </div>
            <div class="mb-3">
                <label class="form-label">Status</label>
                <select name="status" class="form-select">
                    <option value="Active" <?= $form['status'] === 'Active' ? 'selected' : '' ?>>Active</option>
                    <option value="Inactive" <?= $form['status'] === 'Inactive' ? 'selected' : '' ?>>Inactive</option>
                </select>
            </div>
            <button type="submit" class="btn btn-ewu"><i class="bi bi-save me-1"></i>Create</button>
        </form>
    </div>
</div>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
