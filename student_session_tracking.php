<?php
session_start();
include 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: student_login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Get all bookings and sessions for the user
$query = $conn->prepare("
    SELECT 
        b.booking_id,
        b.booking_date, 
        b.booking_time, 
        b.package,
        b.status AS booking_status,
        b.payment_slip,
        b.created_at,
        i.full_name,
        ss.session_id,
        ss.completed_sessions,
        ss.total_sessions,
        ss.last_updated
    FROM bookings b
    JOIN student_sessions ss ON b.booking_id = ss.booking_id
    JOIN instructors i ON ss.instructor_id = i.instructor_id
    WHERE ss.user_id = ? 
        AND b.status = 'confirmed' 
        AND b.payment_slip IS NOT NULL 
        AND b.payment_slip != ''
    ORDER BY b.booking_date, b.booking_time
");
$query->bind_param("i", $user_id);
$query->execute();
$result = $query->get_result();

// Organize data by booking_id
$bookings = [];
while ($row = $result->fetch_assoc()) {
    $booking_id = $row['booking_id'];
    
    if (!isset($bookings[$booking_id])) {
        $bookings[$booking_id] = [
            'booking_id' => $booking_id,
            'instructor' => htmlspecialchars($row['full_name']),
            'completed_sessions' => $row['completed_sessions'],
            'total_sessions' => $row['total_sessions'],
            'last_updated' => $row['last_updated'],
            'package' => $row['package'],
            'sessions' => []
        ];
    }
    
    // Store all sessions for this booking
    $bookings[$booking_id]['sessions'][] = [
        'session_id' => $row['session_id'],
        'booking_date' => $row['booking_date'],
        'booking_time' => $row['booking_time'],
        'status' => $row['booking_status']
    ];
}

// Prepare data for display
$sessionsData = [];
foreach ($bookings as $booking_id => $booking) {
    $isCompleted = $booking['completed_sessions'] >= $booking['total_sessions'];
    $isMultiSession = $booking['total_sessions'] > 1;
    
    // Sort sessions by date and time
    usort($booking['sessions'], function($a, $b) {
        $dateA = strtotime($a['booking_date'] . ' ' . $a['booking_time']);
        $dateB = strtotime($b['booking_date'] . ' ' . $b['booking_time']);
        return $dateA - $dateB;
    });
    
    // Format dates and times
    $firstSession = $booking['sessions'][0];
    $lastUpdated = date('M d, Y H:i', strtotime($booking['last_updated']));
    $firstSessionDate = date('M d, Y', strtotime($firstSession['booking_date']));
    $firstSessionTime = date('h:i A', strtotime($firstSession['booking_time']));
    
    $sessionsData[] = [
        'id' => $booking_id,
        'booking_id' => $booking_id,
        'instructor' => $booking['instructor'],
        'completed' => $booking['completed_sessions'],
        'total' => $booking['total_sessions'],
        'status' => $isCompleted ? 'completed' : 'in-progress',
        'last_updated' => $lastUpdated,
        'booking_date' => $firstSessionDate,
        'booking_time' => $firstSessionTime,
        'package' => $booking['package'],
        'isMultiSession' => $isMultiSession
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Session Tracker - Driving School</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
    <style>
        :root {
            --primary: #f85a40;
            --success: #06d6a0;
            --warning: #ffd166;
        }
        
        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .dashboard-header {
            background: linear-gradient(120deg,rgb(23, 21, 21),rgb(3, 3, 2));
            color: #f85a40;
            padding: 2rem 0;
            margin-bottom: 2rem;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        
        .btn-back {
            background-color: rgba(255,255,255,0.2);
            color: white;
            border: none;
            transition: all 0.3s;
        }
        
        .btn-back:hover {
            background-color: rgba(255,255,255,0.3);
            transform: translateY(-2px);
        }
        
        .stats-card {
            background: white;
            border-radius: 10px;
            padding: 1.5rem;
            text-align: center;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            transition: transform 0.3s;
            height: 100%;
        }
        
        .stats-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 6px 10px rgba(0,0,0,0.08);
        }
        
        .stats-card i {
            margin-bottom: 1rem;
        }
        
        .stats-number {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }
        
        .stats-label {
            color: #6c757d;
            font-size: 1rem;
        }
        
        .session-card {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            transition: all 0.3s;
            height: 100%;
            position: relative;
        }
        
        .session-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.12);
        }
        
        .session-header {
            background: linear-gradient(120deg, #f85a40);
            color: white;
            padding: 1.5rem;
            position: relative;
        }
        
        .session-badge {
            position: absolute;
            top: -10px;
            right: -10px;
            background: #ffd166;
            color: #333;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        
        .package-badge {
            background: rgba(255,255,255,0.2);
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.8rem;
            display: inline-block;
            margin-bottom: 0.5rem;
        }
        
        .progress-container {
            position: relative;
            width: 140px;
            height: 140px;
            margin: 0 auto;
        }
        
        .progress-ring-circle {
            transition: stroke-dashoffset 1.5s ease;
        }
        
        .status-indicator {
            padding: 0.5rem 1rem;
            border-radius: 20px;
            display: inline-block;
            font-weight: 600;
        }
        
        .status-indicator.completed {
            background: rgba(6, 214, 160, 0.15);
            color: #06d6a0;
        }
        
        .status-indicator.pending {
            background: rgba(255, 209, 102, 0.15);
            color: #e6a800;
        }
        
        .session-details {
            padding: 1.5rem;
        }
        
        .detail-item {
            display: flex;
            justify-content: space-between;
            padding: 0.5rem 0;
            border-bottom: 1px solid #eee;
        }
        
        .detail-label {
            color: #6c757d;
        }
        
        .detail-value {
            font-weight: 500;
            text-align: right;
        }
        
        .session-action {
            display: block;
            margin-top: 1rem;
            text-align: center;
            color: var(--primary);
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s;
        }
        
        .session-action:hover {
            color: #f85a40;
            transform: translateX(5px);
        }
        
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            background: white;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }
        
        .empty-state i {
            font-size: 5rem;
            color: #dee2e6;
            margin-bottom: 1.5rem;
        }
        
        .notification-container {
            position: fixed;
            bottom: 20px;
            right: 20px;
            z-index: 1000;
            max-width: 350px;
        }
        
        .notification {
            background: white;
            border-left: 4px solid var(--success);
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            border-radius: 4px;
            padding: 1rem;
            margin-bottom: 1rem;
            animation: slideIn 0.5s forwards, fadeOut 0.5s forwards 2.5s;
        }
        
        @keyframes slideIn {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        
        @keyframes fadeOut {
            from { opacity: 1; }
            to { opacity: 0; }
        }
        
        .pulse {
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0% { box-shadow: 0 0 0 0 rgba(6, 214, 160, 0.4); }
            70% { box-shadow: 0 0 0 10px rgba(6, 214, 160, 0); }
            100% { box-shadow: 0 0 0 0 rgba(6, 214, 160, 0); }
        }
        
        .completed-notice {
            background: rgba(6, 214, 160, 0.1);
            border-left: 3px solid var(--success);
        }

        .btn-back {
            background-color: var(--primary);
            color: white;
            border: none;
        }
    </style>
</head>
<body>
<div class="dashboard-header">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h2 class="fw-bold mb-0"><i class="fas fa-chart-line me-2"></i>Session Tracker</h2>
                <p class="mb-0 opacity-75">Track your learning progress in real-time</p>
            </div>
            <a href="booking_page.php" class="btn btn-back">
                <i class="fas fa-arrow-left me-2"></i>Back to Booking Page
            </a>
        </div>
    </div>
</div>

<div class="container py-5">
    <div class="row mb-5">
        <div class="col-md-4">
            <div class="stats-card">
                <i class="fas fa-tasks fa-2x text-primary"></i>
                <div class="stats-number" id="total-sessions">0</div>
                <div class="stats-label">Total Sessions</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stats-card">
                <i class="fas fa-check-circle fa-2x text-success"></i>
                <div class="stats-number" id="completed-sessions">0</div>
                <div class="stats-label">Completed</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stats-card">
                <i class="fas fa-clock fa-2x text-warning"></i>
                <div class="stats-number" id="in-progress-sessions">0</div>
                <div class="stats-label">In Progress</div>
            </div>
        </div>
    </div>

    <h3 class="mb-4 fw-bold"><i class="fas fa-book-open me-2"></i>Your Learning Sessions</h3>
    
    <div id="sessions-container" class="row g-4"></div>
    
    <div id="empty-state" class="empty-state" style="display: none;">
        <i class="fas fa-book"></i>
        <h4>No Active Sessions</h4>
        <p class="text-muted">You currently don't have any active sessions to track. Get started by booking a new session!</p>
        <a href="booking_page.php" class="btn btn-primary mt-3 px-4 py-2">
            <i class="fas fa-calendar-plus me-2"></i>Book a Session
        </a>
    </div>
</div>

<div class="notification-container" id="notification-container">
    <!-- Notifications  -->
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Session data from PHP
    const sessionsData = <?php echo json_encode($sessionsData); ?>;
    
    // Stats counters
    let totalSessions = 0;
    let completedSessions = 0;
    let inProgressSessions = 0;
    
    // Store completed sessions for notification tracking
    let completedSessionIds = JSON.parse(localStorage.getItem('completedSessionIds')) || [];
    let newCompletions = [];
    
    // DOM elements
    const sessionsContainer = document.getElementById('sessions-container');
    const emptyState = document.getElementById('empty-state');
    const notificationContainer = document.getElementById('notification-container');
    
    // Function to create session card
    function createSessionCard(session, index) {
        const percentage = session.total > 0 
            ? Math.round((session.completed / session.total) * 100)
            : 0;
        
        const isCompleted = session.status === 'completed';
        const isMultiSession = session.total > 1;
        const cardId = `session-card-${session.id}`;
        
        // Check if this session is newly completed
        if (isCompleted && !completedSessionIds.includes(session.id)) {
            newCompletions.push(session);
        }
        
        const card = document.createElement('div');
        card.className = 'col-md-6 col-lg-4';
        card.innerHTML = `
        <div class="session-card animate__animated animate__fadeInUp" id="${cardId}" style="animation-delay: ${index * 0.1}s">
            <div class="session-header">
                ${isMultiSession ? `<span class="package-badge">${session.total} Sessions</span>` : ''}
                <span class="session-badge">${index + 1}</span>
                <h5 class="mb-1">${session.instructor}</h5>
                <small>Instructor</small>
            </div>
            
            <div class="text-center p-4">
                <div class="progress-container">
                    <svg class="progress-ring" width="140" height="140">
                        <circle class="bg-circle" cx="70" cy="70" r="60" fill="none" stroke="#eee" stroke-width="8"/>
                        <circle class="progress-ring-circle progress-animation" 
                                 cx="70" cy="70" r="60" fill="none" 
                                 stroke="${isCompleted ? 'var(--success)' : 'var(--primary)'}" 
                                 stroke-width="8"
                                 stroke-dasharray="380" 
                                 stroke-dashoffset="${380 - (380 * percentage / 100)}"/>
                    </svg>
                    <div class="position-absolute top-50 start-50 translate-middle fw-bold fs-4">
                        ${percentage}%
                    </div>
                </div>
                <div class="status-indicator ${isCompleted ? 'completed pulse' : 'pending'} mt-3">
                    <i class="fas ${isCompleted ? 'fa-check-circle' : 'fa-spinner'} me-2"></i>
                    ${session.completed}/${session.total} Sessions
                </div>
            </div>

            <div class="session-details">
                <div class="detail-item">
                    <div class="detail-label">Booking ID</div>
                    <div class="detail-value">${session.booking_id}</div>
                </div>
                
                <div class="detail-item">
                    <div class="detail-label">Booking Date</div>
                    <div class="detail-value">${session.booking_date}</div>
                </div>
                
                <div class="detail-item">
                    <div class="detail-label">Booking Time</div>
                    <div class="detail-value">${session.booking_time}</div>
                </div>
                
                <div class="detail-item">
                    <div class="detail-label">Last Updated</div>
                    <div class="detail-value">${session.last_updated}</div>
                </div>
                
                <div class="detail-item">
                    <div class="detail-label">Status</div>
                    <div class="detail-value">
                        <span class="badge bg-${isCompleted ? 'success' : 'warning'} p-2">
                            <i class="fas ${isCompleted ? 'fa-check' : 'fa-sync-alt'} me-1"></i>
                            ${isCompleted ? 'Completed' : 'In Progress'}
                        </span>
                    </div>
                </div>
                
                <!-- Completed notice for finished packages -->
                ${isCompleted && isMultiSession ? `
                <div class="completed-notice mt-3 p-3 rounded text-center">
                    <i class="fas fa-check-circle me-2 text-success"></i>
                    <span class="text-success fw-bold">All sessions completed!</span>
                </div>
                ` : ''}
            </div>
        </div>
    `;
    
    return card;
    }
    
    // Function to show notification
    function showNotification(message, type = 'success') {
        const notification = document.createElement('div');
        notification.className = `notification bg-${type}`;
        notification.innerHTML = `
            <div class="d-flex align-items-center">
                <i class="fas ${type === 'success' ? 'fa-check-circle' : 'fa-exclamation-triangle'} me-2"></i>
                <div>${message}</div>
            </div>
        `;
        notificationContainer.appendChild(notification);
        
        // Remove notification after animation
        setTimeout(() => {
            notification.remove();
        }, 3000);
    }
    
    // Function to update stats counters
    function updateStats() {
        totalSessions = sessionsData.length;
        completedSessions = sessionsData.filter(s => s.status === 'completed').length;
        inProgressSessions = totalSessions - completedSessions;
        
        document.getElementById('total-sessions').textContent = totalSessions;
        document.getElementById('completed-sessions').textContent = completedSessions;
        document.getElementById('in-progress-sessions').textContent = inProgressSessions;
    }
    
    // Function to render session cards
    function renderSessions() {
        sessionsContainer.innerHTML = '';
        
        if (sessionsData.length === 0) {
            emptyState.style.display = 'block';
            return;
        }
        
        emptyState.style.display = 'none';
        sessionsData.forEach((session, index) => {
            const card = createSessionCard(session, index);
            sessionsContainer.appendChild(card);
        });
        
        // Show notifications for new completions
        newCompletions.forEach(session => {
            showNotification(`Session with ${session.instructor} completed!`, 'success');
            completedSessionIds.push(session.id);
        });
        
        // Update local storage
        localStorage.setItem('completedSessionIds', JSON.stringify(completedSessionIds));
        newCompletions = [];
    }
    
    // Initialize the page
    function init() {
        updateStats();
        renderSessions();
        
        // Animate progress rings after a short delay
        setTimeout(() => {
            document.querySelectorAll('.progress-animation').forEach(circle => {
                circle.style.transition = 'stroke-dashoffset 1.5s ease';
            });
        }, 500);
    }
    
    // Start the application
    init();
</script>
</body>
</html>