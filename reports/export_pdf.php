<?php
/**
 * Printable HTML Report (browser Print → PDF)
 * EWU Smart Parking Management System
 *
 * GET type=daily|monthly|vehicle|student|faculty|usage + filters
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_login('Admin');

$type = strtolower(trim((string) get('type', 'daily')));
$allowed = ['daily', 'monthly', 'vehicle', 'student', 'faculty', 'usage'];
if (!in_array($type, $allowed, true)) {
    set_flash('danger', 'Invalid report type.');
    redirect(url('reports/daily.php'));
}

$titleMap = [
    'daily'   => 'Daily Report',
    'monthly' => 'Monthly Report',
    'vehicle' => 'Vehicle Report',
    'student' => 'Student Report',
    'faculty' => 'Faculty Report',
    'usage'   => 'Usage Report',
];
$reportTitle = $titleMap[$type];
$generatedAt = date('d M Y, h:i A');

/**
 * @return array{subtitle:string, headers:list<string>, rows:list<list<string>>, summary?:list<array{label:string,value:string}>}
 */
function build_report_data(string $type): array
{
    switch ($type) {
        case 'daily':
            $date = trim((string) get('date', date('Y-m-d')));
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                $date = date('Y-m-d');
            }
            $stmt = db()->prepare(
                "SELECT b.booking_id, u.full_name, v.registration_number, s.slot_number,
                        b.start_time, b.end_time, b.booking_status
                 FROM bookings b
                 INNER JOIN users u ON u.user_id = b.user_id
                 INNER JOIN vehicles v ON v.vehicle_id = b.vehicle_id
                 INNER JOIN parking_slots s ON s.slot_id = b.slot_id
                 WHERE b.booking_date = ?
                 ORDER BY b.start_time"
            );
            $stmt->execute([$date]);
            $rows = [];
            foreach ($stmt->fetchAll() as $r) {
                $rows[] = [
                    '#' . $r['booking_id'],
                    $r['full_name'],
                    $r['registration_number'],
                    $r['slot_number'],
                    format_time($r['start_time']) . '–' . format_time($r['end_time']),
                    $r['booking_status'],
                ];
            }
            $entryStmt = db()->prepare(
                "SELECT COUNT(*) FROM entry_exit_logs WHERE entry_time IS NOT NULL AND DATE(entry_time) = ?"
            );
            $entryStmt->execute([$date]);
            $entries = (int) $entryStmt->fetchColumn();
            return [
                'subtitle' => 'Date: ' . format_date($date),
                'headers'  => ['Booking', 'User', 'Vehicle', 'Slot', 'Time', 'Status'],
                'rows'     => $rows,
                'summary'  => [
                    ['label' => 'Total Bookings', 'value' => (string) count($rows)],
                    ['label' => 'Entries', 'value' => (string) $entries],
                ],
            ];

        case 'monthly':
            $year  = (int) get('year', (int) date('Y'));
            $month = (int) get('month', (int) date('n'));
            if ($month < 1 || $month > 12) {
                $month = (int) date('n');
            }
            $stmt = db()->prepare(
                "SELECT booking_status, COUNT(*) AS cnt
                 FROM bookings
                 WHERE YEAR(booking_date) = ? AND MONTH(booking_date) = ?
                 GROUP BY booking_status ORDER BY booking_status"
            );
            $stmt->execute([$year, $month]);
            $rows = [];
            $total = 0;
            foreach ($stmt->fetchAll() as $r) {
                $rows[] = [$r['booking_status'], (string) (int) $r['cnt']];
                $total += (int) $r['cnt'];
            }
            $ent = db()->prepare(
                "SELECT COUNT(*) FROM entry_exit_logs
                 WHERE entry_time IS NOT NULL AND YEAR(entry_time)=? AND MONTH(entry_time)=?"
            );
            $ent->execute([$year, $month]);
            $uniq = db()->prepare(
                "SELECT COUNT(DISTINCT vehicle_id) FROM bookings
                 WHERE YEAR(booking_date)=? AND MONTH(booking_date)=?"
            );
            $uniq->execute([$year, $month]);
            return [
                'subtitle' => date('F Y', mktime(0, 0, 0, $month, 1, $year)),
                'headers'  => ['Status', 'Count'],
                'rows'     => $rows,
                'summary'  => [
                    ['label' => 'Total Bookings', 'value' => (string) $total],
                    ['label' => 'Entries', 'value' => (string) (int) $ent->fetchColumn()],
                    ['label' => 'Unique Vehicles', 'value' => (string) (int) $uniq->fetchColumn()],
                ],
            ];

        case 'vehicle':
            $reg = trim((string) get('reg', ''));
            $sql = "SELECT v.registration_number, CONCAT(COALESCE(v.brand,''),' ',COALESCE(v.model,'')) AS vehicle,
                           u.full_name, COUNT(b.booking_id) AS total
                    FROM vehicles v
                    INNER JOIN users u ON u.user_id = v.user_id
                    LEFT JOIN bookings b ON b.vehicle_id = v.vehicle_id
                    WHERE 1=1";
            $params = [];
            if ($reg !== '') {
                $sql .= ' AND v.registration_number LIKE ?';
                $params[] = '%' . $reg . '%';
            }
            $sql .= ' GROUP BY v.vehicle_id, v.registration_number, v.brand, v.model, u.full_name
                      ORDER BY total DESC';
            $stmt = db()->prepare($sql);
            $stmt->execute($params);
            $rows = [];
            foreach ($stmt->fetchAll() as $r) {
                $rows[] = [$r['registration_number'], trim($r['vehicle']), $r['full_name'], (string) (int) $r['total']];
            }
            return [
                'subtitle' => $reg !== '' ? 'Filter: ' . $reg : 'All vehicles',
                'headers'  => ['Registration', 'Vehicle', 'Owner', 'Bookings'],
                'rows'     => $rows,
            ];

        case 'student':
        case 'faculty':
            $role = $type === 'student' ? 'Student' : 'Faculty';
            $stmt = db()->prepare(
                "SELECT u.ewu_id, u.full_name, u.email,
                        COUNT(DISTINCT v.vehicle_id) AS vehicles,
                        COUNT(DISTINCT b.booking_id) AS bookings
                 FROM users u
                 LEFT JOIN vehicles v ON v.user_id = u.user_id
                 LEFT JOIN bookings b ON b.user_id = u.user_id
                 WHERE u.role = ?
                 GROUP BY u.user_id, u.ewu_id, u.full_name, u.email
                 ORDER BY bookings DESC, u.full_name"
            );
            $stmt->execute([$role]);
            $rows = [];
            foreach ($stmt->fetchAll() as $r) {
                $rows[] = [
                    $r['ewu_id'], $r['full_name'], $r['email'],
                    (string) (int) $r['vehicles'], (string) (int) $r['bookings'],
                ];
            }
            return [
                'subtitle' => $role . ' users',
                'headers'  => ['EWU ID', 'Name', 'Email', 'Vehicles', 'Bookings'],
                'rows'     => $rows,
            ];

        case 'usage':
            $dateFrom = trim((string) get('date_from', date('Y-m-01')));
            $dateTo   = trim((string) get('date_to', date('Y-m-d')));
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
                $dateFrom = date('Y-m-01');
            }
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
                $dateTo = date('Y-m-d');
            }
            $stmt = db()->prepare(
                "SELECT f.floor_name,
                        COUNT(DISTINCT s.slot_id) AS total_slots,
                        COUNT(b.booking_id) AS booking_count,
                        COUNT(DISTINCT CASE WHEN b.booking_id IS NOT NULL THEN b.slot_id END) AS slots_used
                 FROM parking_floors f
                 LEFT JOIN parking_slots s ON s.floor_id = f.floor_id
                 LEFT JOIN bookings b ON b.slot_id = s.slot_id
                      AND b.booking_date BETWEEN ? AND ?
                      AND b.booking_status <> 'Cancelled'
                 WHERE f.status = 'Active'
                 GROUP BY f.floor_id, f.floor_name, f.floor_level
                 ORDER BY f.floor_level"
            );
            $stmt->execute([$dateFrom, $dateTo]);
            $rows = [];
            foreach ($stmt->fetchAll() as $r) {
                $rows[] = [
                    $r['floor_name'],
                    (string) (int) $r['total_slots'],
                    (string) (int) $r['booking_count'],
                    (string) (int) $r['slots_used'],
                ];
            }
            return [
                'subtitle' => format_date($dateFrom) . ' – ' . format_date($dateTo),
                'headers'  => ['Floor', 'Slots', 'Bookings', 'Slots Used'],
                'rows'     => $rows,
            ];
    }

    return ['subtitle' => '', 'headers' => [], 'rows' => []];
}

