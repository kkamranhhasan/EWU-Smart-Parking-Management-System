<?php
/**
 * Registration Page
 * EWU Smart Parking Management System
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
init_session();
try_remember_login();

if (is_logged_in()) {
    redirect(role_dashboard(current_role()));
}

$errors = [];
$form = [
    'ewu_id'    => '',
    'full_name' => '',
    'email'     => '',
    'phone'     => '',
    'role'      => 'Student',
];

if (is_post()) {
    if (!verify_csrf()) {
        $errors[] = 'Invalid security token. Please try again.';
    } else {
        $form['ewu_id']    = trim((string) post('ewu_id', ''));
        $form['full_name'] = trim((string) post('full_name', ''));
        $form['email']     = trim((string) post('email', ''));
        $form['phone']     = trim((string) post('phone', ''));
        $form['role']      = trim((string) post('role', 'Student'));
        $password          = (string) post('password', '');
        $confirm_password  = (string) post('confirm_password', '');

        // 1. Strict Role Validation
        $allowed_roles = ['Student', 'Faculty', 'Security'];
        if (!in_array($form['role'], $allowed_roles, true)) {
            $errors[] = 'Invalid user category selected. Public registration only allows Student, Faculty, or Security.';
        }

        // 2. Required Fields
        if ($form['ewu_id'] === '') {
            $errors[] = 'EWU ID is required.';
        }
        if ($form['full_name'] === '') {
            $errors[] = 'Full name is required.';
        }
        if ($form['email'] === '' || !filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'A valid email address is required.';
        }
        if (strlen($password) < 8) {
            $errors[] = 'Password must be at least 8 characters.';
        }
        if ($password !== $confirm_password) {
            $errors[] = 'Passwords do not match.';
        }

        // 3. Duplicate Validation
        if (!$errors) {
            // Check EWU ID
            $chkEwu = db()->prepare('SELECT user_id FROM users WHERE ewu_id = ? LIMIT 1');
            $chkEwu->execute([$form['ewu_id']]);
            if ($chkEwu->fetch()) {
                $errors[] = 'This EWU ID is already registered.';
            }

            // Check Email
            $chkEmail = db()->prepare('SELECT user_id FROM users WHERE email = ? LIMIT 1');
            $chkEmail->execute([$form['email']]);
            if ($chkEmail->fetch()) {
                $errors[] = 'This email is already registered.';
            }
        }

        // 4. Save Registration
        if (!$errors) {
            $stmt = db()->prepare(
                'INSERT INTO users (ewu_id, full_name, email, phone, password, role, status)
                 VALUES (?, ?, ?, ?, ?, ?, \'Pending\')'
            );
            $stmt->execute([
                $form['ewu_id'],
                $form['full_name'],
                $form['email'],
                $form['phone'] !== '' ? $form['phone'] : null,
                $password,
                $form['role']
            ]);

            set_flash('success', 'Registration submitted successfully. Please wait for administrator approval.');
            redirect(url('auth/login.php'));
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | <?= e(APP_NAME) ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= asset('images/favicon.svg') ?>">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= asset('css/style.css') ?>" rel="stylesheet">
</head>
<body class="login-page">
<div class="container py-5">
    <div class="row justify-content-center align-items-center min-vh-100">
        <div class="col-md-7 col-lg-6">
            <div class="login-card">
                <div class="login-header text-center">
                    <div class="login-logo">
                        <img src="<?= asset('images/favicon.svg') ?>" alt="EWU Parking Logo" class="login-logo-img">
                    </div>
                    <h3 class="mb-1">Create Account</h3>
                    <p class="mb-0 opacity-75 small"><?= e(APP_NAME) ?> — <?= e(APP_UNIVERSITY) ?></p>
                </div>
                <div class="p-4">
                    <div class="alert alert-info py-2 small d-flex align-items-center mb-3">
                        <i class="bi bi-info-circle-fill me-2 fs-6"></i>
                        <div>Your account will be activated after administrator approval.</div>
                    </div>

                    <?php render_flash(); ?>
                    <?php if ($errors): ?>
                        <div class="alert alert-danger">
                            <ul class="mb-0 ps-3">
                                <?php foreach ($errors as $err): ?>
                                    <li><?= e($err) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="<?= e(url('auth/register.php')) ?>" class="needs-validation" novalidate>
                        <?= csrf_field() ?>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label" for="ewu_id">EWU ID <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-card-text"></i></span>
                                    <input type="text" class="form-control" id="ewu_id" name="ewu_id"
                                           value="<?= e($form['ewu_id']) ?>" required placeholder="e.g. 2021-1-60-001">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="full_name">Full Name <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-person"></i></span>
                                    <input type="text" class="form-control" id="full_name" name="full_name"
                                           value="<?= e($form['full_name']) ?>" required placeholder="John Doe">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="email">Email Address <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                                    <input type="email" class="form-control" id="email" name="email"
                                           value="<?= e($form['email']) ?>" required placeholder="name@ewubd.edu">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="phone">Phone Number</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-telephone"></i></span>
                                    <input type="text" class="form-control" id="phone" name="phone"
                                           value="<?= e($form['phone']) ?>" placeholder="01700000000">
                                </div>
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="role">User Category <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-person-badge"></i></span>
                                    <select class="form-select" id="role" name="role" required>
                                        <option value="Student" <?= $form['role'] === 'Student' ? 'selected' : '' ?>>Student</option>
                                        <option value="Faculty" <?= $form['role'] === 'Faculty' ? 'selected' : '' ?>>Faculty</option>
                                        <option value="Security" <?= $form['role'] === 'Security' ? 'selected' : '' ?>>Security</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="password">Password <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-lock"></i></span>
                                    <input type="password" class="form-control" id="password" name="password"
                                           required minlength="8" placeholder="••••••••">
                                </div>
                                <div class="form-text">Min 8 characters.</div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="confirm_password">Confirm Password <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
                                    <input type="password" class="form-control" id="confirm_password" name="confirm_password"
                                           required minlength="8" placeholder="••••••••">
                                </div>
                            </div>
                            <div class="col-12 mt-4">
                                <button type="submit" class="btn btn-ewu w-100 py-2">
                                    <i class="bi bi-check-circle me-1"></i> Submit Registration
                                </button>
                            </div>
                        </div>
                    </form>

                    <div class="text-center mt-3">
                        <span class="text-muted small">Already have an account?</span>
                        <a href="<?= e(url('auth/login.php')) ?>" class="fw-semibold text-decoration-none small ms-1">Sign In</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= asset('js/app.js') ?>"></script>
</body>
</html>
