<?php
session_start();
require 'vendor/autoload.php';
include 'config.php';
date_default_timezone_set('Asia/Kuala_Lumpur');

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\SMTP;

$message = '';
$is_success = false;

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST["email"]);

    // Check if email exists
    $stmt = $conn->prepare("SELECT user_id, name FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        $verification_code = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
        $expires = date("Y-m-d H:i:s", strtotime("+15 minutes"));
        
        // Store in database
        $update_stmt = $conn->prepare("UPDATE users SET reset_code = ?, reset_code_expires = ? WHERE email = ?");
        $update_stmt->bind_param("sss", $verification_code, $expires, $email);
        
        if ($update_stmt->execute()) {
            $_SESSION['reset_email'] = $email;
            
            // Configure PHPMailer with timeout settings
            $mail = new PHPMailer(true);
            try {
                // Server settings with timeout configuration
                $mail->isSMTP();
                $mail->Host       = 'smtp.gmail.com'; // Replace with your SMTP server
                $mail->SMTPAuth   = true;
                $mail->Username   = 'azenurain@gmail.com'; // Replace with your email
                $mail->Password   = 'nbwv vjtj mqjy oxnm'; // Replace with app password
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port       = 587;
               

                // Timeout settings
                $mail->Timeout = 15; // 15 seconds timeout
                $mail->SMTPOptions = array(
                    'ssl' => array(
                        'verify_peer' => false,
                        'verify_peer_name' => false,
                        'allow_self_signed' => true
                    )
                );
                
                // Recipients
                $mail->setFrom('azenurain@gmail.com', 'GymMate');
                $mail->addAddress($email, $user['name']);
                
                // Content
                $mail->isHTML(true);
                $mail->Subject = 'Your Password Reset Code';
                $mail->Body    = "
                    <h2>Password Reset Request</h2>
                    <p>Hello {$user['name']},</p>
                    <p>Your verification code is: <strong>{$verification_code}</strong></p>
                    <p>This code will expire in 15 minutes.</p>
                    <p>If you didn't request this, please ignore this email.</p>
                ";
                
                $mail->send();
                header("Location: verify_code.php");
                exit();
            } catch (Exception $e) {
                // Store code in session even if email fails
                $_SESSION['manual_code'] = $verification_code;
                $message = "We couldn't send the email, but here's your code: <strong>{$verification_code}</strong>";
                $is_success = true;
                error_log("Mailer Error: " . $e->getMessage());
            }
        } else {
            $message = "Database error. Please try again.";
        }
    } else {
        $message = "Email not found in our system.";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Forgot Password | GymMate</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="css/auth.css">
    <style>
        .loading-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 9999;
            justify-content: center;
            align-items: center;
        }
        .spinner {
            width: 3rem;
            height: 3rem;
        }
    </style>
</head>
<body>
    <!-- Loading overlay -->
    <div class="loading-overlay">
        <div class="spinner-border text-primary" role="status">
            <span class="visually-hidden">Loading...</span>
        </div>
    </div>

    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-header">
                <h1><i class="fas fa-key"></i> Reset Password</h1>
                <p>Enter your email to receive a verification code</p>
            </div>
            
            <?php if ($message): ?>
                <div class="alert alert-<?= $is_success ? 'success' : 'danger' ?>">
                    <?= $message ?>
                </div>
            <?php endif; ?>

            <form method="POST" class="auth-form" id="resetForm">
                <div class="form-group">
                    <label for="email">Email Address</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                        <input type="email" class="form-control" id="email" name="email" required>
                    </div>
                </div>
                
                <button type="submit" class="btn btn-primary w-100 mt-3" id="submitBtn">
                    <i class="fas fa-paper-plane me-2"></i> Send Verification Code
                </button>
                
                <div class="auth-footer mt-3">
                    <a href="student_login.php"><i class="fas fa-arrow-left me-2"></i> Back to Login</a>
                </div>

                <div class="auth-footer mt-3">
                    <a href="verify_code.php"><i class="fas fa-arrow-right me-2"></i> Go to Verify Code </a>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Show loading spinner on form submission
        document.getElementById('resetForm').addEventListener('submit', function() {
            document.querySelector('.loading-overlay').style.display = 'flex';
            document.getElementById('submitBtn').disabled = true;
        });
        
        // Hide spinner if page reloads due to error
        window.addEventListener('load', function() {
            document.querySelector('.loading-overlay').style.display = 'none';
        });
    </script>
</body>
</html>