<?php
include("../includes/db.php");

$slot = $_POST['slot_name'];

mysqli_query($conn,"INSERT INTO slots (slot_name) VALUES ('$slot')");

header("Location: slots.php");
?>