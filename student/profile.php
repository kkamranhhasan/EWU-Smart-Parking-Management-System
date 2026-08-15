<?php
/**
 * Student Profile
 * EWU Smart Parking Management System
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_login('Student');

$userId = current_user_id();
$pdo = db();

$stmt = $pdo->prepare(
    'SELECT user_id, ewu_id, full_name, email, phone, role, created_at, last_login
     FROM users WHERE user_id = ? LIMIT 1'
);
$stmt->execute([$userId]);
$user = $stmt->fetch();

if (!$user) {
    set_flash('danger', 'User not found.');
    redirect(url('auth/logout.php'));
}

if (is_post()) {
    require_csrf();
    $action = (string) post('action', '');

    if ($action === 'profile') {
        $fullName = trim((string) post('full_name', ''));
        $phone = trim((string) post('phone', ''));
        $email = trim((string) post('email', ''));

        if ($fullName === '' || $email === '') {
            set_flash('danger', 'Full name and email are required.');
            redirect(url('student/profile.php'));
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            set_flash('danger', 'Please enter a valid email address.');
            redirect(url('student/profile.php'));
        }

        $check = $pdo->prepare('SELECT user_id FROM users WHERE email = ? AND user_id <> ? LIMIT 1');
        $check->execute([$email, $userId]);
        if ($check->fetch()) {
            set_flash('danger', 'That email is already in use by another account.');
            redirect(url('student/profile.php'));
        }

        $upd = $pdo->prepare(
            'UPDATE users SET full_name = ?, phone = ?, email = ? WHERE user_id = ?'
        );
        $upd->execute([$fullName, $phone !== '' ? $phone : null, $email, $userId]);

        $_SESSION['full_name'] = $fullName;
        $_SESSION['email'] = $email;

        set_flash('success', 'Profile updated successfully.');
        redirect(url('student/profile.php'));
    }

    if ($action === 'password') {
        $current = (string) post('current_password', '');
        $newPass = (string) post('new_password', '');
        $confirm = (string) post('confirm_password', '');

        $pwStmt = $pdo->prepare('SELECT password FROM users WHERE user_id = ? LIMIT 1');
        $pwStmt->execute([$userId]);
        $hash = (string) $pwStmt->fetchColumn();

        if ($current !== $hash && !password_verify($current, $hash)) {
            set_flash('danger', 'Current password is incorrect.');
            redirect(url('student/profile.php'));
        }

        if (strlen($newPass) < 8) {
            set_flash('danger', 'New password must be at least 8 characters.');
            redirect(url('student/profile.php'));
        }

        if ($newPass !== $confirm) {
            set_flash('danger', 'New password and confirmation do not match.');
            redirect(url('student/profile.php'));
        }

        $upd = $pdo->prepare('UPDATE users SET password = ? WHERE user_id = ?');
        $upd->execute([$newPass, $userId]);

        set_flash('success', 'Password changed successfully.');
        redirect(url('student/profile.php'));
    }
}

$pageTitle = 'My Profile';
$pageSubtitle = 'View and update your account details';
require dirname(__DIR__) . '/includes/header.php';
?>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card-panel">
            <div class="card-panel-header">
                <h5><i class="bi bi-person-gear me-2"></i>Account Details</h5>
            </div>
            <div class="card-panel-body">
                <form method="post" class="needs-validation" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="profile">

                    <div class="mb-3">
                        <label class="form-label">EWU ID</label>
                        <input type="text" class="form-control" value="<?= e($user['ewu_id']) ?>" disabled>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="full_name">Full Name</label>
                        <input type="text" class="form-control" id="full_name" name="full_name"
                               value="<?= e($user['full_name']) ?>" required maxlength="100">
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="email">Email</label>
                        <input type="email" class="form-control" id="email" name="email"
                               value="<?= e($user['email']) ?>" required maxlength="120">
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="phone">Phone</label>
                        <input type="text" class="form-control" id="phone" name="phone"
                               value="<?= e($user['phone'] ?? '') ?>" maxlength="20">
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Role</label>
                            <input type="text" class="form-control" value="<?= e($user['role']) ?>" disabled>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Member Since</label>
                            <input type="text" class="form-control" value="<?= e(format_datetime($user['created_at'])) ?>" disabled>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-ewu">
                        <i class="bi bi-save me-1"></i> Save Changes
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card-panel">
            <div class="card-panel-header">
                <h5><i class="bi bi-shield-lock me-2"></i>Change Password</h5>
            </div>
            <div class="card-panel-body">
                <form method="post" class="needs-validation" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="password">

                    <div class="mb-3">
                        <label class="form-label" for="current_password">Current Password</label>
                        <input type="password" class="form-control" id="current_password"
                               name="current_password" required autocomplete="current-password">
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="new_password">New Password</label>
                        <input type="password" class="form-control" id="new_password"
                               name="new_password" required minlength="8" autocomplete="new-password">
                        <div class="form-text">Minimum 8 characters.</div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="confirm_password">Confirm New Password</label>
                        <input type="password" class="form-control" id="confirm_password"
                               name="confirm_password" required minlength="8" autocomplete="new-password">
                    </div>

                    <button type="submit" class="btn btn-outline-primary">
                        <i class="bi bi-key me-1"></i> Update Password
                    </button>
                </form>
            </div>
        </div>

        <div class="card-panel mt-4">
            <div class="card-panel-body">
                <div class="text-muted small mb-1">Last Login</div>
                <div class="fw-semibold"><?= e(format_datetime($user['last_login'])) ?></div>
            </div>
        </div>
    </div>
</div>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
