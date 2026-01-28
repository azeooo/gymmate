<?php
ob_start();
session_start();
include 'config.php';

// PHPMailer includes
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';
require 'PHPMailer/src/Exception.php';


use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if (!isset($_SESSION['user_id'])) {
    header("Location: student_login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$error_message = '';

// Check if it's a package payment
if (isset($_GET['package_instructor'])) {
    $instructor_id = $_GET['package_instructor'];
    
    // Fetch package bookings
    $stmt = $conn->prepare("
        SELECT 
            b.*, 
            i.full_name, 
            i.email, 
            i.image,
            i.price_10_sessions as total_price
        FROM bookings b
        JOIN instructors i ON b.instructor_id = i.instructor_id
        WHERE b.user_id = ? 
        AND b.instructor_id = ?
        AND b.package = 10
        AND b.status = 'pending'
    ");
    $stmt->bind_param("ii", $user_id, $instructor_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $bookings = $result->fetch_all(MYSQLI_ASSOC);
    
    if (count($bookings) > 0) {
        $is_package = true;
        $booking = $bookings[0];
        $session_count = count($bookings);
        $total_price = $booking['total_price'];
    }
}
// Handle individual booking
elseif (isset($_GET['booking_id'])) {
    $booking_id = $_GET['booking_id'];
    
    $stmt = $conn->prepare("
        SELECT 
            b.*, 
            i.full_name, 
            i.email, 
            i.image,
            i.price_per_session as total_price
        FROM bookings b
        INNER JOIN instructors i ON b.instructor_id = i.instructor_id
        WHERE b.booking_id = ?
        AND b.user_id = ?
        AND b.status = 'pending'
    ");
    $stmt->bind_param("ii", $booking_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $is_package = false;
        $booking = $result->fetch_assoc();
        $bookings = [$booking];
        $session_count = 1;
        $total_price = $booking['total_price'];
    }
}

if (!isset($bookings) || count($bookings) === 0) {
    header("Location: current_booking.php");
    exit();
}

// Process payment if form is submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['pay_submit'])) {
    // Sanitize all input data
    $booking_ids = array_map('intval', $_POST['booking_ids']);
    $instructor_id = (int)$_POST['instructor_id'];
    $is_package = (int)$_POST['is_package'];
    $total_price = (float)$_POST['total_price'];

    if (isset($_FILES['receipt']) && $_FILES['receipt']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = 'receipts/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        $receipt_name = time() . '_' . basename($_FILES['receipt']['name']);
        $receipt_path = $upload_dir . $receipt_name;
        
        if (!move_uploaded_file($_FILES['receipt']['tmp_name'], $receipt_path)) {
            $error_message = 'Failed to upload receipt.';
            header("Location: payment_page.php?" . http_build_query($_GET));
            exit();
        }

        // Fetch student details
        $user_stmt = $conn->prepare("SELECT name, email FROM users WHERE user_id = ?");
        $user_stmt->bind_param("i", $user_id);
        $user_stmt->execute();
        $user_result = $user_stmt->get_result();
        $user = $user_result->fetch_assoc();
        
        if (!$user) {
            $error_message = 'User not found.';
            header("Location: payment_page.php?" . http_build_query($_GET));
            exit();
        }
        
        $student_email = $user['email'];
        $student_name = $user['name'];

        // Start transaction
        $conn->begin_transaction();

        try {
            // Validate all bookings exist and are pending
            foreach ($booking_ids as $booking_id) {
                if ($booking_id <= 0) {
                    throw new Exception("Invalid booking ID: $booking_id");
                }
                
                $check_booking = $conn->prepare("SELECT booking_id FROM bookings WHERE booking_id = ? AND user_id = ? AND status = 'pending'");
                $check_booking->bind_param("ii", $booking_id, $user_id);
                $check_booking->execute();
                $check_result = $check_booking->get_result();
                
                if ($check_result->num_rows === 0) {
                    throw new Exception("Booking ID $booking_id not found, not yours, or already processed");
                }
            }

          
// 1. First validate we have bookings and get first booking
if (empty($bookings)) {
    throw new Exception("No bookings found for payment processing");
}
$first_booking = $bookings[0];

// 2. Set default values for all required fields
$total_sessions = $is_package ? 10 : 1; // Always set total sessions
$completed_sessions = 0; // Default to 0 completed sessions
$start_date = $first_booking['booking_date'] ?? date('Y-m-d'); // Fallback to today
$completion_time = $first_booking['booking_time'] ?? '00:00:00'; // Fallback time
$student_name = $user['name'] ?? 'Student'; // Fallback name

// 3. Use the first booking ID for session
$booking_id_for_session = $first_booking['booking_id'];

// 4. Check if session already exists for this booking
$check_session = $conn->prepare("SELECT session_id FROM student_sessions WHERE booking_id = ?");
$check_session->bind_param("i", $booking_id_for_session);
$check_session->execute();
$session_result = $check_session->get_result();

if ($session_result->num_rows > 0) {
    // Session already exists, get its ID
    $existing_session = $session_result->fetch_assoc();
    $session_id = $existing_session['session_id'];
} else {
    // Create a new session only if it doesn't exist
    $insert_session = $conn->prepare("
        INSERT INTO student_sessions (
            user_id, 
            instructor_id, 
            booking_id,
            total_sessions,
            completed_sessions,
            start_date,
            completion_time,
            student_name
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");

    $insert_session->bind_param(
        "iiiiisss",
        $user_id, 
        $instructor_id,
        $booking_id_for_session,
        $total_sessions,
        $completed_sessions,
        $start_date,
        $completion_time,
        $student_name
    );

    if (!$insert_session->execute()) {
        throw new Exception("Failed to create session record: " . $conn->error);
    }

    $session_id = $conn->insert_id;
}


// 5. Update all bookings (UNCHANGED)
$update_booking = $conn->prepare("
    UPDATE bookings 
    SET payment_slip = ?, status = 'confirmed', session_id = ?
    WHERE booking_id = ? AND user_id = ?
");

foreach ($booking_ids as $booking_id) {
    $update_booking->bind_param("siii", $receipt_path, $session_id, $booking_id, $user_id);
    
    if (!$update_booking->execute()) {
        throw new Exception("Failed to update booking ID: $booking_id - " . $conn->error);
    }
}


            // Commit transaction
            $conn->commit();

            // Prepare session list for email
            $session_list = '';
            foreach ($bookings as $b) {
                $session_list .= "<li>" . date('F j, Y', strtotime($b['booking_date'])) . 
                                 " at " . htmlspecialchars($b['booking_time']) . "</li>";
            }

            // Send confirmation email to student
            $mail = new PHPMailer(true);
            $mail->SMTPDebug = 3; 
            try {
                $mail->isSMTP();
                $mail->Host       = 'smtp.gmail.com';
                $mail->SMTPAuth   = true;
                $mail->Username   = 'azenurain@gmail.com';
                $mail->Password   = 'xezj bopw decf gpty';
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port       = 587;

                $mail->setFrom('azenurain@gmail.com', 'GymMate');
                $mail->addAddress($student_email, $student_name);

                $mail->isHTML(true);
                $mail->Subject = '✅ GymMate Booking Confirmation';
                
                $mail->Body = "
                    <h1>Thank you for your payment!</h1>
                    <p>Your booking has been confirmed. Below are the details:</p>
                    <p><strong>Instructor:</strong> {$booking['full_name']}</p>
                    <p><strong>Total Paid:</strong> RM" . number_format($total_price, 2) . "</p>
                    <p><strong>Sessions:</strong></p>
                    <ul>$session_list</ul>
                    <p>You can view your bookings in your account dashboard.</p>
                    <p>Best regards,<br>GymMate Team</p>
                ";

                $mail->send();
                
                    } catch (Exception $e) {
                error_log("Student email failed: " . $e->getMessage());
            }

            // Send confirmation email to instructor
            $instructor_mail = new PHPMailer(true);
            $instructor_mail->SMTPDebug = 3; 
            try {
                $instructor_mail->isSMTP();
                $instructor_mail->Host       = 'smtp.gmail.com';
                $instructor_mail->SMTPAuth   = true;
                $instructor_mail->Username   = 'azenurain@gmail.com';
                $instructor_mail->Password   = 'xezj bopw decf gpty';
                $instructor_mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                $instructor_mail->Port       = 587;

                $instructor_mail->setFrom('azenurain@gmail.com', 'GymMate');
                $instructor_mail->addAddress($booking['email'], $booking['full_name']);

                $instructor_mail->isHTML(true);
                $instructor_mail->Subject = '✅ New Booking Confirmation';
                
                $instructor_mail->Body = "
                    <h1>New Booking Notification</h1>
                    <p>You have a new confirmed booking from student {$student_name}. Below are the details:</p>
                    <p><strong>Student Name:</strong> {$student_name}</p>
                    <p><strong>Student Email:</strong> {$student_email}</p>
                    <p><strong>Total Amount:</strong> RM" . number_format($total_price, 2) . "</p>
                    <p><strong>Sessions:</strong></p>
                    <ul>$session_list</ul>
                    <p>Please prepare for the sessions accordingly.</p>
                    <p>Best regards,<br>GymMate Team</p>
                ";

                $instructor_mail->send();
                
                    } catch (Exception $e) {
                error_log("Instructor email failed: " . $e->getMessage());
            }
            

            // Delete the slots from availability
            $delete_availability = $conn->prepare("
                DELETE FROM availability 
                WHERE instructor_id = ? 
                AND available_date = ? 
                AND available_time = ?
            ");

            foreach ($bookings as $b) {
                $instructor_id = $b['instructor_id'];
                $booking_date = $b['booking_date'];
                $booking_time = $b['booking_time'];

                $delete_availability->bind_param("iss", $instructor_id, $booking_date, $booking_time);
                $delete_availability->execute();
            }
            $delete_availability->close();


            header("Location: payment_success.php");
            exit();
            
        } catch (Exception $e) {
            // Rollback transaction on error
            $conn->rollback();
            
            // Delete the uploaded file if transaction failed
            if (file_exists($receipt_path)) {
                unlink($receipt_path);
            }
            
            $error_message = 'Payment failed: ' . $e->getMessage();
            error_log("Payment Error: " . $e->getMessage());
            
            // Redirect with error message
            $_SESSION['payment_error'] = $error_message;
            header("Location: payment_page.php?" . http_build_query($_GET));
            exit();
        }
    } else {
        $error_message = 'Please upload a valid receipt.';
        $_SESSION['payment_error'] = $error_message;
        header("Location: payment_page.php?" . http_build_query($_GET));
        exit();
    }
}

// Retrieve error message from session if exists
if (isset($_SESSION['payment_error'])) {
    $error_message = $_SESSION['payment_error'];
    unset($_SESSION['payment_error']);
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Payment Page</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .container {
            max-width: 700px;
            margin: 30px auto;
            padding: 20px;
            border: 2px solid #ccc;
            border-radius: 12px;
            box-shadow: 2px 2px 10px rgba(0,0,0,0.1);
            background: white;
        }
        .instructor-box {
            display: flex;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 20px;
            border-bottom: 1px solid #eee;
        }
        .instructor-box img {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            margin-right: 20px;
            object-fit: cover;
        }
        form {
            margin-top: 20px;
        }
        label {
            display: block;
            margin: 15px 0 8px;
            font-weight: 500;
        }
        input[type="file"], button {
            width: 100%;
            padding: 12px;
            box-sizing: border-box;
        }
        button {
            background: linear-gradient(135deg,  #f85a40 0%,  #f85a40 100%);
            color: white;
            border: none;
            border-radius: 8px;
            margin-top: 20px;
            cursor: pointer;
            font-size: 1.1rem;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        button:hover {
            opacity: 0.9;
            transform: translateY(-2px);
        }
        .no-bookings {
            text-align: center;
            margin-top: 50px;
            font-size: 1.2em;
            color: #888;
        }
        .session-info {
            background-color: #f0f8f0;
            padding: 20px;
            border-radius: 8px;
            margin: 20px 0;
            border-left: 4px solid #4CAF50;
        }
        .session-list {
            margin-top: 15px;
            padding-left: 20px;
        }
        .session-list li {
            margin-bottom: 8px;
            display: flex;
            justify-content: space-between;
        }
        .package-header {
            background: linear-gradient(135deg, #e7f5ff 0%, #d0ebff 100%);
            padding: 15px;
            border-radius: 8px;
            text-align: center;
            margin-bottom: 20px;
            border: 1px dashed  #f85a40;
        }
        .package-header h3 {
            margin: 0;
            color:  #f85a40;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .package-header h3 i {
            margin-right: 10px;
        }
        .error-message {
            color: #d9534f;
            background-color: #f2dede;
            padding: 10px;
            border-radius: 4px;
            margin-bottom: 15px;
            border: 1px solid #ebccd1;
        }
    </style>
</head>
<body>
    <div class="container">
        <?php if (isset($is_package) && $is_package): ?>
            <div class="package-header">
                <h3><i class="fas fa-box"></i> 10-Session Package Payment</h3>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($error_message)): ?>
            <div class="error-message">
                <?php echo htmlspecialchars($error_message); ?>
            </div>
        <?php endif; ?>
        
        <div class="instructor-box">
            <img src="<?= htmlspecialchars($booking['image']) ?>" alt="Instructor">
            <div>
                <h2><?= htmlspecialchars($booking['full_name']) ?></h2>
                <p>Email: <?= htmlspecialchars($booking['email']) ?></p>
            </div>
        </div>

        <div class="session-info">
            <?php if (isset($is_package) && $is_package): ?>
                <p><strong>Package Type:</strong> 10 Training Sessions</p>
                <p><strong>Total Price:</strong> RM<?= number_format($total_price, 2) ?></p>
            <?php else: ?>
                <p><strong>Session Type:</strong> Individual Training Session</p>
                <p><strong>Price:</strong> RM<?= number_format($total_price, 2) ?></p>
            <?php endif; ?>
            
            <p><strong>Scheduled Sessions:</strong></p>
            <ul class="session-list">
                <?php foreach ($bookings as $b): ?>
                    <li>
                        <span><?= date('F j, Y', strtotime($b['booking_date'])) ?></span>
                        <span><?= htmlspecialchars($b['booking_time']) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>

        <form method="POST" enctype="multipart/form-data" onsubmit="return validateForm()">
            <!-- Pass all booking IDs -->
            <?php foreach ($bookings as $b): ?>
                <input type="hidden" name="booking_ids[]" value="<?= $b['booking_id'] ?>">
            <?php endforeach; ?>
            <input type="hidden" name="instructor_id" value="<?= $booking['instructor_id'] ?>">
            <input type="hidden" name="is_package" value="<?= isset($is_package) && $is_package ? 1 : 0 ?>">
            <input type="hidden" name="total_price" value="<?= $total_price ?>">

            <label for="receipt">Upload Payment Receipt (Image or PDF):</label>
            <input type="file" name="receipt" id="receipt" accept="image/*,application/pdf" required>

            <button type="submit" name="pay_submit">
                <i class="fas fa-credit-card me-2"></i> 
                Confirm Payment - RM<?= number_format($total_price, 2) ?>
            </button>
        </form>
    </div>

    <script>
        function validateForm() {
            const receiptInput = document.getElementById('receipt');
            if (receiptInput.files.length === 0) {
                alert('Please upload a payment receipt');
                return false;
            }
            
            const file = receiptInput.files[0];
            const validTypes = ['image/jpeg', 'image/png', 'image/gif', 'application/pdf'];
            
            if (!validTypes.includes(file.type)) {
                alert('Please upload a valid image (JPEG, PNG, GIF) or PDF file');
                return false;
            }
            
            return true;
        }
    </script>
</body>
</html>
<?php ob_end_flush(); ?>