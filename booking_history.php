<?php
session_start();
include 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: student_login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Fetch ONLY COMPLETED bookings (where completed_sessions = total_sessions)
$query = $conn->prepare("
    SELECT 
        ss.session_id,
        ss.total_sessions,
        ss.completed_sessions,
        ss.completion_date,
        b.booking_id,
        b.booking_date,
        b.booking_time,
        b.status,
        i.instructor_id,
        i.full_name AS instructor_name, 
        i.specialization,
        fr.rating AS has_feedback
    FROM student_sessions ss
    JOIN bookings b ON ss.booking_id = b.booking_id
    JOIN instructors i ON ss.instructor_id = i.instructor_id
    LEFT JOIN feedback_ratings fr ON b.booking_id = fr.booking_id AND fr.user_id = ?
    WHERE ss.user_id = ? 
    AND ss.completed_sessions = ss.total_sessions
    AND ss.total_sessions > 0
    ORDER BY ss.completion_date DESC
");
$query->bind_param("ii", $user_id, $user_id);
$query->execute();
$result = $query->get_result();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Bookings History | GymMate</title>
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
            color: var(--secondary);
        }

    /*button back to dashboard / booking page */
        .btn-back {
            background-color: var(--primary);
            color: white;
            border: none;
            padding: 0.5rem 1rem; /* Tight padding */
            border-radius: 6px;
            font-weight: 500;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: auto; 
            min-width: 150px; 
            max-width: 200px; 
            white-space: nowrap; 
        }

        .btn-back i {
            margin-right: 0.5rem;
        }

    
        @media (max-width: 768px) {
            .btn-back {
                min-width: 80px;
                padding: 0.4rem 0.8rem;
                font-size: 0.9rem;
            }
        }
 /*END button back to dashboard / booking page */

        .header-title {
            font-family: 'Montserrat', sans-serif;
            color: var(--secondary);
            position: relative;
            padding-left: 20px;
        }

        .header-title:before {
            content: '';
            position: absolute;
            left: 0;
            top: 50%;
            transform: translateY(-50%);
            width: 5px;
            height: 70%;
            background: var(--primary);
            border-radius: 5px;
        }

        .session-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            transition: all 0.3s ease;
            margin-bottom: 20px;
            overflow: hidden;
        }

        .session-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }

        .session-header {
            background: var(--dark);
            color: white;
            padding: 15px 20px;
        }

        .session-body {
            padding: 20px;
        }

        .badge-completed {
            background-color: #17a2b8;
        }

        .action-btn {
            border-radius: 8px;
            padding: 8px 15px;
            font-weight: 500;
            transition: all 0.3s;
            width: 100%;
            margin-bottom: 8px;
        }

        .btn-feedback {
            background: #17a2b8;
            color: white;
            border: none;
        }

        .btn-feedback:hover {
            background: #138496;
            color: white;
        }

        .btn-view-feedback {
            background: #6c757d;
            color: white;
            border: none;
        }

        .btn-view-feedback:hover {
            background: #5a6268;
            color: white;
        }

        .btn-delete {
            background: #dc3545;
            color: white;
            border: none;
        }

        .btn-delete:hover {
            background: #bb2d3b;
            color: white;
        }

        .btn-rebook {
            background: var(--primary);
            color: white;
            border: none;
        }

        .btn-rebook:hover {
            background: #e04a32;
            color: white;
        }

        .empty-state {
            background: white;
            padding: 40px;
            border-radius: 12px;
            text-align: center;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }

        .empty-state-icon {
            font-size: 3rem;
            color: var(--primary);
            margin-bottom: 15px;
        }

        .session-progress {
            font-weight: bold;
            color: var(--primary);
            margin: 10px 0;
            text-align: center;
        }

        .session-id {
            font-size: 0.9rem;
            color: var(--text);
        }
    </style>
</head>
<body>
<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-5">
        <h1 class="header-title">Bookings History </h1>
        <a href="booking_page.php" class="btn btn-back">
                 <i class="fas fa-arrow-left"></i> Back to Booking Page
                </a>
    </div>

    <?php if ($result->num_rows > 0): ?>
        <div class="row">
            <?php while ($row = $result->fetch_assoc()): 
                $has_feedback = !is_null($row['has_feedback']);
            ?>
            <div class="col-md-6 col-lg-4 mb-4">
                <div class="session-card">
                    <div class="session-header">
                        <h5 class="mb-0"><?= htmlspecialchars($row['instructor_name']) ?></h5>
                        <small class="opacity-75"><?= htmlspecialchars($row['specialization']) ?></small>
                    </div>
                    <div class="session-body">
                        <div class="d-flex justify-content-between mb-2">
                            <div>
                                <small class="text-muted d-block">Session ID</small>
                                <span class="session-id">#<?= $row['session_id'] ?></span>
                            </div>
                            <div>
                                <small class="text-muted d-block">Status</small>
                                <span class="badge badge-completed">Completed</span>
                            </div>
                        </div>
                        
                        <div class="d-flex justify-content-between mb-3">
                            <div>
                                <small class="text-muted d-block">Date</small>
                                <strong><?= date('F j, Y', strtotime($row['booking_date'])) ?></strong>
                            </div>
                            <div>
                                <small class="text-muted d-block">Time</small>
                                <strong><?= date('g:i A', strtotime($row['booking_time'])) ?></strong>
                            </div>
                        </div>
                        
                        <div class="session-progress mb-3">
                            Package Completed: <?= $row['completed_sessions'] ?>/<?= $row['total_sessions'] ?>
                        </div>
                        
                        <div class="d-grid">
                            <a href="direct_booking.php?instructor_id=<?= $row['instructor_id'] ?>" 
                               class="btn btn-rebook action-btn">
                                <i class="fas fa-calendar-plus me-2"></i> Book Again
                            </a>
                            
                            <?php if ($has_feedback): ?>
                                <a href="stud_viewfeedback.php?booking_id=<?= $row['booking_id'] ?>" 
                                   class="btn btn-view-feedback action-btn">
                                    <i class="fas fa-eye me-2"></i> View Feedback
                                </a>
                            <?php else: ?>
                                <a href="feedback.php?booking_id=<?= $row['booking_id'] ?>" 
                                   class="btn btn-feedback action-btn">
                                    <i class="fas fa-comment-dots me-2"></i> Give Feedback
                                </a>
                            <?php endif; ?>
                            
                            <form method="POST" action="delete_booking.php" class="d-grid">
                                <input type="hidden" name="booking_id" value="<?= $row['booking_id'] ?>">
                                <button type="submit" class="btn btn-delete action-btn" 
                                        onclick="return confirm('🗑️ Are you sure you want to delete this session?');">
                                    <i class="fas fa-trash-alt me-2"></i> Delete Session
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <div class="empty-state-icon">
                <i class="fas fa-check-circle"></i>
            </div>
            <h4 class="mb-3">No Completed Sessions</h4>
            <p class="text-muted mb-4">You haven't completed any training sessions yet.</p>
            <a href="student_dashboard.php" class="btn btn-primary">
                <i class="fas fa-dumbbell me-2"></i> Book a Session
            </a>
        </div>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>