<?php
session_start();
include 'config.php';

if (!isset($_SESSION['instructor_id'])) {
    header("Location: instructor_login.php");
    exit();
}

$instructor_id = $_SESSION['instructor_id'];


// Handle delete action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_booking'])) {
    $booking_id = $_POST['booking_id'];
    
    // Start transaction
    $conn->begin_transaction();
    
    try {
        // First delete related feedback records
        $delete_feedback = $conn->prepare("DELETE FROM feedback_ratings WHERE booking_id = ?");
        $delete_feedback->bind_param("i", $booking_id);
        $delete_feedback->execute();
        
        // Then delete the booking
        $delete_booking = $conn->prepare("DELETE FROM bookings WHERE booking_id = ? AND instructor_id = ?");
        $delete_booking->bind_param("ii", $booking_id, $instructor_id);
        $delete_booking->execute();
        
        // Commit transaction
        $conn->commit();
        
        // Redirect to refresh the page
        header("Location: instructor_current_bookings.php");
        exit();
    } catch (Exception $e) {
        // Rollback transaction if something fails
        $conn->rollback();
        error_log("Error deleting booking: " . $e->getMessage());
        
    }
}

// Fetch all active bookings (not completed)
$query = $conn->prepare("
    SELECT 
        b.booking_id,
        b.booking_date,
        b.booking_time,
        b.status,
        b.package,
        b.instructor_id,
        u.user_id,
        u.name AS student_name,
        u.email AS student_email,
        u.profile_pic AS student_image,
        ss.session_id,
        ss.total_sessions,
        ss.completed_sessions,
        ss.start_date
    FROM bookings b
    JOIN users u ON b.user_id = u.user_id
    LEFT JOIN student_sessions ss ON b.booking_id = ss.booking_id
    WHERE b.instructor_id = ?
    AND b.status = 'confirmed'
    AND (ss.completed_sessions IS NULL OR ss.completed_sessions < ss.total_sessions OR ss.total_sessions = 0)
    ORDER BY b.booking_date, b.booking_time
");
$query->bind_param("i", $instructor_id);
$query->execute();
$result = $query->get_result();

// Group bookings by package and student
$package_bookings = [];
$individual_bookings = [];

while ($booking = $result->fetch_assoc()) {
    // Ensure total_sessions is at least 1
    $booking['total_sessions'] = max(1, $booking['total_sessions'] ?? 1);
    $booking['completed_sessions'] = $booking['completed_sessions'] ?? 0;
    
    if ($booking['package'] == 10) {
        $key = $booking['user_id'] . '-' . $instructor_id;
        if (!isset($package_bookings[$key])) {
            $package_bookings[$key] = [
                'student' => [
                    'name' => $booking['student_name'],
                    'email' => $booking['student_email'],
                    'image' => $booking['student_image'],
                    'user_id' => $booking['user_id']
                ],
                'sessions' => [],
                'total_sessions' => $booking['total_sessions'],
                'completed_sessions' => $booking['completed_sessions'],
                'start_date' => $booking['start_date']
            ];
        }
        $package_bookings[$key]['sessions'][] = [
            'booking_date' => $booking['booking_date'],
            'booking_time' => $booking['booking_time'],
            'booking_id' => $booking['booking_id']
        ];
    } else {
        $individual_bookings[] = $booking;
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>My Bookings | GymMate</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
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
        
        .session-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
            overflow: hidden;
            transition: transform 0.3s ease;
            border: 1px solid #eaeaea;
            margin-bottom: 20px;
        }

        .session-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(0,0,0,0.15);
        }

        .session-header {
            background: #f85a40;
            color: white;
            padding: 1rem;
            position: relative;
        }

        .instructor-header {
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

        .student-avatar {
            width: 70px;
            height: 70px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid white;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
        }

        .student-avatar-initial {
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

        .package-indicator {
            background-color: rgba(108, 85, 249, 0.1);
            border-left: 4px solid #6C55F9;
            padding: 10px 15px;
            border-radius: 4px;
            margin-top: 10px;
            display: flex;
            align-items: center;
        }

        .package-indicator i {
            margin-right: 8px;
            color: #6C55F9;
        }

        .session-list {
            margin-top: 15px;
            max-height: 200px;
            overflow-y: auto;
            border: 1px solid #eee;
            border-radius: 8px;
            padding: 10px;
        }

        .session-item {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid #f0f0f0;
        }

        .session-item:last-child {
            border-bottom: none;
        }

        .session-date {
            font-weight: 500;
        }

        .session-time {
            color: var(--text-light);
        }

        .toggle-sessions {
            color: var(--primary);
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            margin-top: 10px;
            font-size: 0.9rem;
        }

        .toggle-sessions i {
            margin-right: 5px;
            transition: transform 0.3s ease;
        }

        .toggle-sessions.collapsed i {
            transform: rotate(-90deg);
        }
        
        .delete-btn {
            background-color: #dc3545;
            color: white;
            border: none;
            padding: 5px 10px;
            border-radius: 4px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .delete-btn:hover {
            background-color: #c82333;
            transform: translateY(-2px);
        }
        
        .action-buttons {
            margin-top: 15px;
            display: flex;
            gap: 10px;
        }
        .student-info {
            display: flex;
            flex-direction: column;
        }

        .student-info h5 {
            margin-bottom: 0.25rem;
        }

        .student-info small {
            font-size: 0.85rem;
            color: var(--text-light);
        }

        .session-card .card-body {
            padding: 1.5rem;
        }

        .detail-item {
            margin-bottom: 0.75rem;
            display: flex;
            align-items: center;
        }

        .detail-item i {
            min-width: 20px;
            text-align: center;
            margin-right: 0.5rem;
            color: var(--primary);
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="instructor-header">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center py-3">
            <a href="instructor_dashboard.php" class="navbar-brand d-flex align-items-center">
                 <h3>
                    <b><i class="fas fa-clipboard-list me-1"></i> Current Bookings</b>
                </h3>
            </a>
            <nav class="d-flex gap-4">
                <a href="instructor_dashboard.php" class="text-dark text-decoration-none">
                    <i class="fas fa-tachometer-alt me-1"></i> <b>Dashboard</b>
                </a>
                <a href="instructor_current_bookings.php" class="text-decoration-none active">
                    <i class="fas fa-running me-1"></i> Current
                </a>
                <a href="session_tracking.php" class="text-dark text-decoration-none fw-bold">
                    <i class="fas fa-clipboard-list me-1"></i> Session Tracking
                </a>
                <a href="add_availability.php" class="text-dark text-decoration-none">
                    <i class="fas fa-plus-circle me-1"></i> Availability
                </a>
                <a href="logout.php" class="text-dark text-decoration-none">
                    <i class="fas fa-sign-out-alt me-1"></i> Logout
                </a>
            </nav>
        </div>
    </div>
</header>

    <div class="container py-4">
        <h1 class="mb-4"><i class="fas fa-running me-2"></i>Current Sessions</h1>

        <?php if (count($individual_bookings) > 0 || count($package_bookings) > 0): ?>
            <div class="row">


<!-- Individual Bookings -->
<?php foreach ($individual_bookings as $booking): 
    $total = max(1, $booking['total_sessions']);
    $completed = min($booking['completed_sessions'], $total);
    $progress = min(round(($completed / $total) * 100), 100);
?>
    <div class="col-md-6 mb-4">
        <div class="session-card">
            <div class="card-body">
                <div class="row">
                    <!-- Student Info -->
                    <div class="col-md-12 mb-3">
                        <div class="d-flex align-items-center">
                            <?php if (!empty($booking['student_image'])): ?>
                                <img src="<?= htmlspecialchars($booking['student_image']) ?>" class="student-avatar me-3" alt="<?= htmlspecialchars($booking['student_name']) ?>">
                            <?php else: ?>
                                <div class="student-avatar-initial me-3">
                                    <?= strtoupper(substr(htmlspecialchars($booking['student_name']), 0, 1)) ?>
                                </div>
                            <?php endif; ?>
                            <div class="student-info">
                                <h5 class="mb-1"><?= htmlspecialchars($booking['student_name']) ?></h5>
                                <small class="text-muted"><?= htmlspecialchars($booking['student_email']) ?></small>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row align-items-center mt-2">
                    <!-- Session Details -->
                    <div class="col-md-6">
                        <div class="detail-item mb-2">
                            <i class="fas fa-calendar-day text-primary me-2"></i>
                            <span><?= date('F j, Y', strtotime($booking['booking_date'])) ?></span>
                        </div>
                        <div class="detail-item">
                            <i class="fas fa-clock text-primary me-2"></i>
                            <span><?= htmlspecialchars($booking['booking_time']) ?></span>
                        </div>
                    </div>

                    <!-- Progress -->
                    <div class="col-md-6">
                        <?php if ($booking['total_sessions'] > 1): ?>
                            <div class="progress mb-2" style="height: 25px;">
                                <div class="progress-bar" role="progressbar" style="width: <?= $progress ?>%">
                                    <?= $progress ?>%
                                </div>
                            </div>
                            <div class="text-center small text-muted">
                                Session <?= $completed + 1 ?>/<?= $total ?>
                            </div>
                        <?php else: ?>
                            <span class="badge bg-primary">Single Session</span>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Delete Button -->
                <div class="action-buttons mt-3">
                    <form method="post" onsubmit="return confirm('Are you sure you want to delete this booking?');">
                        <input type="hidden" name="booking_id" value="<?= $booking['booking_id'] ?>">
                        <button type="submit" name="delete_booking" class="delete-btn">
                            <i class="fas fa-trash me-1"></i> Delete
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<!-- Package Bookings -->
<?php foreach ($package_bookings as $package): 
    $total = max(1, $package['total_sessions']);
    $completed = min($package['completed_sessions'], $total);
    $progress = min(round(($completed / $total) * 100), 100);
    $first_session = $package['sessions'][0] ?? null;
    $last_session = end($package['sessions']) ?? null;
?>
    <div class="col-md-6 mb-4">
        <div class="session-card">
            <div class="card-body">
                <div class="row">
                    <!-- Student Info -->
                    <div class="col-md-12 mb-3">
                        <div class="d-flex align-items-center">
                            <?php if (!empty($package['student']['image'])): ?>
                                <img src="<?= htmlspecialchars($package['student']['image']) ?>" class="student-avatar me-3" alt="<?= htmlspecialchars($package['student']['name']) ?>">
                            <?php else: ?>
                                <div class="student-avatar-initial me-3">
                                    <?= strtoupper(substr(htmlspecialchars($package['student']['name']), 0, 1)) ?>
                                </div>
                            <?php endif; ?>
                            <div class="student-info">
                                <h5 class="mb-1"><?= htmlspecialchars($package['student']['name']) ?></h5>
                                <small class="text-muted"><?= htmlspecialchars($package['student']['email']) ?></small>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Package Details -->
                <div class="package-indicator mb-3">
                    <i class="fas fa-box"></i>
                    <span>10-Session Package (<?= count($package['sessions']) ?> sessions booked)</span>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="detail-item mb-2">
                            <i class="fas fa-calendar-day text-primary me-2"></i>
                            <span>First: <?= $first_session ? date('M j, Y', strtotime($first_session['booking_date'])) : 'N/A' ?></span>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="detail-item mb-2">
                            <i class="fas fa-calendar-day text-primary me-2"></i>
                            <span>Last: <?= $last_session ? date('M j, Y', strtotime($last_session['booking_date'])) : 'N/A' ?></span>
                        </div>
                    </div>
                </div>

                <div class="toggle-sessions collapsed" data-bs-toggle="collapse" data-bs-target="#sessions-<?= $package['student']['user_id'] ?>">
                    <i class="fas fa-chevron-down"></i>
                    <span>Show all sessions</span>
                </div>

                <div class="collapse" id="sessions-<?= $package['student']['user_id'] ?>">
                    <div class="session-list">
                        <?php foreach ($package['sessions'] as $index => $session): ?>
                            <div class="session-item">
                                <span class="session-date"><?= ($index + 1) . '. ' . date('D, M j, Y', strtotime($session['booking_date'])) ?></span>
                                <span class="session-time"><?= date('h:i A', strtotime($session['booking_time'])) ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Progress Bar and Delete Button -->
                <div class="mt-3">
                    <div class="progress mb-2" style="height: 25px;">
                        <div class="progress-bar" role="progressbar" style="width: <?= $progress ?>%">
                            <?= $progress ?>%
                        </div>
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                        <div class="text-center small text-muted">
                            Completed <?= $completed ?>/<?= $total ?> sessions
                        </div>
                        <div class="action-buttons">
                            <form method="post" onsubmit="return confirm('Are you sure you want to delete this package booking?');">
                                <input type="hidden" name="booking_id" value="<?= $package['sessions'][0]['booking_id'] ?>">
                                <button type="submit" name="delete_booking" class="delete-btn">
                                    <i class="fas fa-trash me-1"></i> Delete Package
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
<?php endforeach; ?>

            </div>
        <?php else: ?>
            <div class="alert alert-warning">No Active Bookings Found.</div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Toggle session list text
            document.querySelectorAll('.toggle-sessions').forEach(toggle => {
                toggle.addEventListener('click', function() {
                    const target = this.getAttribute('data-bs-target');
                    const isCollapsed = this.classList.contains('collapsed');
                    
                    if (isCollapsed) {
                        this.innerHTML = '<i class="fas fa-chevron-up"></i><span>Hide sessions</span>';
                    } else {
                        this.innerHTML = '<i class="fas fa-chevron-down"></i><span>Show all sessions</span>';
                    }
                    
                    this.classList.toggle('collapsed');
                });
            });
        });
    </script>
</body>
</html>
<?php 
$conn->close(); 
?>