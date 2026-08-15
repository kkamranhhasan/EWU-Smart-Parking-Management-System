<?php
/**
 * Pending Users Approval
 * EWU Smart Parking Management System
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_login('Admin');

$pageTitle = 'Pending User Registrations';
$pageSubtitle = 'Review and approve/reject public account requests';

$q    = trim((string) get('q', ''));
$page = max(1, (int) get('page', 1));

$where  = ['status = \'Pending\''];
$params = [];

if ($q !== '') {
    $where[] = '(ewu_id LIKE ? OR full_name LIKE ? OR email LIKE ? OR phone LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like, $like);
}

$whereSql = implode(' AND ', $where);
$countSql = "SELECT COUNT(*) FROM users WHERE {$whereSql}";
$dataSql  = "SELECT user_id, ewu_id, full_name, email, phone, role, status, created_at
             FROM users WHERE {$whereSql}
             ORDER BY user_id DESC";

$pager = paginate($countSql, $dataSql, $params, $page, 10);

$queryParams = array_filter(['q' => $q !== '' ? $q : null]);
$baseUrl = url('admin/pending_users.php') . ($queryParams ? '?' . http_build_query($queryParams) : '');

$pageActions = '<a href="' . e(url('admin/users.php')) . '" class="btn btn-ewu-outline btn-sm">'
    . '<i class="bi bi-people me-1"></i>All Users</a>';

require dirname(__DIR__) . '/includes/header.php';
?>

<div class="card-panel mb-4">
    <div class="card-panel-body">
        <form method="get" class="row g-2 align-items-end">
            <div class="col-md-6">
                <label class="form-label">Search Pending Requests</label>
                <input type="text" name="q" class="form-control" value="<?= e($q) ?>" placeholder="EWU ID, name, email, phone">
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-ewu flex-fill">Filter</button>
                <a href="<?= e(url('admin/pending_users.php')) ?>" class="btn btn-ewu-outline">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card-panel">
    <div class="card-panel-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">
            <i class="bi bi-hourglass-split me-2 text-warning"></i>Pending Requests 
            <span class="badge bg-warning text-dark"><?= (int) $pager['total'] ?></span>
        </h5>
    </div>
    <div class="card-panel-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>User ID</th>
                        <th>EWU ID</th>
                        <th>Full Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Requested Category</th>
                        <th>Registration Date</th>
                        <th width="200" class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$pager['data']): ?>
                    <tr>
                        <td colspan="8" class="text-center text-muted py-5">
                            <i class="bi bi-check-circle fs-2 text-success d-block mb-2"></i>
                            No pending user registrations found.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($pager['data'] as $u): ?>
                        <tr>
                            <td>#<?= (int) $u['user_id'] ?></td>
                            <td><span class="badge bg-secondary"><?= e($u['ewu_id']) ?></span></td>
                            <td class="fw-semibold"><?= e($u['full_name']) ?></td>
                            <td><?= e($u['email']) ?></td>
                            <td><?= e($u['phone'] ?? '—') ?></td>
                            <td>
                                <span class="badge bg-info text-dark"><?= e($u['role']) ?></span>
                            </td>
                            <td><?= e(format_datetime($u['created_at'])) ?></td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-2">
                                    <form method="post" action="<?= e(url('admin/approve_user.php')) ?>" class="d-inline"
                                          onsubmit="return confirm('Approve user <?= e($u['full_name']) ?>?');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="user_id" value="<?= (int) $u['user_id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-success">
                                            <i class="bi bi-check-lg me-1"></i>Approve
                                        </button>
                                    </form>
                                    <form method="post" action="<?= e(url('admin/reject_user.php')) ?>" class="d-inline"
                                          onsubmit="return confirm('Reject user <?= e($u['full_name']) ?>?');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="user_id" value="<?= (int) $u['user_id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-danger">
                                            <i class="bi bi-x-lg me-1"></i>Reject
                                        </button>
                                    </form>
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
