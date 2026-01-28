<?php
session_start();
include 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: student_login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$message = '';

// Fetch current user data
$user_query = $conn->prepare("SELECT name, role, target, profile_pic FROM users WHERE user_id = ?");
$user_query->bind_param("i", $user_id);
$user_query->execute();
$user_result = $user_query->get_result();
$user = $user_result->fetch_assoc();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Handle profile picture upload
    if (!empty($_FILES['profile_pic']['name'])) {
        $target_dir = "uploads/profiles/";
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        
        $imageFileType = strtolower(pathinfo($_FILES['profile_pic']['name'], PATHINFO_EXTENSION));
        $new_filename = 'user_' . $user_id . '_' . time() . '.' . $imageFileType;
        $destination = $target_dir . $new_filename;
        
        // Validate image
        $check = getimagesize($_FILES['profile_pic']['tmp_name']);
        if ($check !== false && in_array($imageFileType, ['jpg', 'jpeg', 'png', 'gif'])) {
            if (move_uploaded_file($_FILES['profile_pic']['tmp_name'], $destination)) {
                // Delete old profile pic if it's not the default
                if ($user['profile_pic'] && $user['profile_pic'] != 'images/default-profile.jpg') {
                    @unlink($user['profile_pic']);
                }
                $user['profile_pic'] = $destination;
            } else {
                $message = '<div class="alert alert-danger">Error uploading image.</div>';
            }
        } else {
            $message = '<div class="alert alert-danger">Invalid image format. Only JPG, JPEG, PNG & GIF are allowed.</div>';
        }
    }
    
    // Update other profile info
    $role = $_POST['role'];
    $target = $_POST['target'];
    
    $update = $conn->prepare("UPDATE users SET role = ?, target = ?, profile_pic = ? WHERE user_id = ?");
    $update->bind_param("sssi", $role, $target, $user['profile_pic'], $user_id);
    
    if ($update->execute()) {
        $message = '<div class="alert alert-success">Profile updated successfully!</div>';
        // Refresh user data
        $user['role'] = $role;
        $user['target'] = $target;
    } else {
        $message = '<div class="alert alert-danger">Error updating profile.</div>';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Profile | GymMate</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@700&family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary: #f85a40;
            --secondary: #1f1f1f;
            --light: #f7f7f7;
            --dark: #12141d;
            --text: #6f6f6f;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: var(--light);
            color: var(--secondary);
            min-height: 100vh;
            display: flex;
            align-items: center;
        }

        .profile-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
            overflow: hidden;
            max-width: 600px;
            margin: 30px auto;
            width: 100%;
        }

        .profile-header {
            background: var(--dark);
            color: white;
            padding: 25px;
            text-align: center;
            position: relative;
        }

        .profile-header h2 {
            font-family: 'Montserrat', sans-serif;
            margin-bottom: 0;
        }

        .profile-content {
            padding: 30px;
        }

        .profile-pic-container {
            text-align: center;
            margin-bottom: 25px;
        }

        .profile-pic {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
            border: 5px solid white;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            cursor: pointer;
            transition: all 0.3s;
        }

        .profile-pic:hover {
            transform: scale(1.05);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }

        .form-label {
            font-weight: 600;
            color: var(--secondary);
            margin-bottom: 8px;
        }

        .form-control {
            border-radius: 8px;
            padding: 12px 15px;
            border: 1px solid #e0e0e0;
            transition: all 0.3s;
        }

        .form-control:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 0.2rem rgba(248, 90, 64, 0.25);
        }

        .btn-update {
            background: var(--primary);
            color: white;
            border: none;
            padding: 12px 25px;
            font-weight: 600;
            border-radius: 8px;
            width: 100%;
            transition: all 0.3s;
        }

        .btn-update:hover {
            background: #e04a32;
            transform: translateY(-2px);
        }

        .file-input {
            display: none;
        }

        .edit-icon {
            position: absolute;
            bottom: 10px;
            right: 10px;
            background: var(--primary);
            color: white;
            width: 36px;
            height: 36px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            box-shadow: 0 3px 10px rgba(0,0,0,0.2);
        }

        @media (max-width: 576px) {
            .profile-container {
                margin: 15px;
            }
            
            .profile-content {
                padding: 20px;
            }
        }

         /*button back to dashboard / booking page */
  
.btn-container {
    display: flex;
    justify-content: flex-end; /* Pushes content to the right */
    width: 100%;
    margin-bottom: 1rem; 
}

.btn-back {
    background-color: var(--primary);
    color: white;
    border: none;
    padding: 0.5rem 1rem;
    border-radius: 6px;
    font-weight: 500;
    transition: all 0.3s ease;
    display: inline-flex;
    align-items: center;
    min-width: 150px;
    max-width: 200px;
    white-space: nowrap;
    margin-left: auto; 
}

.btn-back i {
    margin-right: 0.5rem;
}

/* Mobile responsiveness */
@media (max-width: 768px) {
    .btn-back {
        min-width: 80px;
        padding: 0.4rem 0.8rem;
        font-size: 0.9rem;
    }
    
    .btn-container {
        justify-content: center; 
    }
}
 /*END button back to dashboard / booking page */
    </style>
</head>
<body>
    <div class="profile-container">
        <div class="profile-header">
            <h2>Edit Profile</h2>
           <br>
            <div class="btn-container">
    <a href="student_dashboard.php" class="btn-back">
        <i class="fas fa-arrow-left"></i> Back to Dashboard
    </a>
</div>
        </div>
        
        <div class="profile-content">
            <?php echo $message; ?>
            
            <form method="POST" enctype="multipart/form-data">
                <div class="profile-pic-container">
                    <img src="<?= htmlspecialchars($user['profile_pic'] ?? 'images/default-profile.jpg') ?>" 
                         class="profile-pic" 
                         id="profileDisplay"
                         onclick="document.getElementById('profileInput').click()">
                    <input type="file" name="profile_pic" id="profileInput" class="file-input" accept="image/*">
                    <div class="edit-icon" onclick="document.getElementById('profileInput').click()">
                        <i class="fas fa-camera"></i>
                    </div>
                </div>
                
                <div class="mb-4">
                    <label class="form-label">User Type</label>
                    <select class="form-select" name="role" required>
                        <option value="student" <?= $user['role'] === 'student' ? 'selected' : '' ?>>Student</option>
                        <option value="staff" <?= $user['role'] === 'staff' ? 'selected' : '' ?>>Staff</option>
                    </select>
                </div>
                
                <div class="mb-4">
                    <label class="form-label">Fitness Goals</label>
                    <input type="text" class="form-control" name="target" 
                           value="<?= htmlspecialchars($user['target'] ?? '') ?>" 
                           placeholder="E.g., Achieve Normal BMI, Build Muscle, etc." required>
                </div>
                
                <button type="submit" class="btn btn-update">
                    <i class="fas fa-save me-2"></i> Update Profile
                </button>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Preview image when selected
        document.getElementById('profileInput').addEventListener('change', function(e) {
            if (this.files && this.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    document.getElementById('profileDisplay').src = e.target.result;
                }
                reader.readAsDataURL(this.files[0]);
            }
        });
    </script>
</body>
</html>