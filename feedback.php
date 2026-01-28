<?php
session_start();
include 'config.php';

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: student_login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$booking_id = isset($_GET['booking_id']) ? intval($_GET['booking_id']) : 0;

if ($booking_id <= 0) {
    echo "❌ Invalid booking ID.";
    exit();
}

// Fetch booking and instructor details
$query = $conn->prepare("
    SELECT b.*, i.instructor_id, i.full_name AS instructor_name, i.image
    FROM bookings b
    JOIN instructors i ON b.instructor_id = i.instructor_id
    WHERE b.booking_id = ? AND b.user_id = ?
");
$query->bind_param("ii", $booking_id, $user_id);
$query->execute();
$result = $query->get_result();

if ($result->num_rows !== 1) {
    echo "❌ Booking not found.";
    exit();
}

$booking = $result->fetch_assoc();
$instructor_id = $booking['instructor_id'];
$full_name = htmlspecialchars($booking['instructor_name']);
$image = !empty($booking['image']) ? $booking['image'] : 'default_instructor.jpg';
$booking_date = date('F j, Y', strtotime($booking['booking_date']));

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rating = isset($_POST['rating']) ? intval($_POST['rating']) : 0;
    $comments = isset($_POST['comments']) ? trim($_POST['comments']) : '';

    if ($rating >= 1 && $rating <= 5 && $comments !== '') {
        $insert = $conn->prepare("
            INSERT INTO feedback_ratings 
            (user_id, instructor_id, booking_id, rating, comments) 
            VALUES (?, ?, ?, ?, ?)
        ");
        $insert->bind_param("iiiis", $user_id, $instructor_id, $booking_id, $rating, $comments);
        $insert->execute();

        header("Location: booking_history.php?feedback=success");
        exit();
    } else {
        $error = "⚠️ Please enter a valid rating (1–5) and a comment.";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Rate Your Instructor | GymMate</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@700&family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="css/styles.css">
    <style>
        .rating-container {
            text-align: center;
            margin: 30px 0;
        }
        
        .rating-stars {
            display: flex;
            flex-direction: row-reverse;
            justify-content: center;
            gap: 5px;
        }
        
        .rating-stars input {
            display: none;
        }
        
        .rating-stars label {
            font-size: 2.5rem;
            color: #ddd;
            cursor: pointer;
            transition: all 0.2s;
        }
        
        .rating-stars input:checked ~ label,
        .rating-stars label:hover,
        .rating-stars label:hover ~ label {
            color: #ffc107;
        }
        
        .rating-text {
            margin-top: 10px;
            font-weight: 500;
            color: var(--text);
        }
        
        textarea.form-control {
            min-height: 150px;
            resize: vertical;
        }
        
          .instructor-card {
            text-align: center;
            padding: 20px;
            border: 1px solid #ddd;
            border-radius: 10px;
            margin-top: 30px;
            background-color: #f9f9f9;
        }
       .profile-img {
            width: 180px;
            height: 180px;
            object-fit: cover;
            border-radius: 50%;
            border: 3px solid #ccc;
        }
        
        .instructor-image {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid var(--primary);
            margin: 0 auto 15px;
            display: block;
            background-color: #f0f0f0;
        }
    </style>
</head>
<body>
<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-5">
        <h1 class="header-title">⭐ Rate Your Instructor</h1>
        <a href="booking_history.php" class="btn btn-primary">
            <i class="fas fa-arrow-left me-2"></i> Back to History
        </a>
    </div>

     <div class="card mx-auto mb-4" style="max-width: 500px;">
        <div class="card-body text-center">
            <img src="<?= htmlspecialchars($image) ?>" alt="<?= $full_name ?>" class="profile-img mb-3"
                 onerror="this.onerror=null; this.src='default_instructor.jpg';">
            <h4><?= $full_name ?></h4>
            <p class="text-muted">Session Date: <?= $booking_date ?></p>
        </div>
  


            
            <form method="POST" class="feedback-form">
                <div class="rating-container">
                    <h4 class="mb-4">How would you rate your experience?</h4>
                    
                    <div class="rating-stars">
                        <input type="radio" id="star5" name="rating" value="5">
                        <label for="star5"><i class="fas fa-star"></i></label>
                        
                        <input type="radio" id="star4" name="rating" value="4">
                        <label for="star4"><i class="fas fa-star"></i></label>
                        
                        <input type="radio" id="star3" name="rating" value="3">
                        <label for="star3"><i class="fas fa-star"></i></label>
                        
                        <input type="radio" id="star2" name="rating" value="2">
                        <label for="star2"><i class="fas fa-star"></i></label>
                        
                        <input type="radio" id="star1" name="rating" value="1">
                        <label for="star1"><i class="fas fa-star"></i></label>
                    </div>
                    
                    <div class="rating-text" id="rating-text">
                        Tap to rate (1-5 stars)
                    </div>
                </div>
                
                <div class="mb-4">
                    <label for="comments" class="form-label">Your Feedback (Optional)</label>
                    <textarea class="form-control" id="comments" name="comments" 
                              placeholder="What did you like about the training? Any suggestions for improvement?"></textarea>
                </div>
                
                <div class="d-grid">
                    <button type="submit" class="btn btn-primary btn-lg">
                        <i class="fas fa-paper-plane me-2"></i> Submit Feedback
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    // Update rating text based on selection
    const stars = document.querySelectorAll('.rating-stars input');
    const ratingText = document.getElementById('rating-text');
    
    const ratingMessages = [
        "",
        "Poor - Needs improvement",
        "Fair - Could be better",
        "Good - Met expectations",
        "Very Good - Above average",
        "Excellent - Outstanding!"
    ];
    
    stars.forEach(star => {
        star.addEventListener('change', function() {
            const rating = this.value;
            ratingText.textContent = ratingMessages[rating];
        });
    });
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>