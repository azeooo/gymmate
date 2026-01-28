<?php
session_start();
include 'config.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

// Handle delete action
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $conn->query("DELETE FROM instructors WHERE instructor_id = $id");
    header("Location: manage_instructors.php");
    exit();
}

// Fetch all instructors
$instructors = $conn->query("SELECT * FROM instructors ORDER BY created_at DESC");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Manage Instructors</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/admin_dashboard.css">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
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
            <h1><i class="fas fa-chalkboard-teacher"></i> Manage Instructors</h1>
            <a href="admin_add_instructor.php" class="btn-primary">
                <i class="fas fa-plus"></i> Add Instructor
            </a>
        </div>

        <!-- Instructor List -->
        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Photo</th>
                                <th>Name</th>
                                <th>Specialization</th>
                                <th>Experience</th>
                                <th>Fitness Goal</th>
                                <th>Price/Session</th>
                                <th>Price 10 Sessions</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($instructor = $instructors->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <div class="photo-holder">
                                        <?php if(!empty($instructor['image'])): ?>
                                            <img src="<?= $instructor['image'] ?>" 
                                                class="instructor-photo"
                                                alt="<?= htmlspecialchars($instructor['full_name']) ?>">
                                        <?php else: ?>
                                            <div class="default-icon">
                                                <i class="fas fa-user"></i>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td><?= htmlspecialchars($instructor['full_name']) ?></td>
                                <td><?= htmlspecialchars($instructor['specialization']) ?></td>
                                <td><?= htmlspecialchars($instructor['experience_level']) ?></td>
                                 <td><?= htmlspecialchars($instructor['fitness_goal']) ?></td>
                                <td>RM<?= number_format($instructor['price_per_session'], 2) ?></td>
                                <td>RM<?= number_format($instructor['price_10_sessions'], 2) ?></td>
                                <td>
                                    <a href="edit_instructor.php?id=<?= $instructor['instructor_id'] ?>" class="btn-edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="?delete=<?= $instructor['instructor_id'] ?>" class="btn-danger" 
                                       onclick="return confirm('Delete this instructor?')">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</body>
</html>