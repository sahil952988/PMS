<?php
include __DIR__ . "/../includes/db.php";

// REMOVE ALL echo / print / debug before this

if (isset($_GET['query'])) {

    $search = $_GET['query'];

    $sql = "SELECT name FROM locations WHERE name LIKE '%$search%'";
    $result = mysqli_query($conn, $sql);

    $data = [];

    while ($row = mysqli_fetch_assoc($result)) {
        $data[] = $row['name'];
    }

    header('Content-Type: application/json');
    echo json_encode($data);
}