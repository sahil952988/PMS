<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
?>

<?php include("../adminPannel/admin_auth.php"); ?>
<?php include("../includes/db.php"); ?>

<?php
$totalSlots = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) as t FROM slots"))['t'];
$booked = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) as t FROM slots WHERE status='booked'"))['t'];
$users = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) as t FROM registration"))['t'];
?>

<!DOCTYPE html>
<html>
<head>
<script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-gray-100 p-6">

<h1 class="text-2xl font-bold mb-6">Dashboard</h1>

<div class="grid grid-cols-3 gap-4">
    <div class="bg-white p-4 shadow">Total Slots: <?= $totalSlots ?></div>
    <div class="bg-white p-4 shadow">Booked Slots: <?= $booked ?></div>
    <div class="bg-white p-4 shadow">Users: <?= $users ?></div>
</div>

<div class="mt-6 space-x-4">
    <a href="slots.php" class="bg-blue-500 text-white px-4 py-2">Manage Slots</a>
    <a href="bookings.php" class="bg-green-500 text-white px-4 py-2">Bookings</a>
    <a href="logout.php" class="bg-red-500 text-white px-4 py-2">Logout</a>
</div>

</body>
</html>