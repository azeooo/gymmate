<?php
session_start();
include 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['feedback_id'])) {
    $student_id = $_SESSION['user_id'];
    $feedback_id = intval($_POST['feedback_id']);

    $stmt = $conn->prepare("UPDATE feedback_ratings SET seen = 1 WHERE feedback_id = ? AND user_id = ?");
    $stmt->bind_param("ii", $feedback_id, $student_id);
    $stmt->execute();
}
?>
