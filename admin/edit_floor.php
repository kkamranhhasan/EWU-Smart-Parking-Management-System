<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_login('Admin');

$pageTitle = 'Edit Floor';
$id = (int) get('id', 0);

$stmt = db()->prepare('SELECT * FROM parking_floors WHERE floor_id = ? LIMIT 1');
$stmt->execute([$id]);
$floor = $stmt->fetch();

if (!$floor) {
    set_flash('danger', 'Floor not found.');
    redirect(url('admin/floors.php'));
}

$errors = [];
$form = [
    'floor_name' => $floor['floor_name'],
    'floor_level' => (string) $floor['floor_level'],
    'description' => (string) ($floor['description'] ?? ''),
    'status' => $floor['status'],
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
        $chk = db()->prepare(
            'SELECT floor_id FROM parking_floors WHERE floor_name = ? AND floor_id <> ? LIMIT 1'
        );
        $chk->execute([$form['floor_name'], $id]);
        if ($chk->fetch()) {
            $errors[] = 'Floor name already exists.';
        }
    }

    if (!$errors) {
        $upd = db()->prepare(
            'UPDATE parking_floors SET floor_name=?, floor_level=?, description=?, status=? WHERE floor_id=?'
        );
        $upd->execute([
            $form['floor_name'],
            (int) $form['floor_level'],
            $form['description'] !== '' ? $form['description'] : null,
            $form['status'],
            $id,
        ]);
        set_flash('success', 'Floor updated.');
        redirect(url('admin/floors.php'));
    }
}

$pageActions = '<a href="' . e(url('admin/floors.php')) . '" class="btn btn-ewu-outline btn-sm">'
    . '<i class="bi bi-arrow-left me-1"></i>Back</a>';

require dirname(__DIR__) . '/includes/header.php';
?>

<div class="card-panel" style="max-width:640px">
    <div class="card-panel-header"><h5>Edit Floor #<?= (int) $id ?></h5></div>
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
            <button type="submit" class="btn btn-ewu"><i class="bi bi-save me-1"></i>Save</button>
        </form>
    </div>
</div>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
