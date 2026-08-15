<?php
/**
 * Top Navbar
 * EWU Smart Parking Management System
 */
$role = current_role();
$name = current_name();
$ewuId = $_SESSION['ewu_id'] ?? '';
?>
<nav class="top-navbar">
    <div class="d-flex align-items-center gap-3">
        <button type="button" class="btn btn-link sidebar-toggle d-lg-none p-0" id="sidebarToggle" aria-label="Toggle sidebar">
            <i class="bi bi-list fs-3 text-primary"></i>
        </button>
        <div class="navbar-brand-text d-none d-md-block">
            <span class="text-muted small"><?= e(APP_UNIVERSITY) ?></span>
        </div>
    </div>

    <div class="d-flex align-items-center gap-3">
        <?php if ($role === 'Admin'): ?>
            <?php $pendingNavbarCount = (int) db()->query("SELECT COUNT(*) FROM users WHERE status = 'Pending'")->fetchColumn(); ?>
            <a href="<?= e(url('admin/pending_users.php')) ?>" class="btn btn-outline-warning btn-sm d-flex align-items-center gap-1" title="Pending Registrations">
                <i class="bi bi-person-hourglass"></i>
                <span class="d-none d-sm-inline">Pending Regs:</span>
                <span class="badge bg-warning text-dark"><?= $pendingNavbarCount ?></span>
            </a>
        <?php endif; ?>
        <span class="badge role-badge"><?= e($role) ?></span>
        <div class="dropdown">
            <a href="#" class="user-menu dropdown-toggle text-decoration-none" data-bs-toggle="dropdown" aria-expanded="false">
                <span class="user-avatar"><?= e(strtoupper(substr($name, 0, 1))) ?></span>
                <span class="user-meta d-none d-sm-inline">
                    <strong><?= e($name) ?></strong>
                    <small class="d-block text-muted"><?= e($ewuId) ?></small>
                </span>
            </a>
            <ul class="dropdown-menu dropdown-menu-end shadow">
                <?php if (in_array($role, ['Student', 'Faculty'], true)): ?>
                    <li><a class="dropdown-item" href="<?= url(strtolower($role) . '/profile.php') ?>"><i class="bi bi-person me-2"></i>Profile</a></li>
                    <li><hr class="dropdown-divider"></li>
                <?php endif; ?>
                <li><a class="dropdown-item text-danger" href="<?= url('auth/logout.php') ?>"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
            </ul>
        </div>
    </div>
</nav>
