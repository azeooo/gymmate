<?php
session_start();
include 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: student_login.php");
    exit();
}

// Initialize variables with default values
$name = 'Guest';
$role = 'student';
$target = 'Not Set';
$profile_pic = 'images/default-profile.jpg';
$instructors = [];
$total_completed = 0;
$total_sessions = 0;
$progress_percentage = 0;
$achievements_count = 0;
$upcoming_sessions = [];
$member_since = date('F Y');
$last_activity = 'No recent activity';

// Fetch student data
$user_id = $_SESSION['user_id'];
$query = $conn->prepare("SELECT name, role, target, profile_pic, created_at FROM users WHERE user_id = ?");
$query->bind_param("i", $user_id);
$query->execute();
$result = $query->get_result();

if ($result->num_rows > 0) {
    $user = $result->fetch_assoc();
    $name = htmlspecialchars($user['name'] ?? 'Guest');
    $role = htmlspecialchars($user['role'] ?? 'student');
    $target = htmlspecialchars($user['target'] ?? 'Not Set');
    $profile_pic = htmlspecialchars($user['profile_pic'] ?? 'images/default-profile.jpg');
    $member_since = date('F Y', strtotime($user['created_at']));
}

// Calculate completed sessions
$completed_query = $conn->prepare("
    SELECT IFNULL(SUM(completed_sessions), 0) as total_completed 
    FROM student_sessions 
    WHERE user_id = ?
");
$completed_query->bind_param("i", $user_id);
$completed_query->execute();
$completed_result = $completed_query->get_result();
$completed_data = $completed_result->fetch_assoc();
$total_completed = (int)$completed_data['total_completed'];

// Calculate total sessions
$total_sessions_query = $conn->prepare("
    SELECT IFNULL(SUM(total_sessions), 1) as total_sessions 
    FROM student_sessions 
    WHERE user_id = ?
");
$total_sessions_query->bind_param("i", $user_id);
$total_sessions_query->execute();
$total_sessions_result = $total_sessions_query->get_result();
$total_sessions_data = $total_sessions_result->fetch_assoc();
$total_sessions = (int)$total_sessions_data['total_sessions'];

// Calculate progress percentage
$progress_percentage = $total_sessions > 0 ? min(100, round(($total_completed / $total_sessions) * 100)) : 0;

$calories_burned = 1200; 

// Get last activity date
$activity_query = $conn->prepare("
    SELECT MAX(completion_date) as last_activity 
    FROM student_sessions 
    WHERE user_id = ? AND completion_date IS NOT NULL
");
$activity_query->bind_param("i", $user_id);
$activity_query->execute();
$activity_result = $activity_query->get_result();
if ($activity_result->num_rows > 0) {
    $activity_data = $activity_result->fetch_assoc();
    if ($activity_data['last_activity']) {
        $last_activity = date('F j, Y', strtotime($activity_data['last_activity']));
    }
}
//student feedback noti 
$notif_query = $conn->prepare("
    SELECT fr.*, i.full_name AS instructor_name
    FROM feedback_ratings fr
    JOIN instructors i ON fr.instructor_id = i.instructor_id
    WHERE fr.user_id = ? AND fr.instructor_reply IS NOT NULL AND fr.seen = 0
    ORDER BY fr.replied_at DESC
");
$notif_query->bind_param("i", $user_id); // ✅ fixed here
$notif_query->execute();
$notif_result = $notif_query->get_result();
$notif_count = $notif_result->num_rows;



// Fetch top-rated instructors
$instructors_query = $conn->query("
    SELECT 
        i.instructor_id,
        i.full_name,
        i.specialization,
        i.price_per_session,
        i.price_10_sessions,
        i.image,
        i.experience_level,
        COALESCE(AVG(fr.rating), 0) AS average_rating,
        COALESCE(COUNT(fr.feedback_id), 0) AS rating_count
    FROM 
        instructors i
    LEFT JOIN 
        feedback_ratings fr ON i.instructor_id = fr.instructor_id
    GROUP BY 
        i.instructor_id
    HAVING
        average_rating > 0
    ORDER BY 
        average_rating DESC, rating_count DESC
    LIMIT 3
");

if ($instructors_query) {
    while ($row = $instructors_query->fetch_assoc()) {
        $instructors[] = [
            'id' => $row['instructor_id'],
            'name' => htmlspecialchars($row['full_name']),
            'specialization' => htmlspecialchars($row['specialization']),
            'price' => $row['price_per_session'],
            'price_10' => $row['price_10_sessions'],
            'rating' => round($row['average_rating'], 1),
            'rating_count' => $row['rating_count'],
            'experience' => $row['experience_level'],
            'image' => !empty($row['image']) ? htmlspecialchars($row['image']) : 'images/default-instructor.jpg'
        ];
    }
}


?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Student Dashboard - GymMate</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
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
            background-color: var(--light);
            color: var(--dark);
        }

        /* Header Navigation */
        .dashboard-header {
            background: var(--dark);
            color: white;
            padding: 0 2rem;
            box-shadow: 0 2px 15px rgba(0,0,0,0.1);
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .nav-brand {
            font-family: 'Montserrat', sans-serif;
            font-weight: 700;
            font-size: 1.5rem;
            color: white;
            text-decoration: none;
        }

        .nav-link {
            color: rgba(255,255,255,0.8);
            font-weight: 500;
            padding: 1.5rem 1.2rem;
            position: relative;
            transition: all 0.3s;
        }

        .nav-link:hover, .nav-link.active {
            color: white;
            background: rgba(248, 90, 64, 0.2);
        }

        .nav-link.active:after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 100%;
            height: 3px;
            background: var(--primary);
        }

        .user-dropdown {
            margin-left: auto;
        }

        .user-profile {
            display: flex;
            align-items: center;
            gap: 10px;
            cursor: pointer;
            padding: 0.5rem 1rem;
            border-radius: 50px;
            transition: all 0.3s;
        }

        .user-profile:hover {
            background: rgba(255,255,255,0.1);
        }

        .profile-pic {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid var(--primary);
        }

        /* Main Content */
        .dashboard-content {
            padding: 2rem;
            background: var(--light);
            min-height: calc(100vh - 72px);
        }

        .welcome-banner {
            background: linear-gradient(135deg, var(--primary), #f85a40cc);
            color: white;
            padding: 2rem;
            border-radius: 12px;
            margin-bottom: 2rem;
            box-shadow: 0 5px 15px rgba(248, 90, 64, 0.2);
        }

        /* Progress Circle */
        .progress-circle {
            position: relative;
            width: 120px;
            height: 120px;
           
        }

        .progress-ring circle {
            transition: stroke-dashoffset 0.5s;
            transform: rotate(-90deg);
            transform-origin: 50% 50%;
            stroke: white;
             background:rgba(218, 210, 208, 0.8);
        }

        .progress-text {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            font-size: 1.5rem;
            font-weight: 700;
            color: white;
        }

        /* Stats Cards */
        .stats-row {
            margin-bottom: 2rem;
        }

        .stat-card {
            display: flex;
            align-items: center;
            padding: 1.5rem;
            border-radius: 12px;
            color: white;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transition: transform 0.3s;
            height: 100%;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-icon {
            font-size: 2rem;
            margin-right: 1.5rem;
            opacity: 0.8;
        }

        .stat-info h3 {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 0.25rem;
        }

        .stat-info p {
            margin-bottom: 0;
            opacity: 0.9;
        }

        .bg-primary {
            background: linear-gradient(135deg, rgb(6, 6, 6),rgb(255, 255, 255));
        }

        .bg-success {
            background: linear-gradient(135deg,rgb(6, 6, 6),rgba(255, 255, 255, 0.9));
        }

        .bg-warning {
            background: linear-gradient(135deg,rgb(6, 6, 6),rgb(210, 70, 70));
        }

        /* Profile and Calendar Section */
        .profile-calendar-row {
            margin-bottom: 2rem;
        }

        .profile-card, .calendar-card {
            background: #f85a40;
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            height: 100%;
            color: white;
        }

        .profile-header, .calendar-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .profile-header h2, .calendar-header h2 {
            font-weight: 600;
            color: white;
        }

        /* Instructor Cards */
        .instructor-card {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transition: transform 0.3s ease;
            height: 100%;
            display: flex;
            flex-direction: column;
        }

        .instructor-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.15);
        }

        .instructor-img-container {
            position: relative;
            width: 100%;
            height: 200px;
            overflow: hidden;
            display: flex;
            justify-content: center;
            align-items: center;
            background: #f5f5f5;
        }

        .instructor-img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.3s;
        }

        .instructor-card:hover .instructor-img {
            transform: scale(1.05);
        }

        .rating-badge {
            position: absolute;
            bottom: 15px;
            right: 15px;
            background: rgba(0,0,0,0.7);
            color: white;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: bold;
            display: flex;
            align-items: center;
            gap: 5px;
            z-index: 2;
        }

        .rating-badge i {
            color: #FFD700;
        }

        .instructor-info {
            padding: 20px;
            flex-grow: 1;
            display: flex;
            flex-direction: column;
        }

        .instructor-info h4 {
            font-weight: 600;
            margin-bottom: 5px;
            color: var(--dark);
        }

        .specialization {
            color: var(--primary);
            font-weight: 500;
            margin-bottom: 15px;
        }

        .instructor-stats {
            display: flex;
            gap: 15px;
            margin-bottom: 15px;
        }

        .stat-item {
            display: flex;
            align-items: center;
            gap: 5px;
            font-size: 14px;
            color: var(--text);
        }

        .pricing {
            margin-top: auto;
            padding-top: 15px;
            border-top: 1px solid #eee;
        }

        .price-main {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--primary);
        }

        .price-main span {
            font-size: 14px;
            font-weight: normal;
            color: var(--text);
        }

        .btn-book {
            width: 100%;
            margin-top: 15px;
            font-weight: 600;
        }

        /* Section Header */
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .section-header h2 {
            font-weight: 600;
            color: var(--dark);
        }

        .view-all-link {
            color: var(--primary);
            font-weight: 500;
            text-decoration: none;
            transition: all 0.3s;
        }

        .view-all-link:hover {
            color: var(--dark);
        }

        /* Upcoming Sessions */
        .upcoming-session {
            display: flex;
            align-items: center;
            padding: 1rem 0;
            border-bottom: 1px solid #eee;
        }

        .upcoming-session:last-child {
            border-bottom: none;
        }

        .session-date {
            text-align: center;
            padding: 0.5rem 1rem;
            background: var(--light);
            border-radius: 8px;
            margin-right: 1rem;
        }

        .date-day {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--primary);
        }

        .date-month {
            font-size: 0.8rem;
            text-transform: uppercase;
            color: var(--text);
        }

        .session-info h5 {
            font-weight: 600;
            margin-bottom: 0.25rem;
        }

        .session-info p {
            color: var(--text);
            margin-bottom: 0;
            font-size: 0.9rem;
        }

        .bg-info {
            background: linear-gradient(135deg,rgb(2, 2, 2),rgba(246, 249, 249, 0.8));
        }

        @keyframes pulse-fire {
            0% { transform: scale(1); }
            50% { transform: scale(1.1); }
            100% { transform: scale(1); }
        }

        .fa-fire {
            animation: pulse-fire 2s infinite;
            color: #ff6b35; /* Orange fire color */
        }

   
        .btn {
            background-color: var(--primary) !important;
            border-color: var(--primary) !important;
            color: white !important;
        }

  
        .btn:hover {
            background-color:rgb(6, 6, 6) !important;
            border-color:rgb(145, 34, 14) !important;
            color: white !important;
        }


        .btn-outline-primary {
            background-color: var(--primary) !important;
            border-color: var(--primary) !important;
            color: white !important;
        }

        /* Popup */
        .popup {
            position: fixed;
            bottom: 20px;
            right: 20px;
            background: var(--primary);
            color: white;
            padding: 1rem 1.5rem;
            border-radius: 8px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
            transform: translateY(100px);
            opacity: 0;
            transition: all 0.3s;
            z-index: 1000;
        }

        .popup.show {
            transform: translateY(0);
            opacity: 1;
        }
    </style>
</head>
<body>
    <!-- Header Navigation Bar -->
    <header class="dashboard-header">
        <nav class="navbar navbar-expand-lg">
            <div class="container-fluid">
                <div class="nav-brand">
                    <img src="images/LOGOGM.png" alt="GymMate Logo" class="brand-logo" style="height: 50px; width: auto;">
                    GymMate
                </div>


                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarContent">
                    <i class="fas fa-bars text-white"></i>
                </button>
<div class="collapse navbar-collapse" id="navbarContent">
    <!-- LEFT NAVIGATION (Dashboard, Bookings, etc.) -->
    <ul class="navbar-nav">
        <li class="nav-item">
            <a class="nav-link active" href="student_dashboard.php">
                <i class="fas fa-home me-1"></i> Dashboard
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link" href="booking_page.php">
                <i class="fas fa-calendar-check me-1"></i> Bookings
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link" href="student_session_tracking.php">
                <i class="fas fa-clipboard-list me-1"></i> Sessions
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link" href="booking_history.php">
                <i class="fas fa-history me-1"></i> History
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link" href="stud_viewfeedback.php">
                <i class="fas fa-star me-1"></i> Feedback
            </a>
        </li>
    </ul>

    <!-- RIGHT SIDE: BELL NOTIFICATION -->
    <ul class="navbar-nav ms-auto align-items-center">
        <li class="nav-item dropdown">
            <a class="nav-link position-relative" href="#" id="notifDropdown" data-bs-toggle="dropdown">
                <i class="fas fa-bell"></i>
                <?php if ($notif_count > 0): ?>
                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                        <?= $notif_count ?>
                    </span>
                <?php endif; ?>
            </a>

            <ul class="dropdown-menu dropdown-menu-end p-2" aria-labelledby="notifDropdown" style="min-width: 300px;">
                <?php if ($notif_count > 0): ?>
                    <?php while ($notif = $notif_result->fetch_assoc()): ?>
                        <li>
                            <a href="stud_viewfeedback.php#feedback-<?= $notif['feedback_id'] ?>" class="dropdown-item notif-link" data-id="<?= $notif['feedback_id'] ?>">
                                💬 <?= htmlspecialchars($notif['instructor_name']) ?> replied to your feedback!
                            </a>
                        </li>
                    <?php endwhile; ?>
                <?php else: ?>
                    <li class="dropdown-item text-muted">No new replies</li>
                <?php endif; ?>
            </ul>
        </li>
    </ul>
</div>



                    <div class="user-dropdown dropdown">
                        <div class="user-profile dropdown-toggle" data-bs-toggle="dropdown">
                            <img src="<?= $profile_pic ?>" class="profile-pic" alt="Profile">
                            <span><?= htmlspecialchars(explode(' ', $name)[0]) ?></span>
                        </div>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="edit_profile.php"><i class="fas fa-user-edit me-2"></i> Edit Profile</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i> Logout</a></li>
                        </ul>
                    </div>
                </div>
            </div>
        </nav>
    </header>

    <div class="dashboard-content">
        <!-- Welcome Banner -->
        <div class="welcome-banner">
            <div class="banner-content">
                <h1>Welcome Back, <?= $name ?>!</h1>
                <p>Track your fitness journey and achieve your goals</p>
            </div>
            <div class="banner-progress">
                <div class="progress-circle" data-progress="<?= $progress_percentage ?>">
                    <svg class="progress-ring" width="120" height="120">
                        <circle class="progress-ring-circle" stroke-width="8" fill="transparent" r="52" cx="60" cy="60"/>
                    </svg>
                    <div class="progress-text"><?= $progress_percentage ?>%</div>
                </div>
                <p>Overall Progress</p>
            </div>
        </div>

        <!-- Stats Cards -->
        <div class="row stats-row">
            <div class="col-md-4 mb-4">
                <div class="stat-card bg-primary">
                    <div class="stat-icon">
                        <i class="fas fa-dumbbell" style="color: #ff6b35;"></i>
                    </div>
                    
                    <div class="stat-info">
                        <h3><?= $total_completed ?></h3>
                        <p>Completed Sessions</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-4">
                <div class="stat-card bg-success">
                    <div class="stat-icon">
                        <i class="fas fa-bullseye" style="color: #ff6b35;"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?= $target ?></h3>
                        <p>Current Target</p>
                    </div>
                </div>
            </div>
           <div class="col-md-4 mb-4">
                <div class="stat-card bg-info"> 
                    <div class="stat-icon">
                        <i class="fas fa-fire"></i> <!-- Calorie icon -->
                    </div>
                    <div class="stat-info">
                        <h3>~<?= number_format($calories_burned) ?></h3>
                        <p>Estimated Burned</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-0 profile-calendar-row">
            <!-- Profile Card -->
            <div class="col-lg-4 pe-2">
                <div class="profile-card h-100">
                    <div class="profile-header">
                        <h2>My Profile</h2>
                        <a href="edit_profile.php" class="btn btn-primary">Edit Profile</a>
                    </div>
                    <div class="profile-content">
                        <div class="profile-pic-container text-center mb-3">
                            <img src="<?= $profile_pic ?>" class="profile-pic" alt="Profile" style="width: 100px; height: 100px;">
                        </div>
                        <div class="profile-details">
                            <div class="detail-item mb-3">
                                <i class="fas fa-bullseye me-2"></i>
                                <div>
                                    <h5>Fitness Goal</h5>
                                    <p><?= $target ?></p>
                                </div>
                            </div>
                            <div class="detail-item mb-3">
                                <i class="fas fa-calendar-alt me-2"></i>
                                <div>
                                    <h5>Member Since</h5>
                                    <p><?= $member_since ?></p>
                                </div>
                            </div>
                            <div class="detail-item">
                                <i class="fas fa-heartbeat me-2"></i>
                                <div>
                                    <h5>Last Activity</h5>
                                    <p><?= $last_activity ?></p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Session Booking Card -->
            <div class="col-lg-4 px-1">
                <div class="calendar-card h-100 p-4" style="
                    background: linear-gradient(135deg, #f85a40, #f85a40cc);
                    border-radius: 15px;
                    color: white;
                    box-shadow: 0 10px 30px rgba(248, 90, 64, 0.3);
                    display: flex;
                    flex-direction: column;
                    justify-content: center;
                    align-items: center;
                ">
                    <i class="fas fa-calendar-check fa-3x mb-3" style="opacity: 0.8;"></i>
                    <h4 class="mb-3 text-center">Ready for Your Next Session?</h4>

                    <div id="motivational-quote" class="mb-3" style="font-style: italic; font-size: 0.95rem;">
                        "Every expert was once a beginner. Your journey matters!"
                    </div>

                    <a href="student_session_tracking.php" class="btn btn-light btn-sm px-3 py-1"
                    style="
                            border-radius: 50px;
                            font-weight: 600;
                            transition: all 0.3s;
                            border: 2px solid white;
                    "
                    onmouseover="this.style.transform='translateY(-3px)'; this.style.boxShadow='0 5px 15px rgba(0,0,0,0.2)'"
                    onmouseout="this.style.transform=''; this.style.boxShadow=''">
                    <i class="fas fa-arrow-right me-1"></i> Check Bookings
                    </a>

                    <div class="mt-2" style="font-size: 0.8rem;">
                        <i class="fas fa-info-circle me-1"></i> View scheduled sessions
                    </div>
                </div>
            </div>

            <!-- Workout Plan Card -->
            <div class="col-lg-4 ps-2">
                <div class="calendar-card h-100 p-4" style="
                    background: linear-gradient(135deg, #00d4ff, #00d4ffcc);
                    border-radius: 15px;
                    color: white;
                    box-shadow: 0 10px 30px rgba(0, 212, 255, 0.3);
                    display: flex;
                    flex-direction: column;
                    justify-content: center;
                    align-items: center;
                ">
                    <i class="fas fa-dumbbell fa-3x mb-3" style="opacity: 0.8;"></i>
                    <h4 class="mb-3 text-center">Need a Personalized Workout?</h4>

                    <p class="mb-3" style="font-style: italic; font-size: 0.95rem;">
                        Get an AI‑recommended 7‑day plan in seconds!
                    </p>

                    <a href="workout_rec.php" class="btn btn-light btn-sm px-3 py-1"
                    style="
                            border-radius: 50px;
                            font-weight: 600;
                            transition: all 0.3s;
                            border: 2px solid white;
                    "
                    onmouseover="this.style.transform='translateY(-3px)'; this.style.boxShadow='0 5px 15px rgba(0,0,0,0.2)'"
                    onmouseout="this.style.transform=''; this.style.boxShadow=''">
                    <i class="fas fa-magic me-1"></i> Generate Plan
                    </a>

                    <div class="mt-2" style="font-size: 0.8rem;">
                        <i class="fas fa-info-circle me-1"></i> Powered by GymMate AI
                    </div>
                </div>
            </div>
        </div>

        <script>
        const quotes = [
        "Progress begins with a single session. Keep going!",
        "Your dedication today builds tomorrow's confidence.",
        "Every master driver started exactly where you are now.",
        "Consistency is the key to mastery. Book your next session!",
        "The road to excellence is paved with practice sessions."
        ];
        let currentQuote = 0;
        const quoteElement = document.getElementById('motivational-quote');
        function rotateQuote() {
            quoteElement.style.opacity = 0;
            setTimeout(() => {
                quoteElement.textContent = `"${quotes[currentQuote]}"`;
                quoteElement.style.opacity = 1;
                currentQuote = (currentQuote + 1) % quotes.length;
            }, 500);
        }
        setInterval(rotateQuote, 5000);
        </script>


        <!-- Featured Instructors Section -->
        <section class="featured-section">
            <div class="section-header">
                <div>
                    <h2>Featured Instructors</h2>
                    <p>Meet our top-rated instructors</p>
                </div>
                <a href="view_all_instructor.php" class="view-all-link">
                    <i class="fas fa-users"></i> View All Instructors
                </a>
            </div>
           
            <div class="row">
                <?php if (!empty($instructors)): ?>
                    <?php foreach ($instructors as $instructor): ?>
                    <div class="col-md-4 mb-4">
                        <div class="instructor-card">
                            <div class="instructor-img-container">
                                <img src="<?= $instructor['image'] ?>"
                                    class="instructor-img"
                                    alt="<?= $instructor['name'] ?>">
                                <div class="rating-badge" title="Based on <?= $instructor['rating_count'] ?> ratings">
                                    <i class="fas fa-star"></i>
                                    <?= $instructor['rating'] ?>
                                    <?php if ($instructor['rating_count'] > 0): ?>
                                        <span class="rating-count">(<?= $instructor['rating_count'] ?>)</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="instructor-info">
                                <h4><?= $instructor['name'] ?></h4>
                                <p class="specialization">
                                    <i class="fas fa-dumbbell"></i>
                                    <?= $instructor['specialization'] ?>
                                </p>
                               
                                <div class="instructor-stats">
                                    <div class="stat-item">
                                        <i class="fas fa-star"></i>
                                        <span><?= $instructor['experience'] ?> Experience</span>
                                    </div>
                                    <div class="stat-item">
                                        <i class="fas fa-user-friends"></i>
                                        <span><?= $instructor['rating_count'] ?> Reviews</span>
                                    </div>
                                </div>
                               
                                <div class="pricing">
                                    <div class="price-main">
                                        RM<?= $instructor['price'] ?>
                                        <span>/session</span>
                                    </div>
                                    <div class="price-main">
                                        RM<?= $instructor['price_10'] ?>
                                        <span>/10 sessions</span>
                                    </div>
                                </div>
                           
                                <a href="direct_booking.php?instructor_id=<?= $instructor['id'] ?>"
                                        class="btn btn-primary btn-book">
                                    <i class="fas fa-calendar-plus"></i> Book Now
                                </a>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="col-12">
                        <div class="alert alert-info">No instructors available at the moment.</div>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    </div>

    <!-- Popup -->
    <div id="popup" class="popup">
        <p id="popup-message"></p>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Animate progress circles
        document.addEventListener('DOMContentLoaded', function() {
            const circles = document.querySelectorAll('.progress-ring-circle');
            circles.forEach(circle => {
                const radius = circle.r.baseVal.value;
                const circumference = 2 * Math.PI * radius;
                const progress = circle.parentElement.getAttribute('data-progress');
                const offset = circumference - (progress / 100) * circumference;
                
                circle.style.strokeDasharray = circumference;
                circle.style.strokeDashoffset = circumference;
                
                // Set color based on progress
                if (progress >= 70) {
                    circle.style.stroke = '#06d6a0';
                } else if (progress >= 40) {
                    circle.style.stroke = '#3a86ff';
                } else {
                    circle.style.stroke = '#ffd166';
                }
                
                // Animate
                setTimeout(() => {
                    circle.style.strokeDashoffset = offset;
                }, 200);
            });
        });

        function showPopup(message) {
            const popup = document.getElementById('popup');
            const msg = document.getElementById('popup-message');
            msg.textContent = message;

            popup.classList.add('show');

            setTimeout(() => {
                popup.classList.remove('show');
            }, 3000);
        }

        <?php if (isset($_GET['login']) && $_GET['login'] === 'success'): ?>
            window.onload = function() {
                showPopup("🎉 You have successfully logged in!");
            };
        <?php endif; ?>


//student noti reply from instructor
        document.querySelectorAll(".notif-link").forEach(link => {
        link.addEventListener("click", function() {
            const id = this.dataset.id;
            fetch("mark_feedback_seen.php", {
            method: "POST",
            headers: { "Content-Type": "application/x-www-form-urlencoded" },
            body: "feedback_id=" + id
            });
        });
        });


    </script>
</body>
</html>