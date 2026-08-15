<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_login('Admin');

if (!is_post()) {
    set_flash('danger', 'Invalid request method.');
    redirect(url('admin/vehicles.php'));
}

require_csrf();

$vehicleId = (int) post('vehicle_id', 0);

$pdo = db();

$chk = $pdo->prepare('SELECT vehicle_id, registration_number FROM vehicles WHERE vehicle_id = ? LIMIT 1');
$chk->execute([$vehicleId]);
$vehicle = $chk->fetch();

if (!$vehicle) {
    set_flash('danger', 'Vehicle not found.');
    redirect(url('admin/vehicles.php'));
}

// 1. Check for active/ongoing bookings
$active = $pdo->prepare(
    "SELECT COUNT(*) FROM bookings
     WHERE vehicle_id = ?
       AND booking_status IN ('Pending', 'Approved', 'Checked In')"
);
$active->execute([$vehicleId]);
if ((int) $active->fetchColumn() > 0) {
    set_flash('danger', 'Cannot delete vehicle with active or ongoing bookings. Cancel or complete them first.');
    redirect(url('admin/vehicles.php'));
}

// 2. Cascade delete past records & vehicle inside a transaction
try {
    $pdo->beginTransaction();

    $delLogs = $pdo->prepare(
        "DELETE FROM entry_exit_logs WHERE booking_id IN (SELECT booking_id FROM bookings WHERE vehicle_id = ?)"
    );
    $delLogs->execute([$vehicleId]);

    $delHist = $pdo->prepare("DELETE FROM parking_history WHERE vehicle_id = ?");
    $delHist->execute([$vehicleId]);

    $delBookings = $pdo->prepare("DELETE FROM bookings WHERE vehicle_id = ?");
    $delBookings->execute([$vehicleId]);

    $delVehicle = $pdo->prepare("DELETE FROM vehicles WHERE vehicle_id = ?");
    $delVehicle->execute([$vehicleId]);

    $pdo->commit();

    set_flash('success', 'Vehicle "' . $vehicle['registration_number'] . '" deleted successfully.');
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    set_flash('danger', 'Could not delete vehicle: ' . $e->getMessage());
}

redirect(url('admin/vehicles.php'));
