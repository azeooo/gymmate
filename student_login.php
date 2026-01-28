<?php
session_start();
include 'config.php'; 

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST["email"]);
    $password = $_POST["password"];

    if (empty($email) || empty($password)) {
        header("Location: student_login.php?error=empty");
        exit();
    }

    $stmt = $conn->prepare("SELECT user_id, name, password, role FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

    if ($user && password_verify($password, $user["password"])) {
        $_SESSION["user_id"] = $user["user_id"];
        $_SESSION["role"] = $user["role"];
        $_SESSION["user_name"] = $user["name"]; 

        header("Location: student_dashboard.php?login=success");
        exit();
    } else {
        header("Location: student_login.php?error=invalid");
        exit();
    }

    $stmt->close();
    $conn->close();
}
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - GymMate</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@700&family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="styles.css?v=<?php echo time(); ?>">
    <style>

        body {
            background: #f7f7f7;
            font-family: 'Poppins', sans-serif;
        }
        .login-container {
            max-width: 500px;
            margin: 100px auto;
            padding: 40px;
            background: white;
            border-radius: 8px;
            box-shadow: 0 15px 30px rgba(0,0,0,0.08);
        }
    </style>
</head>
    <title>Student Login</title>
   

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
        <h2 class="text-center">Students/Staff Login</h2>
        <p class="text-center">Enter your credentials to log in</p>
        <form action="student_login.php" method="POST">
            <input type="email" class="form-control" name="email" placeholder="Enter your email" required>
            <input type="password" class="form-control" name="password" placeholder="Enter your password" required>
            <div class="text-center">
                <p><a href="forgot_password.php">Forgot Password?</a></p>
            
            </div>
            <button type="submit" class="btn btn-primary w-100">Login</button>
        </form>
    </div>

   

    <?php if (isset($_GET['error'])): ?>
        <p style="color: red;">
            <?php 
                if ($_GET['error'] === 'empty') echo "Please fill in all fields.";
                elseif ($_GET['error'] === 'invalid') echo "Invalid email or password.";
            ?>
        </p>
    <?php endif; ?>
</div>

<!-- Popup -->
<div id="popup" class="popup hidden">
    <p id="popup-message"></p>
</div>

<script>
    function showPopup(message) {
        const popup = document.getElementById('popup');
        const msg = document.getElementById('popup-message');
        msg.textContent = message;

        popup.classList.remove('hidden');
        popup.classList.add('show');

        setTimeout(() => {
            popup.classList.remove('show');
            popup.classList.add('hidden');
        }, 3000);
    }
</script>

<?php if (isset($_GET['booking']) && $_GET['booking'] === 'success') : ?>
<script>
    window.onload = function() {
        showPopup("✅ Booking successful! See you at your session.");
    };
</script>
<?php endif; ?>

</body>
</html>
