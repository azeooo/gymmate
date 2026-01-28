<?php
session_start();
include 'config.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

// Initialize variables
$error = '';
$success = '';
$form_data = [];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Collect and sanitize data
    $form_data = [
        'name' => $conn->real_escape_string(trim($_POST['name'])),
        'email' => $conn->real_escape_string(trim($_POST['email'])),
        'role' => $conn->real_escape_string($_POST['role']),
        'target' => $conn->real_escape_string($_POST['target']),
        'preferred_goal' => $conn->real_escape_string($_POST['preferred_goal']),
        'preferred_gender' => $conn->real_escape_string($_POST['preferred_gender'])
    ];

    // Validate required fields
    if (empty($form_data['name']) || empty($form_data['email']) || empty($_POST['password'])) {
        $error = 'Name, email, and password are required fields.';
    } elseif (!filter_var($form_data['email'], FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email format.';
    } else {
        // Check if email exists
        $check = $conn->query("SELECT user_id FROM users WHERE email = '{$form_data['email']}'");
        if ($check->num_rows > 0) {
            $error = 'Email already exists in system.';
        } else {
            // Handle password
            $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

            // Handle profile picture upload
            $profile_pic = null;
            if (!empty($_FILES['profile_pic']['name'])) {
                $target_dir = "uploads/users/";
                if (!file_exists($target_dir)) {
                    mkdir($target_dir, 0755, true);
                }
                
                $file_ext = pathinfo($_FILES['profile_pic']['name'], PATHINFO_EXTENSION);
                $allowed = ['jpg', 'jpeg', 'png', 'gif'];
                
                if (in_array(strtolower($file_ext), $allowed)) {
                    $file_name = uniqid() . '.' . $file_ext;
                    $target_file = $target_dir . $file_name;
                    
                    if (move_uploaded_file($_FILES['profile_pic']['tmp_name'], $target_file)) {
                        $profile_pic = $target_file;
                    } else {
                        $error = 'File upload failed.';
                    }
                } else {
                    $error = 'Invalid file type. Allowed: ' . implode(', ', $allowed);
                }
            }

            if (empty($error)) {
                // Insert into database
                $sql = "INSERT INTO users (
                    name, email, password, role, target, 
                    preferred_goal, preferred_gender, profile_pic, created_at
                ) VALUES (
                    '{$form_data['name']}', '{$form_data['email']}', '$password',
                    '{$form_data['role']}', '{$form_data['target']}',
                    '{$form_data['preferred_goal']}', '{$form_data['preferred_gender']}',
                    " . ($profile_pic ? "'$profile_pic'" : "NULL") . ",
                    NOW()
                )";

                if ($conn->query($sql)) {
                    header("Location: manage_users.php");
                    exit();
                } else {
                    $error = 'Database error: ' . $conn->error;
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Add New User</title>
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
        
        .photo-upload {
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        
        .photo-placeholder {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            background-color: #f0f0f0;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1rem;
            overflow: hidden;
            border: 3px solid #e0e0e0;
        }
        
        .photo-placeholder i {
            font-size: 3rem;
            color: #aaa;
        }
        
        .photo-placeholder img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .photo-upload input[type="file"] {
            width: 100%;
            max-width: 250px;
        }
        
        .form-footer {
            display: flex;
            justify-content: flex-end;
            margin-top: 1rem;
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
        
        .required-field::after {
            content: " *";
            color: var(--danger-color);
        }
        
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

            .notification {
                width: calc(100% - 40px);
                right: 20px;
                left: 20px;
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
            <h1><i class="fas fa-user-plus"></i> Add New User</h1>
            <a href="manage_users.php" class="btn-secondary">
                <i class="fas fa-arrow-left"></i> Back to Users
            </a>
        </div>

        <?php if(!empty($error)): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <div class="card">
            <div class="card-body">
                <form method="POST" enctype="multipart/form-data">
                     <div class="form-row">
                        <!-- Left Column -->
                        <div class="form-column">
                            <div class="form-group">
                                <div class="photo-upload">
                                    <div class="photo-placeholder">
                                        <i class="fas fa-user"></i>
                                    </div>
                                    <input type="file" name="profile_pic" accept="image/*">
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="required-field">Full Name</label>
                                <input type="text" name="name" value="<?= htmlspecialchars($form_data['name'] ?? '') ?>" required>
                            </div>

                            <div class="form-group">
                                <label class="required-field">Email Address</label>
                                <input type="email" name="email" value="<?= htmlspecialchars($form_data['email'] ?? '') ?>" required>
                            </div>

                            <div class="form-group">
                                <label class="required-field">Password</label>
                                <input type="password" name="password" required>
                            </div>
                        </div>

                        <!-- Right Column -->
                        <div class="form-column">
                            <div class="form-group">
                                <label class="required-field">User Role</label>
                                <select name="role" required>
                                    <option value="student" <?= ($form_data['role'] ?? '') === 'student' ? 'selected' : '' ?>>Student</option>
                                    <option value="staff" <?= ($form_data['role'] ?? '') === 'staff' ? 'selected' : '' ?>>Staff</option>
                                    <option value="admin" <?= ($form_data['role'] ?? '') === 'admin' ? 'selected' : '' ?>>Admin</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label>Fitness Target</label>
                                <select name="target">
                                    <option value="">Select Target</option>
                                    <option value="weight_loss" <?= ($form_data['target'] ?? '') === 'weight_loss' ? 'selected' : '' ?>>Weight Loss</option>
                                    <option value="muscle_gain" <?= ($form_data['target'] ?? '') === 'muscle_gain' ? 'selected' : '' ?>>Muscle Gain</option>
                                    <option value="endurance" <?= ($form_data['target'] ?? '') === 'maintain_fitness' ? 'selected' : '' ?>>Maintain Fitness</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label>Preferred Goal</label>
                                <select name="preferred_goal">
                                    <option value="">Select Goal</option>
                                    <option value="strength" <?= ($form_data['preferred_goal'] ?? '') === 'strength_training' ? 'selected' : '' ?>>Strength Training</option>
                                    <option value="flexibility" <?= ($form_data['preferred_goal'] ?? '') === 'yoga' ? 'selected' : '' ?>>Yoga</option>
                                    <option value="cardio" <?= ($form_data['preferred_goal'] ?? '') === 'cardio' ? 'selected' : '' ?>>Cardio</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label>Preferred Gender</label>
                                <select name="preferred_gender">
                                    <option value="">No Preference</option>
                                    <option value="male" <?= ($form_data['preferred_gender'] ?? '') === 'male' ? 'selected' : '' ?>>Male</option>
                                    <option value="female" <?= ($form_data['preferred_gender'] ?? '') === 'female' ? 'selected' : '' ?>>Female</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="form-footer">
                        <button type="submit" class="btn-primary">
                            <i class="fas fa-save"></i> Create User
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

  
</body>
</html>