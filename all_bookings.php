<?php
session_start();
include 'config.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

$bookings = $conn->query(<<<SQL
SELECT b.*, 
       u.user_id,
       u.name as student_name, 
       i.full_name as instructor_name,
       i.price_per_session,
       i.price_10_sessions
FROM bookings b
JOIN users u ON b.user_id = u.user_id
JOIN instructors i ON b.instructor_id = i.instructor_id
ORDER BY b.booking_date DESC
SQL);
?>
<!DOCTYPE html>
<html>
<head>
    <title>All Bookings</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/admin_dashboard.css">
</head>
<body>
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
            <h1><i class="fas fa-calendar-alt"></i> All Bookings</h1>
        </div>

        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Booking ID</th>
                                <th>Student</th>
                                <th>Instructor</th>
                                <th>Date/Time</th>
                                <th>Package</th>
                                <th>Status</th>
                                <th>Price</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($row = $bookings->fetch_assoc()): ?>
                            <tr>
                                <td>#<?= $row['booking_id'] ?></td>
                                <td><?= htmlspecialchars($row['student_name']) ?></td>
                                <td><?= htmlspecialchars($row['instructor_name']) ?></td>
                                <td>
                                    <?= date('M j, Y', strtotime($row['booking_date'])) ?><br>
                                    <?= date('g:i A', strtotime($row['booking_time'])) ?>
                                </td>
                                <td>
                                    <?= $row['package'] == 1 ? '10 Sessions' : '1 Session' ?>
                                </td>
                                <td>
                                    <span class="status <?= strtolower($row['status']) ?>">
                                        <?= $row['status'] ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if($row['package'] == 1) : ?>
                                        $<?= number_format($row['price_10_sessions'], 2) ?>
                                        <div class="price-info">(10 Session Package)</div>
                                    <?php else : ?>
                                        $<?= number_format($row['price_per_session'], 2) ?>
                                        <div class="price-info">(Single Session)</div>
                                    <?php endif; ?>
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