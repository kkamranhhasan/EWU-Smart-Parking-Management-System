<?php
/**
 * Reject User Account Registration
 * EWU Smart Parking Management System
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_login('Admin');

if (is_post()) {
    require_csrf();

    $userId = (int) post('user_id', 0);
    if ($userId <= 0) {
        set_flash('danger', 'Invalid user selection.');
        redirect(url('admin/pending_users.php'));
    }

    $stmt = db()->prepare('UPDATE users SET status = \'Rejected\' WHERE user_id = ?');
    $stmt->execute([$userId]);

    set_flash('danger', 'Registration rejected.');
    redirect(url('admin/pending_users.php'));
} else {
    // If accessed via GET or directly, redirect to pending_users
    redirect(url('admin/pending_users.php'));
}
