<?php
include __DIR__ . "/../includes/db.php";

$date = $_GET['date'] ?? date('Y-m-d');
$time = $_GET['time'] ?? date('H:i:s');

$sql = "SELECT slot_number FROM bookings 
        WHERE booking_date='$date' AND booking_time='$time'";

$result = mysqli_query($conn, $sql);

$data = [];

while ($row = mysqli_fetch_assoc($result)) {
    $data[] = $row['slot_number'];
}

header('Content-Type: application/json');
echo json_encode($data);