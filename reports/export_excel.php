<?php
declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$report = trim((string) get('report', 'daily'));
$date = report_date('date', date('Y-m-d'));
$month = report_month('month', date('Y-m'));
$dateFrom = report_date('date_from', date('Y-m-01'));
$dateTo = report_date('date_to', date('Y-m-d'));

$headers = [];
$rows = [];
$filename = 'ewu_parking_report.csv';

switch ($report) {
    case 'daily':
        $filename = 'daily_report_' . $date . '.csv';
        $headers = ['Booking ID', 'User', 'EWU ID', 'Role', 'Vehicle', 'Floor', 'Slot', 'Start', 'End', 'Status'];
        $stmt = db()->prepare(
            "SELECT b.booking_id, u.full_name, u.ewu_id, u.role, v.registration_number,
                    f.floor_name, s.slot_number, b.start_time, b.end_time, b.booking_status
             FROM bookings b
             INNER JOIN users u ON u.user_id = b.user_id
             INNER JOIN vehicles v ON v.vehicle_id = b.vehicle_id
             INNER JOIN parking_slots s ON s.slot_id = b.slot_id
             INNER JOIN parking_floors f ON f.floor_id = s.floor_id
             WHERE b.booking_date = ?
             ORDER BY b.start_time"
        );
        $stmt->execute([$date]);
        foreach ($stmt->fetchAll() as $r) {
            $rows[] = [
                $r['booking_id'], $r['full_name'], $r['ewu_id'], $r['role'], $r['registration_number'],
                $r['floor_name'], $r['slot_number'], $r['start_time'], $r['end_time'], $r['booking_status'],
            ];
        }
        break;

    case 'monthly':
        $filename = 'monthly_report_' . $month . '.csv';
        $headers = ['Date', 'Status', 'Count'];
        $stmt = db()->prepare(
            "SELECT booking_date, booking_status, COUNT(*) AS cnt
             FROM bookings WHERE DATE_FORMAT(booking_date, '%Y-%m') = ?
             GROUP BY booking_date, booking_status ORDER BY booking_date"
        );
        $stmt->execute([$month]);
        foreach ($stmt->fetchAll() as $r) {
            $rows[] = [$r['booking_date'], $r['booking_status'], $r['cnt']];
        }
        break;

    case 'vehicle':
        $filename = 'vehicle_report.csv';
        $headers = ['Registration', 'Owner', 'EWU ID', 'Category', 'Brand', 'Model', 'Bookings'];
        $stmt = db()->prepare(
            "SELECT v.registration_number, u.full_name, u.ewu_id, c.category_name, v.brand, v.model,
                    COUNT(b.booking_id) AS booking_count
             FROM vehicles v
             INNER JOIN users u ON u.user_id = v.user_id
             INNER JOIN vehicle_categories c ON c.category_id = v.category_id
             LEFT JOIN bookings b ON b.vehicle_id = v.vehicle_id AND b.booking_date BETWEEN ? AND ?
             GROUP BY v.vehicle_id ORDER BY booking_count DESC"
        );
        $stmt->execute([$dateFrom, $dateTo]);
        foreach ($stmt->fetchAll() as $r) {
            $rows[] = [
                $r['registration_number'], $r['full_name'], $r['ewu_id'], $r['category_name'],
                $r['brand'], $r['model'], $r['booking_count'],
            ];
        }
        break;

    case 'student':
    case 'faculty':
        $role = $report === 'student' ? 'Student' : 'Faculty';
        $filename = $report . '_report.csv';
        $headers = ['EWU ID', 'Name', 'Email', 'Bookings', 'Completed', 'Cancelled'];
        $stmt = db()->prepare(
            "SELECT u.ewu_id, u.full_name, u.email,
                    COUNT(b.booking_id) AS booking_count,
                    SUM(b.booking_status = 'Completed') AS completed_count,
                    SUM(b.booking_status = 'Cancelled') AS cancelled_count
             FROM users u
             LEFT JOIN bookings b ON b.user_id = u.user_id AND b.booking_date BETWEEN ? AND ?
             WHERE u.role = ?
             GROUP BY u.user_id ORDER BY booking_count DESC"
        );
        $stmt->execute([$dateFrom, $dateTo, $role]);
        foreach ($stmt->fetchAll() as $r) {
            $rows[] = [
                $r['ewu_id'], $r['full_name'], $r['email'],
                $r['booking_count'], $r['completed_count'], $r['cancelled_count'],
            ];
        }
        break;

    case 'usage':
        $filename = 'usage_report.csv';
        $headers = ['Floor', 'Slot', 'Type', 'Bookings', 'Used'];
        $stmt = db()->prepare(
            "SELECT f.floor_name, s.slot_number, s.slot_type,
                    COUNT(b.booking_id) AS booking_count,
                    SUM(b.booking_status IN ('Approved','Checked In','Completed')) AS used_count
             FROM parking_slots s
             INNER JOIN parking_floors f ON f.floor_id = s.floor_id
             LEFT JOIN bookings b ON b.slot_id = s.slot_id AND b.booking_date BETWEEN ? AND ?
             GROUP BY s.slot_id ORDER BY booking_count DESC"
        );
        $stmt->execute([$dateFrom, $dateTo]);
        foreach ($stmt->fetchAll() as $r) {
            $rows[] = [
                $r['floor_name'], $r['slot_number'], $r['slot_type'],
                $r['booking_count'], $r['used_count'],
            ];
        }
        break;

    default:
        set_flash('danger', 'Unknown report type.');
        redirect(url('admin/reports.php'));
}

export_csv($filename, $headers, $rows);
