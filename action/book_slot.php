<?php
include __DIR__ . "/../includes/db.php";

error_reporting(E_ALL);
ini_set('display_errors', 1);

$slot = $_POST['slot'] ?? '';
$date = $_POST['date'] ?? '';
$time = $_POST['time'] ?? '';
$location_name = $_POST['location'] ?? '';

echo "DATA RECEIVED: $slot | $date | $time | $location_name <br>";

// 🔍 Get location_id
$locQuery = "SELECT id FROM locations WHERE name='$location_name'";
$locResult = mysqli_query($conn, $locQuery);

if (!$locResult) {
    die("Location Query Error: " . mysqli_error($conn));
}

$locRow = mysqli_fetch_assoc($locResult);

if (!$locRow) {
    die("Location not found!");
}

$location_id = $locRow['id'];

// sector
$sector = substr($slot, 0, 1);

// temp user
$user_id = 1;

// insert
$sql = "INSERT INTO bookings (user_id, location_id, sector, slot_number, booking_date, booking_time, status)
        VALUES ('$user_id', '$location_id', '$sector', '$slot', '$date', '$time', 'booked')";

if (!mysqli_query($conn, $sql)) {
    die("Insert Error: " . mysqli_error($conn));
}

echo "Booking successful!";