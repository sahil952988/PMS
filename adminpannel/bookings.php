<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

include("admin_auth.php");
include("../includes/db.php");

$query = "
SELECT registration.firstName, registration.lastName, registration.plateNumber, slots.slot_name, bookings.booking_date
FROM bookings
JOIN registration ON bookings.user_id = registration.id
JOIN slots ON bookings.slot_number = slots.slot_name
";

$result = mysqli_query($conn,$query);

if(!$result){
    die("Query Error: " . mysqli_error($conn));
}
?>

<!DOCTYPE html>
<html>
<head>
<script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="p-6">

<h2 class="text-xl mb-4">Bookings</h2>

<table class="w-full border">
<tr class="bg-gray-200">
    <th>Name</th>
    <th>Vehicle</th>
    <th>Slot</th>
    <th>Date</th>
</tr>

<?php while($row = mysqli_fetch_assoc($result)){ ?>
<tr class="text-center border">
    <td><?= $row['firstName'] . " " . $row['lastName'] ?></td>
    <td><?= $row['plateNumber'] ?></td>
    <td><?= $row['slot_name'] ?></td>
    <td><?= $row['booking_date'] ?></td>
</tr>
<?php } ?>

</table>

</body>
</html>