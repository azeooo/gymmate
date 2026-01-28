<?php
session_start();
include 'config.php';

if (!isset($_SESSION['instructor_id'])) {
    header("Location: instructor_login.php");
    exit();
}

$instructor_id = $_SESSION['instructor_id'];
$successMessage = isset($_SESSION['success_message']) ? $_SESSION['success_message'] : '';
unset($_SESSION['success_message']);

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['days']) && isset($_POST['times']) && isset($_POST['weeks'])) {
    $days = $_POST['days'];
    $times = $_POST['times'];
    $weeks = (int)$_POST['weeks'];

    $startDate = new DateTime();
    $addedSlots = 0;
    $duplicateSlots = [];

    for ($i = 0; $i < $weeks; $i++) {
        foreach ($days as $day) {
            foreach ($times as $time) {
                if (empty($time)) continue;

                $date = clone $startDate;
                $date->modify("next $day");
                $date->modify("+" . ($i * 7) . " days");
                $dateStr = $date->format('Y-m-d');

                $check = $conn->prepare("SELECT * FROM availability WHERE instructor_id = ? AND available_date = ? AND available_time = ?");
                $check->bind_param("iss", $instructor_id, $dateStr, $time);
                $check->execute();
                $result = $check->get_result();

               if ($result->num_rows === 0) {
                    // Step 2: Also check if the slot is already booked
                    $bookedCheck = $conn->prepare("SELECT * FROM bookings WHERE instructor_id = ? AND booking_date = ? AND booking_time = ? AND status IN ('pending','approved')");
                    $bookedCheck->bind_param("iss", $instructor_id, $dateStr, $time);
                    $bookedCheck->execute();
                    $bookedResult = $bookedCheck->get_result();

                    if ($bookedResult->num_rows === 0) {
                        // Safe to insert into availability
                        $stmt = $conn->prepare("INSERT INTO availability (instructor_id, available_date, available_time, status) VALUES (?, ?, ?, 'available')");
                        $stmt->bind_param("iss", $instructor_id, $dateStr, $time);
                        $stmt->execute();
                        $stmt->close();
                        $addedSlots++;
                    } else {
                        $duplicateSlots[] = "$dateStr at $time (already booked)";
                    }

                    $bookedCheck->close();
                } else {
                    $duplicateSlots[] = "$dateStr at $time (already available)";
                }
                $check->close();
            }
        }
    }

    $message = "$addedSlots slot(s) added successfully.";
    if (!empty($duplicateSlots)) {
        $message .= "\\nSkipped duplicates: " . implode(", ", $duplicateSlots);
    }

    $_SESSION['success_message'] = $message;
    header("Location: add_availability.php");
    exit();
}
if (isset($_GET['delete'])) {
    $availability_id = $_GET['delete'];
    $del = $conn->prepare("DELETE FROM availability WHERE availability_id = ? AND instructor_id = ?");
    $del->bind_param("ii", $availability_id, $instructor_id);
    $del->execute();
    $del->close();

    $_SESSION['success_message'] = "Slot deleted successfully.";
    header("Location: add_availability.php");
    exit();
}


