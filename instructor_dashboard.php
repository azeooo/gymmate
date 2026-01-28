<?php
session_start();
include 'config.php';

if (!isset($_SESSION['instructor_id'])) {
    header("Location: instructor_login.php");
    exit();
}

$instructor_id = $_SESSION['instructor_id'];

// Get instructor details
$instructor_query = $conn->prepare("SELECT full_name, image, rating FROM instructors WHERE instructor_id = ?");
$instructor_query->bind_param("i", $instructor_id);
$instructor_query->execute();
$instructor_result = $instructor_query->get_result();
$instructor = $instructor_result->fetch_assoc();
$full_name = htmlspecialchars($instructor['full_name']); 


$login_message = null;
if (isset($_SESSION['login_success'])) {
    // Fallback: use session-stored name if available, else fallback to $full_name
    $name_to_show = isset($_SESSION['instructor_name']) ? $_SESSION['instructor_name'] : $full_name;
    $login_message = "Welcome back, " . htmlspecialchars($name_to_show) . "!";
    unset($_SESSION['login_success']);
}

// Get bookings
$bookings_query = $conn->prepare("
    SELECT b.booking_id, b.booking_date, b.booking_time, 
           u.name AS student_name, u.profile_pic AS student_image,
           ss.completed_sessions, b.package
    FROM bookings b
    JOIN users u ON b.user_id = u.user_id
    LEFT JOIN student_sessions ss ON b.booking_id = ss.booking_id
    WHERE b.instructor_id = ?
    AND b.status = 'confirmed'
    ORDER BY b.booking_date DESC
    LIMIT 3
");
$bookings_query->bind_param("i", $instructor_id);
$bookings_query->execute();
$bookings_result = $bookings_query->get_result();

// Get stats
$stats_query = $conn->prepare("
    SELECT 
        COUNT(*) AS total_bookings,
        COALESCE(AVG(r.rating), 0) AS avg_rating,
        SUM(
            CASE 
                WHEN ss.completed_sessions >= CAST(SUBSTRING_INDEX(b.package, ' ', 1) AS UNSIGNED) 
                THEN 1 
                ELSE 0 
            END
        ) AS completed_sessions
    FROM bookings b
    LEFT JOIN student_sessions ss ON b.booking_id = ss.booking_id
    LEFT JOIN feedback_ratings r ON b.booking_id = r.booking_id
    WHERE b.instructor_id = ?
");
$stats_query->bind_param("i", $instructor_id);
$stats_query->execute();
$stats = $stats_query->get_result()->fetch_assoc();
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | GymMate Pro</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #ff5a3c;
            --primary-light: #ff7b65;
            --secondary-color: #2c3e50;
            --light-color: #f8f9fa;
            --dark-color: #343a40;
            --success-color: #4CAF50;
            --warning-color: #ffc107;
            --info-color: #17a2b8;
            --card-shadow: 0 10px 30px -15px rgba(0, 0, 0, 0.2);
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: rgb(8, 8, 8);
            padding-top: 80px;
            color: #333;
            perspective: 1000px;
        }
        
        /* Notification System */
        .notification {
            position: fixed;
            top: -100px;
            left: 50%;
            transform: translateX(-50%);
            background: var(--success-color);
            color: white;
            padding: 15px 30px;
            border-radius: 5px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            z-index: 9999;
            display: flex;
            align-items: center;
            gap: 10px;
            opacity: 0;
            transition: all 0.4s cubic-bezier(0.68, -0.55, 0.265, 1.55);
        }
        
        .notification.show {
            opacity: 1;
            top: 30px;
        }
        
        .notification i {
            font-size: 18px;
        }
        
        /* Navigation */
        .instructor-nav {
            background: linear-gradient(135deg, #1a1a1a 0%, #2c3e50 100%);
            padding: 1rem 2rem;
            position: fixed;
            width: 100%;
            top: 0;
            z-index: 1000;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .nav-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            max-width: 1400px;
            margin: 0 auto;
        }
        
        .nav-brand {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .brand-logo {
            height: 50px;
            width: auto;
            filter: drop-shadow(0 2px 4px rgba(0,0,0,0.3));
        }
        
        .nav-brand span {
            color: #fff;
            font-size: 1.5rem;
            font-weight: 700;
            text-shadow: 0 2px 4px rgba(0,0,0,0.2);
        }
        
        .nav-menu {
            display: flex;
            gap: 2.5rem;
            list-style: none;
            margin: 0;
            padding: 0;
        }
        
        .nav-link {
            color: rgba(255, 255, 255, 0.9);
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 0.7rem;
            font-weight: 500;
            transition: all 0.3s ease;
            position: relative;
        }
        
        .nav-link:hover {
            color: var(--primary-color);
            transform: translateY(-2px);
        }
        
        .nav-link::after {
            content: '';
            position: absolute;
            bottom: -5px;
            left: 0;
            width: 0;
            height: 2px;
            background: var(--primary-color);
            transition: width 0.3s ease;
        }
        
        .nav-link:hover::after {
            width: 100%;
        }
        
        /* Profile Section */
        .nav-profile {
            display: flex;
            align-items: center;
            gap: 1.2rem;
        }
        
        .profile-pic {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid var(--primary-color);
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
            transition: all 0.3s ease;
        }
        
        .profile-pic:hover {
            transform: scale(1.1);
            box-shadow: 0 0 0 3px rgba(255,90,60,0.3);
        }
        
        .profile-initials {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            background: var(--primary-color);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 1.2rem;
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
        }
        
        .profile-name {
            color: #fff;
            font-weight: 500;
            max-width: 150px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        
        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2.5rem;
        }
        
        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: var(--card-shadow);
            transition: all 0.5s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            position: relative;
            overflow: hidden;
            border: none;
        }
        
        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 5px;
            background: linear-gradient(90deg, var(--primary-color), var(--primary-light));
        }
        
        .stat-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 35px rgba(0,0,0,0.15);
        }
        
        .stat-content h3 {
            font-size: 2.2rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            color: var(--secondary-color);
            background: linear-gradient(135deg, var(--primary-color), var(--primary-light));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            display: inline-block;
        }
        
        .stat-content p {
            color: #6c757d;
            margin-bottom: 0.5rem;
            font-size: 0.95rem;
        }
        
        .stat-content i {
            position: absolute;
            right: 20px;
            top: 20px;
            font-size: 3rem;
            opacity: 0.1;
            color: var(--primary-color);
            transition: all 0.3s ease;
        }
        
        .stat-card:hover .stat-content i {
            transform: scale(1.2);
            opacity: 0.2;
        }
        
        /* Bookings Grid */
        .bookings-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
        }
        
        .booking-card {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: var(--card-shadow);
            transition: all 0.5s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            position: relative;
        }
        
        .booking-card::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 5px;
            background: linear-gradient(90deg, var(--secondary-color), #3a5169);
        }
        
        .booking-card:hover {
            transform: translateY(-8px) rotateX(5deg);
            box-shadow: 0 20px 40px -10px rgba(0, 0, 0, 0.2);
        }
        
        .booking-header {
            background: linear-gradient(135deg, var(--secondary-color), #3a5169);
            color: white;
            padding: 1.5rem;
            position: relative;
        }
        
        .student-avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid white;
            position: absolute;
            right: 15px;
            top: 15px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
            transition: all 0.3s ease;
        }
        
        .booking-card:hover .student-avatar {
            transform: scale(1.1) rotate(5deg);
            box-shadow: 0 6px 12px rgba(0,0,0,0.3);
        }
        
        .avatar-initials {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: var(--primary-color);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 1.4rem;
            position: absolute;
            right: 15px;
            top: 15px;
            border: 3px solid white;
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
            transition: all 0.3s ease;
        }
        
        .booking-card:hover .avatar-initials {
            transform: scale(1.1) rotate(5deg);
            box-shadow: 0 6px 12px rgba(0,0,0,0.3);
        }
        
        .booking-meta {
            margin-right: 80px;
        }
        
        .booking-date {
            font-size: 1.2rem;
            font-weight: 600;
            margin-bottom: 0.25rem;
        }
        
        .booking-time {
            font-size: 0.95rem;
            opacity: 0.9;
        }
        
        .progress-circle {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: conic-gradient(var(--primary-color) 0%, #e0e0e0 0%);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 1.5rem auto;
            position: relative;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
            transition: all 0.5s ease;
        }
        
        .booking-card:hover .progress-circle {
            transform: scale(1.1) rotate(15deg);
        }
        
        .progress-circle::before {
            content: attr(data-progress) '%';
            position: absolute;
            font-size: 1rem;
            font-weight: 700;
            color: var(--dark-color);
        }
        
        .booking-body {
            padding: 1.5rem;
            text-align: center;
        }
        
        .student-details h4 {
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: var(--secondary-color);
            font-size: 1.2rem;
        }
        
        .student-details p {
            color: var(--primary-color);
            font-size: 0.95rem;
            font-weight: 500;
            background: rgba(255,90,60,0.1);
            padding: 0.25rem 0.5rem;
            border-radius: 50px;
            display: inline-block;
        }
        
        /* Section Header */
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            padding-bottom: 0.75rem;
            border-bottom: 1px solid rgba(0,0,0,0.1);
        }
        
        .section-header h2 {
            font-weight: 700;
            color: var(--secondary-color);
            margin: 0;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            font-size: 1.5rem;
        }
        
        .btn-view-all {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-light));
            color: white;
            border: none;
            padding: 0.6rem 1.5rem;
            border-radius: 50px;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            transition: all 0.3s ease;
            text-decoration: none;
            box-shadow: 0 4px 10px rgba(255,90,60,0.3);
        }
        
        .btn-view-all:hover {
            transform: translateX(5px) scale(1.05);
            box-shadow: 0 6px 15px rgba(255,90,60,0.4);
            color: white;
        }
        
        .empty-state {
            text-align: center;
            padding: 3rem;
            background: white;
            border-radius: 12px;
            box-shadow: var(--card-shadow);
            transition: all 0.3s ease;
        }
        
        .empty-state:hover {
            transform: translateY(-5px);
        }
        
        .empty-state i {
            font-size: 3.5rem;
            color: #adb5bd;
            margin-bottom: 1.5rem;
            opacity: 0.7;
        }
        
        .empty-state p {
            color: #6c757d;
            font-size: 1.1rem;
        }
        
        /* Responsive Adjustments */
        @media (max-width: 768px) {
            .nav-container {
                flex-wrap: wrap;
                gap: 1rem;
            }
            
            .nav-menu {
                order: 3;
                width: 100%;
                justify-content: center;
                gap: 1.5rem;
                padding-top: 1rem;
                border-top: 1px solid rgba(255,255,255,0.1);
            }
            
            .profile-name {
                display: none;
            }
            
            body {
                padding-top: 70px;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .bookings-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
<meta name="viewport" content="width=device-width, initial-scale=1.0">

   <!-- Notification System -->
   <div id="notification" class="notification">
       <i class="fas fa-check-circle"></i>
       <span class="notification-message"></span>
   </div>

   <!-- Navigation -->
   <header class="instructor-nav">
        <div class="nav-container">
            <div class="nav-brand">
                <img src="images/LOGOGM.png" alt="Gym Pro Logo" class="brand-logo">
                <span>GymMate Pro</span>
            </div>

            <ul class="nav-menu">
                <li><a href="instructor_current_bookings.php" class="nav-link"><i class="fas fa-calendar-check"></i> Current Bookings</a></li>
                <li><a href="session_tracking.php" class="nav-link"><i class="fas fa-chart-line"></i> Session Progress</a></li>
                <li><a href="add_availability.php" class="nav-link"><i class="fas fa-plus-circle"></i> Add Availability</a></li>
                <li><a href="ins_view_feedback.php" class="nav-link"><i class="fas fa-star me-1"></i> View Feedback</a></li>
                <li><a href="logout.php" class="nav-link"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>

            <div class="nav-profile">
                <?php if(!empty($instructor['image'])): ?>
                    <img src="<?= htmlspecialchars($instructor['image']) ?>" class="profile-pic" alt="<?= htmlspecialchars($instructor['full_name']) ?>">
                <?php else: ?>
                    <div class="profile-initials">
                        <?= substr(htmlspecialchars($instructor['full_name']), 0, 1) ?>
                    </div>
                <?php endif; ?>
                <span class="profile-name"><?= htmlspecialchars($instructor['full_name']) ?></span>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="container py-4">
        <!-- Stats Overview -->
        <div class="stats-grid">
            <div class="stat-card card-3d">
                <div class="stat-content">
                    <h3><?= $stats['total_bookings'] ?></h3>
                    <p>Total Bookings</p>
                    <i class="fas fa-calendar-alt"></i>
                </div>
            </div>
            <div class="stat-card card-3d">
                <div class="stat-content">
                    <h3><?= number_format($stats['avg_rating'], 1) ?>★</h3>
                    <p>Average Rating</p>
                    <i class="fas fa-star"></i>
                </div>
            </div>
            <div class="stat-card card-3d">
                <div class="stat-content">
                    <h3><?= $stats['completed_sessions'] ?></h3>
                    <p>Completed Sessions</p>
                    <i class="fas fa-check-circle"></i>
                </div>
            </div>
        </div>

        <!-- Recent Bookings Section -->
        <div class="section-header">
            <h2><i class="fas fa-clock"></i> Recent Bookings</h2>
            <a href="instructor_current_bookings.php" class="btn-view-all">
                View All <i class="fas fa-arrow-right"></i>
            </a>
        </div>
            
        <?php if ($bookings_result->num_rows > 0): ?>
            <div class="bookings-grid">
                <?php while ($booking = $bookings_result->fetch_assoc()): 
                    $progress = ($booking['completed_sessions'] / (int)explode(' ', $booking['package'])[0]) * 100;
                ?>
                    <div class="booking-card card-3d">
                        <div class="booking-header">
                            <?php if (!empty($booking['student_image'])): ?>
                                <img src="<?= htmlspecialchars($booking['student_image']) ?>" class="student-avatar">
                            <?php else: ?>
                                <div class="avatar-initials">
                                    <?= substr(htmlspecialchars($booking['student_name']), 0, 1) ?>
                                </div>
                            <?php endif; ?>

                            <div class="booking-meta">
                                <div class="booking-date">
                                    <?= date('D, M j', strtotime($booking['booking_date'])) ?>
                                </div>
                                <div class="booking-time">
                                    <?= date('h:i A', strtotime($booking['booking_time'])) ?>
                                </div>
                            </div>
                        </div>
                        <div class="booking-body">
                            <div class="progress-circle" 
                                 data-progress="<?= round($progress) ?>">
                            </div>
                            <div class="student-details">
                                <h4><?= htmlspecialchars($booking['student_name']) ?></h4>
                                <p><?= htmlspecialchars($booking['package']) ?></p>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="empty-state card-3d">
                <i class="fas fa-calendar-times"></i>
                <p>No upcoming bookings found</p>
            </div>
        <?php endif; ?>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
    // Notification System
    function showNotification(message, duration = 3000) {
        const notification = document.getElementById('notification');
        const messageElement = notification.querySelector('.notification-message');
        
        // Set message
        messageElement.textContent = message;
        
        // Show notification
        notification.classList.add('show');
        
        // Hide after duration
        setTimeout(() => {
            notification.classList.remove('show');
        }, duration);
    }

    // Show notification 
    document.addEventListener('DOMContentLoaded', function() {
        <?php if($login_message): ?>
            // Delay slightly to ensure everything is loaded
            setTimeout(() => {
                showNotification(<?= json_encode($login_message) ?>);
            }, 500);
        <?php endif; ?>
        
        // Animate progress circles
        const progressCircles = document.querySelectorAll('.progress-circle');
        progressCircles.forEach(circle => {
            const progress = circle.getAttribute('data-progress');
            circle.style.background = `conic-gradient(var(--primary-color) ${progress}%, #e0e0e0 ${progress}%)`;
            
            if (progress < 100) {
                circle.parentElement.parentElement.classList.add('pulse-animation');
            }
        });
        
        // Card tilt effect
        document.querySelectorAll('.card-3d').forEach(card => {
            card.addEventListener('mousemove', (e) => {
                const xAxis = (window.innerWidth / 2 - e.pageX) / 25;
                const yAxis = (window.innerHeight / 2 - e.pageY) / 25;
                card.style.transform = `rotateY(${xAxis}deg) rotateX(${yAxis}deg)`;
            });
            
            card.addEventListener('mouseleave', () => {
                card.style.transform = 'translateY(-10px)';
            });
        });
    });
    </script>
</body>
</html>