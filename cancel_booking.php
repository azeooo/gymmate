<?php
session_start();
include 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: student_login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$booking_id = $_POST['booking_id'] ?? null;

if (!$booking_id) {
    echo "<p style='color:red;'>❌ No booking ID provided.</p>";
    exit();
}

// Fetch booking to verify ownership and current status
$stmt = $conn->prepare("SELECT * FROM bookings WHERE booking_id = ? AND user_id = ?");
$stmt->bind_param("ii", $booking_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo "<p style='color:red;'>❌ No booking found or you are not authorized to cancel this booking.</p>";
    exit();
}

$booking = $result->fetch_assoc();

// Only allow cancel if status is 'pending' and payment_slip is NULL
if ($booking['status'] !== 'pending') {
    echo "<p style='color:red;'>❌ Only pending bookings can be cancelled.</p>";
    exit();
}

if (!empty($booking['payment_slip'])) {
    echo "<p style='color:red;'>❌ You cannot cancel this booking because payment slip has been uploaded.</p>";
    exit();
}

// Proceed with cancellation
$update_stmt = $conn->prepare("UPDATE bookings SET status = 'cancelled' WHERE booking_id = ? AND user_id = ?");
$update_stmt->bind_param("ii", $booking_id, $user_id);

if ($update_stmt->execute()) {
    echo "<script>alert('✅ Your booking has been successfully cancelled.'); window.location.href = 'student_dashboard.php';</script>";
} else {
    echo "<p style='color:red;'>❌ Error cancelling booking: " . $update_stmt->error . "</p>";
}

$update_stmt->close();
$conn->close();
?>
