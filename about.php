<?php
session_start();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>About GymMate</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #f85a40;
            --primary-light: #ff7b65;
            --secondary: #1f1f1f;
            --light: #f8f9fa;
            --dark: #12141d;
            --dark-light: #1a1c27;
            --text: #6f6f6f;
            --text-light: #a0a0a0;
            --accent: #3b5d50;
            --transition: all 0.4s cubic-bezier(0.23, 1, 0.32, 1);
            --shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            --shadow-hover: 0 15px 40px rgba(0, 0, 0, 0.15);
        }

        body {
            font-family: 'Poppins', sans-serif;
            background-color: var(--light);
            color: var(--text);
        }

        .hero-section {
            background-color: var(--primary);
            color: white;
            padding: 60px 20px;
            text-align: center;
        }

        .hero-section h1 {
            font-size: 3rem;
            font-weight: 600;
        }

        .hero-section p {
            font-size: 1.2rem;
            color: #fbe9e5;
        }

        .content-section {
            padding: 60px 15px;
        }

        .section-title {
            font-weight: 600;
            color: var(--accent);
            margin-bottom: 20px;
        }

        .info-box {
            background-color: white;
            border-radius: 10px;
            padding: 30px;
            box-shadow: var(--shadow);
            transition: var(--transition);
            margin-bottom: 30px;
        }

        .info-box:hover {
            box-shadow: var(--shadow-hover);
            transform: translateY(-5px);
        }

        .features-list {
            list-style: none;
            padding-left: 0;
        }

        .features-list li {
            position: relative;
            padding-left: 25px;
            margin-bottom: 12px;
        }

        .features-list li::before {
            content: "✔";
            position: absolute;
            left: 0;
            color: var(--primary);
            font-weight: bold;
        }

        footer {
            background-color: var(--secondary);
            color: white;
            text-align: center;
            padding: 20px 0;
            margin-top: 40px;
        }

        @media (min-width: 768px) {
            .info-box {
                min-height: 280px;
            }
        }
    </style>
</head>
<body>

<!-- Hero Section -->
<section class="hero-section">
    <h1>About GymMate</h1>
    <p>Personalized Fitness Guidance for UiTM Students</p>
</section>

<!-- Main Content -->
<section class="container content-section">
    <div class="row">
        <div class="col-md-6">
            <div class="info-box">
                <h4 class="section-title">What is GymMate?</h4>
                <p>
                    <strong>GymMate</strong> is a student-centered fitness web application developed for UiTM Shah Alam.
                    It enables students to conveniently book personal gym instructors, track progress, and access guided workout plans — all in one place.
                </p>
            </div>
        </div>

        <div class="col-md-6">
            <div class="info-box">
                <h4 class="section-title">Our Mission</h4>
                <p>
                    To improve the well-being of university students by making fitness accessible, structured, and affordable — supporting <strong>SDG Goal 3: Good Health and Well-Being</strong>.
                </p>
            </div>
        </div>

        <div class="col-md-6">
            <div class="info-box">
                <h4 class="section-title">Key Features</h4>
                <ul class="features-list">
                    <li>Instructor booking with profiles</li>
                    <li>Weekly workout timetable</li>
                    <li>Student dashboard for tracking</li>
                    <li>Personalized fitness goals</li>
                    <li>Ratings & feedback system</li>
                    <li>Email reminders for sessions</li>
                </ul>
            </div>
        </div>

        <div class="col-md-6">
            <div class="info-box">
                <h4 class="section-title">Gym Operation Hours</h4>
                <p>
                    The on-campus gym operates every <strong>Monday to Wednesday</strong>, from <strong>8:00 AM to 7:00 PM</strong>.
                    Students are encouraged to book sessions within these hours via GymMate.
                </p>
            </div>
        </div>

        <div class="col-12">
            <div class="info-box text-center">
                <h4 class="section-title">Developed By</h4>
                <p>
                    This system is part of a Final Year Project by <strong>Azenurain Binti Che Ajid</strong>
                    for the <strong>CSP650</strong> course, aiming to improve student health through technology and innovation.
                </p>
            </div>
        </div>
    </div>
</section>

<!-- Footer -->
<footer>
    &copy; <?php echo date("Y"); ?> GymMate — All Rights Reserved
</footer>

</body>
</html>
