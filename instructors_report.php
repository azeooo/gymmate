<?php
session_start();
include 'config.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

// Instructor Performance Report
$report = $conn->query(<<<SQL
SELECT 
    i.instructor_id,
    i.full_name,
    i.specialization,
    COUNT(DISTINCT b.user_id) AS student_count,
    ROUND(AVG(f.rating), 1) AS avg_rating,
    (SELECT available_time 
     FROM availability 
     WHERE instructor_id = i.instructor_id 
     GROUP BY available_time 
     ORDER BY COUNT(*) DESC 
     LIMIT 1) AS popular_time,
    COALESCE(ss_stats.total_completed, 0) AS completed_sessions,
    COALESCE(ss_stats.total_scheduled, 0) AS total_sessions
FROM instructors i
LEFT JOIN bookings b ON i.instructor_id = b.instructor_id
LEFT JOIN feedback_ratings f ON i.instructor_id = f.instructor_id
LEFT JOIN (
    SELECT 
        instructor_id,
        SUM(completed_sessions) AS total_completed,
        SUM(total_sessions) AS total_scheduled
    FROM student_sessions
    GROUP BY instructor_id
) ss_stats ON i.instructor_id = ss_stats.instructor_id
GROUP BY i.instructor_id
ORDER BY avg_rating DESC
SQL);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Instructor Performance Report</title>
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
            <h1><i class="fas fa-chart-line"></i> Instructor Performance Report</h1>
        </div>

        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Instructor</th>
                                <th>Specialization</th>
                                <th>Students</th>
                                <th>Avg Rating</th>
                                <th>Scheduled Sessions</th>
                                <th>Completed Sessions</th>
                                <th>Popular Time</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($row = $report->fetch_assoc()): ?>
                            <tr>
                                <td><?= htmlspecialchars($row['full_name']) ?></td>
                                <td><span class="badge badge-primary"><?= htmlspecialchars($row['specialization']) ?></span></td>
                                <td><?= $row['student_count'] ?></td>
                                <td>
                                    <div class="rating">
                                        <?= str_repeat('<i class="fas fa-star"></i>', floor($row['avg_rating'])) ?>
                                        <?= (($row['avg_rating'] - floor($row['avg_rating'])) >= 0.5) ? '<i class="fas fa-star-half-alt"></i>' : '' ?>
                                        <span>(<?= $row['avg_rating'] ?>)</span>
                                    </div>
                                </td>
                                <td><?= $row['total_sessions'] ?></td>
                                <td><?= $row['completed_sessions'] ?></td>
                                <td><?= $row['popular_time'] ? date('g:i A', strtotime($row['popular_time'])) : 'N/A' ?></td>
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