// Fetch existing slots
$availabilities = [];
$stmt = $conn->prepare("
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

$stmt->bind_param("i", $instructor_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $availabilities[] = $row;
}
$stmt->close();
$conn->close();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Set Availability | GymMate</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="css/instructor_availability.css">
</head>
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
    </style>
<body>
    <!-- Header -->
    <header class="instructor-header">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center py-3">
            <a href="instructor_dashboard.php" class="navbar-brand d-flex align-items-center">
                 <h3>
                    <b><i class="fas fa-clipboard-list me-1"></i> Add Availability</b>
                </h3>
            </a>
            <nav class="d-flex gap-4">
                <a href="instructor_dashboard.php" class="text-dark text-decoration-none">
                    <i class="fas fa-tachometer-alt me-1"></i> <b>Dashboard</b>
                </a>
                <a href="instructor_current_bookings.php" class="text-dark text-decoration-none fw-bold">
                    <i class="fas fa-running me-1"></i> Current
                </a>
                <a href="session_tracking.php" class="text-dark text-decoration-none">
                    <i class="fas fa-clipboard-list me-1"></i> Session Tracking
                </a>
                <a href="add_availability.php" class="text-decoration-none active">
                    <i class="fas fa-plus-circle me-1"></i> Availability
                </a>
                <a href="logout.php" class="text-dark text-decoration-none">
                    <i class="fas fa-sign-out-alt me-1"></i> Logout
                </a>
            </nav>
        </div>
    </div>
</header>

    <main class="availability-container">
        <div class="container">
            <?php if (!empty($successMessage)): ?>
                <div class="alert alert-archi-success">
                    <?= htmlspecialchars($successMessage) ?>
                </div>
            <?php endif; ?>

            <div class="availability-card">
                <form method="POST" onsubmit="return confirmSchedulePreview();">
                    <h3 class="section-title">
                        <i class="fas fa-calendar-week me-2"></i> Weekly Recurring Schedule
                    </h3>
                    
                    <div class="mb-4">
                        <label class="form-label">Select Days</label>
                        <div class="days-checkbox">
                            <?php foreach (['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'] as $day): ?>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="days[]" value="<?= $day ?>" id="day-<?= strtolower($day) ?>">
                                    <label class="form-check-label" for="day-<?= strtolower($day) ?>">
                                        <?= $day ?>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label">Select Times</label>
                        <div class="time-inputs">
                            <input type="time" class="form-control" name="times[]" required>
                            <input type="time" class="form-control" name="times[]">
                            <input type="time" class="form-control" name="times[]">
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label">Repeat for how many weeks?</label>
                        <input type="number" class="form-control" name="weeks" id="weeksInput" min="1" max="12" value="4" required>
                    </div>

                    <button type="submit" class="btn btn-archi">
                        <i class="fas fa-save me-2"></i> Save Schedule
                    </button>
                </form>

                <div class="preview-section mt-4" id="schedulePreview">
                    <h4 class="preview-title">
                        <i class="fas fa-eye me-2"></i> Schedule Preview
                    </h4>
                    <div class="preview-content" id="previewText">
                        Select your days, times, and weeks to see a preview.
                    </div>
                </div>
            </div>

            <div class="availability-card mt-4">
                <h3 class="section-title">
                    <i class="fas fa-list me-2"></i> Your Scheduled Availability
                </h3>
                
                <?php if (count($availabilities) > 0): ?>
                    <div class="table-responsive">
                        <table class="availability-table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Time</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($availabilities as $slot): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($slot['available_date']) ?></td>
                                        <td><?= htmlspecialchars($slot['available_time']) ?></td>
                                        <td>
                                        <a href="add_availability.php?delete=<?= $slot['availability_id'] ?>" class="btn btn-archi-danger" onclick="return confirm('Delete this slot?')">
                                                <i class="fas fa-trash-alt me-1"></i> Delete
                                        </a>

                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="alert alert-archi-info">
                        No availability slots scheduled yet.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    function confirmSchedulePreview() {
        const days = Array.from(document.querySelectorAll('input[name="days[]"]:checked')).map(el => el.value);
        const times = Array.from(document.querySelectorAll('input[name="times[]"]')).map(el => el.value).filter(time => time !== '');
        const weeks = parseInt(document.getElementById('weeksInput').value);

        if (days.length === 0 || times.length === 0 || !weeks) {
            alert("Please select at least one day, one time, and set the number of weeks.");
            return false;
        }

        const dayIndexes = {
            Sunday: 0, Monday: 1, Tuesday: 2, Wednesday: 3,
            Thursday: 4, Friday: 5, Saturday: 6
        };

        const today = new Date();
        let previewList = [];

        for (let i = 0; i < weeks; i++) {
            days.forEach(day => {
                times.forEach(time => {
                    const baseDate = new Date(today);
                    const currentDayIndex = baseDate.getDay();
                    const targetDayIndex = dayIndexes[day];
                    let daysUntilNext = (targetDayIndex + 7 - currentDayIndex) % 7;
                    if (daysUntilNext === 0 && i > 0) daysUntilNext = 7;

                    const offset = daysUntilNext + (i * 7);
                    baseDate.setDate(baseDate.getDate() + offset);

                    const [hour, minute] = time.split(":");
                    baseDate.setHours(hour);
                    baseDate.setMinutes(minute);

                    const options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
                    const dateStr = baseDate.toLocaleDateString(undefined, options);
                    const timeStr = baseDate.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
                    previewList.push(`- ${dateStr} at ${timeStr}`);
                });
            });
        }

        const previewMessage = "You are about to add:\n" + previewList.join("\n") + "\n\nDo you want to continue?";
        return confirm(previewMessage);
    }
    </script>
</body>
</html>