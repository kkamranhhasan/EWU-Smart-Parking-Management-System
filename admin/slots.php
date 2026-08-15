<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_login('Admin');

$pageTitle = 'Parking Slots';
$pageSubtitle = 'Manage individual parking spaces';

$floorId  = (int) get('floor_id', 0);
$status   = trim((string) get('status', ''));
$slotType = trim((string) get('slot_type', ''));
$page     = max(1, (int) get('page', 1));

$floors = db()->query('SELECT floor_id, floor_name FROM parking_floors ORDER BY floor_level')->fetchAll();

$where = ['1=1'];
$params = [];

if ($floorId > 0) {
    $where[] = 's.floor_id = ?';
    $params[] = $floorId;
}
if ($status !== '' && in_array($status, ['Available', 'Occupied', 'Reserved', 'Maintenance'], true)) {
    $where[] = 's.status = ?';
    $params[] = $status;
}
if ($slotType !== '' && in_array($slotType, ['Car', 'Motorcycle', 'Bicycle', 'Reserved', 'VIP'], true)) {
    $where[] = 's.slot_type = ?';
    $params[] = $slotType;
}

$whereSql = implode(' AND ', $where);
$countSql = "SELECT COUNT(*) FROM parking_slots s WHERE {$whereSql}";
$dataSql  = "SELECT s.slot_id, s.slot_number, s.slot_type, s.status, f.floor_name, f.floor_id
             FROM parking_slots s
             INNER JOIN parking_floors f ON f.floor_id = s.floor_id
             WHERE {$whereSql}
             ORDER BY f.floor_level, s.slot_number";

$pager = paginate($countSql, $dataSql, $params, $page, 15);

$queryParams = array_filter([
    'floor_id' => $floorId > 0 ? $floorId : null,
    'status' => $status !== '' ? $status : null,
    'slot_type' => $slotType !== '' ? $slotType : null,
]);
$baseUrl = url('admin/slots.php') . ($queryParams ? '?' . http_build_query($queryParams) : '');

$pageActions = '<a href="' . e(url('admin/add_slot.php')) . '" class="btn btn-ewu btn-sm">'
    . '<i class="bi bi-plus-lg me-1"></i>Add Slot</a>';

require dirname(__DIR__) . '/includes/header.php';
?>

<div class="card-panel mb-4">
    <div class="card-panel-body">
        <form method="get" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label">Floor</label>
                <select name="floor_id" class="form-select">
                    <option value="">All floors</option>
                    <?php foreach ($floors as $f): ?>
                        <option value="<?= (int) $f['floor_id'] ?>" <?= $floorId === (int) $f['floor_id'] ? 'selected' : '' ?>>
                            <?= e($f['floor_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Type</label>
                <select name="slot_type" class="form-select">
                    <option value="">All types</option>
                    <?php foreach (['Car', 'Motorcycle', 'Bicycle', 'Reserved', 'VIP'] as $t): ?>
                        <option value="<?= e($t) ?>" <?= $slotType === $t ? 'selected' : '' ?>><?= e($t) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Status</label>
                <select name="status" class="form-select">
                    <option value="">All statuses</option>
                    <?php foreach (['Available', 'Occupied', 'Reserved', 'Maintenance'] as $s): ?>
                        <option value="<?= e($s) ?>" <?= $status === $s ? 'selected' : '' ?>><?= e($s) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-ewu flex-fill">Filter</button>
                <a href="<?= e(url('admin/slots.php')) ?>" class="btn btn-ewu-outline">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card-panel">
    <div class="card-panel-header">
        <h5>Slots <span class="badge bg-secondary"><?= (int) $pager['total'] ?></span></h5>
    </div>
    <div class="card-panel-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Floor</th>
                        <th>Slot No.</th>
                        <th>Type</th>
                        <th>Status</th>
                        <th width="140">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$pager['data']): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">No slots found.</td></tr>
                <?php else: ?>
                    <?php foreach ($pager['data'] as $s): ?>
                        <tr>
                            <td><?= (int) $s['slot_id'] ?></td>
                            <td><?= e($s['floor_name']) ?></td>
                            <td class="fw-semibold"><?= e($s['slot_number']) ?></td>
                            <td><?= e($s['slot_type']) ?></td>
                            <td><?= status_badge($s['status']) ?></td>
                            <td>
                                <div class="d-flex gap-1">
                                    <a href="<?= e(url('admin/edit_slot.php?id=' . $s['slot_id'])) ?>" class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <form method="post" action="<?= e(url('admin/delete_slot.php')) ?>" class="d-inline"
                                          onsubmit="return confirm('Delete this slot?');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="slot_id" value="<?= (int) $s['slot_id'] ?>">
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
