<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'vendor/autoload.php';  // Load PHPMailer

function sendResetEmail($email, $token) {
    $mail = new PHPMailer(true);
    
    try {
        // SMTP Configuration
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com'; // provider
        $mail->SMTPAuth = true;
        $mail->Username = '@gmail.com'; // Replace w Gmail
        $mail->Password = 'password'; // Use App Password
        $mail->SMTPSecure = 'tls';
        $mail->Port = 587;

        // Email Details
        $mail->setFrom('your-email@gmail.com', 'GymMate');
        $mail->addAddress($email);
        $mail->Subject = "Password Reset Request";
        $mail->isHTML(true);
        $resetLink = "http://localhost/gymmate/reset_password.php?token=$token";
        $mail->Body = "Click the link below to reset your password:<br><a href='$resetLink'>$resetLink</a>";

        $mail->send();
        return true;
    } catch (Exception $e) {
        return false;
    }
}
?>
