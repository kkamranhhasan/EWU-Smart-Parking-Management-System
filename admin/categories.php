<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_login('Admin');

$pageTitle = 'Vehicle Categories';
$pageSubtitle = 'Manage vehicle types';

$categories = db()->query(
    "SELECT c.*,
            (SELECT COUNT(*) FROM vehicles v WHERE v.category_id = c.category_id) AS vehicle_count
     FROM vehicle_categories c
     ORDER BY c.category_name"
)->fetchAll();

$pageActions = '<a href="' . e(url('admin/add_category.php')) . '" class="btn btn-ewu btn-sm">'
    . '<i class="bi bi-plus-lg me-1"></i>Add Category</a>';

require dirname(__DIR__) . '/includes/header.php';
?>

<div class="card-panel">
    <div class="card-panel-header">
        <h5>Categories</h5>
    </div>
    <div class="card-panel-body p-0">
        <div class="table-responsive">
            <table class="table table-hover datatable align-middle mb-0">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Description</th>
                        <th>Vehicles</th>
                        <th>Status</th>
                        <th>Created</th>
                        <th width="140">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($categories as $c): ?>
                    <tr>
                        <td><?= (int) $c['category_id'] ?></td>
                        <td class="fw-semibold"><?= e($c['category_name']) ?></td>
                        <td><?= e($c['description'] ?? '—') ?></td>
                        <td><?= (int) $c['vehicle_count'] ?></td>
                        <td><?= status_badge($c['status']) ?></td>
                        <td><?= e(format_date($c['created_at'])) ?></td>
                        <td>
                            <div class="d-flex gap-1">
                                <a href="<?= e(url('admin/edit_category.php?id=' . $c['category_id'])) ?>" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <form method="post" action="<?= e(url('admin/delete_category.php')) ?>" class="d-inline"
                                      onsubmit="return confirm('Delete this category?');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="category_id" value="<?= (int) $c['category_id'] ?>">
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
