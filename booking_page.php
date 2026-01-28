<?php
session_start();
include 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: student_login.php");
    exit();
}

// Get user info for personalization
$user_query = $conn->prepare("SELECT name, profile_pic FROM users WHERE user_id = ?");
$user_query->bind_param("i", $_SESSION['user_id']);
$user_query->execute();
$user_result = $user_query->get_result();
$user = $user_result->fetch_assoc();

// motivation quotes
$motivations = [
    [
        'quote' => "The only bad workout is the one that didn't happen",
        'tip' => "🏋️♂️ Action Tip: Commit to just 5 minutes - the rest will follow!",
        'author' => "Anonymous Athlete"
    ],
    [
        'quote' => "Strength doesn't come from what you can do. It comes from overcoming what you once thought you couldn't",
        'tip' => "💪 Power Move: Try one extra rep today!",
        'author' => "Rikki Rogers"
    ],
    [
        'quote' => "Success starts with self-discipline",
        'tip' => "🔥 Challenge: Beat your personal record!",
        'author' => "The Rock"
    ],
    [
        'quote' => "Don't count the days, make the days count",
        'tip' => "⏳ Daily Goal: Maximize every minute of your session!",
        'author' => "Muhammad Ali"
    ],

    [
        'quote' => "Success isn’t always about greatness. It’s about consistency",
        'tip' => "🏋️♂️ Consistency Boost: Commit to 15 minutes daily this week!",
        'author' => "Dwayne Johnson"
    ],
    [
        'quote' => "The only limit to our realization of tomorrow is our doubts of today",
        'tip' => "💥 Confidence Builder: Try one exercise outside your comfort zone!",
        'author' => "Franklin D. Roosevelt"
    ]

    
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Session Tracking | GymMate</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@700&family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
    :root {
        --primary: #ff5a3c;
        --secondary: #1a1a1a;
        --accent: #00d4ff;
        --light: #f8f9fa;
        --dark: #1e1e1e;
        --text-light: rgba(255, 255, 255, 0.85);
        --text-hover: #ffffff;
        --nav-shadow: rgba(0, 0, 0, 0.1);
    }

    body {
        background: linear-gradient(135deg, var(--light) 0%, #f5f5f5 100%);
        font-family: 'Poppins', sans-serif;
        min-height: 100vh;
    }

    .booking-navbar {
        background-color: var(--secondary);
        border-bottom: 3px solid var(--primary);
        box-shadow: 0 6px 18px var(--nav-shadow);
        padding: 0.75rem 1rem;
    }

    .nav-brand {
        font-family: 'Montserrat', sans-serif;
        font-size: 1.8rem;
        font-weight: 700;
        color: var(--text-light) !important;
        letter-spacing: -0.5px;
    }

    .navbar-toggler {
        border: none;
        font-size: 1.25rem;
    }

    .nav-link {
        color: var(--text-light) !important;
        font-weight: 500;
        font-size: 1rem;
        padding: 0.75rem 1.25rem;
        position: relative;
        transition: all 0.3s ease-in-out;
        border-radius: 8px;
    }

    .nav-link:hover, .nav-link.active {
        background-color: rgba(255, 90, 60, 0.15);
        color: var(--text-hover) !important;
        transform: translateY(-1px);
    }

    .nav-link.active::after {
        content: '';
        position: absolute;
        bottom: -6px;
        left: 0;
        width: 100%;
        height: 3px;
        background-color: var(--primary);
        border-radius: 8px;
    }

    .dropdown-toggle strong {
    color: var(--light);
    font-weight: 600;
}

    .dropdown-menu-dark {
        background-color: #2c2f35;
        border: none;
    }


        .profile-pic {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            border: 2px solid var(--primary);
            transition: all 0.3s ease;
        }

        .user-profile:hover .profile-pic {
            transform: scale(1.1);
            box-shadow: 0 0 0 3px rgba(255,90,60,0.2);
        }

        .booking-content {
            padding: 4rem 0;
        }

        .motivation-header {
            text-align: center;
            padding: 3rem 0;
        }

        .flip-card {
            perspective: 1000px;
            min-height: 400px;
            cursor: pointer;
            margin: 1rem;
        }

        .flip-card-inner {
            position: relative;
            width: 100%;
            height: 100%;
            transition: transform 0.6s;
            transform-style: preserve-3d;
            box-shadow: 0 10px 30px rgba(255,90,60,0.1);
            border-radius: 15px;
        }

        .flip-card.flipped .flip-card-inner {
            transform: rotateY(180deg);
        }

        .flip-card-front, .flip-card-back {
            position: absolute;
            width: 100%;
            height: 100%;
            backface-visibility: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
            border-radius: 15px;
            flex-direction: column;
            text-align: center;
        }

        .flip-card-front {
            background: linear-gradient(45deg, var(--primary) 0%, #ff7b5c 100%);
            color: white;
            transform: rotateY(0deg);
        }

        .flip-card-back {
            background: linear-gradient(45deg, var(--secondary) 0%, #2a2a2a 100%);
            color: var(--light);
            transform: rotateY(180deg);
        }

        .quote-icon {
            font-size: 2.5rem;
            margin-bottom: 1.5rem;
            opacity: 0.8;
        }

        .motivation-text {
            font-family: 'Poppins', sans-serif;
            font-size: 1.4rem;
            line-height: 1.6;
            margin-bottom: 1rem;
        }

        .author-text {
            font-style: italic;
            color: rgba(255,255,255,0.8);
            margin-top: auto;
        }

        .action-tip {
            font-size: 1.2rem;
            background: rgba(255,255,255,0.1);
            padding: 1rem;
            border-radius: 10px;
            margin: 1.5rem 0;
            border-left: 4px solid var(--accent);
        }

        .flip-card-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
            padding: 2rem;
            max-width: 1200px;
            margin: 0 auto;
        }

        .motivation-header h1 {
            color: var(--secondary);
            font-family: 'Montserrat', sans-serif;
            font-size: 2.5rem;
            position: relative;
            display: inline-block;
        }

        .motivation-header h1::after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 60px;
            height: 3px;
            background: var(--primary);
        }

.booking-header {
    text-align: center;
    padding: 2rem 0;
    background: linear-gradient(45deg, var(--secondary) 0%, var(--dark) 100%);
    border-radius: 15px;
    margin-bottom: 2rem !important;
    box-shadow: 0 10px 30px rgba(0,0,0,0.1);
}

.booking-header h1 {
    color: var(--light) !important;
    font-family: 'Poppins', sans-serif;
    font-weight: 700;
    font-size: 2.5rem;
    letter-spacing: -0.5px;
    position: relative;
    display: inline-block;
}

.booking-header h1 i {
    color: var(--primary) !important;
    animation: iconPulse 2s infinite;
}

.booking-header .lead {
    color: rgba(255,255,255,0.8) !important;
    font-size: 1.2rem;
    margin-top: 1rem;
}

.card {
    border: none;
    border-radius: 15px;
    background: linear-gradient(145deg, var(--light) 0%, #ffffff 100%);
    box-shadow: 0 10px 25px rgba(0,0,0,0.08);
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    overflow: hidden;
}

.card:hover {
    transform: translateY(-5px);
    box-shadow: 0 15px 35px rgba(255,90,60,0.15);
}

.card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 4px;
    background: var(--primary);
    opacity: 0;
    transition: opacity 0.3s ease;
}

.card:hover::before {
    opacity: 1;
}

.card-title {
    color: var(--secondary) !important;
    font-weight: 700;
    font-size: 1.5rem;
    position: relative;
    padding-left: 40px;
}

.card-title i {
    position: absolute;
    left: 0;
    top: 50%;
    transform: translateY(-50%);
    color: var(--primary);
    transition: transform 0.3s ease;
}

.card:hover .card-title i {
    transform: translateY(-50%) rotate(15deg);
}

.alert-info {
    background: rgba(0,212,255,0.05);
    border: 2px solid rgba(0,212,255,0.15);
    border-radius: 12px;
    color: var(--secondary);
    font-weight: 500;
    position: relative;
    padding-left: 70px;
}

.alert-info i {
    position: absolute;
    left: 20px;
    top: 50%;
    transform: translateY(-50%);
    font-size: 1.8rem;
    color: var(--accent);
    background: rgba(0,212,255,0.1);
    padding: 10px;
    border-radius: 50%;
}

@keyframes iconPulse {
    0% { transform: scale(1); }
    50% { transform: scale(1.1); }
    100% { transform: scale(1); }
}

@media (max-width: 768px) {
    .booking-header h1 {
        font-size: 2rem;
    }
    
    .card-title {
        padding-left: 0;
        text-align: center;
    }
    
    .card-title i {
        position: static;
        display: block;
        margin-bottom: 1rem;
        transform: none !important;
    }
    
    .alert-info {
        padding-left: 20px;
        text-align: center;
    }
    
    .alert-info i {
        position: static;
        display: block;
        margin: 0 auto 1rem;
        transform: none !important;
    }
}

    </style>

   
</head>
<body>
 
<!-- Header Navigation -->
<nav class="navbar navbar-expand-lg booking-navbar">
    <div class="container-fluid">
        <!-- my Logo -->
        <a class="navbar-brand nav-brand d-flex align-items-center" href="student_dashboard.php">
    <img src="images/LOGOGM.png" alt="Logo" width="40" height="40" class="me-2"> 
    GymMate
</a>
        <!-- Toggler Button for Mobile -->
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarContent">
            <i class="fas fa-bars text-white"></i>
        </button>
        <div class="collapse navbar-collapse" id="navbarContent">
            <!-- Left Links -->
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item"><a class="nav-link" href="match_instructor.php"><i class="fas fa-bullseye me-1"></i> Matching</a></li>
                <li class="nav-item"><a class="nav-link" href="current_booking.php"><i class="fas fa-calendar-check me-1"></i> Current</a></li>
                <li class="nav-item"><a class="nav-link active" href="student_session_tracking.php"><i class="fas fa-clipboard-list me-1"></i> Tracking</a></li>
                <li class="nav-item"><a class="nav-link" href="booking_history.php"><i class="fas fa-history me-1"></i> History</a></li>
                <li class="nav-item"><a class="nav-link" href="stud_viewfeedback.php"><i class="fas fa-star me-1"></i> Feedback</a></li>
            </ul>

            <!-- Right User Dropdown -->
            <div class="dropdown">
                <a href="#" class="d-flex align-items-center text-white text-decoration-none dropdown-toggle" id="userDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                    <img src="<?= htmlspecialchars($user['profile_pic'] ?? 'images/default-profile.jpg') ?>" alt="Profile" width="40" height="40" class="rounded-circle me-2 shadow-sm" style="object-fit: cover;">
                    <strong><?= htmlspecialchars(explode(' ', $user['name'])[0]) ?></strong>
                </a>
                <ul class="dropdown-menu dropdown-menu-end dropdown-menu-dark text-small shadow" aria-labelledby="userDropdown">
                    <li><a class="dropdown-item" href="student_dashboard.php"><i class="fas fa-home me-1"></i> Dashboard</a></li>
                    <li><a class="dropdown-item" href="edit_profile.php"><i class="fas fa-user-edit me-1"></i> Edit Profile</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item" href="logout.php"><i class="fas fa-sign-out-alt me-1"></i> Logout</a></li>
                </ul>
            </div>
        </div>
    </div>
</nav>


    <!-- Main Content -->
    <div class="booking-content">
        <div class="container">
            <div class="booking-header mb-5">
                <h1><i class="fas fa-clipboard-list text-primary me-2"></i> Session Tracking</h1>
                <p class="lead text-muted">Monitor your fitness journey progress</p>
            </div>
            
            <div class="booking-container">
                <!-- session tracking content goes here -->
                <div class="card shadow-sm">
                    <div class="card-body">
                        <h5 class="card-title">Your Active Sessions</h5>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i> 
                            Select an option from the navigation bar to view specific details.
                        </div>

                            <div class="mt-3">
                                <a href="student_session_tracking.php" style="color: #ff5a3c; text-decoration: underline;">
                                    Click here to track your session progress
                                </a>
                            </div>


                    </div>
                </div>
            </div>
        </div>
    </div>



      <div class="motivation-header">
        <div class="container">
            <h1 class="mb-3">Daily Motivation Boost</h1>
            <p class="lead text-muted">Flip cards for powerful fitness wisdom</p>
        </div>
    </div>

    <div class="flip-card-grid">
        <?php foreach ($motivations as $motivation): ?>
        <div class="flip-card">
            <div class="flip-card-inner">
                <div class="flip-card-front">
                    <i class="fas fa-dumbbell quote-icon"></i>
                    <div class="motivation-text"><?= $motivation['quote'] ?></div>
                    <div class="author-text">- <?= $motivation['author'] ?></div>
                </div>
                <div class="flip-card-back">
                    <i class="fas fa-bolt quote-icon"></i>
                    <div class="action-tip"><?= $motivation['tip'] ?></div>
                    <div class="text-muted">Keep pushing!</div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>


       <script>
        // Click handler for flipping cards
        document.querySelectorAll('.flip-card').forEach(card => {
            card.addEventListener('click', function() {
                this.classList.toggle('flipped');
            });
        });

        // Auto-flip animation for demo
        let currentCard = 0;
        const cards = document.querySelectorAll('.flip-card');
        
        function autoFlip() {
            if(currentCard < cards.length) {
                cards[currentCard].classList.add('flipped');
                currentCard++;
                setTimeout(autoFlip, 2000);
            }
        }
        
        // Start demo animation after 1 second
        setTimeout(autoFlip, 1000);
    </script>
</body>
</html>
