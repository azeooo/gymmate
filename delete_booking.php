<?php
session_start();
include 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: student_login.php");
    exit();
}

// Check if booking_id is provided
if (!isset($_POST['booking_id'])) {
    $_SESSION['error'] = "Invalid request. Please try again.";
    header("Location: booking_history.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$booking_id = $_POST['booking_id'];

// Verify the booking belongs to the user and is completed
$verify_query = $conn->prepare("
    SELECT ss.booking_id 
    FROM student_sessions ss
    JOIN bookings b ON ss.booking_id = b.booking_id
    WHERE ss.user_id = ? 
    AND ss.booking_id = ?
    AND ss.completed_sessions = ss.total_sessions
");

$verify_query->bind_param("ii", $user_id, $booking_id);
$verify_query->execute();
$verify_result = $verify_query->get_result();

if ($verify_result->num_rows === 0) {
    $_SESSION['error'] = "Session not found or you don't have permission to delete it.";
    header("Location: booking_history.php");
    exit();
}

// Begin transaction
$conn->begin_transaction();

try {
    // First delete from feedback_ratings if exists
    $delete_feedback = $conn->prepare("DELETE FROM feedback_ratings WHERE booking_id = ?");
    $delete_feedback->bind_param("i", $booking_id);
    $delete_feedback->execute();
    
    // Delete from student_sessions
    $delete_student_session = $conn->prepare("DELETE FROM student_sessions WHERE booking_id = ?");
    $delete_student_session->bind_param("i", $booking_id);
    $delete_student_session->execute();
    
    // Finally delete from bookings
    $delete_booking = $conn->prepare("DELETE FROM bookings WHERE booking_id = ?");
    $delete_booking->bind_param("i", $booking_id);
    $delete_booking->execute();
    
    // Commit transaction
    $conn->commit();
    
    $_SESSION['success'] = "Session deleted successfully.";
} catch (Exception $e) {
    // Rollback transaction on error
    $conn->rollback();
    $_SESSION['error'] = "Failed to delete session. Please try again.";
}

header("Location: booking_history.php");
exit();
?>