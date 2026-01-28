<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: student_login.php");
    exit();
}

include 'config.php';

$query = "SELECT * FROM instructors";
$result = mysqli_query($conn, $query);

$instructors = []; // initialize to avoid undefined variable
$instructors_query = $conn->query("
    SELECT 
        i.*,
        COALESCE(AVG(fr.rating), 0) AS average_rating,
        COALESCE(COUNT(fr.feedback_id), 0) AS rating_count
    FROM 
        instructors i
    LEFT JOIN 
        feedback_ratings fr ON i.instructor_id = fr.instructor_id
    GROUP BY 
        i.instructor_id
    ORDER BY 
        average_rating DESC
    LIMIT 3
");


if ($instructors_query) {
    while ($row = $instructors_query->fetch_assoc()) {
        $instructors[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gym Instructors - GymMate Pro</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&family=Oswald:wght@500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js"></script>
    <style>
        :root {
            --primary-color: #ff5a3c;
            --secondary-color: #1e1e1e;
            --accent-color: #00d4ff;
            --light-color: #f8f9fa;
            --dark-color: #343a40;
            --success-color: #28a745;
            --warning-color: #ffc107;
            --danger-color: #dc3545;
            --info-color: #17a2b8;
            --card-bg: rgba(255, 255, 255, 0.85);
            --card-border: rgba(255, 90, 60, 0.2);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Montserrat', sans-serif;
            background: linear-gradient(135deg,rgb(9, 11, 14) 0%, #1e1e1e 100%);
            color: var(--light-color);
            min-height: 100vh;
            position: relative;
            overflow-x: hidden;
        }

        #background-canvas {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: -1;
        }

        .header {
            background: rgba(30, 30, 30, 0.8);
            backdrop-filter: blur(10px);
            padding: 20px 5%;
            position: sticky;
            top: 0;
            z-index: 100;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
            border-bottom: 1px solid var(--primary-color);
        }

        .brand-container {
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .logo {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--accent-color) 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 24px;
            font-weight: bold;
        }

        .brand-text {
            font-family: 'Oswald', sans-serif;
            text-transform: uppercase;
            letter-spacing: 1.5px;
        }

        .brand-text h1 {
            font-size: 1.8rem;
            margin: 0;
            color: var(--light-color);
            line-height: 1;
        }

        .brand-text span {
            color: var(--primary-color);
        }

        .brand-text p {
            font-size: 0.9rem;
            margin: 0;
            color: var(--accent-color);
            letter-spacing: 3px;
        }

        .user-controls {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .search-container {
            position: relative;
        }

        .search-container input {
            background: rgba(40, 40, 40, 0.7);
            border: 1px solid rgba(255, 90, 60, 0.3);
            border-radius: 30px;
            padding: 10px 20px 10px 40px;
            color: var(--light-color);
            width: 250px;
            transition: all 0.3s ease;
        }

        .search-container input:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 15px rgba(255, 90, 60, 0.4);
            width: 300px;
        }

        .search-container i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--primary-color);
        }

        .filter-btn {
            background: rgba(255, 90, 60, 0.2);
            border: 1px solid rgba(255, 90, 60, 0.4);
            color: var(--light-color);
            padding: 10px 20px;
            border-radius: 30px;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .filter-btn:hover {
            background: var(--primary-color);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(255, 90, 60, 0.4);
        }

        .main-container {
            padding: 40px 5%;
            position: relative;
        }

        .page-title {
            text-align: center;
            margin-bottom: 50px;
            position: relative;
        }

        .page-title h2 {
            font-family: 'Oswald', sans-serif;
            font-size: 2.8rem;
            text-transform: uppercase;
            letter-spacing: 3px;
            margin-bottom: 15px;
            background: linear-gradient(to right, var(--light-color) 0%, var(--accent-color) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            position: relative;
            display: inline-block;
        }

        .page-title h2::after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 120px;
            height: 4px;
            background: var(--primary-color);
            border-radius: 2px;
        }

        .page-title p {
            max-width: 700px;
            margin: 25px auto 0;
            font-size: 1.1rem;
            line-height: 1.7;
            color: #ccc;
        }

        .instructors-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 40px;
            margin-top: 40px;
        }

        /* Flip Card Container */
        .flip-card {
            perspective: 1500px;
            height: 480px;
        }

        .flip-card-inner {
            position: relative;
            width: 100%;
            height: 100%;
            transition: transform 0.8s;
            transform-style: preserve-3d;
            border-radius: 20px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.5);
        }

        .flip-card:hover .flip-card-inner {
            transform: rotateY(180deg);
        }

        .flip-card-front, .flip-card-back {
            position: absolute;
            width: 100%;
            height: 100%;
            backface-visibility: hidden;
            border-radius: 20px;
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }

        .flip-card-front {
            background: linear-gradient(135deg, rgba(30, 30, 30, 0.9) 0%, rgba(40, 40, 40, 0.9) 100%);
            border: 1px solid var(--card-border);
            backdrop-filter: blur(5px);
            padding: 30px;
            justify-content: center;
            align-items: center;
            text-align: center;
        }

        .instructor-image {
            width: 160px;
            height: 160px;
            border-radius: 50%;
            object-fit: cover;
            border: 5px solid var(--primary-color);
            margin-bottom: 25px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.3);
        }

        .instructor-name {
            font-family: 'Oswald', sans-serif;
            font-size: 1.8rem;
            margin-bottom: 10px;
            color: var(--light-color);
            letter-spacing: 1px;
        }

        .specialization {
            background: var(--primary-color);
            color: white;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.9rem;
            display: inline-block;
            margin-bottom: 20px;
        }

        .rating {
            color: var(--warning-color);
            font-size: 1.2rem;
            margin-bottom: 20px;
        }

        .price-tag {
            background: rgba(0, 212, 255, 0.15);
            border: 1px solid var(--accent-color);
            padding: 10px 20px;
            border-radius: 10px;
            font-size: 1.3rem;
            font-weight: 600;
            color: var(--accent-color);
            margin-top: 15px;
        }

        .flip-card-back {
            background: linear-gradient(135deg, rgba(30, 30, 30, 0.95) 0%, rgba(50, 50, 50, 0.95) 100%);
            transform: rotateY(180deg);
            padding: 30px;
            border: 1px solid var(--accent-color);
        }

        .back-content {
            height: 100%;
            display: flex;
            flex-direction: column;
        }

        .details-title {
            font-family: 'Oswald', sans-serif;
            text-transform: uppercase;
            color: var(--accent-color);
            letter-spacing: 2px;
            margin-bottom: 25px;
            padding-bottom: 10px;
            border-bottom: 1px solid rgb(246, 199, 149);
            font-size: 1.4rem;
        }

        .detail-item {
            margin-bottom: 15px;
            display: flex;
            gap: 10px;
        }

        .detail-item i {
            color: var(--primary-color);
            min-width: 20px;
            margin-top: 4px;
        }

        .detail-label {
            font-weight: 600;
            color: var(--accent-color);
            min-width: 140px;
        }

        .description {
            line-height: 1.6;
            margin: 15px 0;
            color: #ccc;
            flex-grow: 1;
        }

        .book-btn {
            background: linear-gradient(to right, var(--primary-color) 0%, #ff3c1f 100%);
            color: white;
            border: none;
            padding: 15px;
            border-radius: 10px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 20px;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            box-shadow: 0 5px 15px rgba(255, 90, 60, 0.4);
        }

        .book-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(255, 90, 60, 0.6);
        }

        .book-btn:active {
            transform: translateY(1px);
        }

        .book-btn i {
            margin-left: 8px;
        }

        .footer {
            background: rgba(30, 30, 30, 0.9);
            border-top: 1px solid rgba(255, 90, 60, 0.3);
            padding: 30px 5%;
            text-align: center;
            margin-top: 60px;
        }

        .footer-content {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .footer-logo {
            font-size: 2.5rem;
            margin-bottom: 20px;
            color: var(--primary-color);
        }

        .footer-links {
            display: flex;
            gap: 30px;
            margin: 20px 0;
        }

        .footer-links a {
            color: #aaa;
            text-decoration: none;
            transition: color 0.3s ease;
        }

        .footer-links a:hover {
            color: var(--accent-color);
        }

        .social-icons {
            display: flex;
            gap: 20px;
            margin: 20px 0;
        }

        .social-icons a {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.1);
            color: var(--light-color);
            font-size: 1.2rem;
            transition: all 0.3s ease;
        }

        .social-icons a:hover {
            background: var(--primary-color);
            transform: translateY(-3px);
        }

        .copyright {
            color: #777;
            font-size: 0.9rem;
            margin-top: 20px;
        }

        @media (max-width: 992px) {
            .instructors-grid {
                grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            }
            
            .brand-text h1 {
                font-size: 1.5rem;
            }
            
            .search-container input {
                width: 200px;
            }
        }

        @media (max-width: 768px) {
            .brand-container {
                flex-direction: column;
                gap: 20px;
            }
            
            .user-controls {
                width: 100%;
                justify-content: center;
            }
            
            .search-container input {
                width: 100%;
            }
            
            .page-title h2 {
                font-size: 2.2rem;
            }
        }

        @media (max-width: 576px) {
            .instructors-grid {
                grid-template-columns: 1fr;
            }
            
            .flip-card {
                height: 450px;
            }
            
            .page-title h2 {
                font-size: 1.8rem;
            }
        }
    </style>
