<?php
session_start();
include 'config.php';

if (!isset($_SESSION['reset_email'])) {
    header("Location: forgot_password.php");
    exit();
}

$error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $entered_code = $_POST['verification_code'];
    
    $stmt = $conn->prepare("SELECT reset_code, reset_code_expires FROM users WHERE email = ?");
    $stmt->bind_param("s", $_SESSION['reset_email']);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    
    if ($user && $user['reset_code'] === $entered_code && strtotime($user['reset_code_expires']) > time()) {
        $_SESSION['code_verified'] = true;
        header("Location: reset_password.php");
        exit();
    } else {
        $error = "Invalid or expired verification code";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Verify Code | GymMate</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="css/auth.css">
</head>
<body>
    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-header">
                <h1><i class="fas fa-shield-alt"></i> Verify Code</h1>
                <p>Enter the 6-digit code sent to <?= $_SESSION['reset_email'] ?></p>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-danger"><?= $error ?></div>
            <?php endif; ?>

            <form method="POST" class="auth-form">
                <div class="form-group">
                    <label for="verification_code">Verification Code</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-lock"></i></span>
                        <input type="text" class="form-control" id="verification_code" 
                               name="verification_code" pattern="\d{6}" required>
                    </div>
                </div>
                
                <button type="submit" class="btn btn-primary w-100 mt-3">
                    <i class="fas fa-check-circle me-2"></i> Verify Code
                </button>

                
                <div class="auth-footer mt-3">
                    <a href="forgot_password.php"><i class="fas fa-arrow-left me-2"></i> Try another email</a>
                </div>

                <div class="auth-footer mt-3">
                    <a href="student_login.php"><i class="fas fa-arrow-left me-2"></i> Back to Login</a>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>