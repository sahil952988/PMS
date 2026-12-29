<?php
require_once __DIR__ . "/../includes/db.php";

$date = $_GET['date'] ?? date('Y-m-d');
$time = $_GET['time'] ?? date('H:i:s');
$locationName = trim($_GET['location'] ?? '');

$data = [];

if ($locationName !== '') {
    $stmt = $conn->prepare("SELECT b.slot_number
        FROM bookings b
        JOIN locations l ON b.location_id = l.id
        WHERE l.name = ? AND b.booking_date = ? AND b.booking_time = ? AND b.status IN ('booked', 'checked_in')");
    $stmt->bind_param("sss", $locationName, $date, $time);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) {
        $data[] = $row['slot_number'];
    }

    // Also block any slot set to 'maintenance' or 'booked' by the parking owner
    $stmtM = $conn->prepare("SELECT s.slot_name
        FROM slots s
        JOIN locations l ON s.location_id = l.id
        WHERE l.name = ? AND s.status IN ('maintenance', 'booked')");
    $stmtM->bind_param("s", $locationName);
    $stmtM->execute();
    $resM = $stmtM->get_result();
    while ($rowM = $resM->fetch_assoc()) {
        $data[] = $rowM['slot_name'];
    }
} else {
    $stmt = $conn->prepare("SELECT slot_number FROM bookings
        WHERE booking_date = ? AND booking_time = ? AND status IN ('booked', 'checked_in')");
    $stmt->bind_param("ss", $date, $time);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) {
        $data[] = $row['slot_number'];
    }
}

header('Content-Type: application/json');
echo json_encode(array_values(array_unique($data)));
