<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_login('Admin');

$pageTitle = 'Add Slot';
$errors = [];
$form = [
    'floor_id' => '',
    'slot_number' => '',
    'slot_type' => 'Car',
    'status' => 'Available',
];

$floors = db()->query(
    "SELECT floor_id, floor_name FROM parking_floors WHERE status = 'Active' ORDER BY floor_level"
)->fetchAll();

if (is_post()) {
    require_csrf();
    $form['floor_id'] = (string) post('floor_id', '');
    $form['slot_number'] = trim((string) post('slot_number', ''));
    $form['slot_type'] = (string) post('slot_type', 'Car');
    $form['status'] = (string) post('status', 'Available');

    $floorId = (int) $form['floor_id'];

    if ($floorId <= 0) {
        $errors[] = 'Please select a floor.';
    }
    if ($form['slot_number'] === '') {
        $errors[] = 'Slot number is required.';
    }
    if (!in_array($form['slot_type'], ['Car', 'Motorcycle', 'Bicycle', 'Reserved', 'VIP'], true)) {
        $errors[] = 'Invalid slot type.';
    }
    if (!in_array($form['status'], ['Available', 'Occupied', 'Reserved', 'Maintenance'], true)) {
        $errors[] = 'Invalid status.';
    }

    if (!$errors) {
        $chk = db()->prepare(
            'SELECT slot_id FROM parking_slots WHERE floor_id = ? AND slot_number = ? LIMIT 1'
        );
        $chk->execute([$floorId, $form['slot_number']]);
        if ($chk->fetch()) {
            $errors[] = 'Slot number already exists on this floor.';
        }
    }

    if (!$errors) {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO parking_slots (floor_id, slot_number, slot_type, status) VALUES (?, ?, ?, ?)'
            );
            $stmt->execute([$floorId, $form['slot_number'], $form['slot_type'], $form['status']]);

            $upd = $pdo->prepare(
                'UPDATE parking_floors SET total_slots = (
                    SELECT COUNT(*) FROM parking_slots WHERE floor_id = ?
                 ) WHERE floor_id = ?'
            );
            $upd->execute([$floorId, $floorId]);

            $pdo->commit();
            set_flash('success', 'Slot created.');
            redirect(url('admin/slots.php'));
        } catch (PDOException $e) {
            $pdo->rollBack();
            $errors[] = 'Failed to create slot.';
        }
    }
}

$pageActions = '<a href="' . e(url('admin/slots.php')) . '" class="btn btn-ewu-outline btn-sm">'
    . '<i class="bi bi-arrow-left me-1"></i>Back</a>';

require dirname(__DIR__) . '/includes/header.php';
?>

<div class="card-panel" style="max-width:640px">
    <div class="card-panel-header"><h5>New Parking Slot</h5></div>
    <div class="card-panel-body">
        <?php if ($errors): ?>
            <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
        <?php endif; ?>
        <form method="post" class="needs-validation" novalidate>
            <?= csrf_field() ?>
            <div class="mb-3">
                <label class="form-label">Floor <span class="text-danger">*</span></label>
                <select name="floor_id" class="form-select" required>
                    <option value="">Select floor</option>
                    <?php foreach ($floors as $f): ?>
                        <option value="<?= (int) $f['floor_id'] ?>" <?= (string) $f['floor_id'] === $form['floor_id'] ? 'selected' : '' ?>>
                            <?= e($f['floor_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label">Slot Number <span class="text-danger">*</span></label>
                <input type="text" name="slot_number" class="form-control" required value="<?= e($form['slot_number']) ?>" placeholder="e.g. G-11">
            </div>
            <div class="mb-3">
                <label class="form-label">Slot Type</label>
                <select name="slot_type" class="form-select">
                    <?php foreach (['Car', 'Motorcycle', 'Bicycle', 'Reserved', 'VIP'] as $t): ?>
                        <option value="<?= e($t) ?>" <?= $form['slot_type'] === $t ? 'selected' : '' ?>><?= e($t) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label">Status</label>
                <select name="status" class="form-select">
                    <?php foreach (['Available', 'Occupied', 'Reserved', 'Maintenance'] as $s): ?>
                        <option value="<?= e($s) ?>" <?= $form['status'] === $s ? 'selected' : '' ?>><?= e($s) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="btn btn-ewu"><i class="bi bi-save me-1"></i>Create Slot</button>
        </form>
    </div>
</div>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
