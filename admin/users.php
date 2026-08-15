<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_login('Admin');

$pageTitle = 'Users';
$pageSubtitle = 'Manage system accounts';

$q      = trim((string) get('q', ''));
$role   = trim((string) get('role', ''));
$status = trim((string) get('status', ''));
$page   = max(1, (int) get('page', 1));

$where  = ['1=1'];
$params = [];

if ($q !== '') {
    $where[] = '(ewu_id LIKE ? OR full_name LIKE ? OR email LIKE ? OR phone LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like, $like);
}
if ($role !== '' && in_array($role, ['Admin', 'Student', 'Faculty', 'Security'], true)) {
    $where[] = 'role = ?';
    $params[] = $role;
}
if ($status !== '' && in_array($status, ['Active', 'Inactive', 'Pending', 'Rejected'], true)) {
    $where[] = 'status = ?';
    $params[] = $status;
}

$whereSql = implode(' AND ', $where);
$countSql = "SELECT COUNT(*) FROM users WHERE {$whereSql}";
$dataSql  = "SELECT user_id, ewu_id, full_name, email, phone, role, status, last_login, created_at
             FROM users WHERE {$whereSql}
             ORDER BY user_id DESC";

$pager = paginate($countSql, $dataSql, $params, $page, 10);

$queryParams = array_filter([
    'q' => $q !== '' ? $q : null,
    'role' => $role !== '' ? $role : null,
    'status' => $status !== '' ? $status : null,
]);
$baseUrl = url('admin/users.php') . ($queryParams ? '?' . http_build_query($queryParams) : '');

$pageActions = '<a href="' . e(url('admin/add_user.php')) . '" class="btn btn-ewu btn-sm">'
    . '<i class="bi bi-person-plus me-1"></i>Add User</a>';

require dirname(__DIR__) . '/includes/header.php';
?>

<div class="card-panel mb-4">
    <div class="card-panel-body">
        <form method="get" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label">Search</label>
                <input type="text" name="q" class="form-control" value="<?= e($q) ?>" placeholder="EWU ID, name, email, phone">
            </div>
            <div class="col-md-3">
                <label class="form-label">Role</label>
                <select name="role" class="form-select">
                    <option value="">All roles</option>
                    <?php foreach (['Admin', 'Student', 'Faculty', 'Security'] as $r): ?>
                        <option value="<?= e($r) ?>" <?= $role === $r ? 'selected' : '' ?>><?= e($r) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Status</label>
                <select name="status" class="form-select">
                    <option value="">All statuses</option>
                    <option value="Active" <?= $status === 'Active' ? 'selected' : '' ?>>Active</option>
                    <option value="Pending" <?= $status === 'Pending' ? 'selected' : '' ?>>Pending</option>
                    <option value="Rejected" <?= $status === 'Rejected' ? 'selected' : '' ?>>Rejected</option>
                    <option value="Inactive" <?= $status === 'Inactive' ? 'selected' : '' ?>>Inactive</option>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-ewu flex-fill">Filter</button>
                <a href="<?= e(url('admin/users.php')) ?>" class="btn btn-ewu-outline">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card-panel">
    <div class="card-panel-header">
        <h5>User List <span class="badge bg-secondary"><?= (int) $pager['total'] ?></span></h5>
    </div>
    <div class="card-panel-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>EWU ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Last Login</th>
                        <th width="180">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$pager['data']): ?>
                    <tr><td colspan="9" class="text-center text-muted py-4">No users found.</td></tr>
                <?php else: ?>
                    <?php foreach ($pager['data'] as $u): ?>
                        <tr>
                            <td><?= (int) $u['user_id'] ?></td>
                            <td><?= e($u['ewu_id']) ?></td>
                            <td class="fw-semibold"><?= e($u['full_name']) ?></td>
                            <td><?= e($u['email']) ?></td>
                            <td><?= e($u['phone'] ?? '—') ?></td>
                            <td><span class="badge bg-primary"><?= e($u['role']) ?></span></td>
                            <td><?= status_badge($u['status']) ?></td>
                            <td><?= e(format_datetime($u['last_login'])) ?></td>
                            <td>
                                <div class="d-flex gap-1">
                                    <?php if ($u['status'] === 'Pending'): ?>
                                        <form method="post" action="<?= e(url('admin/approve_user.php')) ?>" class="d-inline">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="user_id" value="<?= (int) $u['user_id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-success" title="Approve">
                                                <i class="bi bi-check-lg"></i>
                                            </button>
                                        </form>
                                        <form method="post" action="<?= e(url('admin/reject_user.php')) ?>" class="d-inline">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="user_id" value="<?= (int) $u['user_id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-danger" title="Reject">
                                                <i class="bi bi-x-lg"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                    <a href="<?= e(url('admin/edit_user.php?id=' . $u['user_id'])) ?>" class="btn btn-sm btn-outline-primary" title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <?php if ((int) $u['user_id'] !== current_user_id()): ?>
                                        <form method="post" action="<?= e(url('admin/delete_user.php')) ?>" class="d-inline"
                                              onsubmit="return confirm('Delete this user?');">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="user_id" value="<?= (int) $u['user_id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <div class="card-panel-body border-top">
        <?php render_pagination($pager, $baseUrl); ?>
    </div>
</div>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
