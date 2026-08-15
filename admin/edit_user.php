<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_login('Admin');

$pageTitle = 'Edit User';
$userId = (int) get('id', 0);

$stmt = db()->prepare(
    'SELECT user_id, ewu_id, full_name, email, phone, role, status FROM users WHERE user_id = ? LIMIT 1'
);
$stmt->execute([$userId]);
$user = $stmt->fetch();

if (!$user) {
    set_flash('danger', 'User not found.');
    redirect(url('admin/users.php'));
}

$errors = [];
$form = [
    'ewu_id'    => $user['ewu_id'],
    'full_name' => $user['full_name'],
    'email'     => $user['email'],
    'phone'     => (string) ($user['phone'] ?? ''),
    'role'      => $user['role'],
    'status'    => $user['status'],
];

if (is_post()) {
    require_csrf();

    $form['ewu_id']    = trim((string) post('ewu_id', ''));
    $form['full_name'] = trim((string) post('full_name', ''));
    $form['email']     = trim((string) post('email', ''));
    $form['phone']     = trim((string) post('phone', ''));
    $form['role']      = (string) post('role', 'Student');
    $form['status']    = (string) post('status', 'Active');
    $password          = (string) post('password', '');

    if ($form['ewu_id'] === '') {
        $errors[] = 'EWU ID is required.';
    }
    if ($form['full_name'] === '') {
        $errors[] = 'Full name is required.';
    }
    if ($form['email'] === '' || !filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'A valid email is required.';
    }
    if ($password !== '' && strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters.';
    }
    if (!in_array($form['role'], ['Admin', 'Student', 'Faculty', 'Security'], true)) {
        $errors[] = 'Invalid role selected.';
    }
    if (!in_array($form['status'], ['Active', 'Inactive', 'Pending', 'Rejected'], true)) {
        $errors[] = 'Invalid status selected.';
    }

    if ($userId === current_user_id() && $form['status'] === 'Inactive') {
        $errors[] = 'You cannot deactivate your own account.';
    }

    if (!$errors) {
        $chk = db()->prepare(
            'SELECT user_id FROM users WHERE (email = ? OR ewu_id = ?) AND user_id <> ? LIMIT 1'
        );
        $chk->execute([$form['email'], $form['ewu_id'], $userId]);
        if ($chk->fetch()) {
            $errors[] = 'Email or EWU ID is already used by another account.';
        }
    }

    if (!$errors) {
        if ($password !== '') {
            $upd = db()->prepare(
                'UPDATE users SET ewu_id=?, full_name=?, email=?, phone=?, password=?, role=?, status=?
                 WHERE user_id=?'
            );
            $upd->execute([
                $form['ewu_id'], $form['full_name'], $form['email'],
                $form['phone'] !== '' ? $form['phone'] : null,
                $password, $form['role'], $form['status'], $userId,
            ]);
        } else {
            $upd = db()->prepare(
                'UPDATE users SET ewu_id=?, full_name=?, email=?, phone=?, role=?, status=?
                 WHERE user_id=?'
            );
            $upd->execute([
                $form['ewu_id'], $form['full_name'], $form['email'],
                $form['phone'] !== '' ? $form['phone'] : null,
                $form['role'], $form['status'], $userId,
            ]);
        }
        set_flash('success', 'User updated successfully.');
        redirect(url('admin/users.php'));
    }
}

$pageActions = '<a href="' . e(url('admin/users.php')) . '" class="btn btn-ewu-outline btn-sm">'
    . '<i class="bi bi-arrow-left me-1"></i>Back</a>';

require dirname(__DIR__) . '/includes/header.php';
?>

<div class="card-panel" style="max-width:720px">
    <div class="card-panel-header">
        <h5>Edit User #<?= (int) $userId ?></h5>
    </div>
    <div class="card-panel-body">
        <?php if ($errors): ?>
            <div class="alert alert-danger">
                <ul class="mb-0">
                    <?php foreach ($errors as $err): ?>
                        <li><?= e($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post" class="needs-validation" novalidate>
            <?= csrf_field() ?>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">EWU ID <span class="text-danger">*</span></label>
                    <input type="text" name="ewu_id" class="form-control" required value="<?= e($form['ewu_id']) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Full Name <span class="text-danger">*</span></label>
                    <input type="text" name="full_name" class="form-control" required value="<?= e($form['full_name']) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Email <span class="text-danger">*</span></label>
                    <input type="email" name="email" class="form-control" required value="<?= e($form['email']) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Phone</label>
                    <input type="text" name="phone" class="form-control" value="<?= e($form['phone']) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label">New Password</label>
                    <input type="text" name="password" class="form-control" minlength="8" placeholder="Leave blank to keep current password">
                    <div class="form-text text-muted">Minimum 8 characters. Leave blank to keep existing password.</div>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Role</label>
                    <select name="role" class="form-select">
                        <?php foreach (['Student', 'Faculty', 'Security', 'Admin'] as $r): ?>
                            <option value="<?= e($r) ?>" <?= $form['role'] === $r ? 'selected' : '' ?>><?= e($r) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <option value="Active" <?= $form['status'] === 'Active' ? 'selected' : '' ?>>Active</option>
                        <option value="Pending" <?= $form['status'] === 'Pending' ? 'selected' : '' ?>>Pending</option>
                        <option value="Inactive" <?= $form['status'] === 'Inactive' ? 'selected' : '' ?>>Inactive</option>
                        <option value="Rejected" <?= $form['status'] === 'Rejected' ? 'selected' : '' ?>>Rejected</option>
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
