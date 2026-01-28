<?php
session_start();
include 'config.php';

if (!isset($_SESSION['instructor_id'])) {
    header("Location: instructor_login.php");
    exit();
}

$instructor_id = $_SESSION['instructor_id'];

// Handle POST requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['complete'])) {
        $session_id = $_POST['session_id'];
        
        $conn->begin_transaction();
        
        try {
            // Update session progress
            $update = $conn->prepare("UPDATE student_sessions 
                                    SET completed_sessions = completed_sessions + 1, 
                                        last_updated = NOW() 
                                    WHERE session_id = ? AND instructor_id = ?");
            $update->bind_param("ii", $session_id, $instructor_id);
            $update->execute();
            
            // Record completion time
            $record_completion = $conn->prepare("UPDATE student_sessions 
                                               SET completion_time = NOW(),
                                                   completion_date = CURDATE()
                                               WHERE session_id = ?");
            $record_completion->bind_param("i", $session_id);
            $record_completion->execute();
            
            $conn->commit();
            
            header("Location: " . $_SERVER['PHP_SELF']); 
            exit();
        } catch (Exception $e) {
            $conn->rollback();
            error_log("Error marking session complete: " . $e->getMessage());
        }
    }

    if (isset($_POST['delete'])) {
        $session_id = $_POST['session_id'];

        $delete = $conn->prepare("DELETE FROM student_sessions 
                                WHERE session_id = ? AND instructor_id = ?");
        $delete->bind_param("ii", $session_id, $instructor_id);
        $delete->execute();
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    }
}


$query = $conn->prepare("
    SELECT 
        ss.session_id, 
        ss.user_id, 
        ss.instructor_id, 
        ss.booking_id, 
        ss.total_sessions, 
        ss.completed_sessions, 
        ss.created_at, 
        ss.student_name, 
        ss.completion_time, 
        ss.completion_date, 
        ss.last_updated, 
        ss.start_date,
        b.booking_date,  
        b.booking_time,  
        u.name AS student_name, 
        u.email, 
        b.status AS booking_status,
        b.package
    FROM student_sessions ss
    JOIN users u ON ss.user_id = u.user_id
    LEFT JOIN bookings b ON ss.booking_id = b.booking_id
    WHERE ss.instructor_id = ?
      AND ss.session_id = (
          SELECT MAX(session_id)
          FROM student_sessions
          WHERE booking_id = ss.booking_id
      )
    ORDER BY ss.last_updated DESC
");
$query->bind_param("i", $instructor_id);
$query->execute();
$result = $query->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Instructor - Track Sessions</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
               :root {
            --primary: #f85a40;
            --primary-dark: #E06A1A;
            --secondary:rgb(0, 0, 0);
            --dark:rgb(10, 10, 10);
            --light: #F8F9FA;
            --gray: #6C757D;
            --light-gray: #E9ECEF;
            --success: #28a745;
            --danger: #dc3545;
            --warning: #ffc107;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background-color: #F5F7FB;
            color: var(--dark);
            padding-top: 80px;
        }

        .container {
            max-width: 1200px;
        }

        .instructor-header {
            background: white;
            box-shadow: 0 2px 15px rgba(0, 0, 0, 0.1);
            position: fixed;
            top: 0;
            width: 100%;
            z-index: 1000;
        }

        .navbar-brand {
            font-weight: 700;
            color: var(--primary);
        }

        nav a {
            color: var(--secondary);
            font-weight: 500;
            transition: all 0.3s ease;
            position: relative;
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

        .page-title-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin: 30px 0;
            padding-bottom: 15px;
            border-bottom: 2px solid #e9ecef;
        }

        .page-title {
            font-weight: 600;
            color: var(--dark);
            display: flex;
            align-items: center;
        }
       

        .session-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
            overflow: hidden;
            transition: transform 0.3s ease;
            border: 1px solid #eaeaea;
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

        .progress-container {
            position: relative;
            width: 120px;
            height: 120px;
            margin: 0 auto;
        }

        .progress-ring circle {
            transition: stroke-dashoffset 0.5s ease;
        }

        .btn-mark {
            background: var(--primary);
            color: white;
            transition: all 0.3s ease;
            border: none;
        }

        .btn-mark:hover {
            background: #e04a30;
            transform: scale(1.02);
        }

        .status-indicator {
            display: inline-block;
            padding: 0.4rem 0.8rem;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 500;
        }

        .completed {
            background: rgba(46, 204, 113, 0.1);
            color: #2ecc71;
        }

        .pending {
            background: rgba(241, 196, 15, 0.1);
            color: #f1c40f;
        }
        
        .session-details {
            padding: 1rem;
            border-top: 1px solid #eee;
        }
        
        .detail-item {
            margin-bottom: 0.5rem;
            display: flex;
            justify-content: space-between;
            border-bottom: 1px dashed #f0f0f0;
            padding-bottom: 0.5rem;
        }
        
        .detail-label {
            font-size: 0.8rem;
            color: var(--text);
        }
        
        .detail-value {
            font-weight: 500;
            color: var(--dark);
        }
        
        .next-session {
            background: #e3f2fd;
            border-left: 4px solid var(--info);
            padding: 12px;
            border-radius: 8px;
            margin-top: 10px;
        }
        
        .next-session-label {
            font-weight: 600;
            color: var(--info);
            font-size: 0.9rem;
        }
        
        .next-session-value {
            font-weight: 700;
            color: var(--dark);
            font-size: 1.1rem;
        }
        
        .fix-alert {
            background: #d4edda;
            border-left: 4px solid #28a745;
            padding: 15px;
            border-radius: 4px;
            margin-bottom: 20px;
        }
        
        .package-badge {
            position: absolute;
            top: 15px;
            left: 15px;
            background: #3498db;
            color: white;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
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
                    <b><i class="fas fa-clipboard-list me-1"></i> Session Tracking</b>
                </h3>
            </a>
            <nav class="d-flex gap-4">
                <a href="instructor_dashboard.php" class="text-dark text-decoration-none">
                    <i class="fas fa-tachometer-alt me-1"></i> <b>Dashboard</b>
                </a>
                <a href="instructor_current_bookings.php" class="text-dark text-decoration-none fw-bold">
                    <i class="fas fa-running me-1"></i> Current
                </a>
                <a href="session_tracking.php" class="text-decoration-none active">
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

<div class="container py-5">
    
    <div class="d-flex justify-content-between align-items-center mb-5">
        <h1 class="fw-bold"><i class="fas fa-clipboard-list me-1"></i> Session Tracking</h1>
    </div>

    <?php if ($result && $result->num_rows > 0): ?>
        <div class="row g-4">
            <?php while ($row = $result->fetch_assoc()):
                $percentage = ($row['completed_sessions'] / $row['total_sessions']) * 100;
                $percentage = min(round($percentage), 100);
                $is_completed = $row['completed_sessions'] >= $row['total_sessions'];
                $remaining_sessions = $row['total_sessions'] - $row['completed_sessions'];
                $is_package = $row['package'] > 1;
                
             
            ?>
                <div class="col-md-6 col-lg-4">
                    <div class="session-card">
                        <div class="session-header">
                            <?php if ($is_package): ?>
                                <span class="package-badge"><?= $row['package'] ?> Sessions</span> <br></br>
                            <?php endif; ?>
                            <h5 class="mb-0"><?= htmlspecialchars($row['student_name']) ?></h5>
                            <small><?= htmlspecialchars($row['email']) ?></small>
                        </div>
                        
                        <div class="text-center p-4">
                            <div class="progress-container">
                                <svg class="progress-ring" width="120" height="120">
                                    <circle class="bg-circle" cx="60" cy="60" r="54" fill="none" stroke="#eee" stroke-width="8"/>
                                    <circle class="progress-ring-circle" cx="60" cy="60" r="54" fill="none" 
                                            stroke="<?= $is_completed ? '#2ecc71' : 'var(--primary)' ?>" 
                                            stroke-width="8"
                                            stroke-dasharray="340" 
                                            stroke-dashoffset="<?= 340 - (340 * $percentage / 100) ?>"/>
                                </svg>
                                <div class="position-absolute top-50 start-50 translate-middle fw-bold">
                                    <?= $percentage ?>%
                                </div>
                            </div>
                            <div class="status-indicator <?= $is_completed ? 'completed' : 'pending' ?> mt-3">
                                <?= $row['completed_sessions'] ?>/<?= $row['total_sessions'] ?> Sessions
                            </div>
                        </div>

                        <div class="session-details">
                            <div class="detail-item">
                                <div class="detail-label">Booking ID</div>
                                <div class="detail-value"><?= $row['booking_id'] ?></div>
                            </div>
                            
                            <div class="detail-item">
                                <div class="detail-label">Booking Date</div>
                                <div class="detail-value"><?= date('M d, Y', strtotime($row['booking_date'])) ?></div>
                            </div>
                            
                            <div class="detail-item">
                                <div class="detail-label">Booking Time</div>
                                <div class="detail-value">
                                    <?= !empty($row['booking_time']) ? date('h:i A', strtotime($row['booking_time'])) : 'N/A' ?>
                                </div>
                            </div>

                            <div class="detail-item">
                                <div class="detail-label">Booking Status</div>
                                <div class="detail-value">
                                    <?php if (!empty($row['booking_status'])): ?>
                                        <span class="badge bg-<?= $row['booking_status'] === 'confirmed' ? 'success' : 'warning' ?>">
                                            <?= htmlspecialchars($row['booking_status']) ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Not booked</span>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="detail-item">
                                <div class="detail-label">Start Date</div>
                                <div class="detail-value"><?= date('M d, Y', strtotime($row['start_date'])) ?></div>
                            </div>
                            
                            <div class="detail-item">
                                <div class="detail-label">Last Updated</div>
                                <div class="detail-value"><?= date('M d, Y H:i', strtotime($row['last_updated'])) ?></div>
                            </div>
                            
                            <?php if ($row['completion_date']): ?>
                            <div class="detail-item">
                                <div class="detail-label">Completion Date</div>
                                <div class="detail-value"><?= date('M d, Y', strtotime($row['completion_date'])) ?></div>
                            </div>
                            <?php endif; ?>
                            
                            <div class="detail-item">
                                <div class="detail-label">Status</div>
                                <div class="detail-value">
                                    <span class="badge bg-<?= $is_completed ? 'success' : 'warning' ?>">
                                        <?= $is_completed ? 'Completed' : 'In Progress' ?>
                                    </span>
                                </div>
                            </div>
                            
                            
                        </div>

                        <div class="p-4 border-top">
                            <form method="POST" onsubmit="return confirmAction('<?= $is_completed ? 'delete' : 'complete' ?>')">
                                <input type="hidden" name="session_id" value="<?= $row['session_id'] ?>">

                                <?php if (!$is_completed): ?>
                                    <button type="submit" name="complete" class="btn btn-mark w-100">
                                        <i class="fas fa-check-circle me-2"></i>
                                        Mark Session <?= $row['completed_sessions'] + 1 ?>
                                    </button>
                                <?php else: ?>
                                    <button type="submit" name="delete" class="btn btn-danger w-100">
                                        <i class="fas fa-trash-alt me-2"></i>
                                        Delete Session
                                    </button>
                                <?php endif; ?>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    <?php else: ?>
        <div class="text-center p-5 bg-white rounded-3 shadow-sm">
            <h4>No Active Sessions</h4>
            <p class="text-muted">You currently don't have any active sessions to track.</p>
        </div>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    function confirmAction(action) {
        if (action === 'delete') {
            return confirm('Are you sure you want to delete this session record? This action cannot be undone.');
        }
        return true;
    }
    
    // Animate progress rings on page load
    document.addEventListener('DOMContentLoaded', function() {
        const rings = document.querySelectorAll('.progress-ring-circle');
        rings.forEach(ring => {
            const radius = ring.r.baseVal.value;
            const circumference = radius * 2 * Math.PI;
            ring.style.strokeDasharray = `${circumference} ${circumference}`;
            ring.style.strokeDashoffset = circumference;
            
            // Trigger animation
            setTimeout(() => {
                ring.style.transition = 'stroke-dashoffset 1.5s ease-out';
                const offset = circumference - (circumference * parseFloat(ring.getAttribute('data-percent')) / 100;
                ring.style.strokeDashoffset = offset;
            }, 100);
        });
    });
</script>
</body>
</html>