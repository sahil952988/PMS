<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

include("admin_auth.php"); // ✅ FIXED
include("../includes/db.php");

$slots = mysqli_query($conn,"SELECT * FROM slots");

if(!$slots){
    die("Query Error: " . mysqli_error($conn));
}
?>

<!DOCTYPE html>
<html>
<head>
<script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="p-6">

<h2 class="text-xl mb-4">Manage Slots</h2>

<form action="add_slot.php" method="POST" class="mb-4">
    <input type="text" name="slot_name" placeholder="Slot Number" required class="border p-2">
    <button class="bg-blue-500 text-white px-3 py-2">Add</button>
</form>

<table class="w-full border">
<tr class="bg-gray-200">
    <th>ID</th>
    <th>Slot</th>
    <th>Status</th>
    <th>Action</th>
</tr>

<?php while($row = mysqli_fetch_assoc($slots)){ ?> <!-- ✅ IMPORTANT -->
<tr class="text-center border">
    <td><?= $row['id'] ?></td>
    <td><?= $row['slot_name'] ?></td>
    <td><?= $row['status'] ?></td>
    <td>
        <a href="delete_slot.php?id=<?= $row['id'] ?>" class="text-red-500">Delete</a>
    </td>
</tr>
<?php } ?>

</table>

</body>
</html>