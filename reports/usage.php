<?php
declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$dateFrom = report_date('date_from', date('Y-m-01'));
$dateTo = report_date('date_to', date('Y-m-d'));

$stmt = db()->prepare(
    "SELECT f.floor_name, s.slot_number, s.slot_type,
            COUNT(b.booking_id) AS booking_count,
            SUM(b.booking_status IN ('Approved','Checked In','Completed')) AS used_count
     FROM parking_slots s
     INNER JOIN parking_floors f ON f.floor_id = s.floor_id
     LEFT JOIN bookings b ON b.slot_id = s.slot_id AND b.booking_date BETWEEN ? AND ?
     GROUP BY s.slot_id
     ORDER BY booking_count DESC, f.floor_level, s.slot_number"
);
$stmt->execute([$dateFrom, $dateTo]);
$rows = $stmt->fetchAll();

$title = 'Parking Usage Report — ' . format_date($dateFrom) . ' to ' . format_date($dateTo);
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
            <a class="btn btn-success btn-sm" href="<?= e(url('reports/export_excel.php?report=usage&date_from=' . urlencode($dateFrom) . '&date_to=' . urlencode($dateTo))) ?>">Export Excel</a>
        </div>
    </div>
    <table class="table table-bordered table-sm">
        <thead><tr><th>Floor</th><th>Slot</th><th>Type</th><th>Bookings</th><th>Used</th></tr></thead>
        <tbody>
        <?php if (!$rows): ?>
            <tr><td colspan="5" class="text-center">No data.</td></tr>
        <?php else: foreach ($rows as $r): ?>
            <tr>
                <td><?= e($r['floor_name']) ?></td>
                <td><?= e($r['slot_number']) ?></td>
                <td><?= e($r['slot_type']) ?></td>
                <td><?= (int) $r['booking_count'] ?></td>
                <td><?= (int) $r['used_count'] ?></td>
            </tr>
        <?php endforeach; endif; ?>
        </tbody>
    </table>
</body>
</html>
