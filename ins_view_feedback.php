<?php
session_start();
include 'config.php';

if (!isset($_SESSION['instructor_id'])) {
    header("Location: instructor_login.php");
    exit();
}

$instructor_id = $_SESSION['instructor_id'];

// Fetch feedback for completed sessions
$query = $conn->prepare("
    SELECT fr.*, 
           u.name AS student_name, 
           u.profile_pic,
           b.booking_date
    FROM feedback_ratings fr
    JOIN users u ON fr.user_id = u.user_id
    JOIN bookings b ON fr.booking_id = b.booking_id
    JOIN student_sessions ss ON ss.booking_id = b.booking_id
    WHERE fr.instructor_id = ?
    AND ss.completed_sessions = ss.total_sessions
    ORDER BY fr.created_at DESC
");
$query->bind_param("i", $instructor_id);
$query->execute();
$result = $query->get_result();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Student Feedback | GymMate</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary:#f85a40;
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
    </style>
</head>
<body>
    <header class="dashboard-header navbar navbar-expand-lg navbar-dark fixed-top">
        <div class="container">
            <a href="instructor_dashboard.php" class="btn btn-outline-light">
                <i class="fas fa-arrow-left me-1"></i> Back to Dashboard
            </a>
        </div>
    </header>

    <div class="container py-5">
        <div class="feedback-container">
            <div class="feedback-header">
                <h1 class="feedback-title">
                    <i class="fas fa-comments me-2"></i> Student Feedback
                </h1>
                <p class="feedback-subtitle">Here’s what your students said after completing their sessions</p>
            </div>

            <?php if ($result->num_rows > 0): ?>
                <?php while ($feedback = $result->fetch_assoc()): ?>
                    <div class="feedback-item">
                        <div class="instructor-info">
                            <?php if (!empty($feedback['profile_pic'])): ?>
                                <img src="<?= htmlspecialchars($feedback['profile_pic']) ?>" alt="Student" class="instructor-avatar">
                            <?php else: ?>
                                <div class="initials-avatar"><?= strtoupper(substr($feedback['student_name'], 0, 1)) ?></div>
                            <?php endif; ?>
                            <div>
                                <h4 class="instructor-name"><?= htmlspecialchars($feedback['student_name']) ?></h4>
                                <p class="session-info">
                                    <i class="far fa-calendar-alt me-1"></i>
                                    <?= date('F j, Y', strtotime($feedback['booking_date'])) ?>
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

                        <?php if (!empty($feedback['comments'])): ?>
                            <div class="feedback-comments">
                                <p><?= nl2br(htmlspecialchars($feedback['comments'])) ?></p>
                            </div>
                        <?php endif; ?>

                        <!-- Feedback reply section -->
                    <?php if (!empty($feedback['instructor_reply'])): ?>
                        <div class="chat-bubble reply">
                            <strong>Your Reply:</strong>
                            <p><?= nl2br(htmlspecialchars($feedback['instructor_reply'])) ?></p>
                            <small class="text-muted"><?= date('F j, Y h:i A', strtotime($feedback['replied_at'])) ?></small>
                        </div>
                    <?php else: ?>
                        <div class="reply-form mt-3">
                            <textarea id="reply-<?= $feedback['feedback_id'] ?>" class="form-control mb-2" rows="3" placeholder="Write your reply..."></textarea>
                            <button id="btn-reply-<?= $feedback['feedback_id'] ?>" class="btn btn-warning mt-2" onclick="submitReply(<?= $feedback['feedback_id'] ?>)">
                                <i class="fas fa-paper-plane"></i> Send Reply
                            </button>
                            <div id="reply-status-<?= $feedback['feedback_id'] ?>" class="alert alert-success mt-2" style="display: none;">
                                ✅ Reply sent successfully!
                            </div>
                        </div>
                    <?php endif; ?>


                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="empty-feedback">
                    <i class="far fa-comment-dots"></i>
                    <h4>No Feedback Available</h4>
                    <p>Students have not left feedback yet.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
function submitReply(feedbackId) {
    const reply = document.getElementById("reply-" + feedbackId).value.trim();
    if (!reply) {
        alert("Reply cannot be empty.");
        return;
    }

    fetch("submit_reply.php", {
        method: "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded" },
        body: `feedback_id=${feedbackId}&reply=${encodeURIComponent(reply)}`
    })
    .then(response => response.text())
    .then(data => {
        if (data.trim() === "Success") {
            // Show success message
            const status = document.getElementById("reply-status-" + feedbackId);
            status.style.display = "block";

            // Optionally disable textarea & button
            document.getElementById("reply-" + feedbackId).disabled = true;
            document.getElementById("btn-reply-" + feedbackId).disabled = true;

            // Auto-hide notification after 3 seconds
            setTimeout(() => {
                status.style.display = "none";
            }, 3000);
        } else {
            alert("Error sending reply: " + data);
        }
    })
    .catch(error => {
        console.error("AJAX Error:", error);
        alert("Something went wrong.");
    });
}
</script>



</body>
</html>
