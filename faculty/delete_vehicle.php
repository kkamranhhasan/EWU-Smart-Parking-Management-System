<?php
/**
 * Faculty — Delete Vehicle
 * EWU Smart Parking Management System
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_login('Faculty');

if (!is_post()) {
    set_flash('danger', 'Invalid request method.');
    redirect(url('faculty/vehicles.php'));
}

require_csrf();

$userId = current_user_id();
$vehicleId = (int) post('vehicle_id', 0);

if ($vehicleId <= 0) {
    set_flash('danger', 'Invalid vehicle.');
    redirect(url('faculty/vehicles.php'));
}

$pdo = db();

$stmt = $pdo->prepare('SELECT vehicle_id, registration_number FROM vehicles WHERE vehicle_id = ? AND user_id = ? LIMIT 1');
$stmt->execute([$vehicleId, $userId]);
$vehicle = $stmt->fetch();
if (!$vehicle) {
    set_flash('danger', 'Vehicle not found or you do not own it.');
    redirect(url('faculty/vehicles.php'));
}

// 1. Check for active/ongoing bookings
$active = $pdo->prepare(
    "SELECT COUNT(*) FROM bookings
     WHERE vehicle_id = ?
       AND booking_status IN ('Pending', 'Approved', 'Checked In')"
);
$active->execute([$vehicleId]);
if ((int) $active->fetchColumn() > 0) {
    set_flash('danger', 'Cannot delete vehicle with active or ongoing bookings. Please cancel or complete them first.');
    redirect(url('faculty/vehicles.php'));
}

// 2. Cascade delete past records & vehicle inside a transaction
try {
    $pdo->beginTransaction();

    // Delete entry_exit_logs tied to bookings of this vehicle
    $delLogs = $pdo->prepare(
        "DELETE FROM entry_exit_logs WHERE booking_id IN (SELECT booking_id FROM bookings WHERE vehicle_id = ?)"
    );
    $delLogs->execute([$vehicleId]);

    // Delete parking_history for this vehicle
    $delHist = $pdo->prepare("DELETE FROM parking_history WHERE vehicle_id = ?");
    $delHist->execute([$vehicleId]);

    // Delete bookings for this vehicle
    $delBookings = $pdo->prepare("DELETE FROM bookings WHERE vehicle_id = ?");
    $delBookings->execute([$vehicleId]);

    // Delete the vehicle from vehicles table
    $delVehicle = $pdo->prepare("DELETE FROM vehicles WHERE vehicle_id = ? AND user_id = ?");
    $delVehicle->execute([$vehicleId, $userId]);

    $pdo->commit();

    set_flash('success', 'Vehicle "' . $vehicle['registration_number'] . '" has been permanently deleted from your account.');
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    set_flash('danger', 'Could not delete vehicle: ' . $e->getMessage());
}

redirect(url('faculty/vehicles.php'));
