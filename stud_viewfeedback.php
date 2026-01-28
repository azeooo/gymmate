<?php
session_start();
include 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: student_login.php");
    exit();
}

$student_id = $_SESSION['user_id'];

// Fetch all feedback given by this student with instructor details
$query = $conn->prepare("
    SELECT fr.*, i.full_name AS instructor_name, i.image AS instructor_pic, 
           b.booking_date
    FROM feedback_ratings fr
    JOIN instructors i ON fr.instructor_id = i.instructor_id
    JOIN bookings b ON fr.booking_id = b.booking_id
    WHERE fr.user_id = ?
    ORDER BY fr.created_at DESC
");
$query->bind_param("i", $student_id);
$query->execute();
$result = $query->get_result();
?>

<!DOCTYPE html>
<html>
<head>
    <title>My Feedback History | GymMate</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary:#f85a40;/* primary color */
            --primary-dark:rgba(255, 173, 129, 0.73);
            --secondary: #6C55F9;
            --dark: #2E3A4D;
            --light: #F8F9FA;
            --gray: #6C757D;
            --light-gray: #E9ECEF;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background-color: #F5F7FB;
            color: var(--dark);
            padding-top: 70px;
        }

        .dashboard-header {
            background-color: var(--primary);
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .navbar-brand {
            color: white !important;
            font-weight: 600;
            font-size: 1.25rem;
        }

        .feedback-container {
            max-width: 900px;
            margin: 0 auto;
            padding: 2rem;
        }

        .feedback-header {
            text-align: center;
            margin-bottom: 3rem;
        }

        .feedback-title {
            color: var(--primary);
            font-weight: 700;
            font-size: 2.25rem;
            margin-bottom: 0.5rem;
        }

        .feedback-subtitle {
            color: var(--gray);
            font-size: 1.1rem;
        }

        .feedback-item {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 5px 15px rgba(255, 123, 37, 0.08);
            border: 1px solid rgba(255, 123, 37, 0.1);
            transition: transform 0.3s ease;
        }

        .feedback-item:hover {
            transform: translateY(-3px);
        }

        .instructor-info {
            display: flex;
            align-items: center;
            margin-bottom: 1rem;
        }

        .instructor-avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid var(--primary);
            margin-right: 1.5rem;
        }

        .initials-avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: var(--primary);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 1.25rem;
            margin-right: 1.5rem;
        }

        .instructor-name {
            font-weight: 600;
            font-size: 1.25rem;
            color: var(--dark);
            margin-bottom: 0.25rem;
        }

        .session-info {
            color: var(--gray);
            font-size: 0.9rem;
        }

        .rating-stars {
            margin: 1rem 0;
            color: #FFD700;
            font-size: 1.25rem;
        }

        .feedback-comments {
            background: var(--light);
            border-radius: 8px;
            padding: 1rem;
            margin-top: 1rem;
            border-left: 3px solid var(--primary);
        }

        .empty-feedback {
            text-align: center;
            padding: 3rem;
            background: white;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
        }

        .empty-feedback i {
            font-size: 3rem;
            color: var(--primary);
            margin-bottom: 1rem;
        }

        .btn-primary {
            background-color: var(--primary);
            border-color: var(--primary);
        }

        .btn-primary:hover {
            background-color: var(--primary-dark);
            border-color: var(--primary-dark);
        }

        .feedback-comments {
            background: #fff;
            padding: 1rem;
            border-radius: 8px;
            margin-top: 1rem;
            border-left: 3px solid var(--primary);
        }

        .feedback-comments.instructor-reply {
            background: #fff8e1;
            border-left-color: #ffc107;
        }

    </style>
</head>
<body>
    <!-- Header Navigation Bar -->
    <header class="dashboard-header navbar navbar-expand-lg navbar-dark fixed-top">
        <div class="container">
           <hr><br>
            <div class="d-flex">
                <a href="booking_page.php" class="btn btn-outline-light">
                    <i class="fas fa-arrow-left me-1"></i> Back to Booking Page
                </a>
            </div>
        </div>
    </header>

    <div class="container py-5">
        <div class="feedback-container">
            <div class="feedback-header">
                <h1 class="feedback-title">
                    <i class="fas fa-history me-2"></i> My Feedback History
                </h1>
                <p class="feedback-subtitle">Review all feedback you've submitted</p>
            </div>

            <?php if ($result->num_rows > 0): ?>
                <?php while ($feedback = $result->fetch_assoc()): ?>
                    <div class="feedback-item" id="feedback-<?= $feedback['feedback_id'] ?>"
                       style="<?= $feedback['seen'] == 0 && !empty($feedback['instructor_reply']) ? 'border-left: 5px solid #ffc107; background: #fffbea;' : '' ?>">

                        <div class="instructor-info">
                           
                            <div>
                                <h4 class="instructor-name">
                                    <?= htmlspecialchars($feedback['instructor_name']) ?>
                                    <?php if ($feedback['seen'] == 0 && !empty($feedback['instructor_reply'])): ?>
                                        <span class="badge bg-warning text-dark ms-2">New Reply</span>
                                    <?php endif; ?>
                                </h4>

                                <p class="session-info">
                                    <i class="far fa-calendar-alt me-1"></i>
                                    <?= date('F j, Y', strtotime($feedback['booking_date'])) ?>
                                    <span class="mx-2">•</span>

                                </p>
                            </div>
                        </div>
                        
                        <div class="rating-stars">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <?php if ($i <= $feedback['rating']): ?>
                                    <i class="fas fa-star"></i>
                                <?php else: ?>
                                    <i class="far fa-star"></i>
                                <?php endif; ?>
                            <?php endfor; ?>
                            <span class="ms-2"><?= $feedback['rating'] ?>/5</span>
                        </div>
                                             <!-- Feedback reply section -->
                        <?php if (!empty($feedback['comments'])): ?>
                            <div class="feedback-comments">
                                <p><?= nl2br(htmlspecialchars($feedback['comments'])) ?></p>
                            </div>
                        <?php endif; ?>
                    <?php if (!empty($feedback['instructor_reply'])): ?>
                  <div class="feedback-comments mt-3 border-start border-4 ps-3" style="border-color: #ffc107; background-color: #fff8e1;">
                        <strong class="text-warning">Instructor Reply:</strong>
                        <p class="mt-1"><?= nl2br(htmlspecialchars($feedback['instructor_reply'])) ?></p>
                        <small class="text-muted">Replied on <?= date('F j, Y h:i A', strtotime($feedback['replied_at'])) ?></small>
                    </div>
                <?php endif; ?>


                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="empty-feedback">
                    <i class="far fa-comment-dots"></i>
                    <h4>No Feedback History</h4>
                    <p>You haven't submitted any feedback yet.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>