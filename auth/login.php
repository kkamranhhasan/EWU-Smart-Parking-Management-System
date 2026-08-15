<?php
/**
 * Login Page
 * EWU Smart Parking Management System
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
init_session();
try_remember_login();

if (is_logged_in()) {
    redirect(role_dashboard(current_role()));
}

$error = '';

if (is_post()) {
    if (!verify_csrf()) {
        $error = 'Invalid security token. Please try again.';
    } else {
        $email = trim((string) post('email', ''));
        $password = (string) post('password', '');
        $remember = (bool) post('remember');

        if ($email === '' || $password === '') {
            $error = 'Email and password are required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } else {
            $result = attempt_login($email, $password, $remember);
            if ($result['success']) {
                set_flash('success', 'Welcome back, ' . $result['user']['full_name'] . '!');
                redirect(role_dashboard($result['user']['role']));
            }
            $error = $result['message'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | <?= e(APP_NAME) ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= asset('images/favicon.svg') ?>">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= asset('css/style.css') ?>" rel="stylesheet">
</head>
<body class="login-page">
<div class="container">
    <div class="row justify-content-center align-items-center min-vh-100 py-4">
        <div class="col-md-5 col-lg-4">
            <div class="login-card">
                <div class="login-header">
                    <div class="login-logo">
                        <img src="<?= asset('images/favicon.svg') ?>" alt="EWU Parking Logo" class="login-logo-img">
                    </div>
                    <h3 class="mb-1"><?= e(APP_NAME) ?></h3>
                    <p class="mb-0 opacity-75 small"><?= e(APP_UNIVERSITY) ?></p>
                </div>
                <div class="p-4">
                    <?php render_flash(); ?>
                    <?php if ($error): ?>
                        <div class="alert alert-danger"><i class="bi bi-exclamation-triangle me-1"></i><?= e($error) ?></div>
                    <?php endif; ?>

                    <form method="POST" class="needs-validation" novalidate>
                        <?= csrf_field() ?>
                        <div class="mb-3">
                            <label class="form-label" for="email">Email Address</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                                <input type="email" class="form-control" id="email" name="email"
                                       value="<?= e((string) post('email', '')) ?>" required autofocus
                                       placeholder="name@ewubd.edu">
                                <div class="invalid-feedback">Enter a valid email.</div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="password">Password</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-lock"></i></span>
                                <input type="password" class="form-control" id="password" name="password" required
                                       placeholder="••••••••">
                                <div class="invalid-feedback">Password is required.</div>
                            </div>
                        </div>
                        <div class="mb-3 form-check">
                            <input type="checkbox" class="form-check-input" id="remember" name="remember" value="1">
                            <label class="form-check-label" for="remember">Remember me for 14 days</label>
                        </div>
                        <button type="submit" class="btn btn-ewu w-100 py-2">
                            <i class="bi bi-box-arrow-in-right me-1"></i> Sign In
                        </button>
                    </form>

                    <div class="text-center mt-3">
                        <span class="text-muted small">Don't have an account?</span>
                        <a href="<?= e(url('auth/register.php')) ?>" class="fw-semibold text-decoration-none small ms-1">Register here</a>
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
