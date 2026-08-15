<?php
declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$month = report_month('month', date('Y-m'));

$stmt = db()->prepare(
    "SELECT b.booking_date, b.booking_status, COUNT(*) AS cnt
     FROM bookings b
     WHERE DATE_FORMAT(b.booking_date, '%Y-%m') = ?
     GROUP BY b.booking_date, b.booking_status
     ORDER BY b.booking_date, b.booking_status"
);
$stmt->execute([$month]);
$rows = $stmt->fetchAll();

$title = 'Monthly Parking Report — ' . date('F Y', strtotime($month . '-01'));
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
            <a class="btn btn-success btn-sm" href="<?= e(url('reports/export_excel.php?report=monthly&month=' . urlencode($month))) ?>">Export Excel</a>
        </div>
    </div>
    <table class="table table-bordered table-sm">
        <thead><tr><th>Date</th><th>Status</th><th>Count</th></tr></thead>
        <tbody>
        <?php if (!$rows): ?>
            <tr><td colspan="3" class="text-center">No data.</td></tr>
        <?php else: foreach ($rows as $r): ?>
            <tr>
                <td><?= e(format_date($r['booking_date'])) ?></td>
                <td><?= e($r['booking_status']) ?></td>
                <td><?= (int) $r['cnt'] ?></td>
            </tr>
        <?php endforeach; endif; ?>
        </tbody>
    </table>
</body>
</html>
