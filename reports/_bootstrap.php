<?php
declare(strict_types=1);

/**
 * Shared report bootstrap — Admin only.
 */
require_once dirname(__DIR__) . '/includes/auth.php';
require_login('Admin');

function report_date(string $key, string $default): string
{
    $val = trim((string) get($key, $default));
    return preg_match('/^\d{4}-\d{2}-\d{2}$/', $val) ? $val : $default;
}

function report_month(string $key, string $default): string
{
    $val = trim((string) get($key, $default));
    return preg_match('/^\d{4}-\d{2}$/', $val) ? $val : $default;
}

/**
 * Output CSV download (Excel-compatible).
 * @param list<string> $headers
 * @param list<list<mixed>> $rows
 */
function export_csv(string $filename, array $headers, array $rows): void
{
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');

    $out = fopen('php://output', 'w');
    fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));
    fputcsv($out, $headers);
    foreach ($rows as $row) {
        fputcsv($out, $row);
    }
    fclose($out);
    exit;
}
