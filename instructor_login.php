<?php
session_start();
include 'config.php'; 

$login_error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    // Query instructor details by email
    $stmt = $conn->prepare("SELECT * FROM instructors WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    $instructor = $result->fetch_assoc();

    if ($instructor && password_verify($password, $instructor['password'])) {
        //  Login successful — set session values
        $_SESSION['instructor_id'] = $instructor['instructor_id'];
        $_SESSION['instructor_name'] = $instructor['full_name'];

        //  Set login notification session flag for popup
        $_SESSION['login_success'] = true;

        //  Redirect to dashboard
        header("Location: instructor_dashboard.php");
        exit();
    } else {
   
        $login_error = "❌ Invalid email or password.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Instructor Login - GymMate</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@700&family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="styles.css?v=<?php echo time(); ?>">

</head>
<body>

    <div class="navbar">
        <a href="index.php" class="logo">GymMate</a>
        <div class="nav-links">
            <a href="student_login.php">User Login</a>
            <a href="student_register.php">User Registration</a>
            <a href="instructor_login.php">Instructor Login</a>
            <a href="admin_logIn.php">Admin Login</a>
        </div>
    </div>

    <div class="container form-container">
        <h2 class="text-center">Instructor Login</h2>
        <p class="text-center">Enter your credentials to log in</p>
        <form method="POST">
            <input type="text" class="form-control" name="email" placeholder="Enter your email" required>
            <input type="password" class="form-control" name="password" placeholder="Enter your password" required>
            <div class="text-center">
                <button type="submit" class="btn btn-primary w-100">Login</button>
            </div>
        </form>
        <?php if (!empty($login_error)) : ?>
            <div class="error"><?php echo $login_error; ?></div>
        <?php endif; ?>
    </div>

    <script>
        function showPopup(message, color = '#4CAF50') {
            const popup = document.createElement('div');
            popup.className = 'popup';
            popup.style.backgroundColor = color;
            popup.innerText = message;
            document.body.appendChild(popup);

            // Show popup
            setTimeout(() => {
                popup.classList.add('show');
            }, 100);

            // Hide after 3 seconds
            setTimeout(() => {
                popup.classList.remove('show');
                setTimeout(() => popup.remove(), 400);
            }, 3000);
        }
    </script>

    <?php if (isset($_GET['login']) && $_GET['login'] === 'success') : ?>
        <script>
            window.onload = function() {
                showPopup("🎉 You have successfully logged in!");
            };
        </script>
    <?php endif; ?>

</body>
</html>
