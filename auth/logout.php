<?php
/**
 * Logout
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
init_session();
logout_user(true);
init_session();
set_flash('success', 'You have been logged out successfully.');
redirect(url('auth/login.php'));
