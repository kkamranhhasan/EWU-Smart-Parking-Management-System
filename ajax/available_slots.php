<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_login();

header('Content-Type: application/json; charset=utf-8');

$date = trim((string) get('date', ''));
$startTime = trim((string) get('start_time', ''));
$endTime = trim((string) get('end_time', ''));
$floorId = get('floor_id') !== null && get('floor_id') !== '' ? (int) get('floor_id') : null;
$slotType = trim((string) get('slot_type', ''));
$slotType = $slotType !== '' ? $slotType : null;

if ($date === '' || $startTime === '' || $endTime === '') {
    echo json_encode(['success' => false, 'message' => 'date, start_time and end_time are required.', 'slots' => []]);
    exit;
}

if ($date !== '') {
    $dateTs = strtotime($date);
    if ($dateTs !== false) {
        $date = date('Y-m-d', $dateTs);
    }
}

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    echo json_encode(['success' => false, 'message' => 'Invalid date format.', 'slots' => []]);
    exit;
}

$startTs = strtotime($startTime);
$endTs   = strtotime($endTime);
if ($startTs !== false) {
    $startTime = date('H:i:s', $startTs);
}
if ($endTs !== false) {
    $endTime = date('H:i:s', $endTs);
}

if ($endTime <= $startTime) {
    echo json_encode(['success' => false, 'message' => 'End time must be after start time.', 'slots' => []]);
    exit;
}

try {
    $userRole = current_role();
    $slots = get_available_slots($date, $startTime, $endTime, $floorId, $slotType, $userRole);
    echo json_encode(['success' => true, 'slots' => $slots, 'count' => count($slots)]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to load slots.', 'slots' => []]);
}