</head>
<body>

    <canvas id="background-canvas"></canvas>
    
    <!-- Header Section -->
    <header class="header">
        <div class="brand-container">
            <div class="brand">
               <div class="nav-brand">
               <img src="images/LOGOGM.png" alt="Your Logo" class="brand-logo" style="height: 50px; width: auto;">
            </div>
                <div class="brand-text">
                    <h1>Gym<span>Mate</span> Pro</h1>
                    <p>FITNESS CONNECT</p>
                </div>
            </div>
            
            <div class="user-controls">
                <div class="search-container">
                    <i class="fas fa-search"></i>
                    <input type="text" placeholder="Search instructors...">
                </div>
                <button class="filter-btn">
                    <i class="fas fa-sliders-h"></i>
                    Filters
                </button>
            </div>
        </div>
    </header>
    
    <!-- Main Content -->
    <main class="main-container">
        <div class="page-title">
            <h2>Expert Gym Instructors</h2>
            <p>Discover our team of certified fitness professionals. Each instructor specializes in different training methods to help you achieve your fitness goals. Hover over a card to see full details.</p>
        </div>
        
        <div class="instructors-grid">
            <?php while ($row = mysqli_fetch_assoc($result)): ?>
            <div class="flip-card" 
                data-name="<?= htmlspecialchars(strtolower($row['full_name'])) ?>" 
                data-specialization="<?= htmlspecialchars(strtolower($row['specialization'])) ?>">

                <div class="flip-card-inner">
                    <!-- Front of Card -->
                    <div class="flip-card-front">
                        <img src="<?php echo htmlspecialchars($row['image']); ?>" alt="Instructor" class="instructor-image">
                        <h3 class="instructor-name"><?php echo htmlspecialchars($row['full_name']); ?></h3>
                        <div class="specialization"><?php echo htmlspecialchars($row['specialization']); ?></div>

                           <?php
                                // Find if this instructor has a rating
                                $matched_instructor = null;
                                foreach ($instructors as $instructor) {
                                    if ($instructor['instructor_id'] == $row['instructor_id'] && $instructor['rating_count'] > 0) {
                                        $matched_instructor = $instructor;
                                        break;
                                    }
                                }
                                ?>

                                <?php if ($matched_instructor): ?>
                                    <div class="rating" title="Based on <?= $matched_instructor['rating_count'] ?> ratings">
                                        <i class="fas fa-star"></i>
                                        <?= number_format($matched_instructor['average_rating'], 1) ?>
                                        <span class="rating-count">(<?= $matched_instructor['rating_count'] ?>)</span>
                                    </div>
                                <?php endif; ?>


                        <div class="price-tag">
                            RM <?php echo number_format($row['price_per_session'], 2); ?>/session
                        </div>
                    </div>
                    
                    <!-- Back of Card -->
                    <div class="flip-card-back">
                        <div class="back-content">
                            <h3 class="details-title">Instructor Details</h3>
                            
                            <div class="detail-item">
                                <i class="fas fa-dumbbell"></i>
                                <span class="detail-label">Specialization:</span>
                                <span><?php echo htmlspecialchars($row['specialization']); ?></span>
                            </div>
                            
                            <div class="detail-item">
                                <i class="fas fa-chart-line"></i>
                                <span class="detail-label">Experience:</span>
                                <span><?php echo htmlspecialchars($row['experience_level']); ?></span>
                            </div>
                            
                            <div class="detail-item">
                                <i class="fas fa-bullseye"></i>
                                <span class="detail-label">Fitness Goal:</span>
                                <span><?php echo htmlspecialchars($row['fitness_goal']); ?></span>
                            </div>
                            
                            <div class="detail-item">
                                <i class="fas fa-venus-mars"></i>
                                <span class="detail-label">Gender Preference:</span>
                                <span><?php echo htmlspecialchars($row['gender_preference']); ?></span>
                            </div>
                            
                       
   <?php
