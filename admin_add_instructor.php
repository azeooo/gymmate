<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin - Add Instructor</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/admin_dashboard.css">
    <style>
    :root {
        --primary-color: #ff5a3c;
        --secondary-color: #1e1e1e;
        --accent-color: #00d4ff;
        --light-color: #f8f9fa;
        --dark-color: #343a40;
    }

    body {
        background: #f8f9fa;
        font-family: 'Poppins', sans-serif;
    }

    .form-container {
        max-width: 700px;
        margin: 40px auto;
        padding: 40px;
        background: white;
        border-radius: 15px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        transition: transform 0.3s ease;
    }

    .form-container:hover {
        transform: translateY(-3px);
    }

    h2 {
        color: var(--primary-color);
        text-align: center;
        margin-bottom: 30px;
        font-size: 28px;
        position: relative;
        padding-bottom: 15px;
    }

    h2::after {
        content: '';
        position: absolute;
        bottom: 0;
        left: 50%;
        transform: translateX(-50%);
        width: 60px;
        height: 3px;
        background: var(--primary-color);
    }

    .form-group {
        margin-bottom: 25px;
    }

    label {
        display: block;
        margin-bottom: 10px;
        font-weight: 500;
        color: var(--secondary-color);
    }

    input, select, textarea {
        width: 100%;
        padding: 14px;
        border: 2px solid #e0e0e0;
        border-radius: 8px;
        font-size: 15px;
        transition: all 0.3s ease;
    }

    input:focus, select:focus, textarea:focus {
        border-color: var(--primary-color);
        box-shadow: 0 0 10px rgba(255,90,60,0.1);
        outline: none;
    }

    select {
        appearance: none;
        background: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3e%3cpath fill='none' stroke='%23343a40' stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M2 5l6 6 6-6'/%3e%3c/svg%3e") no-repeat right 12px center/15px 15px;
    }

    textarea {
        height: 120px;
        resize: vertical;
    }

    button[type="submit"] {
        background: linear-gradient(135deg, var(--primary-color), #ff3c3c);
        color: white;
        padding: 16px 40px;
        border: none;
        border-radius: 8px;
        font-weight: 600;
        font-size: 16px;
        cursor: pointer;
        transition: all 0.3s ease;
        width: 100%;
        text-transform: uppercase;
        letter-spacing: 1px;
    }

    button[type="submit"]:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 15px rgba(255,90,60,0.3);
    }

    .file-upload {
        border: 2px dashed #e0e0e0;
        border-radius: 8px;
        padding: 20px;
        text-align: center;
        transition: all 0.3s ease;
    }

    .file-upload:hover {
        border-color: var(--primary-color);
        background: rgba(255,90,60,0.05);
    }

    .alert-success, .alert-danger {
        border-radius: 8px;
        padding: 20px;
        margin-bottom: 30px;
        border: 2px solid transparent;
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
</head>
<body>
    <div class="form-container">
        <h2><i class="fas fa-user-plus"></i> Add New Instructor</h2>
        
 <a href="manage_instructors.php" class="btn-secondary" 
   style="background-color: var(--primary-color); color: white; padding: 12px 25px; border-radius: 5px; text-decoration: none; transition: all 0.3s ease;">
    <i class="fas fa-arrow-left"></i> Back to Instructors
</a> <br></br>

        <form action="admin_add_instructor.php" method="POST" enctype="multipart/form-data">
            <div class="form-group">
                <label>Full Name:</label>
                <input type="text" name="full_name" required>
            </div>

            <div class="form-group">
                <label>Email:</label>
                <input type="email" name="email" required>
            </div>

            <div class="form-group">
                <label>Password:</label>
                <input type="password" name="password" required>
            </div>

            <!-- Dropdown for Specialization -->
            <label>Specialization:</label><br>
            <select name="specialization" required>
                <option value="Cardio">Cardio</option>
                <option value="Strength Training">Strength Training</option>
                <option value="Yoga">Yoga</option>
                
            </select><br><br>

            <!-- Dropdown for Fitness Goal -->
            <label>Your Fitness Goal:</label><br>
            <select name="fitness_goal" required>
                <option value="Weight loss">Weight Loss</option>
                <option value="Muscle Gain">Muscle Gain</option>
                <option value="Maintain Fitness">Maintain Fitness</option>
            </select><br><br>

            <!-- Dropdown for Experience Level -->
            <label>Experience Level:</label><br>
            <select name="experience_level" required>
                <option value="Beginner">Beginner</option>
                <option value="Intermediate">Intermediate</option>
                <option value="Advanced">Advanced</option>
            </select><br><br>

            <!-- Gender Preference -->
            <label>Gender :</label><br>
            <select name="gender_preference" required>
                <option value="Male">Male</option>
                <option value="Female">Female</option>
                <option value="Any">Any</option>
            </select><br><br>

            <label>Price Per Session :</label><br>
            <select name="price_per_session" required>
                <option value="RM25">RM25</option>
                <option value="RM30">RM30</option>
                <option value="RM35">RM35</option>    
            </select><br><br>

            <label>Price 10 Sessions :</label><br>
            <select name="price_10_sessions" required>
                <option value="RM220">RM220</option>
                <option value="RM270">RM270</option>
                <option value="RM320">RM320</option>    
            </select><br><br>

            <!-- Description -->
            <label>Description:</label><br>
            <textarea name="description" required></textarea><br><br>

            <div class="form-group">
                <label>Instructor Image:</label>
                <div class="file-upload">
                    <input type="file" name="image" accept="image/*" style="display: none;" id="fileInput">
                    <label for="fileInput" style="cursor: pointer;">
                        <i class="fas fa-cloud-upload-alt fa-2x" style="color: var(--primary-color);"></i><br>
                        <span style="color: var(--secondary-color);">Click to upload image</span>
                    </label>
                </div>
            </div>

            <button type="submit" name="submit">Add Instructor</button>
        </form>
    </div>
<?php
include 'config.php';

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit'])) {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    try {
        // Process form data
        $full_name = $_POST['full_name'];
        $email = $_POST['email'];
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $description = $_POST['description'];
        
        // ENUM value validation
        $fitness_goal = match ($_POST['fitness_goal']) {
            'Weight loss' => 'weight_loss',
            'Muscle Gain' => 'muscle_gain',
            'Maintain Fitness' => 'maintain_fitness',
            default => throw new Exception("Invalid fitness goal")
        };
        
        $experience_level = strtolower($_POST['experience_level']);
        $gender_preference = strtolower($_POST['gender_preference']);
        $specialization = $_POST['specialization']; // Must match ENUM exactly
        
        // Convert price values to decimal
        $price_per_session = (float) str_replace('RM', '', $_POST['price_per_session']);
        $price_10_sessions = (float) str_replace('RM', '', $_POST['price_10_sessions']);

        // Image handling
        $image_name = null;
        if ($_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'gif'];
            
            if(in_array($ext, $allowed)) {
                $upload_dir = 'uploads/instructors/';
                if(!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);
                
                $new_name = uniqid() . '.' . $ext;
                $target = $upload_dir . $new_name;
                
                if(move_uploaded_file($_FILES['image']['tmp_name'], $target)) {
                    $image_name = $target;
                }
            }
        }

        // Prepare statement matching table structure
        $stmt = $conn->prepare("INSERT INTO instructors (
            full_name,
            email,
            password,
            description,
            fitness_goal,
            experience_level,
            gender_preference,
            image,
            specialization,
            price_per_session,
            price_10_sessions
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

        // Bind parameters with correct types (s=string, d=decimal)
        $stmt->bind_param("sssssssssdd",
            $full_name,            // varchar
            $email,                // varchar
            $password,             // varchar
            $description,          // text
            $fitness_goal,         // enum
            $experience_level,     // enum
            $gender_preference,    // enum
            $image_name,           // varchar
            $specialization,       // enum
            $price_per_session,    // decimal
            $price_10_sessions     // decimal
        );

        if($stmt->execute()) {
            echo "<div style='padding:15px; background:#dff0d8; color:#3c763d;'>
                    ✅ Instructor added successfully!
                    <h4>Data Verification:</h4>
                    <p>Specialization: $specialization</p>
                    <p>Price/Session: RM" . number_format($price_per_session, 2) . "</p>
                    <p>10 Sessions: RM" . number_format($price_10_sessions, 2) . "</p>
                    <p>Fitness Goal: $fitness_goal</p>
                  </div>";
        }

    } catch (Exception $e) {
        echo "<div style='padding:15px; background:#f2dede; color:#a94442;'>
                ❌ Error: " . $e->getMessage() . "
                <h4>Debug Info:</h4>
                <pre>POST Data: " . print_r($_POST, true) . "\n\nFILES Data: " . print_r($_FILES, true) . "</pre>
              </div>";
    }

    $stmt->close();
    $conn->close();
}
?>

</body>
</html>
