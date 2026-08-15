<?php
declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$date = report_date('date', date('Y-m-d'));

$stmt = db()->prepare(
    "SELECT b.booking_id, u.full_name, u.ewu_id, u.role, v.registration_number,
            f.floor_name, s.slot_number, b.start_time, b.end_time, b.booking_status
     FROM bookings b
     INNER JOIN users u ON u.user_id = b.user_id
     INNER JOIN vehicles v ON v.vehicle_id = b.vehicle_id
     INNER JOIN parking_slots s ON s.slot_id = b.slot_id
     INNER JOIN parking_floors f ON f.floor_id = s.floor_id
     WHERE b.booking_date = ?
     ORDER BY b.start_time, b.booking_id"
);
$stmt->execute([$date]);
$rows = $stmt->fetchAll();

$title = 'Daily Parking Report — ' . format_date($date);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?= e($title) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { padding: 1.5rem; font-size: 0.9rem; }
        @media print { .no-print { display: none !important; } }
        thead th { background: #0a2540; color: #fff; }
    </style>
</head>
<body>
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h3 class="mb-0"><?= e($title) ?></h3>
            <small class="text-muted"><?= e(APP_FULL_NAME) ?></small>
        </div>
        <div class="no-print d-flex gap-2">
            <button class="btn btn-primary btn-sm" onclick="window.print()">Print</button>
            <a class="btn btn-success btn-sm" href="<?= e(url('reports/export_excel.php?report=daily&date=' . urlencode($date))) ?>">Export Excel</a>
        </div>
    </div>
    <table class="table table-bordered table-sm">
        <thead>
            <tr><th>#</th><th>User</th><th>Role</th><th>Vehicle</th><th>Slot</th><th>Time</th><th>Status</th></tr>
        </thead>
        <tbody>
        <?php if (!$rows): ?>
            <tr><td colspan="7" class="text-center">No bookings.</td></tr>
        <?php else: foreach ($rows as $r): ?>
            <tr>
                <td><?= (int) $r['booking_id'] ?></td>
                <td><?= e($r['full_name']) ?> (<?= e($r['ewu_id']) ?>)</td>
                <td><?= e($r['role']) ?></td>
                <td><?= e($r['registration_number']) ?></td>
                <td><?= e($r['floor_name']) ?> / <?= e($r['slot_number']) ?></td>
                <td><?= e(format_time($r['start_time'])) ?>–<?= e(format_time($r['end_time'])) ?></td>
                <td><?= e($r['booking_status']) ?></td>
            </tr>
        <?php endforeach; endif; ?>
        </tbody>
    </table>
</body>
</html>
