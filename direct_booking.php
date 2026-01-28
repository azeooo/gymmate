<?php
session_start();
include 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: student_login.php");
    exit();
}

if (!isset($_GET['instructor_id'])) {
    header("Location: student_dashboard.php");
    exit();
}

$instructor_id = $_GET['instructor_id'];
$user_id = $_SESSION['user_id'];

// Fetch instructor details
$instructor_query = $conn->prepare("SELECT * FROM instructors WHERE instructor_id = ?");
$instructor_query->bind_param("i", $instructor_id);
$instructor_query->execute();
$instructor = $instructor_query->get_result()->fetch_assoc();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $package = $_POST['package'];
    $selected_slots = $_POST['selected_slots'] ?? [];
    $booking_date = $_POST['booking_date'];
    $booking_time = $_POST['booking_time'];

    // Validate package selection
    if (($package == 10 && count($selected_slots) != 10) || 
        ($package == 1 && count($selected_slots) != 1)) {
        header("Location: direct_booking.php?instructor_id=$instructor_id&error=invalid_slots");
        exit();
    }

    // Process booking 
    $booking_ids = [];
    
    foreach ($selected_slots as $slot) {
        list($date, $time) = explode('|', $slot);
        
        // Check slot availability
        $check_query = $conn->prepare("SELECT * FROM availability 
                                     WHERE instructor_id = ? 
                                     AND available_date = ? 
                                     AND available_time = ?");
        $check_query->bind_param("iss", $instructor_id, $date, $time);
        $check_query->execute();
        
        if ($check_query->get_result()->num_rows == 0) {
            header("Location: direct_booking.php?instructor_id=$instructor_id&error=slot_not_available");
            exit();
        }

        // Insert booking
        $insert = $conn->prepare("INSERT INTO bookings (user_id, instructor_id, booking_date, booking_time, status, package)
                                 VALUES (?, ?, ?, ?, 'pending', ?)");
        $insert->bind_param("iissi", $user_id, $instructor_id, $date, $time, $package);
        $insert->execute();
        
        $booking_ids[] = $insert->insert_id;
    }

    // Create session record
    if (!empty($booking_ids)) {
        $session_insert = $conn->prepare("INSERT INTO student_sessions 
                                         (user_id, instructor_id, booking_id, total_sessions, completed_sessions) 
                                         VALUES (?, ?, ?, ?, 0)");
        $session_insert->bind_param("iiii", $user_id, $instructor_id, $booking_ids[0], $package);
        $session_insert->execute();
    }

    header("Location: current_booking.php?success=1");
    exit();
}

// Fetch available slots
$slots_query = $conn->prepare("
   SELECT * FROM availability 
WHERE instructor_id = ? 
AND NOT EXISTS (
    SELECT 1 FROM bookings 
    WHERE bookings.instructor_id = availability.instructor_id
    AND bookings.booking_date = availability.available_date
    AND bookings.booking_time = availability.available_time
    AND bookings.status IN ('pending','approved')
)
ORDER BY available_date, available_time

");



$slots_query->bind_param("i", $instructor_id);
$slots_query->execute();
$slots = $slots_query->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Book <?= htmlspecialchars($instructor['full_name']) ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary: #f85a40;
            --secondary: #1f1f1f;
            --light: #f7f7f7;
            --dark: #12141d;
        }
        
        body {
            font-family: 'Poppins', sans-serif;
            background: var(--light);
            color: var(--secondary);
        }
        
        .instructor-header {
            background: var(--dark);
            color: white;
            border-radius: 10px 10px 0 0;
            padding: 20px;
        }
        
        .booking-container {
            background: white;
            border-radius: 0 0 10px 10px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        
        .slot-item {
            padding: 15px;
            border-bottom: 1px solid #eee;
            transition: all 0.3s;
        }
        
        .slot-item:hover {
            background: rgba(248, 90, 64, 0.05);
        }
        
        .btn-book {
            background: var(--primary);
            color: white;
            border-radius: 8px;
            padding: 12px 30px;
            font-weight: 600;
        }
        
        .btn-book:hover {
            background: #e04a32;
            color: white;
        }
    </style>
</head>
<body>
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="instructor-header text-center">
                    <h2>Book Session with <?= htmlspecialchars($instructor['full_name']) ?></h2>
                    <p class="mb-0">Specialization: <?= htmlspecialchars($instructor['specialization']) ?></p>
                </div>
                
                <div class="booking-container p-4">
                    <?php if (isset($_GET['error'])): ?>
                        <div class="alert alert-danger">
                            <?php
                            switch ($_GET['error']) {
                                case 'invalid_slots': echo "Please select the correct number of slots for your package."; break;
                                case 'slot_not_available': echo "One or more selected slots are no longer available."; break;
                            }
                            ?>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST">
                        <input type="hidden" name="instructor_id" value="<?= $instructor_id ?>">
                        
                        <div class="mb-4">
                            <label class="form-label fw-bold">Select Package:</label>
                        <select class="form-select" name="package" id="package" required onchange="updateSlotSelection()">
                            <option value="1">1 Session - RM<?= htmlspecialchars($instructor['price_per_session']) ?></option>
                                <?php
                                $regularPrice = $instructor['price_per_session'] * 10;
                                $savingsPercentage = round(100 - ($instructor['price_10_sessions'] / $regularPrice * 100));
                                ?>
                            <option value="10">10 Sessions - RM<?= htmlspecialchars($instructor['price_10_sessions']) ?> (Save <?= $savingsPercentage ?>%)</option>
                        </select>
                        </div>
                        
                        <div class="mb-4">
                            <label class="form-label fw-bold">Available Time Slots:</label>
                            <div class="slot-list" style="max-height: 400px; overflow-y: auto;">
                                <?php if ($slots->num_rows > 0) {
                                    while ($slot = $slots->fetch_assoc()) {
                                        $date = date('l, F j', strtotime($slot['available_date']));
                                        $time = htmlspecialchars($slot['available_time']);
                                        $slotValue = htmlspecialchars($slot['available_date']) . '|' . $time;
                                        $slotId = htmlspecialchars($slot['instructor_id']);
                                        
                                        echo <<<HTML
                                        <div class="slot-item">
                                            <div class="form-check">
                                                <input class="form-check-input slot-checkbox" type="checkbox" 
                                                    name="selected_slots[]" 
                                                    value="$slotValue"
                                                    id="slot-$slotId">
                                                <label class="form-check-label" for="slot-$slotId">
                                                    $date at $time
                            </label>
                            </div>
                        </div>
            HTML;
        }
    } else {
        echo '<div class="alert alert-warning">No available slots at this time.</div>';
    } ?>
</div>
                        </div>
                        
                        <div class="text-center">
                            <button type="submit" class="btn btn-book">
                                <i class="fas fa-calendar-check me-2"></i> Confirm Booking
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        function updateSlotSelection() {
            const package = document.getElementById('package').value;
            const checkboxes = document.querySelectorAll('.slot-checkbox');
            
            // Uncheck all when package changes
            checkboxes.forEach(checkbox => checkbox.checked = false);
            
            // Update UI to show selection limit
            const maxSlots = package === '10' ? 10 : 1;
            document.querySelectorAll('.slot-checkbox').forEach(checkbox => {
                checkbox.onclick = function() {
                    const checked = document.querySelectorAll('.slot-checkbox:checked');
                    if (checked.length > maxSlots) {
                        this.checked = false;
                        alert(`You can only select ${maxSlots} slot(s) for this package.`);
                    }
                };
            });
        }
        
        // Initialize
        updateSlotSelection();
    </script>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>