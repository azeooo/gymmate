<?php
session_start();
include 'config.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

$feedbacks = $conn->query(<<<SQL
SELECT f.*, u.name as student_name, i.full_name as instructor_name 
FROM feedback_ratings f
JOIN users u ON f.user_id = u.user_id
JOIN instructors i ON f.instructor_id = i.instructor_id
ORDER BY f.created_at DESC
SQL);
?>
<!DOCTYPE html>
<html>
<head>
    <title>All Feedback</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/admin_dashboard.css">
</head>
<body>
       <!-- Navigation Bar -->
       <nav class="admin-nav">
    <div class="nav-container">
        <div class="nav-brand">
            <i class="fas fa-dumbbell"></i>
            Fitness Hub Admin
        </div>
        <ul class="nav-menu">
            <li><a href="admin_dashboard.php"><i class="fas fa-home"></i> Dashboard</a></li>
            <li><a href="manage_instructors.php"><i class="fas fa-chalkboard-teacher"></i> Manage Instructors</a></li>
            <li><a href="manage_users.php"><i class="fas fa-users-cog"></i> Manage Users</a></li>
            <li><a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
        </ul>
    </div>
</nav>
    
    <div class="dashboard-container">
        <div class="header">
            <h1><i class="fas fa-comments"></i> All Feedback</h1>
        </div>

        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Instructor</th>
                                <th>Rating</th>
                                <th>Comment</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($row = $feedbacks->fetch_assoc()): ?>
                            <tr>
                                <td><?= htmlspecialchars($row['student_name']) ?></td>
                                <td><?= htmlspecialchars($row['instructor_name']) ?></td>
                                <td>
                                    <div class="rating">
                                        <?= str_repeat('<i class="fas fa-star"></i>', $row['rating']) ?>
                                    </div>
                                </td>
                                <td><?= htmlspecialchars($row['comments']) ?></td>
                                <td><?= date('M j, Y', strtotime($row['created_at'])) ?></td>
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