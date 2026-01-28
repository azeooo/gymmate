<?php
session_start();
include 'config.php';

if (!isset($_SESSION['instructor_id'])) {
    header("Location: instructor_login.php");
    exit();
}

if (isset($_POST['update_progress'])) {
    $session_id = $_POST['session_id'];
    
    // Fetch the session to get the current progress
    $query = $conn->prepare("SELECT completed_sessions, total_sessions FROM student_sessions WHERE session_id = ?");
    $query->bind_param("i", $session_id);
    $query->execute();
    $result = $query->get_result();
    
    if ($result->num_rows === 1) {
        $session = $result->fetch_assoc();
        
        // Check if there are sessions left to complete
        if ($session['completed_sessions'] < $session['total_sessions']) {
            // Increment the completed_sessions by 1
            $new_completed_sessions = $session['completed_sessions'] + 1;
            $update_query = $conn->prepare("UPDATE student_sessions SET completed_sessions = ? WHERE session_id = ?");
            $update_query->bind_param("ii", $new_completed_sessions, $session_id);
            $update_query->execute();

            header("Location: instructor_sessions.php?success=Session updated!");
        } else {
            echo "Session already completed!";
        }
    } else {
        echo "Session not found!";
    }
}

$conn->close();
?>