$matched_rating = null;
foreach ($instructors as $instructor_rating) {
    if (
        isset($instructor_rating['instructor_id']) &&
        $instructor_rating['instructor_id'] == $row['instructor_id'] &&
        $instructor_rating['rating_count'] > 0
    ) {
        $matched_rating = $instructor_rating;
        break;
    }
}
?>

<?php if ($matched_rating !== null): ?>
    <div class="detail-item">
        <i class="fas fa-star"></i>
        <span class="detail-label">Rating:</span>
        <span><?= number_format($matched_rating['average_rating'], 1) ?>/5</span>
    </div>
<?php endif; ?>
                            
                            <div class="detail-item">
                                <i class="fas fa-tag"></i>
                                <span class="detail-label">10 Sessions:</span>
                                <span>RM <?php echo number_format($row['price_10_sessions'], 2); ?></span>
                            </div>
                            
                            <p class="description"><?php echo htmlspecialchars($row['description']); ?></p>
                            
                            <a href="direct_booking.php?instructor_id=<?php echo $row['instructor_id']; ?>" class="book-btn">
                                Book Now <i class="fas fa-arrow-right"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
    </main>
    
    <!-- Footer -->
    <footer class="footer">
        <div class="footer-content">
            <div class="footer-logo">
                <i class="fas fa-dumbbell"></i>
            </div>
            <div class="footer-links">
                <a href="student_dashboard.php">Home</a>
                <a href="about.pho">About</a>
              
            </div>
           
            <p class="copyright">© 2023 GymMate Pro. All rights reserved. Premium Fitness Platform.</p>
        </div>
    </footer>
    
    <script>
        // 3D Background with Three.js
        document.addEventListener('DOMContentLoaded', function() {
            // Set up Three.js scene
            const scene = new THREE.Scene();
            const camera = new THREE.PerspectiveCamera(75, window.innerWidth / window.innerHeight, 0.1, 1000);
            const renderer = new THREE.WebGLRenderer({
                canvas: document.getElementById('background-canvas'),
                alpha: true
            });
            
            renderer.setSize(window.innerWidth, window.innerHeight);
            
            // Create geometric elements
            const geometry = new THREE.IcosahedronGeometry(1, 0);
            const material = new THREE.MeshBasicMaterial({ 
                color: 0x00d4ff,
                wireframe: true,
                opacity: 0.1,
                transparent: true
            });
            
            const cubes = [];
            const cubeCount = 20;
            
            for (let i = 0; i < cubeCount; i++) {
                const cube = new THREE.Mesh(geometry, material);
                cube.position.x = (Math.random() - 0.5) * 20;
                cube.position.y = (Math.random() - 0.5) * 20;
                cube.position.z = (Math.random() - 0.5) * 20;
                cube.scale.setScalar(Math.random() * 1.5 + 0.5);
                cubes.push(cube);
                scene.add(cube);
            }
            
            camera.position.z = 5;
            
            // Animation
            function animate() {
                requestAnimationFrame(animate);
                
                cubes.forEach(cube => {
                    cube.rotation.x += 0.002;
                    cube.rotation.y += 0.003;
                });
                
                renderer.render(scene, camera);
            }
            
            // Handle window resize
            window.addEventListener('resize', () => {
                camera.aspect = window.innerWidth / window.innerHeight;
                camera.updateProjectionMatrix();
                renderer.setSize(window.innerWidth, window.innerHeight);
            });
            
            animate();
            
            // Add hover effect to cards
            const cards = document.querySelectorAll('.flip-card');
            cards.forEach(card => {
                card.addEventListener('mouseenter', () => {
                    card.style.transform = 'translateY(-10px)';
                });
                
                card.addEventListener('mouseleave', () => {
                    card.style.transform = 'translateY(0)';
                });
            });
        });

        // ✅ SEARCH FUNCTIONALITY
        const searchInput = document.querySelector('.search-container input');
        const instructorCards = document.querySelectorAll('.flip-card');

        searchInput.addEventListener('input', () => {
            const keyword = searchInput.value.toLowerCase();

            instructorCards.forEach(card => {
                const name = card.dataset.name;
                const specialization = card.dataset.specialization;

                const isMatch = name.includes(keyword) || specialization.includes(keyword);

                card.style.display = isMatch ? 'block' : 'none';
            });
        });

    </script>
</body>
</html>