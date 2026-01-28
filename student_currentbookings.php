<?php
session_start();
include 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// 1. Get package details and completion status
$package_query = $conn->prepare("
    SELECT 
        b.package,
        i.full_name AS instructor_name,
        i.email AS instructor_email,
        i.image AS instructor_image,
        i.specialization,
        IFNULL(ss.completed_sessions, 0) AS completed_sessions,
        CAST(REGEXP_REPLACE(b.package, '[^0-9]', '') AS UNSIGNED) AS total_sessions
    FROM bookings b
    JOIN instructors i ON b.instructor_id = i.instructor_id
    LEFT JOIN student_sessions ss ON b.booking_id = ss.booking_id
    WHERE b.user_id = ?
    AND b.status = 'confirmed'
    GROUP BY b.package
    LIMIT 1
");
$package_query->bind_param("i", $user_id);
$package_query->execute();
$package_result = $package_query->get_result();
$package = $package_result->fetch_assoc();

// 2. Calculate which session to show next (current + 1)
$total_sessions = $package['total_sessions'] ?? 1;
$completed = $package['completed_sessions'] ?? 0;
$next_session_number = $completed + 1;
$progress = $total_sessions > 0 ? ($completed / $total_sessions) * 100 : 0;

// 3. Get the specific next session to display
$next_session_query = $conn->prepare("
    SELECT 
        b.booking_id,
        b.booking_date,
        b.booking_time,
        i.full_name AS instructor_name,
        i.image AS instructor_image
    FROM bookings b
    JOIN instructors i ON b.instructor_id = i.instructor_id
    WHERE b.user_id = ?
    AND b.status = 'confirmed'
    ORDER BY b.booking_date ASC
    LIMIT 1 OFFSET ?
");
$next_session_query->bind_param("ii", $user_id, $completed);
$next_session_query->execute();
$next_session_result = $next_session_query->get_result();
$next_session = $next_session_result->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Next Session | GymMate</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #ff5a3c;
            --primary-light: #ff7b65;
            --secondary: #1f1f1f;
            --light: #f8f9fa;
            --dark: #12141d;
            --dark-light: #1a1c27;
            --text: #6f6f6f;
            --text-light: #a0a0a0;
            --transition: all 0.3s ease;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f8f9fa;
            color: var(--secondary);
        }

        .student-header {
            background: white;
            box-shadow: 0 2px 15px rgba(0, 0, 0, 0.1);
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .navbar-brand {
            font-family: 'Montserrat', sans-serif;
            font-weight: 700;
            color: var(--primary);
        }

        .navbar-brand i {
            color: var(--primary);
        }

        nav a {
            color: var(--secondary);
            font-weight: 500;
            transition: var(--transition);
            position: relative;
        }

        nav a:hover {
            color: var(--primary);
        }

        nav a.active {
            color: var(--primary);
            font-weight: 600;
        }

        nav a.active::after {
            content: '';
            position: absolute;
            width: 100%;
            height: 3px;
            background: var(--primary);
            bottom: -8px;
            left: 0;
            border-radius: 3px;
        }

        .dashboard-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.05);
            border: none;
            transition: var(--transition);
            overflow: hidden;
        }

        .dashboard-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }

        .instructor-avatar {
            width: 70px;
            height: 70px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid white;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
        }

        .instructor-avatar-initial {
            width: 70px;
            height: 70px;
            border-radius: 50%;
            background: var(--primary);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
            font-weight: 600;
            border: 3px solid white;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
        }

        .progress-container {
            height: 25px;
            background: #e9ecef;
            border-radius: 50px;
            overflow: hidden;
        }

        .progress-bar {
            background: var(--primary);
            font-size: 0.9rem;
            font-weight: 500;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .session-badge {
            background: rgba(255, 90, 60, 0.1);
            color: var(--primary);
            font-size: 1rem;
            font-weight: 600;
            padding: 8px 15px;
            border-radius: 50px;
        }

        .session-detail-card {
            background: rgba(255, 90, 60, 0.05);
            border: 1px dashed rgba(255, 90, 60, 0.3);
            border-radius: 12px;
            padding: 20px;
        }

        .session-detail-icon {
            width: 40px;
            height: 40px;
            background: var(--primary);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.1rem;
        }

        .alert-success-custom {
            background: rgba(40, 167, 69, 0.1);
            border: 1px solid rgba(40, 167, 69, 0.2);
            color: #28a745;
        }

        .alert-warning-custom {
            background: rgba(255, 193, 7, 0.1);
            border: 1px solid rgba(255, 193, 7, 0.2);
            color: #ffc107;
        }

        .package-badge {
            background: rgba(255, 90, 60, 0.1);
            color: var(--primary);
            padding: 5px 15px;
            border-radius: 50px;
            font-weight: 600;
        }

        .specialization-badge {
            background: rgba(13, 110, 253, 0.1);
            color: #0d6efd;
            padding: 5px 15px;
            border-radius: 50px;
            font-weight: 600;
        }

        h1, h2, h3, h4, h5 {
            font-family: 'Montserrat', sans-serif;
            font-weight: 700;
        }

        .text-primary {
            color: var(--primary) !important;
        }

        .btn-primary {
            background-color: var(--primary);
            border-color: var(--primary);
        }

        .btn-primary:hover {
            background-color: var(--primary-light);
            border-color: var(--primary-light);
        }

        .bg-primary {
            background-color: var(--primary) !important;
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="student-header">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center py-3">
                <a href="student_dashboard.php" class="navbar-brand d-flex align-items-center">
                    <i class="fas fa-dumbbell me-2"></i>
                    <h3 class="mb-0">GymMate</h3>
                </a>
                <nav class="d-flex gap-4 align-items-center">
                    <a href="student_dashboard.php" class="text-decoration-none">
                        <i class="fas fa-tachometer-alt me-1"></i> Dashboard
                    </a>
                    <a href="student_current_bookings.php" class="text-decoration-none active">
                        <i class="fas fa-running me-1"></i> Current
                    </a>
                    <a href="student_progress.php" class="text-decoration-none">
                        <i class="fas fa-chart-line me-1"></i> Progress
                    </a>
                    <a href="find_instructor.php" class="text-decoration-none">
                        <i class="fas fa-search me-1"></i> Find Instructor
                    </a>
                    <a href="logout.php" class="text-decoration-none">
                        <i class="fas fa-sign-out-alt me-1"></i> Logout
                    </a>
                </nav>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="container py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="mb-0">
                <i class="fas fa-calendar-check text-primary me-2"></i> Next Session
            </h1>
        </div>

        <?php if ($package_result->num_rows > 0): ?>
            <div class="dashboard-card p-4 mb-4">
                <!-- Instructor Info -->
                <div class="d-flex align-items-center mb-4">
                    <?php if (!empty($package['instructor_image'])): ?>
                        <img src="<?= htmlspecialchars($package['instructor_image']) ?>" 
                             class="instructor-avatar me-4" 
                             alt="<?= htmlspecialchars($package['instructor_name']) ?>">
                    <?php else: ?>
                        <div class="instructor-avatar-initial me-4">
                            <?= strtoupper(substr(htmlspecialchars($package['instructor_name']), 0, 1)) ?>
                        </div>
                    <?php endif; ?>
                    <div>
                        <h3 class="mb-1"><?= htmlspecialchars($package['instructor_name']) ?></h3>
                        <p class="text-muted mb-2">
                            <i class="fas fa-envelope me-1"></i> <?= htmlspecialchars($package['instructor_email']) ?>
                        </p>
                        <div class="d-flex gap-2">
                            <span class="package-badge">
                                <i class="fas fa-tag me-1"></i> <?= htmlspecialchars($package['package']) ?> 
                                (<?= $total_sessions ?> sessions)
                            </span>
                            <span class="specialization-badge">
                                <i class="fas fa-star me-1"></i> <?= htmlspecialchars($package['specialization']) ?>
                            </span>
                        </div>
                    </div>
                </div>
                
                <!-- Progress Bar -->
                <div class="mb-4">
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Training Progress</span>
                        <span class="fw-bold"><?= $completed ?>/<?= $total_sessions ?> sessions completed</span>
                    </div>
                    <div class="progress-container">
                        <div class="progress-bar" 
                             role="progressbar" 
                             style="width: <?= round($progress) ?>%">
                            <?= round($progress) ?>%
                        </div>
                    </div>
                </div>
                
                <!-- Next Session Details -->
                <div class="mt-4">
                    <h4 class="mb-3">
                        <i class="fas fa-arrow-right text-primary me-2"></i> Upcoming Session
                    </h4>
                    
                    <?php if ($next_session_result->num_rows > 0 && $next_session_number <= $total_sessions): ?>
                        <div class="session-detail-card">
                            <div class="d-flex align-items-center mb-3">
                                <div class="session-badge me-3">
                                    Session <?= $next_session_number ?> of <?= $total_sessions ?>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <div class="d-flex align-items-center">
                                        <div class="session-detail-icon me-3">
                                            <i class="fas fa-calendar-day"></i>
                                        </div>
                                        <div>
                                            <h5 class="mb-0">Date</h5>
                                            <p class="mb-0"><?= date('l, F j, Y', strtotime($next_session['booking_date'])) ?></p>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <div class="d-flex align-items-center">
                                        <div class="session-detail-icon me-3">
                                            <i class="fas fa-clock"></i>
                                        </div>
                                        <div>
                                            <h5 class="mb-0">Time</h5>
                                            <p class="mb-0"><?= date('h:i A', strtotime($next_session['booking_time'])) ?></p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="text-center mt-3">
                                <a href="student_session_details.php?booking_id=<?= $next_session['booking_id'] ?>" 
                                   class="btn btn-primary px-4">
                                    <i class="fas fa-info-circle me-2"></i> View Details
                                </a>
                            </div>
                        </div>
                    <?php elseif ($completed >= $total_sessions): ?>
                        <div class="alert alert-success-custom rounded-lg p-4 text-center">
                            <h4 class="mb-2"><i class="fas fa-check-circle me-2"></i> All Sessions Completed!</h4>
                            <p class="mb-0">You've successfully completed all <?= $total_sessions ?> sessions with your instructor.</p>
                            <div class="mt-3">
                                <a href="feedback.php?instructor_id=<?= $next_session['instructor_id'] ?>" 
                                   class="btn btn-success px-4">
                                    <i class="fas fa-comment me-2"></i> Leave Feedback
                                </a>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-warning-custom rounded-lg p-4 text-center">
                            <h4 class="mb-2"><i class="fas fa-exclamation-triangle me-2"></i> No Session Scheduled</h4>
                            <p class="mb-0">Please check with your instructor for upcoming sessions.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php else: ?>
            <div class="dashboard-card p-4 text-center">
                <div class="py-5">
                    <i class="fas fa-calendar-times text-muted mb-3" style="font-size: 3rem;"></i>
                    <h3 class="mb-2">No Active Bookings</h3>
                    <p class="text-muted mb-4">You currently have no confirmed training sessions.</p>
                    <a href="find_instructor.php" class="btn btn-primary px-4">
                        <i class="fas fa-search me-2"></i> Find an Instructor
                    </a>
                </div>
            </div>
        <?php endif; ?>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        //  animation for cards on page load
        document.addEventListener('DOMContentLoaded', function() {
            const cards = document.querySelectorAll('.dashboard-card');
            cards.forEach((card, index) => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(20px)';
                card.style.transition = 'all 0.4s ease';
                
                setTimeout(() => {
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, index * 100);
            });
        });
    </script>
</body>
</html>