<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_login('Admin');

$pageTitle = 'Parking Floors';
$pageSubtitle = 'Campus parking levels';

$floors = db()->query(
    "SELECT f.*,
            (SELECT COUNT(*) FROM parking_slots s WHERE s.floor_id = f.floor_id) AS slot_count,
            (SELECT COUNT(*) FROM parking_slots s WHERE s.floor_id = f.floor_id AND s.status = 'Available') AS available_count
     FROM parking_floors f
     ORDER BY f.floor_level, f.floor_name"
)->fetchAll();

$pageActions = '<a href="' . e(url('admin/add_floor.php')) . '" class="btn btn-ewu btn-sm">'
    . '<i class="bi bi-plus-lg me-1"></i>Add Floor</a>';

require dirname(__DIR__) . '/includes/header.php';
?>

<div class="card-panel">
    <div class="card-panel-header"><h5>Floors</h5></div>
    <div class="card-panel-body p-0">
        <div class="table-responsive">
            <table class="table table-hover datatable align-middle mb-0">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Level</th>
                        <th>Slots</th>
                        <th>Available</th>
                        <th>Description</th>
                        <th>Status</th>
                        <th width="140">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($floors as $f): ?>
                    <tr>
                        <td><?= (int) $f['floor_id'] ?></td>
                        <td class="fw-semibold"><?= e($f['floor_name']) ?></td>
                        <td><?= (int) $f['floor_level'] ?></td>
                        <td><?= (int) $f['slot_count'] ?></td>
                        <td><?= (int) $f['available_count'] ?></td>
                        <td><?= e($f['description'] ?? '—') ?></td>
                        <td><?= status_badge($f['status']) ?></td>
                        <td>
                            <div class="d-flex gap-1">
                                <a href="<?= e(url('admin/edit_floor.php?id=' . $f['floor_id'])) ?>" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <form method="post" action="<?= e(url('admin/delete_floor.php')) ?>" class="d-inline"
                                      onsubmit="return confirm('Delete this floor?');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="floor_id" value="<?= (int) $f['floor_id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
