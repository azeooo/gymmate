<?php
session_start();
include 'config.php';

$login_error = "";
$email = ""; // For pre-filling email field

// If admin is already logged in, redirect to dashboard
if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    header("Location: admin_dashboard.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    try {
        $stmt = $conn->prepare("SELECT * FROM admin WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $admin = $result->fetch_assoc();

            if (password_verify($password, $admin['password'])) {
                // Set session variables
                $_SESSION['admin_id'] = $admin['admin_id'];
                $_SESSION['admin_email'] = $admin['email'];
                $_SESSION['admin_logged_in'] = true;

                // Redirect to dashboard
                header("Location: admin_dashboard.php");
                exit();
            }
        }
        $login_error = "❌ Invalid email or password";
    } catch (Exception $e) {
        error_log("Login error: " . $e->getMessage());
        $login_error = "❌ System error. Please try again later.";
    }
} else if (isset($_SESSION['admin_email'])) {
    // Pre-fill email if stored in session
    $email = $_SESSION['admin_email'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Admin Login - GymMate</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@700&family=Poppins:wght@400;500;600&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" />
    <link rel="stylesheet" href="styles.css?v=<?php echo time(); ?>" />
    <style>
        <?php include 'styles.css'; ?>
        .error {
            color: #dc3545;
            text-align: center;
            margin-top: 15px;
        }
    </style>
</head>
<body>
<div class="navbar">
    <a href="index.php" class="logo">GymMate</a>
    <div class="nav-links">
        <a href="student_login.php">User Login</a>
        <a href="student_register.php">User Registration</a>
        <a href="instructor_login.php">Instructor Login</a>
        <a href="admin_login.php">Admin Login</a>
    </div>
</div>

<div class="container form-container">
    <h2 class="text-center">Admin Login</h2>
    <p class="text-center">Enter your credentials to log in</p>

    <?php if (!empty($login_error)) { echo "<p class='error'>$login_error</p>"; } ?>

    <form method="POST" action="admin_login.php" autocomplete="off">
        <input
            type="email"
            class="form-control"
            name="email"
            placeholder="Admin email"
            required
            value="<?php echo htmlspecialchars($email); ?>"
        />
        <input
            type="password"
            class="form-control mt-3"
            name="password"
            placeholder="Password"
            required
        />
        <button type="submit" class="btn btn-primary w-100 mt-3">Login</button>
    </form>
</div>
</body>
</html>