$data = build_report_data($type);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($reportTitle) ?> | EWU Smart Parking Report</title>
    <style>
        :root { --navy: #0a2540; --mid: #123a63; --muted: #64748b; }
        * { box-sizing: border-box; }
        body { font-family: Georgia, "Times New Roman", serif; color: #1e293b; margin: 0; padding: 24px; background: #fff; }
        .toolbar { margin-bottom: 1.5rem; display: flex; gap: 0.75rem; flex-wrap: wrap; }
        .toolbar button, .toolbar a {
            font-family: system-ui, sans-serif; font-size: 0.9rem; padding: 0.5rem 1rem;
            border-radius: 6px; border: 1px solid var(--mid); background: var(--mid); color: #fff;
            text-decoration: none; cursor: pointer;
        }
        .toolbar a.secondary { background: #fff; color: var(--mid); }
        .report-header {
            border-bottom: 3px solid var(--navy); padding-bottom: 1rem; margin-bottom: 1.25rem;
            text-align: center;
        }
        .report-header h1 {
            margin: 0 0 0.35rem; font-size: 1.75rem; color: var(--navy);
            letter-spacing: 0.02em;
        }
        .report-header .uni { color: var(--muted); font-size: 0.95rem; margin: 0; }
        .report-header h2 { margin: 0.75rem 0 0.25rem; font-size: 1.25rem; color: var(--mid); }
        .meta { color: var(--muted); font-size: 0.85rem; margin: 0; }
        .summary { display: flex; gap: 1.5rem; flex-wrap: wrap; margin: 1rem 0 1.5rem; font-family: system-ui, sans-serif; }
        .summary div { border: 1px solid #e2e8f0; padding: 0.65rem 1rem; border-radius: 6px; min-width: 140px; }
        .summary strong { display: block; font-size: 1.25rem; color: var(--navy); }
        .summary span { font-size: 0.8rem; color: var(--muted); }
        table { width: 100%; border-collapse: collapse; font-family: system-ui, sans-serif; font-size: 0.88rem; }
        th, td { border: 1px solid #cbd5e1; padding: 0.45rem 0.6rem; text-align: left; }
        th { background: var(--navy); color: #fff; font-weight: 600; }
        tr:nth-child(even) td { background: #f8fafc; }
        .footer { margin-top: 2rem; padding-top: 0.75rem; border-top: 1px solid #e2e8f0;
                  font-size: 0.8rem; color: var(--muted); text-align: center; font-family: system-ui, sans-serif; }
        @media print {
            .toolbar { display: none !important; }
            body { padding: 0; }
            th { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <button type="button" onclick="window.print()">Print / Save as PDF</button>
        <a class="secondary" href="<?= e(url('reports/' . ($type === 'usage' ? 'usage' : $type) . '.php')) ?>">Back to Report</a>
    </div>

    <header class="report-header">
        <h1>EWU Smart Parking Report</h1>
        <p class="uni">East West University · CSE302 Database Systems</p>
        <h2><?= e($reportTitle) ?></h2>
        <p class="meta"><?= e($data['subtitle']) ?> · Generated <?= e($generatedAt) ?></p>
    </header>

    <?php if (!empty($data['summary'])): ?>
        <div class="summary">
            <?php foreach ($data['summary'] as $s): ?>
                <div>
                    <strong><?= e($s['value']) ?></strong>
                    <span><?= e($s['label']) ?></span>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <table>
        <thead>
        <tr>
            <?php foreach ($data['headers'] as $h): ?>
                <th><?= e($h) ?></th>
            <?php endforeach; ?>
        </tr>
        </thead>
        <tbody>
        <?php if (empty($data['rows'])): ?>
            <tr>
                <td colspan="<?= max(1, count($data['headers'])) ?>" style="text-align:center;color:#64748b;">
                    No records found.
                </td>
            </tr>
        <?php else: ?>
            <?php foreach ($data['rows'] as $row): ?>
                <tr>
                    <?php foreach ($row as $cell): ?>
                        <td><?= e((string) $cell) ?></td>
                    <?php endforeach; ?>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>

    <div class="footer">
        EWU Smart Parking Management System · Confidential · For administrative use only
    </div>
</body>
</html>
