<?php
/**
 * Student — Book Parking Slot
 * EWU Smart Parking Management System
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_login('Student');

$userId = current_user_id();
$pdo = db();

$vehicles = $pdo->prepare(
    "SELECT v.vehicle_id, v.registration_number, v.brand, v.model, c.category_name
     FROM vehicles v
     INNER JOIN vehicle_categories c ON c.category_id = v.category_id
     WHERE v.user_id = ? AND v.status = 'Active'
     ORDER BY v.registration_number"
);
$vehicles->execute([$userId]);
$myVehicles = $vehicles->fetchAll();

$floors = $pdo->query(
    "SELECT floor_id, floor_name FROM parking_floors WHERE status = 'Active' ORDER BY floor_level"
)->fetchAll();

if (is_post()) {
    require_csrf();

    $vehicleId = (int) post('vehicle_id', 0);
    $slotId = (int) post('slot_id', 0);
    $bookingDate = trim((string) post('booking_date', ''));
    $startTime = trim((string) post('start_time', ''));
    $endTime = trim((string) post('end_time', ''));
    $notes = trim((string) post('notes', ''));

    if ($vehicleId <= 0 || $slotId <= 0 || $bookingDate === '' || $startTime === '' || $endTime === '') {
        set_flash('danger', 'Please fill in all required fields and select a slot.');
        redirect(url('student/book.php'));
    }

    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $bookingDate)) {
        set_flash('danger', 'Invalid booking date.');
        redirect(url('student/book.php'));
    }

    if ($bookingDate < date('Y-m-d')) {
        set_flash('danger', 'Booking date cannot be in the past.');
        redirect(url('student/book.php'));
    }

    if ($endTime <= $startTime) {
        set_flash('danger', 'End time must be after start time.');
        redirect(url('student/book.php'));
    }

    $own = $pdo->prepare(
        "SELECT vehicle_id FROM vehicles WHERE vehicle_id = ? AND user_id = ? AND status = 'Active'"
    );
    $own->execute([$vehicleId, $userId]);
    if (!$own->fetch()) {
        set_flash('danger', 'Invalid vehicle selected.');
        redirect(url('student/book.php'));
    }

    $slotCheck = $pdo->prepare(
        "SELECT s.slot_id, s.slot_type FROM parking_slots s
         INNER JOIN parking_floors f ON f.floor_id = s.floor_id
         WHERE s.slot_id = ? AND s.status = 'Available' AND f.status = 'Active'"
    );
    $slotCheck->execute([$slotId]);
    $slotData = $slotCheck->fetch();
    if (!$slotData) {
        set_flash('danger', 'Selected slot is not available.');
        redirect(url('student/book.php'));
    }

    // VIP slots: শুধু Faculty এবং Staff book করতে পারবে
    if ($slotData['slot_type'] === 'VIP') {
        set_flash('danger', 'VIP slots are reserved for Faculty and Staff only.');
        redirect(url('student/book.php'));
    }

    // Reserved slots: Board Member দের জন্য সবসময় locked
    if ($slotData['slot_type'] === 'Reserved') {
        set_flash('danger', 'This slot is permanently reserved for Board Members and cannot be booked.');
        redirect(url('student/book.php'));
    }

    if (has_booking_conflict($slotId, $bookingDate, $startTime, $endTime)) {
        set_flash('danger', 'This slot is already booked for the selected time. Please choose another.');
        redirect(url('student/book.php'));
    }

    $ins = $pdo->prepare(
        "INSERT INTO bookings
         (user_id, vehicle_id, slot_id, booking_date, start_time, end_time, booking_status, notes)
         VALUES (?, ?, ?, ?, ?, ?, 'Pending', ?)"
    );
    $ins->execute([
        $userId,
        $vehicleId,
        $slotId,
        $bookingDate,
        $startTime,
        $endTime,
        $notes !== '' ? $notes : null,
    ]);

    $bookingId = (int) $pdo->lastInsertId();
    add_history($bookingId, $userId, $vehicleId, $slotId, 'Booked', $userId, 'Student booking created');

    set_flash('success', 'Booking submitted successfully. Awaiting approval.');
    redirect(url('student/bookings.php'));
}

$pageTitle = 'Book Parking Slot';
$pageSubtitle = 'Select vehicle, time, and an available slot';
$extraScripts = '<script>window.BASE_URL = "' . e(BASE_URL) . '";
function doLoadSlots() {
  const vElem = document.getElementById("vehicle_id");
  const selOpt = vElem && vElem.selectedIndex >= 0 ? vElem.options[vElem.selectedIndex] : null;
  const category = selOpt ? (selOpt.getAttribute("data-category") || "") : "";
  loadAvailableSlots({
    date: document.getElementById("booking_date").value,
    startTime: document.getElementById("start_time").value,
    endTime: document.getElementById("end_time").value,
    floorId: document.getElementById("floor_id").value,
    slotType: category,
    containerId: "slotsContainer",
    hiddenInputId: "slot_id"
  });
}
document.getElementById("btnLoadSlots")?.addEventListener("click", doLoadSlots);
document.getElementById("vehicle_id")?.addEventListener("change", doLoadSlots);
document.getElementById("floor_id")?.addEventListener("change", doLoadSlots);
document.getElementById("bookingForm")?.addEventListener("submit", function(e) {
  const slot = document.getElementById("slot_id");
  const start = document.getElementById("start_time").value;
  const end = document.getElementById("end_time").value;
  if (!slot || !slot.value) {
    e.preventDefault();
    alert("Please load and select an available slot.");
    return;
  }
  if (start && end && end <= start) {
    e.preventDefault();
    alert("End time must be after start time.");
  }
});
</script>';
require dirname(__DIR__) . '/includes/header.php';
?>

<?php if (!$myVehicles): ?>
    <div class="alert alert-warning">
        You need to register a vehicle before booking.
        <a href="<?= url('student/add_vehicle.php') ?>" class="alert-link">Register a vehicle</a>.
    </div>
<?php else: ?>
<div class="row g-4">
    <div class="col-lg-5">
        <div class="card-panel">
            <div class="card-panel-header">
                <h5><i class="bi bi-calendar-plus me-2"></i>Booking Details</h5>
            </div>
            <div class="card-panel-body">
                <form method="post" id="bookingForm" class="needs-validation" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="slot_id" id="slot_id" value="" required>

                    <div class="mb-3">
                        <label class="form-label" for="vehicle_id">Vehicle</label>
                        <select class="form-select" id="vehicle_id" name="vehicle_id" required>
                            <option value="">Select vehicle</option>
                            <?php foreach ($myVehicles as $v): ?>
                                <option value="<?= (int) $v['vehicle_id'] ?>" data-category="<?= e($v['category_name']) ?>">
                                    <?= e($v['registration_number']) ?>
                                    (<?= e($v['category_name']) ?>
                                    <?php if ($v['brand'] || $v['model']): ?>
                                        · <?= e(trim(($v['brand'] ?? '') . ' ' . ($v['model'] ?? ''))) ?>
                                    <?php endif; ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="booking_date">Date</label>
                        <input type="date" class="form-control" id="booking_date" name="booking_date"
                               required min="<?= e(date('Y-m-d')) ?>" value="<?= e(date('Y-m-d')) ?>">
                    </div>

                    <div class="row mb-3">
                        <div class="col-6">
                            <label class="form-label" for="start_time">Start Time</label>
                            <input type="time" class="form-control" id="start_time" name="start_time" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label" for="end_time">End Time</label>
                            <input type="time" class="form-control" id="end_time" name="end_time" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="floor_id">Floor (optional filter)</label>
                        <select class="form-select" id="floor_id" name="floor_id">
                            <option value="">All floors</option>
                            <?php foreach ($floors as $f): ?>
                                <option value="<?= (int) $f['floor_id'] ?>"><?= e($f['floor_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="notes">Notes (optional)</label>
                        <textarea class="form-control" id="notes" name="notes" rows="2" maxlength="500"></textarea>
                    </div>

                    <button type="button" class="btn btn-outline-primary w-100 mb-3" id="btnLoadSlots">
                        <i class="bi bi-grid-3x3-gap me-1"></i> Load Available Slots
                    </button>

                    <button type="submit" class="btn btn-ewu w-100">
                        <i class="bi bi-check2-circle me-1"></i> Submit Booking
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card-panel h-100">
            <div class="card-panel-header">
                <h5><i class="bi bi-p-square me-2"></i>Available Slots</h5>
            </div>
            <div class="card-panel-body">
                <div id="slotsContainer" class="text-muted text-center py-5">
                    Set date &amp; time, then click <strong>Load Available Slots</strong>.
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
