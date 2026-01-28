<?php
session_start();
include 'config.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

// Initialize variables
$user = [];
$error = '';
$success = '';
$upload_error = '';

// Fetch user data
if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $result = $conn->query("SELECT * FROM users WHERE user_id = $id");
    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
    } else {
        $error = "User not found!";
        $_SESSION['error_message'] = $error;
        header("Location: manage_users.php");
        exit();
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $conn->real_escape_string(trim($_POST['name']));
    $email = $conn->real_escape_string(trim($_POST['email']));
    $role = $conn->real_escape_string($_POST['role']);
    $id = intval($_POST['user_id']);

    // Validate inputs
    if (empty($name) || empty($email)) {
        $error = "Name and email are required fields!";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format!";
    } else {
        // Check if email exists for another user
        $check = $conn->query("SELECT user_id FROM users WHERE email = '$email' AND user_id != $id");
        if ($check->num_rows > 0) {
            $error = "Email already exists for another user!";
        } else {
            // Update basic info
            $update_sql = "UPDATE users SET 
                name = '$name',
                email = '$email',
                role = '$role'
                WHERE user_id = $id";

            if ($conn->query($update_sql)) {
                // Handle profile picture upload
                if (!empty($_FILES['profile_pic']['name'])) {
                    $target_dir = "uploads/users/";
                    if (!file_exists($target_dir)) {
                        mkdir($target_dir, 0755, true);
                    }
                    
                    $file_extension = strtolower(pathinfo($_FILES["profile_pic"]["name"], PATHINFO_EXTENSION));
                    $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
                    
                    if (in_array($file_extension, $allowed_extensions)) {
                        // Delete old profile picture if exists
                        if (!empty($user['profile_pic']) && file_exists($user['profile_pic'])) {
                            unlink($user['profile_pic']);
                        }
                        
                        $new_filename = uniqid() . '.' . $file_extension;
                        $target_file = $target_dir . $new_filename;
                        
                        if (move_uploaded_file($_FILES["profile_pic"]["tmp_name"], $target_file)) {
                            $conn->query("UPDATE users SET profile_pic = '$target_file' WHERE user_id = $id");
                        } else {
                            $upload_error = "File upload failed!";
                        }
                    } else {
                        $upload_error = "Invalid file type. Allowed: " . implode(', ', $allowed_extensions);
                    }
                }

                $success = "User updated successfully!";
                // Don't redirect here - let the page show the success message
            } else {
                $error = "Database error: " . $conn->error;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Edit User</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #ff5a3c;
            --secondary-color: #1e1e1e;
            --accent-color: #00d4ff;
            --light-color: #f8f9fa;
            --dark-color: #343a40;
            --success-color: #28a745;
            --warning-color: #ffc107;
            --danger-color: #dc3545;
            --info-color: #17a2b8;
        }
        
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Poppins', sans-serif;
        }
        
        body {
            background-color: #f5f5f5;
            color: var(--secondary-color);
        }
        
        /* Navigation Styles */
        .admin-nav {
            background-color: var(--secondary-color);
            color: white;
            padding: 1rem 2rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .nav-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .nav-brand {
            display: flex;
            align-items: center;
            font-size: 1.5rem;
            font-weight: 600;
        }
        
        .brand-logo {
            margin-right: 15px;
        }
        
        .nav-menu {
            display: flex;
            list-style: none;
        }
        
        .nav-menu li {
            margin-left: 2rem;
        }
        
        .nav-menu a {
            color: white;
            text-decoration: none;
            display: flex;
            align-items: center;
            transition: color 0.3s;
        }
        
        .nav-menu a:hover {
            color: var(--accent-color);
        }
        
        .nav-menu a i {
            margin-right: 8px;
        }
        
        .active {
            color: var(--primary-color) !important;
        }
        
        .logout-btn {
            color: var(--danger-color) !important;
        }
        
        /* Main Content Styles */
        .dashboard-container {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 2rem;
        }
        
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }
        
        .header h1 {
            color: var(--secondary-color);
            font-size: 1.8rem;
            display: flex;
            align-items: center;
        }
        
        .header h1 i {
            margin-right: 10px;
            color: var(--primary-color);
        }
        
        /* Form Styles */
        .card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            overflow: hidden;
            margin-bottom: 2rem;
        }
        
        .card-body {
            padding: 2rem;
        }
        
        .form-container {
            margin-bottom: 2rem;
        }
        
        .form-row {
            display: flex;
            gap: 2rem;
            margin-bottom: 1.5rem;
        }
        
        .form-column {
            flex: 1;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: var(--secondary-color);
        }
        
        .form-group input,
        .form-group select {
            width: 100%;
            padding: 0.8rem 1rem;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 0.95rem;
            transition: all 0.3s;
        }
        
        .form-group input:focus,
        .form-group select:focus {
            border-color: var(--primary-color);
            outline: none;
            box-shadow: 0 0 0 3px rgba(255,90,60,0.1);
        }
        
        /* Photo Upload Styles */
        .photo-upload {
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        
        .current-photo {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            background-color: #f0f0f0;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1rem;
            overflow: hidden;
            border: 3px solid #e0e0e0;
        }
        
        .current-photo i {
            font-size: 3rem;
            color: #aaa;
        }
        
        .current-photo img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .photo-upload input[type="file"] {
            width: 100%;
            max-width: 250px;
        }
        
        /* Button Styles */
        .btn-secondary {
            background-color: var(--primary-color);
            color: white;
            padding: 0.6rem 1.5rem;
            border-radius: 5px;
            text-decoration: none;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            font-size: 0.9rem;
        }
        
        .btn-secondary:hover {
            background-color: #e04a2d;
            transform: translateY(-2px);
        }
        
        .btn-secondary i {
            margin-right: 8px;
        }
        
        .btn-primary {
            background-color: var(--primary-color);
            color: white;
            border: none;
            padding: 0.8rem 2rem;
            border-radius: 6px;
            font-size: 1rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
        }
        
        .btn-primary:hover {
            background-color: #e04a2d;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(255,90,60,0.2);
        }
        
        .btn-primary i {
            margin-right: 8px;
        }
        
        .form-footer {
            display: flex;
            justify-content: flex-end;
            margin-top: 1rem;
            padding-top: 1.5rem;
            border-top: 1px solid #eee;
        }
        
        /* Alert Styles */
        .alert {
            padding: 1rem;
            margin-bottom: 1.5rem;
            border-radius: 6px;
            font-size: 0.95rem;
        }
        
        .alert-success {
            background-color: rgba(40,167,69,0.1);
            border-left: 4px solid var(--success-color);
            color: var(--success-color);
        }
        
        .alert-danger {
            background-color: rgba(220,53,69,0.1);
            border-left: 4px solid var(--danger-color);
            color: var(--danger-color);
        }
        
        /* Responsive Styles */
        @media (max-width: 768px) {
            .form-row {
                flex-direction: column;
                gap: 0;
            }
            
            .nav-container {
                flex-direction: column;
            }
            
            .nav-menu {
                margin-top: 1rem;
                flex-wrap: wrap;
                justify-content: center;
            }
            
            .nav-menu li {
                margin: 0.5rem;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation Bar -->
    <nav class="admin-nav">
        <div class="nav-container">
            <div class="nav-brand">
                <img src="images/LOGOGM.png" alt="Your Logo" class="brand-logo" style="height: 50px; width: auto;">
                Fitness Hub 
            </div>
            <ul class="nav-menu">
                <li><a href="admin_dashboard.php"><i class="fas fa-home"></i> Dashboard</a></li>
                <li><a href="manage_instructors.php"><i class="fas fa-chalkboard-teacher"></i> Manage Instructors</a></li>
                <li><a href="manage_users.php" class="active"><i class="fas fa-users-cog"></i> Manage Users</a></li>
                <li><a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </div>
    </nav>

    <div class="dashboard-container">
        <div class="header">
            <h1><i class="fas fa-user-edit"></i> Edit User</h1>
            <a href="manage_users.php" class="btn-secondary">
                <i class="fas fa-arrow-left"></i> Back to Users
            </a>
        </div>

        <?php if(!empty($error)): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php elseif(!empty($upload_error)): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($upload_error) ?></div>
        <?php elseif(!empty($success)): ?>
            <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <div class="card">
            <div class="card-body">
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="user_id" value="<?= htmlspecialchars($user['user_id']) ?>">
                    
                    <div class="form-row">
                        <!-- Left Column -->
                        <div class="form-column">
                            <div class="form-group">
                                <label>Profile Picture</label>
                                <div class="photo-upload">
                                    <div class="current-photo">
                                        <?php if(!empty($user['profile_pic'])): ?>
                                            <img src="<?= htmlspecialchars($user['profile_pic']) ?>" alt="User Photo">
                                        <?php else: ?>
                                            <i class="fas fa-user"></i>
                                        <?php endif; ?>
                                    </div>
                                    <input type="file" name="profile_pic" accept="image/*">
                                </div>
                            </div>
                        </div>
                        
                        <!-- Right Column -->
                        <div class="form-column">
                            <div class="form-group">
                                <label>Full Name</label>
                                <input type="text" name="name" value="<?= htmlspecialchars($user['name']) ?>" required>
                            </div>

                            <div class="form-group">
                                <label>Email Address</label>
                                <input type="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" required>
                            </div>

                            <div class="form-group">
                                <label>User Role</label>
                                <select name="role" required>
                                    <option value="student" <?= $user['role'] === 'student' ? 'selected' : '' ?>>Student</option>
                                    <option value="staff" <?= $user['role'] === 'staff' ? 'selected' : '' ?>>Staff</option>
                                    <option value="admin" <?= $user['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="form-footer">
                        <button type="submit" class="btn-primary">
                            <i class="fas fa-save"></i> Save Changes
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        // Check if the browser supports notifications
        function checkNotificationSupport() {
            if (!("Notification" in window)) {
                console.log("This browser does not support desktop notification");
                return false;
            }
            return true;
        }

        // Request permission for notifications
        function requestNotificationPermission() {
            if (checkNotificationSupport()) {
                Notification.requestPermission().then(permission => {
                    if (permission === "granted") {
                        console.log("Notification permission granted");
                    }
                });
            }
        }

        // Show a notification
        function showNotification(title, message) {
            if (checkNotificationSupport() && Notification.permission === "granted") {
                const notification = new Notification(title, {
                    body: message,
                    icon: 'images/LOGOGM.png' // Optional: path to your notification icon
                });
                
                // Close the notification after 5 seconds
                setTimeout(() => {
                    notification.close();
                }, 5000);
            }
        }

        // Request permission when page loads
        document.addEventListener('DOMContentLoaded', () => {
            requestNotificationPermission();
            
            // Show notification if there's a success message
            <?php if(!empty($success)): ?>
                showNotification('Success', '<?= addslashes($success) ?>');
                // Redirect after 2 seconds
                setTimeout(() => {
                    window.location.href = 'manage_users.php';
                }, 2000);
            <?php endif; ?>
        });
    </script>
</body>
</html>