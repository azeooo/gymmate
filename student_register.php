<?php
include 'config.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = $_POST["name"];
    $email = $_POST["email"];
    $password = password_hash($_POST["password"], PASSWORD_DEFAULT);
    
    $role = "student"; // Default role is student

    // Check if email already exists
    $checkEmail = $conn->prepare("SELECT * FROM users WHERE email = ?");
    $checkEmail->bind_param("s", $email);
    $checkEmail->execute();
    $result = $checkEmail->get_result();

    if ($result->num_rows > 0) {
        // redirect with error query string or display styled message
        echo "<script>
            alert('❌ Email already exists!');
            window.location.href = 'student_register.php';
        </script>";
    } else {
        $stmt = $conn->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $name, $email, $password, $role);

        if ($stmt->execute()) {
            // Redirect to registration form with success popup
            header("Location: student_register.php?register=success");
            exit();
        } else {
            echo "Error: " . $conn->error;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student/Staff Registration - GymMate</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@700&family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="styles.css?v=<?php echo time(); ?>">
    <style>

.popup {
    position: fixed;
    top: 40px;
    left: 50%;
    transform: translateX(-50%);
    background: #fff;
    color: #333;
    padding: 16px 30px;
    border-radius: 12px;
    box-shadow: 0 8px 20px rgba(0,0,0,0.1);
    z-index: 9999;
    font-weight: 500;
    font-size: 16px;
    opacity: 0;
    pointer-events: none;
    transition: all 0.3s ease-in-out;
    border-left: 6px solid #4CAF50;
}

/* Show animation */
.popup.show {
    opacity: 1;
    pointer-events: auto;
}

/* Hidden by default */
.popup.hidden {
    display: block;
    opacity: 0;
}</style>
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
        <h2 class="text-center">Student/Staff Registration</h2>
        <p class="text-center">Create a new account</p>
        <form action="student_register.php" method="POST">
            <input type="text" class="form-control" name="name" placeholder="Full Name" required>
            <input type="email" class="form-control" name="email" placeholder="Email" required>
            <input type="password"  class="form-control" name="password" placeholder="Password" required>
            
            <div class="text-center">
            <button type="submit" class="btn btn-primary w-100">Register</button></div>
        </form>
        
    </div>

<!-- Popup Box -->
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


<?php if (isset($_GET['register']) && $_GET['register'] === 'success'): ?>
    <script>
        window.onload = function() {
            showPopup("✅ You have successfully registered!");
        };
    </script>
<?php endif; ?>
</body>
</html>



