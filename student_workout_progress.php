<?php
session_start();
include 'config.php';
if (!isset($_SESSION['user_id'])) { header('Location: student_login.php'); exit(); }
$student_id = $_SESSION['user_id'];

// ------------------------------------------------------------------
// 1. Handle POST actions
// ------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['delete_plan'])) {
        if ($conn->query("DELETE FROM user_workouts WHERE user_id = $student_id")) {
            header('Location: student_workout_progress.php?msg=deleted');
        } else {
            header('Location: student_workout_progress.php?err=delete_fail');
        }
        exit();
    }

    if (isset($_POST['save_progress'])) {
        $conn->query("UPDATE user_workouts SET status='pending' WHERE user_id=$student_id");
        if (!empty($_POST['done_ids'])) {
            $ids = array_map('intval', $_POST['done_ids']);
            $placeholders = implode(',', $ids);
            $conn->query("UPDATE user_workouts SET status='done' WHERE id IN ($placeholders) AND user_id=$student_id");
        }
        header('Location: student_workout_progress.php?msg=saved');
        exit();
    }
}

// ------------------------------------------------------------------
// 2. Read GET messages
// ------------------------------------------------------------------
$message = '';
$error   = '';
if (isset($_GET['msg'])) {
    if ($_GET['msg'] === 'saved')   $message = 'Progress updated successfully!';
    if ($_GET['msg'] === 'deleted') $message = 'Your saved workout plan was deleted.';
}
if (isset($_GET['err'])) {
    if ($_GET['err'] === 'delete_fail') $error = 'Failed to delete plan. Please try again.';
}

// ------------------------------------------------------------------
// 3. Fetch current workouts for display
// ------------------------------------------------------------------
$stmt = $conn->prepare("SELECT id, day, exercise_name, duration, description, status FROM user_workouts WHERE user_id=? ORDER BY FIELD(day,'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday')");
$stmt->bind_param('i', $student_id);
$stmt->execute();
$workouts = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>My Workout Progress • GymMate</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
<style>
:root{--primary:#ff5a3c;--accent:#00d4ff;--bg-dark:#1e1e1e;--bg-card:#272727;--text-light:#f8f9fa;--radius:12px}
body{margin:0;font-family:'Segoe UI',Arial,sans-serif;background:#f8f9fa;color:var(--text-light)}
.container{max-width:960px;margin:40px auto;padding:20px}
h1 {
  text-align: center;
  font-size: 3rem;
  font-weight: bold;
  background: linear-gradient(90deg, rgba(255, 90, 60, 1), rgba(0, 123, 255, 1));
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
  transition: all 0.4s ease;
  cursor: pointer;
}
.msg,.err{padding:10px 16px;border-radius:var(--radius);margin-bottom:20px;text-align:center}
.msg{background:var(--accent)}.err{background:#dc3545}
form{background:var(--bg-card);padding:24px;border-radius:var(--radius);box-shadow:0 0 15px rgba(0,212,255,.15)}
.workout-item{display:flex;align-items:center;padding:12px 0;border-bottom:1px solid #444}
.workout-item:last-child{border-bottom:none}
.workout-item label{flex:1;display:flex;align-items:center;gap:12px;font-size:15px}
.workout-item strong{min-width:90px;color:var(--accent)}
.workout-item input[type=checkbox]{width:20px;height:20px;cursor:pointer}
.btn{display:inline-block;padding:10px 24px;border:none;border-radius:var(--radius);font-weight:600;cursor:pointer;transition:background .3s}
.save-btn{background:var(--primary);color:#fff}
.save-btn:hover{background:#e2472f}
.del-btn{background:#dc3545;color:#fff;margin-left:12px}
.del-btn:hover{background:#b72f2f}
.back-btn{background:#ff5a3c;color:#fff;margin-top:20px; text-decoration:none;}
.back-btn:hover{background:#555}
.no-plan{text-align:center;padding:40px;background:var(--bg-card);border-radius:var(--radius)}
</style>
</head>
<body>
<div class="container">
    <h1>My Weekly Workout Progress</h1>

    <?php if($message):?><div class="msg"><i class="fas fa-check-circle me-2"></i><?= $message ?></div><?php endif; ?>
    <?php if($error):?><div class="err"><i class="fas fa-exclamation-triangle me-2"></i><?= $error ?></div><?php endif; ?>

    <?php if(count($workouts)): ?>
        <form method="post">
            <?php foreach($workouts as $w): ?>
                <div class="workout-item">
                    <label>
                        <input type="checkbox" name="done_ids[]" value="<?= $w['id'] ?>" <?= $w['status']==='done'?'checked':'' ?>>
                        <strong><?= htmlspecialchars($w['day']) ?></strong>
                        <span><?= htmlspecialchars($w['exercise_name']) ?> (<?= htmlspecialchars($w['duration']) ?>)</span>
                    </label>
                </div>
            <?php endforeach; ?>
            <button type="submit" name="save_progress" class="btn save-btn"><i class="fas fa-save me-2"></i>Save Progress</button>
            <button type="submit" name="delete_plan" class="btn del-btn" onclick="return confirm('Delete the entire plan?');"><i class="fas fa-trash me-2"></i>Delete Plan</button>
        </form>
    <?php else: ?>
        <div class="no-plan">
            <p><i class="fas fa-info-circle me-2"></i>You haven't saved a workout plan yet.</p>
            <a href="workout_rec.php" style="color:var(--accent);text-decoration:underline;">Generate a plan now →</a>
        </div>
    <?php endif; ?>

    <a href="workout_rec.php" class="btn back-btn"><i class="fas fa-arrow-left me-2"></i>Back to AI Workout Generator</a>
</div>
</body>
</html>