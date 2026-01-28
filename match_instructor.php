<?php
include 'config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Find Your Instructor - GymMate</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@700;800&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/particles.js@2.0.0/particles.min.js"></script>
</head>
<style>
    :root {
        --primary: #f85a40;
        --secondary: #1f1f1f;
        --light: #f7f7f7;
        --dark: #12141d;
        --text: #6f6f6f;
        --success: #20c997;
        --warning: #ffc107;
        --info: #17a2b8;
    }

    body {
        font-family: 'Poppins', sans-serif;
        background: linear-gradient(135deg,rgb(228, 229, 233) 0%,rgb(241, 241, 248) 100%);
        color: var(--light);
        min-height: 100vh;
        padding: 20px;
        overflow-x: hidden;
        position: relative;
    }

    .particles-js-canvas-el {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        z-index: 0;
    }

    .container {
        position: relative;
        z-index: 10;
        max-width: 1200px;
    }

    .header-title {
        font-family: 'Montserrat', sans-serif;
        font-weight: 800;
        font-size: 2.5rem;
        color: #fff;
        text-shadow: 0 0 10px rgba(248, 90, 64, 0.5);
        margin: 0;
        background: linear-gradient(90deg, #ff6b6b, #f85a40);
        -webkit-background-clip: text;
        background-clip: text;
        -webkit-text-fill-color: transparent;
    }

    .card {
        border: none;
        border-radius: 16px;
        transition: all 0.4s ease;
        background: rgba(31, 31, 31, 0.85);
        backdrop-filter: blur(10px);
        box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
        overflow: hidden;
        position: relative;
        color: var(--light);
    }

    .card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 5px;
        background: linear-gradient(90deg, var(--primary), var(--success));
        z-index: 5;
    }

    .card:hover {
        transform: translateY(-5px);
        box-shadow: 0 15px 30px rgba(248, 90, 64, 0.4);
    }

    .btn {
        border-radius: 50px;
        font-weight: 600;
        letter-spacing: 0.5px;
        transition: all 0.3s ease;
        position: relative;
        overflow: hidden;
        border: none;
    }

    .btn:before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: linear-gradient(45deg, var(--primary), var(--success));
        opacity: 0;
        transition: opacity 0.3s ease;
        z-index: -1;
    }

    .btn:hover {
        transform: translateY(-3px);
        box-shadow: 0 7px 15px rgba(248, 90, 64, 0.3);
    }

    .btn:hover:before {
        opacity: 1;
    }

    .btn-primary {
        background: linear-gradient(45deg, var(--primary), #e04a32);
        color: white;
    }

    .btn-primary:hover {
        background: linear-gradient(45deg, #e04a32, var(--primary));
    }

    .text-warning {
        color: var(--warning) !important;
    }

    .form-select, .form-control {
        background: rgba(31, 31, 31, 0.7);
        border: 1px solid rgba(255, 255, 255, 0.1);
        color: var(--light);
        border-radius: 10px;
        transition: all 0.3s ease;
    }

    .form-select:focus, .form-control:focus {
        background: rgba(31, 31, 31, 0.9);
        border-color: var(--primary);
        box-shadow: 0 0 0 0.25rem rgba(248, 90, 64, 0.25);
        color: white;
    }

    .form-label {
        font-weight: 500;
        color: #ddd;
    }

    .btn-back {
        background: linear-gradient(45deg, var(--primary), #e04a32);
        color: white;
        border: none;
        padding: 0.7rem 1.5rem;
        border-radius: 50px;
        font-weight: 600;
        transition: all 0.3s ease;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 180px;
        box-shadow: 0 4px 10px rgba(248, 90, 64, 0.3);
        position: relative;
        overflow: hidden;
        z-index: 1;
    }

    .btn-back:before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: linear-gradient(45deg, #e04a32, var(--primary));
        opacity: 0;
        transition: opacity 0.3s ease;
        z-index: -1;
    }

    .btn-back:hover {
        transform: translateY(-3px);
        box-shadow: 0 7px 15px rgba(248, 90, 64, 0.4);
    }

    .btn-back:hover:before {
        opacity: 1;
    }

    .btn-back i {
        margin-right: 0.5rem;
        transition: transform 0.3s ease;
    }

    .btn-back:hover i {
        transform: translateX(-5px);
    }

    .loading-spinner {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(18, 20, 29, 0.95);
        z-index: 9999;
        justify-content: center;
        align-items: center;
        flex-direction: column;
    }

    .spinner {
        width: 80px;
        height: 80px;
        border: 5px solid rgba(255, 255, 255, 0.1);
        border-top: 5px solid var(--primary);
        border-radius: 50%;
        animation: spin 1s linear infinite;
        position: relative;
    }

    .spinner:after {
        content: '';
        position: absolute;
        top: -5px;
        left: -5px;
        right: -5px;
        bottom: -5px;
        border: 5px solid transparent;
        border-top: 5px solid var(--success);
        border-radius: 50%;
        animation: spin 1.5s linear infinite;
    }

    @keyframes spin {
        0% { transform: rotate(0deg); }
        100% { transform: rotate(360deg); }
    }

    .loading-text {
        color: white;
        margin-top: 20px;
        font-size: 1.2rem;
        letter-spacing: 1px;
        text-transform: uppercase;
        font-weight: 600;
    }

    .match-notification {
        position: fixed;
        top: 30px;
        right: 30px;
        background: linear-gradient(45deg, #20c997, #17a2b8);
        color: white;
        padding: 20px 30px;
        border-radius: 15px;
        box-shadow: 0 10px 30px rgba(32, 201, 151, 0.4);
        z-index: 10000;
        transform: translateX(120%);
        transition: transform 0.5s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        font-weight: 600;
        font-size: 1.2rem;
        text-align: center;
        border-left: 5px solid white;
    }

    .match-notification.show {
        transform: translateX(0);
    }

    .match-notification i {
        font-size: 2rem;
        margin-right: 10px;
        vertical-align: middle;
    }

    .section-title {
        position: relative;
        padding-bottom: 15px;
        margin-bottom: 30px;
        color: white;
        text-align: center;
    }

    .section-title:after {
        content: '';
        position: absolute;
        bottom: 0;
        left: 50%;
        transform: translateX(-50%);
        width: 100px;
        height: 4px;
        background: linear-gradient(90deg, var(--primary), var(--success));
        border-radius: 2px;
    }

    @media (max-width: 768px) {
        .header-title {
            font-size: 1.8rem;
        }
        .btn-back {
            min-width: 140px;
            padding: 0.6rem 1.2rem;
            font-size: 0.9rem;
        }
    }
</style>
<body>
    <div id="particles-js"></div>
    
    <div class="loading-spinner" id="loadingSpinner">
        <div class="spinner"></div>
        <div class="loading-text">Finding Your Perfect Match...</div>
    </div>
    
    <div class="match-notification" id="matchNotification">
        <i class="fas fa-check-circle"></i> YOU HAVE YOUR MATCH !!
    </div>

    <div class="container py-4">
        <div class="d-flex justify-content-between align-items-center mb-5">
            <h1 class="header-title"><b>✅ Mix-Match Your Instructor <b></h1>
            <a href="booking_page.php" class="btn btn-back">
                <i class="fas fa-arrow-left"></i> Back to Booking Page
            </a>
        </div>
        <br>

        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="card mb-5">
                    <div class="card-body p-4">
                        <h2 class="text-center mb-4" style="color: #fff;">Find Your Ideal Instructor</h2>
                        <form action="match_instructor.php" method="POST" id="instructorForm">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Your Fitness Goal</label>
                                    <select name="goal" class="form-select form-control-lg" required>
                                        <option value="weight_loss">Weight Loss</option>
                                        <option value="muscle_gain">Muscle Gain</option>
                                        <option value="maintain_fitness">Maintain Fitness</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Specialization</label>
                                    <select name="specialization" class="form-select form-control-lg" required>
                                        <option value="cardio">Cardio</option>
                                        <option value="strength">Strength Training</option>
                                        <option value="yoga">Yoga</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Experience Level</label>
                                    <select name="level" class="form-select form-control-lg" required>
                                        <option value="beginner">Beginner</option>
                                        <option value="intermediate">Intermediate</option>
                                        <option value="advanced">Advanced</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Instructor's Gender Preference</label>
                                    <select name="gender_preference" class="form-select form-control-lg" required>
                                        <option value="male">Male</option>
                                        <option value="female">Female</option>
                                        <option value="any">Any</option>
                                    </select>
                                </div>
                                <div class="col-12 mt-4">
                                    <button type="submit" class="btn btn-primary w-100 py-3">
                                        <i class="fas fa-search me-2"></i> Find Instructor
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <div id="resultsContainer">
            <?php
            if ($_SERVER["REQUEST_METHOD"] == "POST") {
                // Get values from the form
                $goal = $_POST['goal'];
                $specialization = $_POST['specialization'];
                $level = $_POST['level'];
                $gender_preference = $_POST['gender_preference'];

                // Build SQL query based on gender preference
                $sql = "SELECT * FROM instructors 
                        WHERE LOWER(TRIM(fitness_goal)) LIKE ? 
                        AND LOWER(TRIM(specialization)) LIKE ? 
                        AND LOWER(TRIM(experience_level)) LIKE ?";
                
                $params = [];
                $types = "sss";
                
                // Add gender preference to query if not 'any'
                if ($gender_preference !== 'any') {
                    $sql .= " AND LOWER(TRIM(gender_preference)) = ?";
                    $params = [
                        "%" . strtolower($goal) . "%",
                        "%" . strtolower($specialization) . "%",
                        "%" . strtolower($level) . "%",
                        strtolower($gender_preference)
                    ];
                    $types .= "s";
                } else {
                    $params = [
                        "%" . strtolower($goal) . "%",
                        "%" . strtolower($specialization) . "%",
                        "%" . strtolower($level) . "%"
                    ];
                }

                $stmt = $conn->prepare($sql);
                $stmt->bind_param($types, ...$params);
                $stmt->execute();
                $result = $stmt->get_result();

                if ($result->num_rows > 0) {
                    echo '<div class="mb-4">';
                    echo '<h3 class="section-title">Matching Instructors</h3>';
                    echo '<div class="row g-4">';
                    
                    while ($row = $result->fetch_assoc()) {
                        // Get average rating for each instructor
                        $rating_query = $conn->prepare("
                            SELECT 
                                COALESCE(AVG(rating), 0) AS average_rating,
                                COUNT(feedback_id) AS rating_count
                            FROM feedback_ratings
                            WHERE instructor_id = ?
                        ");
                        $rating_query->bind_param("i", $row['instructor_id']);
                        $rating_query->execute();
                        $rating_result = $rating_query->get_result();
                        $rating_data = $rating_result->fetch_assoc();
                        $rating_query->close();

                        echo '<div class="col-md-6 col-lg-4">';
                        echo '<div class="card h-100">';
                        
                        if (!empty($row['image'])) {
                            echo '<img src="' . htmlspecialchars($row['image']) . '" class="card-img-top" alt="Instructor" style="height:220px;object-fit:cover;">';
                        }
                        
                        echo '<div class="card-body">';
                        echo '<h5 class="card-title" style="color: #fff;">' . htmlspecialchars($row['full_name']) . '</h5>';
                        
                        // Display rating
                        echo '<div class="mb-2">';
                        echo '<div class="d-flex align-items-center">';
                        echo '<div class="text-warning me-2">';
                        $avg_rating = round($rating_data['average_rating']);
                        for ($i = 1; $i <= 5; $i++) {
                            echo $i <= $avg_rating ? '<i class="fas fa-star"></i>' : '<i class="far fa-star"></i>';
                        }
                        echo '</div>';
                        echo '<small class="text-muted">(' . $rating_data['rating_count'] . ' reviews)</small>';
                        echo '</div>';
                        echo '<small class="text-muted">Avg: ' . number_format($rating_data['average_rating'], 1) . '/5</small>';
                        echo '</div>';
                        
                        echo '<p class="card-text"><strong>Specialization:</strong> ' . htmlspecialchars($row['specialization']) . '</p>';
                        echo '<p class="card-text"><strong>Experience Level:</strong> ' . htmlspecialchars($row['experience_level']) . '</p>';
                        echo '<p class="card-text"><strong>Fitness Goal:</strong> ' . htmlspecialchars($row['fitness_goal']) . '</p>';
                        echo '<p class="card-text"><strong>Gender:</strong> ' . htmlspecialchars($row['gender_preference']) . '</p>';
                        
                        echo '<div class="d-flex justify-content-between mt-3">';
                        echo '<div><small class="text-muted d-block">Per Session</small><strong>RM' . htmlspecialchars($row['price_per_session']) . '</strong></div>';
                        echo '<div><small class="text-muted d-block">10 Sessions</small><strong>RM' . htmlspecialchars($row['price_10_sessions']) . '</strong></div>';
                        echo '</div>';
                        
                        echo '<a href="book_instructor.php?instructor_id=' . $row['instructor_id'] . '" class="btn btn-primary w-100 mt-3">Book Now</a>';
                        echo '</div></div></div>';
                    }
                    
                    echo '</div></div>';
                } else {
                    echo '<div class="alert alert-info text-center py-4" style="background: rgba(23, 162, 184, 0.2); border: none; color: white;">';
                    echo '<h4 class="alert-heading">No instructors found</h4>';
                    echo '<p>No instructors match your criteria. Try changing preferences.</p>';
                    echo '</div>';
                }
                
                $stmt->close();
                $conn->close();
            }
            ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/particles.js@2.0.0/particles.min.js"></script>
    <script>
        // Particles.js configuration
      particlesJS("particles-js", {
    particles: {
        number: {
            value: 20,
            density: {
                enable: true,
                value_area: 800
            }
        },
        shape: {
            type: "image",
            image: {
                src: "images/dumbel.png", // ✅ Your local image path
                width: 100,
                height: 100
            }
        },
        size: {
            value: 30,
            random: true
        },
        opacity: {
            value: 0.8,
            random: true
        },
        move: {
            enable: true,
            speed: 2,
            direction: "none",
            random: true,
            straight: false,
            out_mode: "out"
        }
    },
    interactivity: {
        detect_on: "canvas",
        events: {
            onhover: {
                enable: true,
                mode: "repulse"
            },
            onclick: {
                enable: true,
                mode: "push"
            },
            resize: true
        },
        modes: {
            repulse: {
                distance: 100
            },
            push: {
                particles_nb: 4
            }
        }
    },
    retina_detect: true
});

        // Form submission with loading spinner
        document.getElementById('instructorForm').addEventListener('submit', function(e) {
            if (!window.location.href.includes('#')) {
                e.preventDefault();
                document.getElementById('loadingSpinner').style.display = 'flex';
                
                setTimeout(() => {
                    this.submit();
                }, 2000);
            }
        });

        // Show match notification if results exist
        document.addEventListener('DOMContentLoaded', function() {
            const resultsContainer = document.getElementById('resultsContainer');
            const matchNotification = document.getElementById('matchNotification');
            
            if (resultsContainer.querySelector('.card')) {
                setTimeout(() => {
                    matchNotification.classList.add('show');
                    
                    setTimeout(() => {
                        matchNotification.classList.remove('show');
                    }, 5000);
                }, 1000);
            }
        });
    </script>
</body>
</html>