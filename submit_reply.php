<?php
session_start();
include 'config.php';

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_SESSION['instructor_id'])) {
    $feedback_id = intval($_POST['feedback_id']);
    $reply = trim($_POST['reply']);
    $replied_at = date("Y-m-d H:i:s");
    $instructor_id = $_SESSION['instructor_id'];

    // Update reply in the database
    $stmt = $conn->prepare("UPDATE feedback_ratings SET instructor_reply = ?, replied_at = ? WHERE feedback_id = ? AND instructor_id = ?");
    $stmt->bind_param("ssii", $reply, $replied_at, $feedback_id, $instructor_id);

    if ($stmt->execute()) {
        echo "Success";
    } else {
        echo "DB Error";
    }
} else {
    echo "Invalid";
}
?>
