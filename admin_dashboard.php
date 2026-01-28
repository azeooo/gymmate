<?php
session_start();
include 'config.php';

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: admin_login.php");
    exit();
}

// Get current month and year for reports
$currentMonth = date('m');
$currentYear = date('Y');

// Stats
$totalStudents = $conn->query("SELECT COUNT(*) as total FROM users WHERE role IN ('student', 'staff')")->fetch_assoc()['total'];
$totalInstructors = $conn->query("SELECT COUNT(*) as total FROM instructors")->fetch_assoc()['total'];
$totalBookings = $conn->query("SELECT COUNT(*) as total FROM bookings")->fetch_assoc()['total'];
$totalWorkouts = $conn->query("SELECT SUM(completed_sessions) as total FROM student_sessions")->fetch_assoc()['total'] ?? 0;
$revenue = $conn->query("SELECT SUM(i.price_per_session) as total 
FROM bookings b 
JOIN instructors i ON b.instructor_id = i.instructor_id 
WHERE b.status = 'completed'")->fetch_assoc()['total'] ?? 0;
$monthlyGrowth = $conn->query("SELECT 
    (COUNT(*) - (SELECT COUNT(*) FROM bookings WHERE MONTH(booking_date) = MONTH(DATE_SUB(CURDATE(), INTERVAL 1 MONTH)))) / 
    (SELECT COUNT(*) FROM bookings WHERE MONTH(booking_date) = MONTH(DATE_SUB(CURDATE(), INTERVAL 1 MONTH))) * 100 as growth 
    FROM bookings WHERE MONTH(booking_date) = $currentMonth")->fetch_assoc()['growth'] ?? 0;

// Instructor Performance Report (Limit to 5)
$instructorReport = $conn->query(<<<SQL
SELECT 
    i.instructor_id, 
    i.full_name, 
    i.specialization, 
    i.price_per_session,
    COUNT(DISTINCT b.user_id) AS student_count,
    COUNT(b.booking_id) AS total_bookings,
    COALESCE(ss.total_scheduled, 0) AS total_scheduled_sessions,
    COALESCE(ss.total_completed, 0) AS total_completed_sessions,
    AVG(f.rating) AS avg_rating,
    (SELECT available_time FROM availability 
     WHERE instructor_id = i.instructor_id 
     GROUP BY available_time ORDER BY COUNT(*) DESC LIMIT 1) AS popular_time,
    (SELECT COUNT(*) FROM bookings 
     WHERE instructor_id = i.instructor_id 
     AND MONTH(booking_date) = $currentMonth) AS monthly_bookings
FROM instructors i
LEFT JOIN bookings b ON i.instructor_id = b.instructor_id
LEFT JOIN feedback_ratings f ON i.instructor_id = f.instructor_id
LEFT JOIN (
    SELECT 
        instructor_id,
        SUM(completed_sessions) AS total_completed,
        SUM(total_sessions) AS total_scheduled
    FROM student_sessions
    GROUP BY instructor_id
) ss ON i.instructor_id = ss.instructor_id
GROUP BY i.instructor_id
ORDER BY avg_rating DESC
LIMIT 5
SQL);


// Recent Feedbacks
$feedbacks = $conn->query(<<<SQL
SELECT u.name, i.full_name AS instructor, f.rating, f.comments, f.created_at 
FROM feedback_ratings f
JOIN users u ON f.user_id = u.user_id
JOIN instructors i ON f.instructor_id = i.instructor_id
ORDER BY f.created_at DESC LIMIT 5
SQL);

// Recent Bookings
$recentBookings = $conn->query(<<<SQL
SELECT b.booking_id, u.name as student, i.full_name as instructor, 
       b.booking_date, b.booking_time, b.status, 
       i.price_per_session, i.price_10_sessions, b.package
FROM bookings b
JOIN users u ON b.user_id = u.user_id
JOIN instructors i ON b.instructor_id = i.instructor_id
ORDER BY b.booking_date DESC, b.booking_time DESC LIMIT 5
SQL);

// Chart Data Queries
$peakHoursData = $conn->query("SELECT HOUR(booking_time) as hour, COUNT(*) AS count FROM bookings GROUP BY HOUR(booking_time) ORDER BY hour");
$daysData = $conn->query("SELECT DAYNAME(booking_date) AS day, COUNT(*) AS count FROM bookings GROUP BY day ORDER BY FIELD(day, 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday')");
$popularInstructors = $conn->query("SELECT i.full_name, COUNT(*) AS count FROM bookings b JOIN instructors i ON b.instructor_id = i.instructor_id GROUP BY b.instructor_id ORDER BY count DESC LIMIT 5");
// Top Booking Users
$topUsers = $conn->query("
    SELECT u.user_id, u.name, u.email, COUNT(b.booking_id) as booking_count 
    FROM bookings b
    JOIN users u ON b.user_id = u.user_id
    GROUP BY b.user_id
    ORDER BY booking_count DESC
    LIMIT 5
");

$instructorNames = [];
$instructorCounts = [];
$totalBookings = 0;

while ($row = $popularInstructors->fetch_assoc()) {
    $instructorNames[] = $row['full_name'];
    $instructorCounts[] = $row['count'];
    $totalBookings += $row['count'];
}

$monthlyBookings = $conn->query("SELECT MONTHNAME(booking_date) as month, COUNT(*) as count FROM bookings WHERE YEAR(booking_date) = $currentYear GROUP BY month ORDER BY MONTH(booking_date)");


// Specialization Distribution
$specializationData = $conn->query("SELECT specialization, COUNT(*) as count FROM instructors GROUP BY specialization");

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | Fitness Hub</title>
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="dashboard_custom.css">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2.0.0"></script>
    
</head>
<style>
  
.top-users-plain {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.user-row {
    display: flex;
    align-items: center;
    padding: 10px;
    background: white;
    border-radius: 8px;
    border: 1px solid #eee;
}

/* Rank Indicator */
.rank {
    width: 24px;
    height: 24px;
    border-radius: 50%;
    display: grid;
    place-items: center;
    font-weight: bold;
    margin-right: 12px;
    font-size: 12px;
}
.rank.gold { background: #FFD700; color: #B8860B; }
.rank.silver { background: #C0C0C0; color: #696969; }
.rank.bronze { background: #CD7F32; color: #8B4513; }
.rank.blue { background: #5D9CEC; color: white; }

/* Avatar Circle */
.avatar {
    width: 36px;
    height: 36px;
    border-radius: 50%;
    display: grid;
    place-items: center;
    font-weight: bold;
    margin-right: 12px;
    font-size: 14px;
}
.avatar.gold { background: #FFF8E1; color: #FFA000; }
.avatar.silver { background: #F5F5F5; color: #757575; }
.avatar.bronze { background: #FBE9E7; color: #D84315; }
.avatar.blue { background: #E3F2FD; color: #1976D2; }

/* User Info */
.info {
    flex: 1;
    line-height: 1.3;
}
.info strong {
    display: block;
    font-size: 14px;
    color: #333;
}
.info span {
    font-size: 12px;
    color: #666;
}

/* Booking Count */
.bookings {
    padding: 6px 10px;
    border-radius: 12px;
    font-weight: bold;
    font-size: 13px;
    display: flex;
    align-items: center;
    gap: 5px;
}
.bookings.gold { background: #FFF8E1; color: #FF6D00; }
.bookings.silver { background: #F5F5F5; color: #616161; }
.bookings.bronze { background: #FBE9E7; color: #BF360C; }
.bookings.blue { background: #E3F2FD; color: #0D47A1; }

    </style>
<body>
    <div class="dashboard-container">
        <!-- Welcome Toast Notification -->
        <div class="toast show" id="welcomeToast">
            <i class="fas fa-check-circle"></i>
            <span>Welcome back, Admin! Dashboard updated with latest stats.</span>
        </div>
        
        <!-- Header --><br>
        <div class="header">
            <h1><i class="fas fa-tachometer-alt"></i> Admin Dashboard</h1>
            <div class="user-info">
                <img src="https://ui-avatars.com/api/?name=Admin&background=ff5a3c&color=fff" alt="Admin">
                <span>Administrator</span>
            </div>
        </div>
        <!-- Navigation Bar -->
<nav class="admin-nav">
    <div class="nav-container">
        <div class="nav-brand">
               <img src="images/LOGOGM.png" alt="Your Logo" class="brand-logo" style="height: 50px; width: auto;">
                Fitness Hub 
            </div>
        <ul class="nav-menu">
            <li><a href="admin_dashboard.php"><i class="fas fa-home"></i> Dashboard</a></li>
            <li><a href="manage_instructors.php"><i class="fas fa-chalkboard-teacher"></i> Manage Instructors</a></li>
            <li><a href="manage_users.php"><i class="fas fa-users-cog"></i> Manage Users</a></li>
            <li><a href="admin_logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
        </ul>
    </div>
</nav>


        <!-- Stats Overview -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="icon"><i class="fas fa-users"></i></div>
                <h3><?= number_format($totalStudents) ?></h3>
                <p>Total Students</p>
                <div class="trend up"><i class="fas fa-arrow-up"></i> 12% from last month</div>
            </div>
            
            <div class="stat-card">
                <div class="icon"><i class="fas fa-chalkboard-teacher"></i></div>
                <h3><?= number_format($totalInstructors) ?></h3>
                <p>Total Instructors</p>
                <div class="trend up"><i class="fas fa-arrow-up"></i> 5% from last month</div>
            </div>
            
            <div class="stat-card">
                <div class="icon"><i class="fas fa-calendar-check"></i></div>
                <h3><?= number_format($totalBookings) ?></h3>
                <p>Total Bookings</p>
                <div class="trend <?= $monthlyGrowth >= 0 ? 'up' : 'down' ?>">
                    <i class="fas fa-arrow-<?= $monthlyGrowth >= 0 ? 'up' : 'down' ?>"></i> 
                    <?= abs(round($monthlyGrowth, 1)) ?>% from last month
                </div>
            </div>
            
            <div class="stat-card">
                <div class="icon"><i class="fas fa-dumbbell"></i></div>
                <h3><?= number_format($totalWorkouts) ?></h3>
                <p>Total Workouts</p>
                <div class="trend up"><i class="fas fa-arrow-up"></i> 18% from last month</div>
            </div>
            
            
        </div>
        
        
        <div class="grid-2">
            <!-- Left Column -->
            <div>
                <!-- Instructor Performance Report -->
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-chart-line"></i> Instructor Performance Report</h3>
                        <div class="actions">
                            <a href="instructors_report.php">View Full Report</a>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Instructor</th>
                                        <th>Specialization</th>
                                        <th>Students</th>
                                        <th>Rating</th>
                                        <th>Popular Time</th>
                                        <th>Scheduled Sessions</th>
                                        <th>Completed Sessions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($row = $instructorReport->fetch_assoc()): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($row['full_name']) ?></td>
                                        <td><span class="badge badge-primary"><?= htmlspecialchars($row['specialization']) ?></span></td>
                                        <td><?= $row['student_count'] ?></td>
                                        <td>
                                            <div class="rating">
                                                <?php 
                                                $avgRating = round($row['avg_rating'], 1);
                                                $fullStars = floor($avgRating);
                                                $hasHalfStar = ($avgRating - $fullStars) >= 0.5;
                                                
                                                for ($i = 1; $i <= 5; $i++) {
                                                    if ($i <= $fullStars) {
                                                        echo '<i class="fas fa-star"></i>';
                                                    } elseif ($i == $fullStars + 1 && $hasHalfStar) {
                                                        echo '<i class="fas fa-star-half-alt"></i>';
                                                    } else {
                                                        echo '<i class="far fa-star"></i>';
                                                    }
                                                }
                                                ?>
                                                <span style="color: #333; margin-left: 5px;"><?= $avgRating ?></span>
                                            </div>
                                        </td>
                                        
                                        <td><?= $row['popular_time'] ? date('g:i A', strtotime($row['popular_time'])) : 'N/A' ?></td>
                                        
                                        <td><?= $row['total_scheduled_sessions'] ?></td>                        
                                        <td><?= $row['total_completed_sessions'] ?></td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                
                <!-- Recent Bookings -->
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-calendar-alt"></i> Recent Bookings</h3>
                        <div class="actions">
                            <a href="all_bookings.php">View All</a>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table>
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Student</th>
                                        <th>Instructor</th>
                                        <th>Date & Time</th>
                                        <th>Amount</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($row = $recentBookings->fetch_assoc()): ?>
                                    <tr>
                                        <td>#<?= $row['booking_id'] ?></td>
                                        <td><?= htmlspecialchars($row['student']) ?></td>
                                        <td><?= htmlspecialchars($row['instructor']) ?></td>
                                        <td><?= date('M j, Y', strtotime($row['booking_date'])) ?> at <?= date('g:i A', strtotime($row['booking_time'])) ?></td>
                                        <td>
                                        <?php if($row['package'] == 1) : ?>
                                            <span class="price-10-sessions">
                                                RM<?= number_format($row['price_10_sessions'], 2) ?> 
                                                <small>(10 Sessions)</small>
                                            </span>
                                            <div class="original-price">
                                                Regular: RM<?= number_format($row['price_per_session'], 2) ?>/session
                                            </div>
                                        <?php else : ?>
                                            <span class="price-single">
                                                RM<?= number_format($row['price_per_session'], 2) ?> 
                                                <small>(1 Session)</small>
                                            </span>
                                            <div class="package-price">
                                                Package: RM<?= number_format($row['price_10_sessions'], 2) ?> for 10
                                            </div>
                                        <?php endif; ?>
                                    </td>

                                        <td>
                                            <span class="status <?= strtolower($row['status']) ?>"><?= $row['status'] ?></span>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                
                <!-- Specialization Distribution -->
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-tags"></i> Specialization Distribution</h3>
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="specializationChart"></canvas>
                        </div>
                        <div>
                            <?php 
                            $specializationData->data_seek(0);
                            while ($row = $specializationData->fetch_assoc()): 
                            ?>
                                <span class="specialization-tag"><?= htmlspecialchars($row['specialization']) ?> (<?= $row['count'] ?>)</span>
                            <?php endwhile; ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <div>
                <!-- Recent Feedback -->
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-comment-alt"></i> Recent Feedback</h3>
                        <div class="actions">
                            <a href="all_feedbacks.php">View All</a>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Student</th>
                                        <th>Instructor</th>
                                        <th>Rating</th>
                                        <th>Comment</th>
                                        <th>Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($row = $feedbacks->fetch_assoc()): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($row['name']) ?></td>
                                        <td><?= htmlspecialchars($row['instructor']) ?></td>
                                        <td>
                                            <div class="rating">
                                                <?php 
                                                $rating = $row['rating'];
                                                for ($i = 1; $i <= 5; $i++) {
                                                    if ($i <= $rating) {
                                                        echo '<i class="fas fa-star"></i>';
                                                    } elseif ($i == ceil($rating) && $rating != floor($rating)) {
                                                        echo '<i class="fas fa-star-half-alt"></i>';
                                                    } else {
                                                        echo '<i class="far fa-star"></i>';
                                                    }
                                                }
                                                ?>
                                            </div>
                                        </td>
                                        <td><?= strlen($row['comments']) > 30 ? substr(htmlspecialchars($row['comments']), 0, 30) . '...' : htmlspecialchars($row['comments']) ?></td>
                                        <td><?= date('M j', strtotime($row['created_at'])) ?></td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                
                <!-- Peak Hours Chart -->
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-clock"></i> Peak Booking Hours</h3>
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="peakChart"></canvas>
                        </div>
                    </div>
                </div>
                
                <!-- Monthly Bookings & Revenue -->
                <div class="grid-2">
                    <div class="card">
                        <div class="card-header">
                            <h3><i class="fas fa-calendar"></i> Monthly Bookings</h3>
                        </div>
                        <div class="card-body">
                            <div class="chart-container" style="height: 200px;">
                                <canvas id="monthlyBookingsChart"></canvas>
                            </div>
                        </div>
                    </div>
                 
                </div>
                
                <!-- Popular Instructors & Days -->
                <div class="grid-2">
                    <div class="card">
                        <div class="card-header">
                            <h3><i class="fas fa-star"></i> Top Instructors</h3>
                        </div>
                        <div class="card-body">
                            <div class="chart-container" style="height: 200px;">
                                <canvas id="popularChart"></canvas>
                            </div>
                        </div>
                    </div>

                    
                    <div class="card">
                        <div class="card-header">
                            <h3><i class="fas fa-calendar-day"></i> Bookings by Day</h3>
                        </div>
                        <div class="card-body">
                            <div class="chart-container" style="height: 200px;">
                                <canvas id="dayChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

<!-- Top Booking Users -->
    <div class="grid-2">
<div class="card">
    <div class="card-header">
        <h3><i class="fas fa-user-friends"></i> Top Booking Users</h3>
    </div>
    <div class="card-body">
        <div class="top-users-plain">
            <?php 
            $userCounter = 1;
            $topUsers->data_seek(0);
            while ($user = $topUsers->fetch_assoc()): 
                $rankColor = match($userCounter) {
                    1 => 'gold',
                    2 => 'silver',
                    3 => 'bronze',
                    default => 'blue'
                };
            ?>
            <div class="user-row">
                <span class="rank <?= $rankColor ?>"><?= $userCounter++ ?></span>
                <div class="avatar <?= $rankColor ?>">
                    <?= strtoupper(substr($user['name'], 0, 2)) ?>
                </div>
                <div class="info">
                    <strong><?= htmlspecialchars($user['name']) ?></strong>
                    <span><?= htmlspecialchars($user['email']) ?></span>
                </div>
                <div class="bookings <?= $rankColor ?>">
                    <?= $user['booking_count'] ?> <i class="fas fa-calendar-alt"></i>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
    </div>
</div>
</div>

    <script>
        // Hide welcome toast after 5 seconds
        setTimeout(() => {
            document.getElementById('welcomeToast').classList.remove('show');
            setTimeout(() => document.getElementById('welcomeToast').remove(), 300);
        }, 5000);
        
        // Peak Hours Chart
        const peakCtx = document.getElementById('peakChart').getContext('2d');
        const peakChart = new Chart(peakCtx, {
            type: 'bar',
            data: {
                labels: Array.from({length: 24}, (_, i) => `${i}:00`),
                datasets: [{
                    label: 'Bookings per Hour',
                    data: Array(24).fill(0).map((_, i) => {
                        <?php 
                        $peakHoursData->data_seek(0);
                        $hourData = [];
                        while ($row = $peakHoursData->fetch_assoc()) {
                            $hourData[$row['hour']] = $row['count'];
                        }
                        ?>
                        return <?= json_encode($hourData) ?>[i] || 0;
                    }),
                    backgroundColor: 'rgba(255, 90, 60, 0.7)',
                    borderColor: 'rgba(255, 90, 60, 1)',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        title: {
                            display: true,
                            text: 'Number of Bookings'
                        }
                    },
                    x: {
                        title: {
                            display: true,
                            text: 'Hour of Day'
                        }
                    }
                },
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return `${context.parsed.y} bookings at ${context.label}`;
                            }
                        }
                    }
                }
            }
        });
        
        // Monthly Bookings Chart
        const monthlyBookingsCtx = document.getElementById('monthlyBookingsChart').getContext('2d');
        const monthlyBookingsChart = new Chart(monthlyBookingsCtx, {
            type: 'line',
            data: {
                labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
                datasets: [{
                    label: 'Bookings',
                    data: Array(12).fill(0).map((_, i) => {
                        <?php 
                        $monthlyBookings->data_seek(0);
                        $monthData = [];
                        while ($row = $monthlyBookings->fetch_assoc()) {
                            $monthData[$row['month']] = $row['count'];
                        }
                        ?>
                        const months = ['January', 'February', 'March', 'April', 'May', 'June', 
                                      'July', 'August', 'September', 'October', 'November', 'December'];
                        return <?= json_encode($monthData) ?>[months[i]] || 0;
                    }),
                    backgroundColor: 'rgba(0, 212, 255, 0.2)',
                    borderColor: 'rgba(0, 212, 255, 1)',
                    borderWidth: 2,
                    tension: 0.3,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        title: {
                            display: true,
                            text: 'Number of Bookings'
                        }
                    }
                },
                plugins: {
                    legend: {
                        display: false
                    }
                }
            }
        });
        
      
        
        // Popular Instructors Chart
          const labels = <?php echo json_encode($instructorNames); ?>;
const dataCounts = <?php echo json_encode($instructorCounts); ?>;
const total = <?php echo $totalBookings; ?>;

const ctx = document.getElementById('popularChart').getContext('2d');
const popularChart = new Chart(ctx, {
    type: 'doughnut',
    data: {
        labels: labels,
        datasets: [{
            data: dataCounts,
            backgroundColor: [
                'rgba(255, 90, 60, 0.7)',
                'rgba(0, 212, 255, 0.7)',
                'rgba(40, 167, 69, 0.7)',
                'rgba(255, 193, 7, 0.7)',
                'rgba(108, 117, 125, 0.7)'
            ],
            borderWidth: 1
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                position: 'right'
            },
            tooltip: {
                callbacks: {
                    label: function(context) {
                        const count = context.raw;
                        const percentage = ((count / total) * 100).toFixed(1);
                        return `${context.label}: ${count} bookings (${percentage}%)`;
                    }
                }
            },
            datalabels: {
                color: '#000',
                font: {
                    weight: 'bold',
                    size: 12
                },
                formatter: function(value, context) {
                    const percentage = ((value / total) * 100).toFixed(1);
                    return `${percentage}%`;
                }
            }
        }
    },
    plugins: [ChartDataLabels]
});

        
        // Days Chart
        const dayCtx = document.getElementById('dayChart').getContext('2d');
        const dayChart = new Chart(dayCtx, {
            type: 'bar',
            data: {
                labels: ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'],
                datasets: [{
                    label: 'Bookings',
                    data: Array(5).fill(0).map((_, i) => {
                        <?php 
                        $daysData->data_seek(0);
                        $dayData = [];
                        while ($row = $daysData->fetch_assoc()) {
                            $dayData[$row['day']] = $row['count'];
                        }
                        ?>
                        const days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
                        return <?= json_encode($dayData) ?>[days[i]] || 0;
                    }),
                    backgroundColor: 'rgba(23, 162, 184, 0.7)',
                    borderColor: 'rgba(23, 162, 184, 1)',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        title: {
                            display: true,
                            text: 'Number of Bookings'
                        }
                    }
                },
                plugins: {
                    legend: {
                        display: false
                    }
                }
            }
        });
        
        // Specialization Chart
        const specCtx = document.getElementById('specializationChart').getContext('2d');
        const specChart = new Chart(specCtx, {
            type: 'polarArea',
            data: {
                labels: [
                    <?php 
                    $specializationData->data_seek(0);
                    while ($row = $specializationData->fetch_assoc()) {
                        echo "'" . addslashes($row['specialization']) . "',";
                    }
                    ?>
                ],
                datasets: [{
                    data: [
                        <?php 
                        $specializationData->data_seek(0);
                        while ($row = $specializationData->fetch_assoc()) {
                            echo $row['count'] . ",";
                        }
                        ?>
                    ],
                    backgroundColor: [
                        'rgba(255, 90, 60, 0.7)',
                        'rgba(0, 212, 255, 0.7)',
                        'rgba(40, 167, 69, 0.7)',
                        'rgba(255, 193, 7, 0.7)',
                        'rgba(108, 117, 125, 0.7)',
                        'rgba(220, 53, 69, 0.7)',
                        'rgba(111, 66, 193, 0.7)'
                    ],
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'right',
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return `${context.label}: ${context.raw} instructors`;
                            }
                        }
                    }
                }
            }
        });
    </script>
</body>
</html>