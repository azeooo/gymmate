<?php
session_start();
include 'config.php';

// 1. Login guard
if (!isset($_SESSION['user_id'])) {
    header('Location: student_login.php');
    exit();
}

$student_id = $_SESSION['user_id'];
$plans = [];
$error = '';
$goal = '';
$level = '';

// 2. Database connection check
if (!isset($conn) || !($conn instanceof mysqli)) {
    try {
        $conn = new mysqli('sql308.byethost11.com', 'b11_39280960', '@MekYah1963', 'b11_39280960_gymmate_db');
        if ($conn->connect_error) {
            throw new Exception('Database connection failed: ' . $conn->connect_error);
        }
    } catch (Exception $e) {
        die($e->getMessage());
    }
}

// 3. Form processing
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $goal = trim($_POST['goal'] ?? '');
        $level = trim($_POST['level'] ?? '');

        if (empty($goal) || empty($level)) {
            throw new Exception('Please select both a fitness goal and experience level');
        }

        $query = "SELECT day, exercise_name, duration, description
                 FROM exercise_plans
                 WHERE fitness_goal = ? AND fitness_level = ?
                 ORDER BY FIELD(day,'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday')";

        if (!($stmt = $conn->prepare($query))) {
            throw new Exception('Prepare failed: ' . $conn->error);
        }

        if (!$stmt->bind_param('ss', $goal, $level)) {
            throw new Exception('Binding parameters failed: ' . $stmt->error);
        }

        if (!$stmt->execute()) {
            throw new Exception('Execute failed: ' . $stmt->error);
        }

        $result = $stmt->get_result();
        $plans = $result->fetch_all(MYSQLI_ASSOC);

        if (empty($plans)) {
            $error = 'No workouts found for the selected criteria';
        }

        $stmt->close();
        
    } catch (Exception $e) {
        $error = $e->getMessage();
        error_log('Workout Recommendation Error: ' . $e->getMessage());
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>GymMate AI • Smart Workout Planner</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #ff5a3c;
            --primary-light: rgba(255, 90, 60, 0.1);
            --secondary-color: #1e1e1e;
            --secondary-light: #2a2a2a;
            --accent-color: #00d4ff;
            --accent-light: rgba(0, 212, 255, 0.1);
            --light-color: #f8f9fa;
            --dark-color: #343a40;
            --success-color: #28a745;
            --warning-color: #ffc107;
            --danger-color: #dc3545;
            --info-color: #17a2b8;
            --radius: 16px;
            --radius-lg: 24px;
            --shadow: 0 8px 32px rgba(0, 0, 0, 0.2);
            --shadow-accent: 0 8px 32px rgba(0, 212, 255, 0.2);
            --shadow-primary: 0 8px 32px rgba(255, 90, 60, 0.2);
            --transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
        }
        
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        
        body {
            margin: 0;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: linear-gradient(135deg, var(--light-color),rgb(239, 235, 235));
            color: var(--light-color);
            min-height: 100vh;
            line-height: 1.6;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem;
        }
        
        /* Header Styles */
        .ai-header {
            text-align: center;
            margin-bottom: 3rem;
            position: relative;
        }
        
        .ai-title {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 1rem;
            background: linear-gradient(90deg, var(--accent-color), var(--primary-color));
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            position: relative;
            display: inline-block;
        }
        
        .ai-title::after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 80px;
            height: 4px;
            background: linear-gradient(90deg, var(--accent-color), var(--primary-color));
            border-radius: 2px;
        }
        
        .ai-subtitle {
            font-size: 1.1rem;
            color: rgba(21, 21, 21, 0.7);
            max-width: 700px;
            margin: 0 auto;
        }
        
        /* AI Card Styles */
        .ai-card {
            background: rgba(30, 30, 30, 0.6);
            backdrop-filter: blur(10px);
            border-radius: var(--radius-lg);
            padding: 2rem;
            box-shadow: var(--shadow);
            border: 1px solid rgba(255, 255, 255, 0.05);
            transition: var(--transition);
            margin-bottom: 2rem;
        }
        
        .ai-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.3);
        }
        
        .ai-card-header {
            display: flex;
            align-items: center;
            margin-bottom: 1.5rem;
        }
        
        .ai-icon {
            width: 50px;
            height: 50px;
            background: var(--accent-light);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 1rem;
            color: var(--accent-color);
            font-size: 1.5rem;
        }
        
        .ai-card-title {
            font-size: 1.5rem;
            font-weight: 600;
            margin-bottom: 0.25rem;
        }
        
        .ai-card-subtitle {
            color: rgba(255, 255, 255, 0.6);
            font-size: 0.9rem;
        }
        
        /* Form Styles */
        .ai-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .ai-form-group {
            position: relative;
        }
        
        .ai-form-label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: rgba(255, 255, 255, 0.8);
        }
        
        .ai-form-select {
            width: 100%;
            padding: 1rem;
            font-size: 1rem;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: var(--radius);
            color: var(--light-color);
            appearance: none;
            transition: var(--transition);
            cursor: pointer;
        }
        
        .ai-form-select:focus {
            outline: none;
            border-color: var(--accent-color);
            box-shadow: 0 0 0 3px rgba(0, 212, 255, 0.2);
        }
        
        .ai-form-select option {
            background: var(--secondary-color);
            color: var(--light-color);
        }
        
        .ai-form-submit {
            background: linear-gradient(135deg, var(--primary-color), #ff3c3c);
            color: white;
            border: none;
            padding: 1rem 2rem;
            font-size: 1rem;
            font-weight: 600;
            border-radius: var(--radius);
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            box-shadow: var(--shadow-primary);
        }
        
        .ai-form-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(255, 90, 60, 0.3);
        }

        .view-progress-btn {
            background: linear-gradient(135deg, #17a2b8, #00d4ff);
            color: white;
            border: none;
            padding: 1rem 2rem;
            font-size: 1rem;
            font-weight: 600;
            border-radius: var(--radius);
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            box-shadow: 0 8px 32px rgba(0, 212, 255, 0.2);
        }

        .view-progress-btn:hover {
            background: linear-gradient(135deg, #00d4ff, #17a2b8);
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(0, 212, 255, 0.3);
        }
        
        /* Results Table */
        .ai-results {
            overflow-x: auto;
        }
        
        .ai-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            background: rgba(30, 30, 30, 0.6);
            backdrop-filter: blur(10px);
            border-radius: var(--radius);
            overflow: hidden;
            box-shadow: var(--shadow);
        }
        
        .ai-table th {
            background: linear-gradient(135deg, var(--primary-color), #ff3c3c);
            color: white;
            font-weight: 600;
            padding: 1rem;
            text-align: left;
        }
        
        .ai-table td {
            padding: 1rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
            vertical-align: top;
        }
        
        .ai-table tr:last-child td {
            border-bottom: none;
        }
        
        .ai-table tr:nth-child(even) {
            background: rgba(255, 255, 255, 0.02);
        }
        
        .ai-table tr:hover {
            background: rgba(255, 255, 255, 0.05);
        }
        
        /* No Data Message */
        .ai-no-data {
            text-align: center;
            padding: 2rem;
            background: rgba(255, 193, 7, 0.1);
            border-radius: var(--radius);
            color: var(--warning-color);
            border: 1px dashed rgba(255, 193, 7, 0.3);
        }
        
        /* Responsive Adjustments */
        @media (max-width: 768px) {
            .ai-title {
                font-size: 2rem;
            }
            
            .ai-form {
                grid-template-columns: 1fr;
            }
            
            .ai-card {
                padding: 1.5rem;
            }

            .button-group {
                flex-direction: column;
            }
        }

        .back-btn {
            color: primary-color;
            margin-top: 20px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .back-btn:hover {
            color: var(--accent-color);
        }

        .save-plan-btn {
            background: linear-gradient(135deg, #17a2b8, #00d4ff);
            color: white;
            border: none;
            border-radius: 50px;
            padding: 12px 28px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 5px 15px rgba(0, 212, 255, 0.4);
            display: inline-flex;
            align-items: center;
            gap: 10px;
            margin-top: 1rem;
            width: 100%;
            justify-content: center;
        }

        .save-plan-btn:hover {
            background: linear-gradient(135deg, #00d4ff, #17a2b8);
            box-shadow: 0 8px 20px rgba(0, 212, 255, 0.5);
            transform: translateY(-2px);
        }

        .btn-container {
            display: flex;
            flex-direction: column;
            gap: 1rem;
            margin-top: 2rem;
        }

        .button-group {
            display: flex;
            gap: 1rem;
            grid-column: 1 / -1;
        }

        @media (max-width: 576px) {
            .button-group {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <header class="ai-header">
            <h1 class="ai-title">AI Workout Generator</h1>
            <p class="ai-subtitle">Our advanced AI analyzes your fitness profile to create the perfect personalized workout plan tailored to your goals and experience level.</p>
            <br>
            <a href="student_dashboard.php" class="back-btn"><i class="fas fa-arrow-left"></i> Back to Dashboard</a><br>
        </header>
        
        <div class="ai-card">
            <div class="ai-card-header">
                <div class="ai-icon">
                    <i class="fas fa-robot"></i>
                </div>
                <div>
                    <h2 class="ai-card-title">Personalized Workout Plan</h2>
                    <p class="ai-card-subtitle">Get a 7-day AI-generated workout routine</p>
                </div>
            </div>
            
            <form method="post" class="ai-form" id="workoutForm">
                <div class="ai-form-group">
                    <label for="goal" class="ai-form-label">Fitness Goal</label>
                    <select name="goal" id="goal" class="ai-form-select" required>
                        <option value="">Select your goal</option>
                        <?php
                            $goals = ['Lose Weight', 'Build Muscle', 'Stay Fit'];
                            foreach ($goals as $g) {
                                $selected = isset($_POST['goal']) && $_POST['goal'] === $g ? 'selected' : '';
                                echo "<option value=\"$g\" $selected>$g</option>";
                            }
                        ?>
                    </select>
                </div>
                
                <div class="ai-form-group">
                    <label for="level" class="ai-form-label">Experience Level</label>
                    <select name="level" id="level" class="ai-form-select" required>
                        <option value="">Select your level</option>
                        <?php
                            $levels = ['Beginner', 'Intermediate', 'Advanced'];
                            foreach ($levels as $l) {
                                $selected = isset($_POST['level']) && $_POST['level'] === $l ? 'selected' : '';
                                echo "<option value=\"$l\" $selected>$l</option>";
                            }
                        ?>
                    </select>
                </div>
                
                <div class="button-group">
                    <button type="submit" class="ai-form-submit" id="submitBtn">
                        <i class="fas fa-magic"></i> Generate AI Workout Plan
                    </button>
                    <a href="student_workout_progress.php" class="view-progress-btn">
                        <i class="fas fa-chart-line"></i> View My Progress
                    </a>
                </div>
            </form>

            <?php if ($_SERVER['REQUEST_METHOD'] === 'POST'): ?>
                <?php if ($error): ?>
                    <div class="ai-no-data">
                        <i class="fas fa-exclamation-triangle"></i> <?= htmlspecialchars($error) ?>
                    </div>
                <?php elseif (count($plans)): ?>
                    <div class="ai-results">
                        <table class="ai-table">
                            <thead>
                                <tr>
                                    <th>Day</th>
                                    <th>Exercise</th>
                                    <th>Duration</th>
                                    <th>Instructions</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($plans as $p): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($p['day']) ?></strong></td>
                                    <td><?= htmlspecialchars($p['exercise_name']) ?></td>
                                    <td><?= htmlspecialchars($p['duration']) ?></td>
                                    <td><?= htmlspecialchars($p['description']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="btn-container">
                        <form method="post" action="save_workout_plan.php">
                            <input type="hidden" name="goal" value="<?= htmlspecialchars($goal) ?>">
                            <input type="hidden" name="level" value="<?= htmlspecialchars($level) ?>">
                            <?php foreach ($plans as $p): ?>
                                <input type="hidden" name="plans[]" value="<?= htmlspecialchars(json_encode($p)) ?>">
                            <?php endforeach; ?>
                            <button type="submit" class="save-plan-btn">
                                <i class="fas fa-save"></i> Save Plan to My Account
                            </button>
                        </form>
                    </div>
                <?php else: ?>
                    <div class="ai-no-data">
                        <i class="fas fa-info-circle"></i> No workouts found for your criteria. Try adjusting your goals or experience level.
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>

        <div class="ai-card">
            <div class="ai-card-header">
                <div class="ai-icon" style="background: var(--primary-light); color: var(--primary-color);">
                    <i class="fas fa-chart-line"></i>
                </div>
                <div>
                    <h2 class="ai-card-title">AI-Powered Insights</h2>
                    <p class="ai-card-subtitle">How our algorithm creates your perfect plan</p>
                </div>
            </div>
            
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1.5rem;">
                <div style="background: rgba(0, 212, 255, 0.05); padding: 1.5rem; border-radius: var(--radius); border: 1px solid rgba(0, 212, 255, 0.1);">
                    <h3 style="color: var(--accent-color); margin-bottom: 0.5rem; display: flex; align-items: center; gap: 0.5rem;">
                        <i class="fas fa-brain"></i> Neural Analysis
                    </h3>
                    <p style="color: rgba(255, 255, 255, 0.7); font-size: 0.9rem;">
                        Our AI evaluates 50+ factors to match exercises to your unique physiology and goals.
                    </p>
                </div>
                
                <div style="background: rgba(255, 90, 60, 0.05); padding: 1.5rem; border-radius: var(--radius); border: 1px solid rgba(255, 90, 60, 0.1);">
                    <h3 style="color: var(--primary-color); margin-bottom: 0.5rem; display: flex; align-items: center; gap: 0.5rem;">
                        <i class="fas fa-dumbbell"></i> Progressive Loading
                    </h3>
                    <p style="color: rgba(255, 255, 255, 0.7); font-size: 0.9rem;">
                        The system automatically adjusts intensity based on your progress and feedback.
                    </p>
                </div>
                
                <div style="background: rgba(255, 193, 7, 0.05); padding: 1.5rem; border-radius: var(--radius); border: 1px solid rgba(255, 193, 7, 0.1);">
                    <h3 style="color: var(--warning-color); margin-bottom: 0.5rem; display: flex; align-items: center; gap: 0.5rem;">
                        <i class="fas fa-sync-alt"></i> Adaptive Updates
                    </h3>
                    <p style="color: rgba(255, 255, 255, 0.7); font-size: 0.9rem;">
                        Your plan evolves as you do, with weekly optimizations for maximum results.
                    </p>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.getElementById('workoutForm').addEventListener('submit', function(e) {
            const btn = document.getElementById('submitBtn');
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
        });
    </script>
</body>
</html>