<?php
session_start();
include 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: student_login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Fetch all bookings for this user
$query = $conn->prepare("SELECT b.*, i.full_name, i.email, i.image 
                         FROM bookings b 
                         JOIN instructors i ON b.instructor_id = i.instructor_id 
                         WHERE b.user_id = ? 
                         ORDER BY b.booking_id DESC");
$query->bind_param("i", $user_id);
$query->execute();
$result = $query->get_result();

function getInitials($name) {
    $initials = '';
    $names = explode(' ', $name);
    foreach ($names as $n) {
        $initials .= strtoupper(substr($n, 0, 1));
    }
    return $initials;
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>My Current Bookings | GymMate</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary: #f85a40; 
            --primary-dark: #E06A1A;
            --secondary: #6C55F9;
            --dark: #2E3A4D;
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

        .btn-back {
            background-color: var(--primary);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 6px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            transition: all 0.3s ease;
            min-width: 150px;
            max-width: 200px;
            white-space: nowrap;
            font-weight: 500;
        }

        .btn-back i {
            margin-right: 0.5rem;
        }

        .btn-back:hover {
            background-color: var(--primary-dark);
            color: white;
            transform: translateY(-2px);
        }

        .booking-container {
            padding: 2rem 0;
            margin-bottom: 50px;
        }

        .no-bookings {
            text-align: center;
            padding: 50px 20px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }

        .no-bookings-icon {
            font-size: 3rem;
            color: var(--primary);
            margin-bottom: 1rem;
        }

        .booking-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: 0 5px 15px rgba(255, 123, 37, 0.08);
            border: 1px solid rgba(255, 123, 37, 0.1);
            height: 100%;
            transition: transform 0.3s ease;
            margin-bottom: 1.5rem;
        }

        .booking-card:hover {
            transform: translateY(-5px);
        }

        .instructor-info {
            display: flex;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .instructor-img {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid var(--primary);
            margin-right: 1.5rem;
        }

        .initials-avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: var(--primary);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 1.5rem;
            margin-right: 1.5rem;
        }

        .instructor-details h3 {
            font-weight: 600;
            margin-bottom: 0.25rem;
            color: var(--dark);
        }

        .instructor-email {
            color: var(--gray);
            font-size: 0.9rem;
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
        }

        .status-badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
        }

        .status-badge.pending {
            background-color: rgba(255, 193, 7, 0.1);
            color: var(--warning);
        }

        .status-badge.confirmed {
            background-color: rgba(40, 167, 69, 0.1);
            color: var(--success);
        }

        .status-badge.cancelled {
            background-color: rgba(220, 53, 69, 0.1);
            color: var(--danger);
        }

        .booking-details {
            margin-bottom: 1.5rem;
        }

        .detail-item {
            display: flex;
            align-items: center;
            margin-bottom: 0.75rem;
        }

        .detail-item i {
            color: var(--primary);
            width: 24px;
            text-align: center;
            margin-right: 0.75rem;
        }

        .package-indicator {
            background-color: rgba(108, 85, 249, 0.1);
            border-left: 4px solid var(--secondary);
            padding: 10px 15px;
            border-radius: 4px;
            margin-top: 10px;
            display: flex;
            align-items: center;
        }

        .package-indicator i {
            margin-right: 8px;
            color: var(--secondary);
        }

        .booking-actions {
            display: flex;
            gap: 1rem;
        }

        .btn {
            border-radius: 6px;
            padding: 0.5rem 1rem;
            font-weight: 500;
            transition: all 0.3s ease;
            flex: 1;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            text-align: center;
        }

        .btn-primary {
            background-color: var(--primary);
            color: white;
            border: none;
        }

        .btn-primary:hover {
            background-color: var(--primary-dark);
            transform: translateY(-2px);
        }

        .btn-cancel {
            background-color: var(--light-gray);
            color: var(--danger);
            border: 1px solid var(--danger);
        }

        .btn-cancel:hover {
            background-color: var(--danger);
            color: white;
            transform: translateY(-2px);
        }

        .confirmed-message {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            padding: 0.5rem;
            background-color: rgba(40, 167, 69, 0.1);
            border-radius: 6px;
            color: var(--success);
        }

        .confirmed-message i {
            margin-right: 0.5rem;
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
            color: var(--gray);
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

        @media (max-width: 768px) {
            .page-title-container {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }
            
            .instructor-info {
                flex-direction: column;
                text-align: center;
            }
            
            .instructor-img, .initials-avatar {
                margin-right: 0;
                margin-bottom: 1rem;
            }
            
            .booking-actions {
                flex-direction: column;
                gap: 0.5rem;
            }
            
            .btn-back {
                min-width: 80px;
                padding: 0.4rem 0.8rem;
                font-size: 0.9rem;
            }
        }
    </style>
</head>
<body>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <div class="container">
        <div class="page-title-container">
            <h1 class="page-title">
                <i class="fas fa-calendar-check me-2"></i> My Current Bookings
            </h1>
            <a href="booking_page.php" class="btn btn-back">
                <i class="fas fa-arrow-left me-2"></i> Back to Booking Page
            </a>
        </div>
    </div>

    <main class="booking-container">
        <div class="container">
            <?php if ($result->num_rows === 0): ?>
                <div class="no-bookings text-center py-5">
                    <i class="fas fa-calendar-times no-bookings-icon"></i>
                    <h3>No Active Sessions</h3>
                    <p>You currently have no bookings. Book a session to get started!</p>
                    <a href="booking_page.php" class="btn btn-primary mt-3">
                        <i class="fas fa-plus me-2"></i> Book a Session
                    </a>
                </div>
            <?php else: ?>
                <div class="row g-4">
                    <?php 
                    $package_bookings = [];
                    $individual_bookings = [];
                    
                    // Separate package and individual bookings
                    while ($booking = $result->fetch_assoc()) {
                        if ($booking['package'] == 10) {
                            $package_bookings[$booking['instructor_id']][] = $booking;
                        } else {
                            $individual_bookings[] = $booking;
                        }
                    }
                    
                    // Display individual bookings
                    foreach ($individual_bookings as $booking): ?>
                        <div class="col-md-6">
                            <div class="booking-card">
                                <div class="instructor-info">
                                    <?php if (!empty($booking['image'])): ?>
                                        <img src="<?= htmlspecialchars($booking['image']) ?>" class="instructor-img" alt="Instructor">
                                    <?php else: ?>
                                        <div class="initials-avatar">
                                            <?= getInitials(htmlspecialchars($booking['full_name'])) ?>
                                        </div>
                                    <?php endif; ?>
                                    <div class="instructor-details">
                                        <h3><?= htmlspecialchars($booking['full_name']) ?></h3>
                                        <p class="instructor-email">
                                            <i class="fas fa-envelope me-2"></i>
                                            <?= htmlspecialchars($booking['email']) ?>
                                        </p>
                                        <span class="status-badge <?= $booking['status'] ?>">
                                            <?= ucfirst(htmlspecialchars($booking['status'])) ?>
                                        </span>
                                    </div>
                                </div>

                                <div class="booking-details">
                                    <div class="detail-item">
                                        <i class="fas fa-calendar-day"></i>
                                        <span><?= date('F j, Y', strtotime($booking['booking_date'])) ?></span>
                                    </div>
                                    <div class="detail-item">
                                        <i class="fas fa-clock"></i>
                                        <span><?= htmlspecialchars($booking['booking_time']) ?></span>
                                    </div>
                                </div>

                                <div class="booking-actions">
                                    <?php if ($booking['status'] == 'pending'): ?>
                                        <form method="post" action="cancel_booking.php" class="w-100">
                                            <input type="hidden" name="booking_id" value="<?= $booking['booking_id'] ?>">
                                            <button type="submit" class="btn btn-cancel">
                                                <i class="fas fa-times me-2"></i> Cancel
                                            </button>
                                        </form>
                                        <form method="get" action="payment_page.php" class="w-100">
                                            <input type="hidden" name="booking_id" value="<?= $booking['booking_id'] ?>">
                                            <button type="submit" class="btn btn-primary">
                                                <i class="fas fa-credit-card me-2"></i> Pay Now
                                            </button>
                                        </form>
                                    <?php elseif ($booking['status'] == 'confirmed'): ?>
                                        <div class="confirmed-message">
                                            <i class="fas fa-check-circle me-2"></i>
                                            <span>Confirmed - Session is locked</span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    
                    <!-- Display package bookings as a single card -->
                    <?php foreach ($package_bookings as $instructor_id => $bookings): 
                        $first_booking = $bookings[0];
                        $session_count = count($bookings);
                        
                        // Sort bookings by date
                        usort($bookings, function($a, $b) {
                            return strtotime($a['booking_date']) - strtotime($b['booking_date']);
                        });
                        
                        $first_session = $bookings[0];
                        $last_session = end($bookings);
                    ?>
                        <div class="col-md-6">
                            <div class="booking-card">
                                <div class="instructor-info">
                                    <?php if (!empty($first_booking['image'])): ?>
                                        <img src="<?= htmlspecialchars($first_booking['image']) ?>" class="instructor-img" alt="Instructor">
                                    <?php else: ?>
                                        <div class="initials-avatar">
                                            <?= getInitials(htmlspecialchars($first_booking['full_name'])) ?>
                                        </div>
                                    <?php endif; ?>
                                    <div class="instructor-details">
                                        <h3><?= htmlspecialchars($first_booking['full_name']) ?></h3>
                                        <p class="instructor-email">
                                            <i class="fas fa-envelope me-2"></i>
                                            <?= htmlspecialchars($first_booking['email']) ?>
                                        </p>
                                        <span class="status-badge <?= $first_booking['status'] ?>">
                                            <?= ucfirst(htmlspecialchars($first_booking['status'])) ?>
                                        </span>
                                    </div>
                                </div>

                                <div class="booking-details">
                                    <div class="package-indicator">
                                        <i class="fas fa-box"></i>
                                        <span>10-Session Package (<?= $session_count ?> sessions booked)</span>
                                    </div>
                                    
                                    <div class="detail-item">
                                        <i class="fas fa-calendar-day"></i>
                                        <span>First Session: <?= date('F j, Y', strtotime($first_session['booking_date'])) ?></span>
                                    </div>
                                    <div class="detail-item">
                                        <i class="fas fa-calendar-day"></i>
                                        <span>Last Session: <?= date('F j, Y', strtotime($last_session['booking_date'])) ?></span>
                                    </div>

                                    <div class="toggle-sessions collapsed" data-bs-toggle="collapse" data-bs-target="#sessions-<?= $instructor_id ?>">
                                        <i class="fas fa-chevron-down"></i>
                                        <span>Show all sessions</span>
                                    </div>

                                    <div class="collapse" id="sessions-<?= $instructor_id ?>">
                                        <div class="session-list">
                                            <?php foreach ($bookings as $session): ?>
                                                <div class="session-item">
                                                    <span class="session-date"><?= date('F j, Y', strtotime($session['booking_date'])) ?></span>
                                                    <span class="session-time"><?= htmlspecialchars($session['booking_time']) ?></span>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                </div>

                                <div class="booking-actions">
                                    <?php if ($first_booking['status'] == 'pending'): ?>
                                        <form method="post" action="cancel_booking.php" class="w-100">
                                            <?php foreach ($bookings as $b): ?>
                                                <input type="hidden" name="booking_ids[]" value="<?= $b['booking_id'] ?>">
                                            <?php endforeach; ?>
                                            <button type="submit" class="btn btn-cancel">
                                                <i class="fas fa-times me-2"></i> Cancel Package
                                            </button>
                                        </form>
                                        <form method="get" action="payment_page.php" class="w-100">
                                            <input type="hidden" name="package_instructor" value="<?= $instructor_id ?>">
                                            <button type="submit" class="btn btn-primary">
                                                <i class="fas fa-credit-card me-2"></i> Pay for Package
                                            </button>
                                        </form>
                                    <?php elseif ($first_booking['status'] == 'confirmed'): ?>
                                        <div class="confirmed-message">
                                            <i class="fas fa-check-circle me-2"></i>
                                            <span>Confirmed - Package is locked</span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>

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