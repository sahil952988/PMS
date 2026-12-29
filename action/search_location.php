<?php
require_once __DIR__ . "/../includes/db.php";

if (isset($_GET['query'])) {
    $search = '%' . $_GET['query'] . '%';

    $stmt = $conn->prepare("SELECT name FROM locations WHERE status = 'active' AND name LIKE ? ORDER BY name LIMIT 15");
    $stmt->bind_param("s", $search);
    $stmt->execute();
    $result = $stmt->get_result();

    $data = [];
    while ($row = $result->fetch_assoc()) {
        $data[] = $row['name'];
    }

    header('Content-Type: application/json');
    echo json_encode($data);
}
