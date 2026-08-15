<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_login('Admin');

$pageTitle = 'Vehicles';
$pageSubtitle = 'Registered campus vehicles';

$q      = trim((string) get('q', ''));
$status = trim((string) get('status', ''));
$page   = max(1, (int) get('page', 1));

$where  = ['1=1'];
$params = [];

if ($q !== '') {
    $where[] = '(v.registration_number LIKE ? OR v.brand LIKE ? OR v.model LIKE ? OR u.full_name LIKE ? OR u.ewu_id LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like, $like, $like);
}
if ($status !== '' && in_array($status, ['Active', 'Inactive'], true)) {
    $where[] = 'v.status = ?';
    $params[] = $status;
}

$whereSql = implode(' AND ', $where);
$countSql = "SELECT COUNT(*) FROM vehicles v
             INNER JOIN users u ON u.user_id = v.user_id
             WHERE {$whereSql}";
$dataSql  = "SELECT v.vehicle_id, v.registration_number, v.brand, v.model, v.colour,
                    v.status, v.registration_date, u.full_name, u.ewu_id, c.category_name
             FROM vehicles v
             INNER JOIN users u ON u.user_id = v.user_id
             INNER JOIN vehicle_categories c ON c.category_id = v.category_id
             WHERE {$whereSql}
             ORDER BY v.vehicle_id DESC";

$pager = paginate($countSql, $dataSql, $params, $page, 10);

$queryParams = array_filter([
    'q' => $q !== '' ? $q : null,
    'status' => $status !== '' ? $status : null,
]);
$baseUrl = url('admin/vehicles.php') . ($queryParams ? '?' . http_build_query($queryParams) : '');

$pageActions = '<a href="' . e(url('admin/add_vehicle.php')) . '" class="btn btn-ewu btn-sm">'
    . '<i class="bi bi-plus-lg me-1"></i>Add Vehicle</a>';

require dirname(__DIR__) . '/includes/header.php';
?>

<div class="card-panel mb-4">
    <div class="card-panel-body">
        <form method="get" class="row g-2 align-items-end">
            <div class="col-md-6">
                <label class="form-label">Search</label>
                <input type="text" name="q" class="form-control" value="<?= e($q) ?>" placeholder="Reg. number, owner, brand...">
            </div>
            <div class="col-md-3">
                <label class="form-label">Status</label>
                <select name="status" class="form-select">
                    <option value="">All</option>
                    <option value="Active" <?= $status === 'Active' ? 'selected' : '' ?>>Active</option>
                    <option value="Inactive" <?= $status === 'Inactive' ? 'selected' : '' ?>>Inactive</option>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-ewu flex-fill">Filter</button>
                <a href="<?= e(url('admin/vehicles.php')) ?>" class="btn btn-ewu-outline">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card-panel">
    <div class="card-panel-header">
        <h5>Vehicles <span class="badge bg-secondary"><?= (int) $pager['total'] ?></span></h5>
    </div>
    <div class="card-panel-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Registration</th>
                        <th>Owner</th>
                        <th>Category</th>
                        <th>Brand / Model</th>
                        <th>Colour</th>
                        <th>Status</th>
                        <th width="140">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$pager['data']): ?>
                    <tr><td colspan="8" class="text-center text-muted py-4">No vehicles found.</td></tr>
                <?php else: ?>
                    <?php foreach ($pager['data'] as $v): ?>
                        <tr>
                            <td><?= (int) $v['vehicle_id'] ?></td>
                            <td class="fw-semibold"><?= e($v['registration_number']) ?></td>
                            <td>
                                <?= e($v['full_name']) ?><br>
                                <small class="text-muted"><?= e($v['ewu_id']) ?></small>
                            </td>
                            <td><?= e($v['category_name']) ?></td>
                            <td><?= e(trim(($v['brand'] ?? '') . ' ' . ($v['model'] ?? '')) ?: '—') ?></td>
                            <td><?= e($v['colour'] ?? '—') ?></td>
                            <td><?= status_badge($v['status']) ?></td>
                            <td>
                                <div class="d-flex gap-1">
                                    <a href="<?= e(url('admin/edit_vehicle.php?id=' . $v['vehicle_id'])) ?>" class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <form method="post" action="<?= e(url('admin/delete_vehicle.php')) ?>" class="d-inline"
                                          onsubmit="return confirm('Delete this vehicle?');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="vehicle_id" value="<?= (int) $v['vehicle_id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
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
