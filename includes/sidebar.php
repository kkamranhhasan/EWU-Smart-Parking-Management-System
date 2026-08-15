<?php
/**
 * Role-based Sidebar Navigation
 * EWU Smart Parking Management System
 */

$role = current_role();
$current = basename($_SERVER['PHP_SELF']);

function nav_active(string $file, string $current): string
{
    return $file === $current ? 'active' : '';
}
?>
<aside class="sidebar" id="appSidebar">
    <div class="sidebar-brand">
        <div class="brand-icon">
            <img src="<?= asset('images/favicon.svg') ?>" alt="EWU Parking Logo" class="brand-logo-img">
        </div>
        <div>
            <div class="brand-title">EWU Parking</div>
            <div class="brand-sub">Smart Management</div>
        </div>
    </div>

    <nav class="sidebar-nav">
        <?php if ($role === 'Admin'): ?>
            <div class="nav-section">Main</div>
            <a class="nav-link <?= nav_active('dashboard.php', $current) ?>" href="<?= url('admin/dashboard.php') ?>">
                <i class="bi bi-speedometer2"></i><span>Dashboard</span>
            </a>
            <a class="nav-link <?= nav_active('search.php', $current) ?>" href="<?= url('admin/search.php') ?>">
                <i class="bi bi-search"></i><span>Search</span>
            </a>

            <div class="nav-section">Management</div>
            <?php
            $pendingRegsNav = (int) db()->query("SELECT COUNT(*) FROM users WHERE status = 'Pending'")->fetchColumn();
            ?>
            <a class="nav-link <?= nav_active('pending_users.php', $current) ?>" href="<?= url('admin/pending_users.php') ?>">
                <i class="bi bi-person-hourglass text-warning"></i><span>Pending Regs</span>
                <?php if ($pendingRegsNav > 0): ?>
                    <span class="badge bg-warning text-dark ms-auto"><?= $pendingRegsNav ?></span>
                <?php else: ?>
                    <span class="badge bg-secondary ms-auto">0</span>
                <?php endif; ?>
            </a>
            <a class="nav-link <?= in_array($current, ['users.php','add_user.php','edit_user.php'], true) ? 'active' : '' ?>" href="<?= url('admin/users.php') ?>">
                <i class="bi bi-people"></i><span>Users</span>
            </a>
            <a class="nav-link <?= in_array($current, ['vehicles.php','add_vehicle.php','edit_vehicle.php'], true) ? 'active' : '' ?>" href="<?= url('admin/vehicles.php') ?>">
                <i class="bi bi-car-front"></i><span>Vehicles</span>
            </a>
            <a class="nav-link <?= in_array($current, ['categories.php','add_category.php','edit_category.php'], true) ? 'active' : '' ?>" href="<?= url('admin/categories.php') ?>">
                <i class="bi bi-tags"></i><span>Categories</span>
            </a>
            <a class="nav-link <?= in_array($current, ['floors.php','add_floor.php','edit_floor.php'], true) ? 'active' : '' ?>" href="<?= url('admin/floors.php') ?>">
                <i class="bi bi-building"></i><span>Floors</span>
            </a>
            <a class="nav-link <?= in_array($current, ['slots.php','add_slot.php','edit_slot.php'], true) ? 'active' : '' ?>" href="<?= url('admin/slots.php') ?>">
                <i class="bi bi-grid-3x3-gap"></i><span>Parking Slots</span>
            </a>
            <a class="nav-link <?= in_array($current, ['bookings.php','view_booking.php'], true) ? 'active' : '' ?>" href="<?= url('admin/bookings.php') ?>">
                <i class="bi bi-calendar-check"></i><span>Bookings</span>
            </a>

            <div class="nav-section">Reports</div>
            <a class="nav-link <?= nav_active('daily.php', $current) ?>" href="<?= url('reports/daily.php') ?>">
                <i class="bi bi-calendar-day"></i><span>Daily</span>
            </a>
            <a class="nav-link <?= nav_active('monthly.php', $current) ?>" href="<?= url('reports/monthly.php') ?>">
                <i class="bi bi-calendar-month"></i><span>Monthly</span>
            </a>
            <a class="nav-link <?= nav_active('vehicle.php', $current) ?>" href="<?= url('reports/vehicle.php') ?>">
                <i class="bi bi-car-front"></i><span>Vehicles</span>
            </a>
            <a class="nav-link <?= nav_active('student.php', $current) ?>" href="<?= url('reports/student.php') ?>">
                <i class="bi bi-mortarboard"></i><span>Students</span>
            </a>
            <a class="nav-link <?= nav_active('faculty.php', $current) ?>" href="<?= url('reports/faculty.php') ?>">
                <i class="bi bi-person-badge"></i><span>Faculty</span>
            </a>
            <a class="nav-link <?= nav_active('usage.php', $current) ?>" href="<?= url('reports/usage.php') ?>">
                <i class="bi bi-bar-chart-line"></i><span>Usage</span>
            </a>

        <?php elseif ($role === 'Student' || $role === 'Faculty'): ?>
            <?php $base = strtolower($role); ?>
            <div class="nav-section">Main</div>
            <a class="nav-link <?= nav_active('dashboard.php', $current) ?>" href="<?= url($base . '/dashboard.php') ?>">
                <i class="bi bi-speedometer2"></i><span>Dashboard</span>
            </a>
            <a class="nav-link <?= nav_active('profile.php', $current) ?>" href="<?= url($base . '/profile.php') ?>">
                <i class="bi bi-person"></i><span>Profile</span>
            </a>

            <div class="nav-section">Vehicles</div>
            <a class="nav-link <?= in_array($current, ['vehicles.php','add_vehicle.php','edit_vehicle.php'], true) ? 'active' : '' ?>" href="<?= url($base . '/vehicles.php') ?>">
                <i class="bi bi-car-front"></i><span>My Vehicles</span>
            </a>

            <div class="nav-section">Parking</div>
            <a class="nav-link <?= nav_active('book.php', $current) ?>" href="<?= url($base . '/book.php') ?>">
                <i class="bi bi-plus-circle"></i><span>Book Slot</span>
            </a>
            <a class="nav-link <?= nav_active('bookings.php', $current) ?>" href="<?= url($base . '/bookings.php') ?>">
                <i class="bi bi-calendar3"></i><span>My Bookings</span>
            </a>
            <a class="nav-link <?= nav_active('history.php', $current) ?>" href="<?= url($base . '/history.php') ?>">
                <i class="bi bi-clock-history"></i><span>History</span>
            </a>

        <?php elseif ($role === 'Security'): ?>
            <div class="nav-section">Operations</div>
            <a class="nav-link <?= nav_active('dashboard.php', $current) ?>" href="<?= url('security/dashboard.php') ?>">
                <i class="bi bi-speedometer2"></i><span>Dashboard</span>
            </a>
            <a class="nav-link <?= nav_active('search.php', $current) ?>" href="<?= url('security/search.php') ?>">
                <i class="bi bi-search"></i><span>Search Vehicle</span>
            </a>
            <a class="nav-link <?= nav_active('entry.php', $current) ?>" href="<?= url('security/entry.php') ?>">
                <i class="bi bi-box-arrow-in-right"></i><span>Vehicle Entry</span>
            </a>
            <a class="nav-link <?= nav_active('exit.php', $current) ?>" href="<?= url('security/exit.php') ?>">
                <i class="bi bi-box-arrow-right"></i><span>Vehicle Exit</span>
            </a>
            <a class="nav-link <?= nav_active('live_status.php', $current) ?>" href="<?= url('security/live_status.php') ?>">
                <i class="bi bi-broadcast"></i><span>Live Status</span>
            </a>
            <a class="nav-link <?= nav_active('history.php', $current) ?>" href="<?= url('security/history.php') ?>">
                <i class="bi bi-clock-history"></i><span>History</span>
            </a>
        <?php endif; ?>
    </nav>

    <div class="sidebar-footer">
        <small>&copy; <?= date('Y') ?> East West University</small>
    </div>
</aside>
<div class="sidebar-overlay" id="sidebarOverlay"></div>
