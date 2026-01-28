<?php
include 'config.php';

if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $result = $conn->query("SELECT * FROM instructors WHERE instructor_id = $id");
    header('Content-Type: application/json');
    echo json_encode($result->fetch_assoc());
    exit();
}
?>