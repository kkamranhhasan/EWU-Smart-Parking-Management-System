<?php
/**
 * Global Helper Functions
 * EWU Smart Parking Management System
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';

/**
 * Escape output for HTML (XSS prevention).
 */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Redirect and exit.
 */
function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

/**
 * Flash message helpers.
 */
function set_flash(string $type, string $message): void
{
    if (session_status() !== PHP_SESSION_ACTIVE && !headers_sent()) {
        if (function_exists('init_session')) {
            init_session();
        } else {
            @session_start();
        }
    }
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array
{
    if (session_status() !== PHP_SESSION_ACTIVE && !headers_sent()) {
        if (function_exists('init_session')) {
            init_session();
        } else {
            @session_start();
        }
    }
    if (!isset($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function render_flash(): void
{
    $flash = get_flash();
    if (!$flash) {
        return;
    }
    $type = e($flash['type']);
    $msg  = e($flash['message']);
    $iconMap = [
        'success' => 'bi-check-circle-fill',
        'danger'  => 'bi-exclamation-triangle-fill',
        'warning' => 'bi-exclamation-circle-fill',
    ];
    $icon = $iconMap[$flash['type']] ?? 'bi-info-circle-fill';
    echo "<div class=\"alert alert-{$type} alert-dismissible fade show d-flex align-items-center\" role=\"alert\">
            <i class=\"bi {$icon} me-2\"></i>
            <div>{$msg}</div>
            <button type=\"button\" class=\"btn-close\" data-bs-dismiss=\"alert\"></button>
          </div>";
}

/**
 * CSRF token generation & validation.
 */
function csrf_token(): string
{
    if (session_status() !== PHP_SESSION_ACTIVE && function_exists('init_session')) {
        init_session();
    }
    if (empty($_SESSION[CSRF_TOKEN_NAME])) {
        $_SESSION[CSRF_TOKEN_NAME] = bin2hex(random_bytes(32));
    }
    return $_SESSION[CSRF_TOKEN_NAME];
}

function csrf_field(): string
{
    return '<input type="hidden" name="' . CSRF_TOKEN_NAME . '" value="' . e(csrf_token()) . '">';
}

function verify_csrf(?string $token = null): bool
{
    if (session_status() !== PHP_SESSION_ACTIVE && function_exists('init_session')) {
        init_session();
    }
    $rawToken = $token ?? ($_POST[CSRF_TOKEN_NAME] ?? $_GET[CSRF_TOKEN_NAME] ?? '');
    if (!is_string($rawToken) || $rawToken === '' || empty($_SESSION[CSRF_TOKEN_NAME])) {
        return false;
    }
    return hash_equals((string) $_SESSION[CSRF_TOKEN_NAME], $rawToken);
}

function require_csrf(): void
{
    if (!verify_csrf()) {
        set_flash('danger', 'Invalid security token. Please try again.');
        redirect($_SERVER['HTTP_REFERER'] ?? BASE_URL . '/auth/login.php');
    }
}

/**
 * URL helper.
 */
function url(string $path = ''): string
{
    return rtrim(BASE_URL, '/') . '/' . ltrim($path, '/');
}

/**
 * Asset URL helper.
 */
function asset(string $path): string
{
    return url('assets/' . ltrim($path, '/'));
}

/**
 * Format datetime for display.
 */
function format_datetime(?string $dt, string $format = 'd M Y, h:i A'): string
{
    if (!$dt) {
        return '—';
    }
    return date($format, strtotime($dt));
}

function format_date(?string $d): string
{
    return format_datetime($d, 'd M Y');
}

function format_time(?string $t): string
{
    if (!$t) {
        return '—';
    }
    return date('h:i A', strtotime($t));
}

/**
 * Booking status badge HTML.
 */
function status_badge(string $status): string
{
    $map = [
        'Pending'      => 'warning',
        'Approved'     => 'success',
        'Checked In'   => 'info',
        'Completed'    => 'secondary',
        'Cancelled'    => 'danger',
        'Available'    => 'success',
        'Occupied'     => 'danger',
        'Reserved'     => 'warning',
        'Maintenance'  => 'dark',
        'Active'       => 'success',
        'Inactive'     => 'secondary',
    ];
    $color = $map[$status] ?? 'primary';
    return '<span class="badge bg-' . $color . '">' . e($status) . '</span>';
}

/**
 * Role dashboard path.
 */
function role_dashboard(string $role): string
{
    $dashboards = [
        'Admin'    => url('admin/dashboard.php'),
        'Student'  => url('student/dashboard.php'),
        'Faculty'  => url('faculty/dashboard.php'),
        'Security' => url('security/dashboard.php'),
    ];
    return $dashboards[$role] ?? url('auth/login.php');
}

/**
 * Add parking history record.
 */
function add_history(
    int $bookingId,
    int $userId,
    int $vehicleId,
    int $slotId,
    string $action,
    ?int $actionBy = null,
    ?string $details = null
): void {
    $stmt = db()->prepare(
        'INSERT INTO parking_history
         (booking_id, user_id, vehicle_id, slot_id, action, action_by, details)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([$bookingId, $userId, $vehicleId, $slotId, $action, $actionBy, $details]);
}

/**
 * Check booking time overlap for a slot.
 * Returns true if conflict exists.
 */
function has_booking_conflict(
    int $slotId,
    string $date,
    string $startTime,
    string $endTime,
    ?int $excludeBookingId = null
): bool {
    $sql = 'SELECT COUNT(*) FROM bookings
            WHERE slot_id = ?
              AND booking_date = ?
              AND booking_status IN (\'Pending\', \'Approved\', \'Checked In\')
              AND start_time < ?
              AND end_time > ?';
    $params = [$slotId, $date, $endTime, $startTime];

    if ($excludeBookingId !== null) {
        $sql .= ' AND booking_id <> ?';
        $params[] = $excludeBookingId;
    }

    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return (int) $stmt->fetchColumn() > 0;
}

/**
 * Get available slots for date/time (optional floor & type filter).
 */
function get_available_slots(
    string $date,
    string $startTime,
    string $endTime,
    ?int $floorId = null,
    ?string $slotType = null,
    ?string $userRole = null
): array {
    $sql = 'SELECT s.slot_id, s.slot_number, s.slot_type, s.status,
                   f.floor_name, f.floor_id
            FROM parking_slots s
            INNER JOIN parking_floors f ON f.floor_id = s.floor_id
            WHERE s.status = \'Available\'
              AND s.slot_type != \'Reserved\'
              AND f.status = \'Active\'
              AND s.slot_id NOT IN (
                  SELECT b.slot_id FROM bookings b
                  WHERE b.booking_date = ?
                    AND b.booking_status IN (\'Pending\', \'Approved\', \'Checked In\')
                    AND b.start_time < ?
                    AND b.end_time > ?
              )';
    $params = [$date, $endTime, $startTime];

    // Student রা VIP slot দেখতে পাবে না
    if ($userRole === 'Student') {
        $sql .= " AND s.slot_type != 'VIP'";
    }

    if ($floorId) {
        $sql .= ' AND s.floor_id = ?';
        $params[] = $floorId;
    }
    if ($slotType) {
        $sql .= ' AND s.slot_type = ?';
        $params[] = $slotType;
    }

    $sql .= ' ORDER BY f.floor_level, s.slot_number';
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/**
 * Paginate helper.
 * @return array{data: array, total: int, page: int, per_page: int, pages: int}
 */
function paginate(string $countSql, string $dataSql, array $params, int $page, int $perPage = 10): array
{
    $page = max(1, $page);
    $offset = ($page - 1) * $perPage;

    $countStmt = db()->prepare($countSql);
    $countStmt->execute($params);
    $total = (int) $countStmt->fetchColumn();

    $dataSql .= ' LIMIT ' . (int) $perPage . ' OFFSET ' . (int) $offset;
    $dataStmt = db()->prepare($dataSql);
    $dataStmt->execute($params);

    return [
        'data'     => $dataStmt->fetchAll(),
        'total'    => $total,
        'page'     => $page,
        'per_page' => $perPage,
        'pages'    => max(1, (int) ceil($total / $perPage)),
    ];
}

/**
 * Render Bootstrap pagination links.
 */
function render_pagination(array $pager, string $baseUrl): void
{
    if ($pager['pages'] <= 1) {
        return;
    }
    $page = $pager['page'];
    $pages = $pager['pages'];
    $sep = str_contains($baseUrl, '?') ? '&' : '?';

    echo '<nav><ul class="pagination justify-content-end mb-0">';
    $prevDisabled = $page <= 1 ? ' disabled' : '';
    echo '<li class="page-item' . $prevDisabled . '"><a class="page-link" href="' . e($baseUrl . $sep . 'page=' . ($page - 1)) . '">Prev</a></li>';

    $start = max(1, $page - 2);
    $end = min($pages, $page + 2);
    for ($i = $start; $i <= $end; $i++) {
        $active = $i === $page ? ' active' : '';
        echo '<li class="page-item' . $active . '"><a class="page-link" href="' . e($baseUrl . $sep . 'page=' . $i) . '">' . $i . '</a></li>';
    }

    $nextDisabled = $page >= $pages ? ' disabled' : '';
    echo '<li class="page-item' . $nextDisabled . '"><a class="page-link" href="' . e($baseUrl . $sep . 'page=' . ($page + 1)) . '">Next</a></li>';
    echo '</ul></nav>';
}

/**
 * Safe POST/GET getters.
 */
function post(string $key, $default = null)
{
    return $_POST[$key] ?? $default;
}

function get(string $key, $default = null)
{
    return $_GET[$key] ?? $default;
}

function is_post(): bool
{
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}
