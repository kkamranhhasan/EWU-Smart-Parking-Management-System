<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_login('Admin');

if (!is_post()) {
    set_flash('danger', 'Invalid request method.');
    redirect(url('admin/users.php'));
}

require_csrf();

$userId = (int) post('user_id', 0);

if ($userId <= 0) {
    set_flash('danger', 'Invalid user.');
    redirect(url('admin/users.php'));
}

if ($userId === current_user_id()) {
    set_flash('danger', 'You cannot delete your own account.');
    redirect(url('admin/users.php'));
}

$chk = db()->prepare('SELECT user_id, full_name FROM users WHERE user_id = ? LIMIT 1');
$chk->execute([$userId]);
$user = $chk->fetch();

if (!$user) {
    set_flash('danger', 'User not found.');
    redirect(url('admin/users.php'));
}

$bookings = db()->prepare('SELECT COUNT(*) FROM bookings WHERE user_id = ? OR approved_by = ?');
$bookings->execute([$userId, $userId]);
if ((int) $bookings->fetchColumn() > 0) {
    set_flash('danger', 'Cannot delete user: related bookings exist. Deactivate the account instead.');
    redirect(url('admin/users.php'));
}

$logs = db()->prepare('SELECT COUNT(*) FROM entry_exit_logs WHERE checked_by = ?');
$logs->execute([$userId]);
if ((int) $logs->fetchColumn() > 0) {
    set_flash('danger', 'Cannot delete user: entry/exit logs reference this account.');
    redirect(url('admin/users.php'));
}

$history = db()->prepare('SELECT COUNT(*) FROM parking_history WHERE user_id = ? OR action_by = ?');
$history->execute([$userId, $userId]);
if ((int) $history->fetchColumn() > 0) {
    set_flash('danger', 'Cannot delete user: parking history references this account.');
    redirect(url('admin/users.php'));
}

try {
    $del = db()->prepare('DELETE FROM users WHERE user_id = ?');
    $del->execute([$userId]);
    set_flash('success', 'User "' . $user['full_name'] . '" deleted.');
} catch (PDOException $e) {
    set_flash('danger', 'Could not delete user due to database constraints.');
}

redirect(url('admin/users.php'));
