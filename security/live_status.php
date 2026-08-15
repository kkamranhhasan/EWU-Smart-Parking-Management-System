<?php
/**
 * Live Parking Slot Status
 * EWU Smart Parking Management System
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_login('Security');

$pageTitle = 'Live Slot Status';
$pageSubtitle = 'Real-time parking occupancy by floor';

$floorsStmt = db()->prepare(
    "SELECT floor_id, floor_name, floor_level, total_slots, status
     FROM parking_floors
     WHERE status = 'Active'
     ORDER BY floor_level ASC, floor_name ASC"
);
$floorsStmt->execute();
$floors = $floorsStmt->fetchAll();

$slotsStmt = db()->prepare(
    "SELECT s.slot_id, s.floor_id, s.slot_number, s.slot_type, s.status
     FROM parking_slots s
     INNER JOIN parking_floors f ON f.floor_id = s.floor_id
     WHERE f.status = 'Active'
     ORDER BY s.slot_number ASC"
);
$slotsStmt->execute();
$allSlots = $slotsStmt->fetchAll();

$slotsByFloor = [];
foreach ($allSlots as $slot) {
    $slotsByFloor[(int) $slot['floor_id']][] = $slot;
}

$totals = [
    'Available'    => 0,
    'Occupied'     => 0,
    'Reserved'     => 0,
    'Maintenance'  => 0,
];
foreach ($allSlots as $slot) {
    if (isset($totals[$slot['status']])) {
        $totals[$slot['status']]++;
    }
}

require dirname(__DIR__) . '/includes/header.php';
?>

<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="stat-card" style="--accent:#22c55e">
            <div class="stat-value"><?= $totals['Available'] ?></div>
            <div class="stat-label">Available</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card" style="--accent:#dc2626">
            <div class="stat-value"><?= $totals['Occupied'] ?></div>
            <div class="stat-label">Occupied</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card" style="--accent:#f59e0b">
            <div class="stat-value"><?= $totals['Reserved'] ?></div>
            <div class="stat-label">Reserved</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card" style="--accent:#64748b">
            <div class="stat-value"><?= $totals['Maintenance'] ?></div>
            <div class="stat-label">Maintenance</div>
        </div>
    </div>
</div>

<div class="d-flex flex-wrap gap-3 mb-4 small">
    <span><span class="badge bg-success">&nbsp;</span> Available</span>
    <span><span class="badge bg-danger">&nbsp;</span> Occupied</span>
    <span><span class="badge bg-warning text-dark">&nbsp;</span> Reserved</span>
    <span><span class="badge bg-secondary">&nbsp;</span> Maintenance</span>
    <a href="<?= url('security/live_status.php') ?>" class="ms-auto btn btn-sm btn-ewu-outline">
        <i class="bi bi-arrow-clockwise me-1"></i>Refresh
    </a>
</div>

<?php foreach ($floors as $floor): ?>
    <?php
    $fid = (int) $floor['floor_id'];
    $slots = $slotsByFloor[$fid] ?? [];
    $counts = ['Available' => 0, 'Occupied' => 0, 'Reserved' => 0, 'Maintenance' => 0];
    foreach ($slots as $s) {
        if (isset($counts[$s['status']])) {
            $counts[$s['status']]++;
        }
    }
    ?>
    <div class="card-panel mb-4">
        <div class="card-panel-header">
            <h5>
                <i class="bi bi-building me-2"></i><?= e($floor['floor_name']) ?>
                <span class="text-muted fw-normal small ms-2"><?= count($slots) ?> slots</span>
            </h5>
            <div class="small text-muted">
                Avail <?= $counts['Available'] ?> ·
                Occ <?= $counts['Occupied'] ?> ·
                Res <?= $counts['Reserved'] ?> ·
                Maint <?= $counts['Maintenance'] ?>
            </div>
        </div>
        <div class="card-panel-body">
            <?php if (empty($slots)): ?>
                <p class="text-muted mb-0">No slots on this floor.</p>
            <?php else: ?>
                <div class="slot-grid">
                    <?php foreach ($slots as $slot): ?>
                        <?php
                        $statusClass = strtolower($slot['status']);
                        ?>
                        <div class="slot-tile <?= e($statusClass) ?> disabled" title="<?= e($slot['status']) ?>">
                            <div class="slot-num"><?= e($slot['slot_number']) ?></div>
                            <div class="slot-type"><?= e($slot['slot_type']) ?></div>
                            <div class="small mt-1"><?= e($slot['status']) ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
<?php endforeach; ?>

<?php if (empty($floors)): ?>
    <div class="alert alert-info">No active parking floors found.</div>
<?php endif; ?>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
