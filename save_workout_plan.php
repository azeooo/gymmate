<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

session_start();
include 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: student_login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$goal  = $_POST['goal'] ?? '';
$level = $_POST['level'] ?? '';

if ($goal && $level) {
    // 1. Check if user already has a plan saved
    $check = $conn->prepare("SELECT COUNT(*) FROM user_workouts WHERE user_id = ?");
    $check->bind_param("i", $user_id);
    $check->execute();
    $check->bind_result($count);
    $check->fetch();
    $check->close();

    if ($count > 0) {
        // Plan already exists, don't save again
        header('Location: student_workout_progress.php?error=already_saved');
        exit();
    }

    // 2. Get the AI-generated plan
    $stmt = $conn->prepare("
        SELECT day, exercise_name, duration, description
        FROM exercise_plans
        WHERE fitness_goal = ? AND fitness_level = ?
    ");
    $stmt->bind_param("ss", $goal, $level);
    $stmt->execute();
    $results = $stmt->get_result();

    // 3. Insert into user_workouts
    while ($row = $results->fetch_assoc()) {
        $insert = $conn->prepare("
            INSERT INTO user_workouts (user_id, day, exercise_name, duration, description)
            VALUES (?, ?, ?, ?, ?)
        ");
        $insert->bind_param("issss", $user_id, $row['day'], $row['exercise_name'], $row['duration'], $row['description']);
        $insert->execute();
        $insert->close();
    }

    $stmt->close();
    header('Location: student_workout_progress.php?saved=1');
    exit();
}
?>
