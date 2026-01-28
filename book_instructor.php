<?php
session_start();
include 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: student_login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = $_SESSION['user_id'];
    $instructor_id = $_POST['instructor_id'];
    $package = $_POST['package'];
    $selected_slots = $_POST['selected_slots'] ?? [];

    if ($package == 10 && count($selected_slots) != 10) {
        header("Location: book_instructor.php?instructor_id=$instructor_id&error=select_10");
        exit();
    }

    if ($package == 1 && count($selected_slots) != 1) {
        header("Location: book_instructor.php?instructor_id=$instructor_id&error=select_1");
        exit();
    }

    $booking_ids = [];

    foreach ($selected_slots as $slot) {
        list($booking_date, $booking_time) = explode('|', $slot);

        // Check if slot is already booked
        $checkQuery = $conn->prepare("SELECT * FROM bookings WHERE instructor_id = ? AND booking_date = ? AND booking_time = ? AND status IN ('pending', 'approved')");
        $checkQuery->bind_param("iss", $instructor_id, $booking_date, $booking_time);
        $checkQuery->execute();
        $result = $checkQuery->get_result();

        if ($result->num_rows > 0) {
            header("Location: book_instructor.php?instructor_id=$instructor_id&error=slot_taken");
            exit();
        }

        // Insert booking
        $insert = $conn->prepare("INSERT INTO bookings (user_id, instructor_id, booking_date, booking_time, status, package) VALUES (?, ?, ?, ?, 'pending', ?)");
        $insert->bind_param("iissi", $user_id, $instructor_id, $booking_date, $booking_time, $package);
        $insert->execute();


            // Remove slot from availability after successful booking
        $deleteAvailability = $conn->prepare("DELETE FROM availability WHERE instructor_id = ? AND available_date = ? AND available_time = ?");
        $deleteAvailability->bind_param("iss", $instructor_id, $booking_date, $booking_time);
        $deleteAvailability->execute();

        if ($deleteAvailability->affected_rows > 0) {
    error_log("✅ Slot successfully removed from availability table.");
} else {
    error_log("❌ Failed to remove slot. Check date/time formatting.");
}

        $deleteAvailability->close();

        $booking_ids[] = $insert->insert_id;
    }

    // Insert into student_sessions
    $first_booking_id = $booking_ids[0];
    $sessionInsert = $conn->prepare("INSERT INTO student_sessions (user_id, instructor_id, booking_id, total_sessions, completed_sessions) VALUES (?, ?, ?, ?, 0)");
    $sessionInsert->bind_param("iiii", $user_id, $instructor_id, $first_booking_id, $package);
    $sessionInsert->execute();

    header("Location: current_booking.php?success=1");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Book an Instructor | GymMate</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="css/book_instructor.css">
</head>
<body>
    <header class="booking-header">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center">
                <h1 class="page-title">
                    <i class="fas fa-calendar-plus me-2"></i> Book Sessions
                </h1>
                <a href="match_instructor.php" class="btn btn-back">
                    <i class="fas fa-arrow-left me-1"></i> Back
                </a>
            </div>
        </div>
    </header>

    <main class="booking-container">
        <div class="container">
            <div class="booking-card">
                <?php if (isset($_GET['error'])): ?>
                    <div class="alert alert-archi-danger">
                        <?php
                        switch ($_GET['error']) {
                            case 'select_10': echo "Please select exactly 10 slots"; break;
                            case 'select_1': echo "Please select exactly 1 slot"; break;
                            case 'slot_taken': echo "One slot is already booked"; break;
                        }
                        ?>
                    </div>
                <?php elseif (isset($_GET['success'])): ?>
                    <div class="alert alert-archi-success">Booking successful!</div>
                <?php endif; ?>

                <?php if (isset($_GET['instructor_id'])): ?>
                    <?php
                    $instructor_id = intval($_GET['instructor_id']);
                    $slots = $conn->query("
                        SELECT availability.*, instructors.full_name 
                        FROM availability
                        JOIN instructors ON availability.instructor_id = instructors.instructor_id
                        WHERE availability.instructor_id = $instructor_id
                        AND NOT EXISTS (
                            SELECT 1 FROM bookings 
                            WHERE bookings.instructor_id = availability.instructor_id 
                            AND bookings.booking_date = availability.available_date 
                            AND bookings.booking_time = availability.available_time 
                            AND bookings.status IN ('pending', 'approved')
                        )
                        ORDER BY available_date, available_time
                    ");
                    ?>
                    
                    <?php if ($slots->num_rows > 0): ?>
                        <form method="POST">
                            <input type="hidden" name="instructor_id" value="<?= $instructor_id ?>">
                            
                            <div class="mb-4">
                                <label class="form-label">Package Type</label>
                                <select class="form-select" name="package" required onchange="toggleLimit()">
                                    <option value="1">Single Session</option>
                                    <option value="10">10-Session Package</option>
                                </select>
                            </div>
                            
                            <div class="slot-list">
                                <label class="form-label">Available Time Slots</label>
                                <div class="slot-container">
                                    <?php while ($row = $slots->fetch_assoc()): ?>
                                        <div class="slot-item">
                                            <input type="checkbox" name="selected_slots[]" 
                                                   value="<?= $row['available_date'] ?>|<?= $row['available_time'] ?>"
                                                   onchange="limitCheckboxes()">
                                            <span><?= date('D, M j', strtotime($row['available_date'])) ?> at <?= $row['available_time'] ?></span>
                                        </div>
                                    <?php endwhile; ?>
                                </div>
                            </div>
                            
                            <div class="text-center mt-4">
                                <button type="submit" class="btn btn-archi">
                                    <i class="fas fa-calendar-check me-2"></i> Book Sessions
                                </button>
                            </div>
                        </form>
                    <?php else: ?>
                        <div class="alert alert-archi-info">No available slots found</div>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="alert alert-archi-warning">No instructor selected</div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <script>
    function toggleLimit() {
        document.querySelectorAll('input[type="checkbox"]').forEach(cb => cb.checked = false);
    }

    function limitCheckboxes() {
        const checkboxes = document.querySelectorAll('input[type="checkbox"]');
        const package = document.querySelector('select[name="package"]').value;
        const max = package === '10' ? 10 : 1;

        const selected = Array.from(checkboxes).filter(cb => cb.checked);
        if (selected.length > max) {
            alert(`You can only select ${max} slot(s) for this package`);
            selected[selected.length - 1].checked = false;
        }
    }
    </script>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>