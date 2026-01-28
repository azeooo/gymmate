<?php
session_start();
include 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: student_login.php");
    exit();
}

// Get booking details from URL
$booking_id = isset($_GET['booking_id']) ? intval($_GET['booking_id']) : 0;
$sessions = isset($_GET['sessions']) ? intval($_GET['sessions']) : 0;

$booking_details = [];

if ($booking_id > 0) {
    //  Fetch booking details
    $slot_stmt = $conn->prepare("SELECT instructor_id, booking_date, booking_time FROM bookings WHERE booking_id = ?");
    $slot_stmt->bind_param("i", $booking_id);
    $slot_stmt->execute();
    $slot_result = $slot_stmt->get_result();

    if ($slot_row = $slot_result->fetch_assoc()) {
        $instructor_id = $slot_row['instructor_id'];
        $booking_date = $slot_row['booking_date'];
        $booking_time = $slot_row['booking_time'];

        // Save booking details for later display
        $booking_details = $slot_row;

        //  Delete slot from availability
        $remove_stmt = $conn->prepare("DELETE FROM availability WHERE instructor_id = ? AND available_date = ? AND available_time = ?");
        $remove_stmt->bind_param("iss", $instructor_id, $booking_date, $booking_time);
        $remove_stmt->execute();
        $remove_stmt->close();
    }

    $slot_stmt->close();

    // Approve the booking after successful payment
    $update_status = $conn->prepare("UPDATE bookings SET status = 'approved' WHERE booking_id = ?");
    $update_status->bind_param("i", $booking_id);
    $update_status->execute();
    $update_status->close();
}

// Format for display (only if available)
$formatted_date = !empty($booking_details['booking_date']) ? date("F j, Y", strtotime($booking_details['booking_date'])) : '';
$formatted_time = !empty($booking_details['booking_time']) ? date("g:i A", strtotime($booking_details['booking_time'])) : '';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Successful</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f5f7fa;
            margin: 0;
            padding: 0;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }
        .success-container {
            background-color: white;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            width: 90%;
            max-width: 600px;
            padding: 40px;
            text-align: center;
        }
        .checkmark {
            color: #4CAF50;
            font-size: 72px;
            margin-bottom: 20px;
        }
        h1 {
            color: #2e7d32;
            margin-bottom: 15px;
        }
        p {
            color: #555;
            font-size: 18px;
            line-height: 1.6;
            margin: 10px 0;
        }
        .booking-details {
            background-color: #f0f8f0;
            border-left: 4px solid #4CAF50;
            padding: 20px;
            margin: 30px 0;
            text-align: left;
            border-radius: 0 8px 8px 0;
        }
        .detail-item {
            margin-bottom: 10px;
        }
        .detail-label {
            font-weight: bold;
            color: #2e7d32;
        }
        .btn {
            display: inline-block;
            background-color: #4CAF50;
            color: white;
            padding: 14px 28px;
            text-decoration: none;
            border-radius: 50px;
            font-weight: bold;
            margin-top: 20px;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
            font-size: 16px;
        }
        .btn:hover {
            background-color: #3d8b40;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
    </style>
</head>
<body>
    <div class="success-container">
        <div class="checkmark">✓</div>
        <h1>Payment Successful!</h1>
        <p>Thank you for your payment. Enjoy your training session!</p>
        
        <?php if (!empty($booking_details)): ?>
            <div class="booking-details">
                <div class="detail-item">
                    <span class="detail-label">Booking ID:</span> #<?= $booking_id ?>
                </div>
                <div class="detail-item">
                    <span class="detail-label">Student:</span> <?= htmlspecialchars($booking_details['student_name']) ?>
                </div>
                <div class="detail-item">
                    <span class="detail-label">Instructor:</span> <?= htmlspecialchars($booking_details['instructor_name']) ?>
                </div>
                <div class="detail-item">
                    <span class="detail-label">Date:</span> <?= $formatted_date ?>
                </div>
                <div class="detail-item">
                    <span class="detail-label">Time:</span> <?= $formatted_time ?>
                </div>
                <div class="detail-item">
                    <span class="detail-label">Sessions:</span> <?= $sessions ?> session(s)
                </div>
            </div>
        <?php endif; ?>
        
        <a href="current_booking.php" class="btn">Back to Current Bookings</a>
    </div>
</body>
</html>