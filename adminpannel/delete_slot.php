<?php
include("../includes/db.php");

$id = $_GET['id'];

mysqli_query($conn,"DELETE FROM slots WHERE id=$id");

header("Location: slots.php");
?>