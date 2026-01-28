<?php
session_start();
include 'config.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

// Initialize variables
$instructor = [];
$error = '';
$success = '';

// Fetch instructor data
if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $stmt = $conn->prepare("SELECT * FROM instructors WHERE instructor_id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $instructor = $result->fetch_assoc();
    
    if (!$instructor) {
        header("Location: manage_instructors.php");
        exit();
    }
} else {
    header("Location: manage_instructors.php");
    exit();
}

// Mappings for ENUM conversions
$fitnessGoalMap = [
    'weight_loss' => 'Weight Loss',
    'muscle_gain' => 'Muscle Gain',
    'maintain_fitness' => 'Maintain Fitness'
];

// Process form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit'])) {
    try {
        // Process form data
        $full_name = $_POST['full_name'];
        $email = $_POST['email'];
        $password = !empty($_POST['password']) ? password_hash($_POST['password'], PASSWORD_DEFAULT) : $instructor['password'];
        $description = $_POST['description'];
        
        // Convert form values to database formats
        $fitness_goal = match ($_POST['fitness_goal']) {
            'Weight Loss' => 'weight_loss',
            'Muscle Gain' => 'muscle_gain',
            'Maintain Fitness' => 'maintain_fitness',
            default => throw new Exception("Invalid fitness goal")
        };
        
        $experience_level = strtolower($_POST['experience_level']);
        $gender_preference = strtolower($_POST['gender_preference']);
        $specialization = $_POST['specialization'];

        // Convert price values
        $price_per_session = (float) str_replace('RM', '', $_POST['price_per_session']);
        $price_10_sessions = (float) str_replace('RM', '', $_POST['price_10_sessions']);

        // Handle image upload
        $image = $instructor['image'];
        if ($_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'gif'];
            
            if(in_array($ext, $allowed)) {
                $upload_dir = 'uploads/instructors/';
                if(!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);
                
                $new_name = uniqid() . '.' . $ext;
                $target = $upload_dir . $new_name;
                
                if(move_uploaded_file($_FILES['image']['tmp_name'], $target)) {
                    // Delete old image if exists
                    if($image && file_exists($image)) unlink($image);
                    $image = $target;
                }
            } else {
                throw new Exception("Invalid image file type");
            }
        }

        // Update query
        $stmt = $conn->prepare("UPDATE instructors SET
            full_name = ?,
            email = ?,
            password = ?,
            description = ?,
            fitness_goal = ?,
            experience_level = ?,
            gender_preference = ?,
            image = ?,
            specialization = ?,
            price_per_session = ?,
            price_10_sessions = ?
            WHERE instructor_id = ?");

        $stmt->bind_param("ssssssssssdi",
            $full_name,
            $email,
            $password,
            $description,
            $fitness_goal,
            $experience_level,
            $gender_preference,
            $image,
            $specialization,
            $price_per_session,
            $price_10_sessions,
            $id
        );

        if($stmt->execute()) {
            $success = "Instructor updated successfully!";
            // Refresh instructor data
            $stmt = $conn->prepare("SELECT * FROM instructors WHERE instructor_id = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $result = $stmt->get_result();
            $instructor = $result->fetch_assoc();
        } else {
            throw new Exception("Database update failed: " . $conn->error);
        }

    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Instructor</title>
    <link rel="stylesheet" href="css/admin_dashboard.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>

<style>

.form-container {
    max-width: 800px;
    margin: 40px auto;
    padding: 30px;
    background: #fff;
    border-radius: 15px;
    box-shadow: 0 8px 30px rgba(0, 0, 0, 0.12);
    transition: transform 0.3s ease;
}

.form-container:hover {
    transform: translateY(-5px);
}

.photo-holder {
    width: 200px;
    height: 200px;
    border-radius: 50%;
    overflow: hidden;
    margin: 20px auto;
    border: 4px solid var(--primary-color);
    display: flex;
    align-items: center;
    justify-content: center;
    background: #f8f9fa;
    position: relative;
    transition: all 0.3s ease;
}

.photo-holder:hover {
    transform: scale(1.05);
    box-shadow: 0 8px 20px rgba(0, 0, 0, 0.15);
}

.photo-holder img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.form-group {
    margin-bottom: 25px;
}

.form-group label {
    display: block;
    margin-bottom: 12px;
    font-weight: 600;
    color: var(--secondary-color);
    font-size: 15px;
}

input[type="text"],
input[type="email"],
input[type="password"],
select,
textarea {
    width: 100%;
    padding: 14px;
    border: 2px solid #e0e0e0;
    border-radius: 8px;
    font-size: 15px;
    transition: border-color 0.3s ease;
}

input[type="text"]:focus,
input[type="email"]:focus,
input[type="password"]:focus,
select:focus,
textarea:focus {
    border-color: var(--primary-color);
    outline: none;
    box-shadow: 0 0 8px rgba(var(--primary-color-rgb), 0.1);
}

button[type="submit"] {
    background: linear-gradient(135deg, var(--primary-color), #2c3e50);
    color: white;
    padding: 16px 40px;
    border-radius: 8px;
    font-weight: 600;
    letter-spacing: 0.5px;
    transition: all 0.3s ease;
    display: block;
    width: fit-content;
    margin: 30px auto 0;
}

button[type="submit"]:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 15px rgba(var(--primary-color-rgb), 0.2);
}

.image-upload-wrapper {
    text-align: center;
    margin: 25px 0;
}

.image-upload-wrapper input[type="file"] {
    margin: 15px auto;
    display: block;
    width: fit-content;
    padding: 8px 20px;
    border-radius: 5px;
    background: #f8f9fa;
    border: 2px dashed #ddd;
    transition: all 0.3s ease;
}

.image-upload-wrapper input[type="file"]:hover {
    border-color: var(--primary-color);
    background: #fff;
}
</style>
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
    </nav><br></br>
<body>
    <div class="form-container">
        <h1 style="color: var(--primary-color); text-align: center; margin-bottom: 30px; font-weight: 600; text-transform: uppercase; letter-spacing: 1.5px;">
    <i class="fas fa-user-edit"></i> Edit Instructor
</h1>

 <a href="manage_instructors.php" class="btn-secondary" 
   style="background-color: var(--primary-color); color: white; padding: 12px 25px; border-radius: 5px; text-decoration: none; transition: all 0.3s ease;">
    <i class="fas fa-arrow-left"></i> Back to Instructors
</a> <br></br>
        
        <?php if($error): ?>
            <div class="alert-danger">❌ <?= $error ?></div>
        <?php endif; ?>
        
        <?php if($success): ?>
            <div class="alert-success">✅ <?= $success ?>
                <h4>Updated Data:</h4>
                <p>Specialization: <?= $instructor['specialization'] ?></p>
                <p>Price/Session: RM<?= number_format($instructor['price_per_session'], 2) ?></p>
                <p>10 Sessions: RM<?= number_format($instructor['price_10_sessions'], 2) ?></p>
            </div>
        <?php endif; ?>

        <form action="edit_instructor.php?id=<?= $id ?>" method="POST" enctype="multipart/form-data">
            <div class="form-group">
                <label>Full Name:</label>
                <input type="text" name="full_name" value="<?= htmlspecialchars($instructor['full_name']) ?>" required>
            </div>

            <div class="form-group">
                <label>Email:</label>
                <input type="email" name="email" value="<?= htmlspecialchars($instructor['email']) ?>" required>
            </div>

            <div class="form-group">
                <label>Password:</label>
                <input type="password" name="password" placeholder="Leave blank to keep current password">
            </div>

            <div class="form-group">
                <label>Specialization:</label>
                <select name="specialization" required>
                    <?php foreach (['Cardio', 'Strength Training', 'Yoga'] as $option): ?>
                        <option value="<?= $option ?>" <?= $option == $instructor['specialization'] ? 'selected' : '' ?>>
                            <?= $option ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label>Fitness Goal:</label>
                <select name="fitness_goal" required>
                    <?php foreach ($fitnessGoalMap as $db => $display): ?>
                        <option value="<?= $display ?>" <?= $instructor['fitness_goal'] == $db ? 'selected' : '' ?>>
                            <?= $display ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label>Experience Level:</label>
                <select name="experience_level" required>
                    <?php foreach (['Beginner', 'Intermediate', 'Advanced'] as $option): ?>
                        <option value="<?= $option ?>" <?= strtolower($option) == $instructor['experience_level'] ? 'selected' : '' ?>>
                            <?= $option ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label>Gender :</label>
                <select name="gender_preference" required>
                    <?php foreach (['Male', 'Female', 'Any'] as $option): ?>
                        <option value="<?= $option ?>" <?= strtolower($option) == $instructor['gender_preference'] ? 'selected' : '' ?>>
                            <?= $option ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label>Price Per Session:</label>
                <select name="price_per_session" required>
                    <?php 
                    $current_price = 'RM' . number_format($instructor['price_per_session'], 0);
                    foreach (['RM25', 'RM30', 'RM35'] as $option): ?>
                        <option value="<?= $option ?>" <?= $option == $current_price ? 'selected' : '' ?>>
                            <?= $option ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label>Price 10 Sessions:</label>
                <select name="price_10_sessions" required>
                    <?php 
                    $current_10price = 'RM' . number_format($instructor['price_10_sessions'], 0);
                    foreach (['RM220', 'RM270', 'RM320'] as $option): ?>
                        <option value="<?= $option ?>" <?= $option == $current_10price ? 'selected' : '' ?>>
                            <?= $option ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label>Description:</label>
                <textarea name="description" required><?= htmlspecialchars($instructor['description']) ?></textarea>
            </div>

              <div class="image-upload-wrapper">
            <div class="photo-holder">
                <?php if($instructor['image']): ?>
                    <img src="<?= $instructor['image'] ?>" alt="Instructor Photo">
                <?php else: ?>
                    <div class="default-icon">
                        <i class="fas fa-user fa-3x" style="color: #666;"></i>
                    </div>
                <?php endif; ?>
            </div>
            <input type="file" name="image" accept="image/*">
        </div>

            <button type="submit" name="submit" class="btn-primary">Update Instructor</button>
        </form>
    </div>
</body>
</html>