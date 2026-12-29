<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . "/../includes/db.php";

$slot = trim($_POST['slot'] ?? '');
$date = trim($_POST['date'] ?? '');
$time = trim($_POST['time'] ?? '');
$location_name = trim($_POST['location'] ?? '');

if ($slot === '' || $date === '' || $time === '' || $location_name === '') {
    die("Please fill all booking fields.");
}

// Look up location & owning organization
$stmtLoc = $conn->prepare("SELECT id, organization_id, hourly_rate FROM locations WHERE name = ? AND status = 'active' LIMIT 1");
$stmtLoc->bind_param("s", $location_name);
$stmtLoc->execute();
$locRow = $stmtLoc->get_result()->fetch_assoc();

if (!$locRow) {
    die("Location not found or currently inactive!");
}

$location_id = (int)$locRow['id'];
$organization_id = $locRow['organization_id'] !== null ? (int)$locRow['organization_id'] : null;
$amount = (float)($locRow['hourly_rate'] ?? 50.00);
$sector = substr($slot, 0, 1);
$user_id = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 1;

// Check if the parking owner has blocked this slot (maintenance or manually booked)
$chkSlot = $conn->prepare("SELECT status FROM slots WHERE location_id = ? AND slot_name = ? LIMIT 1");
$chkSlot->bind_param("is", $location_id, $slot);
$chkSlot->execute();
$slotStatusRow = $chkSlot->get_result()->fetch_assoc();
if ($slotStatusRow && in_array($slotStatusRow['status'], ['maintenance', 'booked'], true)) {
    die("Slot $slot is currently unavailable (" . $slotStatusRow['status'] . ")!");
}

// Prevent double booking for same location, slot, date, time
$chk = $conn->prepare("SELECT id FROM bookings WHERE location_id = ? AND slot_number = ? AND booking_date = ? AND booking_time = ? AND status IN ('booked', 'checked_in') LIMIT 1");
$chk->bind_param("isss", $location_id, $slot, $date, $time);
$chk->execute();
if ($chk->get_result()->num_rows > 0) {
    die("Slot $slot is already booked for this date and time!");
}

$stmt = $conn->prepare("INSERT INTO bookings (user_id, location_id, organization_id, sector, slot_number, booking_date, booking_time, amount, status)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'booked')");
$stmt->bind_param("iiissssd", $user_id, $location_id, $organization_id, $sector, $slot, $date, $time, $amount);

if (!$stmt->execute()) {
    die("Insert Error: " . $stmt->error);
}

echo "Booking successful! (Fee: Rs. " . number_format($amount, 0) . ")";
