<?php
/**
 * Front Controller / Index
 * EWU Smart Parking Management System
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
init_session();
try_remember_login();

if (is_logged_in()) {
    redirect(role_dashboard(current_role()));
}

redirect(url('auth/login.php'));
