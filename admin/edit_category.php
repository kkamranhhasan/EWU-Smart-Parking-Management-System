<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_login('Admin');

$pageTitle = 'Edit Category';
$id = (int) get('id', 0);

$stmt = db()->prepare('SELECT * FROM vehicle_categories WHERE category_id = ? LIMIT 1');
$stmt->execute([$id]);
$cat = $stmt->fetch();

if (!$cat) {
    set_flash('danger', 'Category not found.');
    redirect(url('admin/categories.php'));
}

$errors = [];
$form = [
    'category_name' => $cat['category_name'],
    'description' => (string) ($cat['description'] ?? ''),
    'status' => $cat['status'],
];

if (is_post()) {
    require_csrf();
    $form['category_name'] = trim((string) post('category_name', ''));
    $form['description'] = trim((string) post('description', ''));
    $form['status'] = (string) post('status', 'Active');

    if ($form['category_name'] === '') {
        $errors[] = 'Category name is required.';
    }
    if (!in_array($form['status'], ['Active', 'Inactive'], true)) {
        $errors[] = 'Invalid status.';
    }

    if (!$errors) {
        $chk = db()->prepare(
            'SELECT category_id FROM vehicle_categories WHERE category_name = ? AND category_id <> ? LIMIT 1'
        );
        $chk->execute([$form['category_name'], $id]);
        if ($chk->fetch()) {
            $errors[] = 'Category name already exists.';
        }
    }

    if (!$errors) {
        $upd = db()->prepare(
            'UPDATE vehicle_categories SET category_name=?, description=?, status=? WHERE category_id=?'
        );
        $upd->execute([
            $form['category_name'],
            $form['description'] !== '' ? $form['description'] : null,
            $form['status'],
            $id,
        ]);
        set_flash('success', 'Category updated.');
        redirect(url('admin/categories.php'));
    }
}

$pageActions = '<a href="' . e(url('admin/categories.php')) . '" class="btn btn-ewu-outline btn-sm">'
    . '<i class="bi bi-arrow-left me-1"></i>Back</a>';

require dirname(__DIR__) . '/includes/header.php';
?>

<div class="card-panel" style="max-width:640px">
    <div class="card-panel-header"><h5>Edit Category #<?= (int) $id ?></h5></div>
    <div class="card-panel-body">
        <?php if ($errors): ?>
            <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
        <?php endif; ?>
        <form method="post" class="needs-validation" novalidate>
            <?= csrf_field() ?>
            <div class="mb-3">
                <label class="form-label">Name <span class="text-danger">*</span></label>
                <input type="text" name="category_name" class="form-control" required value="<?= e($form['category_name']) ?>">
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
