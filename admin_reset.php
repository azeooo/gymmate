<?php
session_start();
include 'config.php';

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// ADMIN AUTHENTICATION
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

// PASSWORD RESET HANDLING
$success = '';
$error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['reset_user_id'])) {
    $user_id = intval($_POST['reset_user_id']);
    $temp_password = "TempPass" . rand(100, 999);
    $hashed_password = password_hash($temp_password, PASSWORD_DEFAULT);

    $stmt = $conn->prepare("UPDATE users SET password = ?, reset_token = NULL, reset_token_expires = NULL WHERE user_id = ?");
    $stmt->bind_param("si", $hashed_password, $user_id);

    if ($stmt->execute()) {
        $success = "Password reset for User ID $user_id. Temporary password: <strong>$temp_password</strong>";
    } else {
        $error = "Database error: " . $conn->error;
    }
    $stmt->close();
}

// FETCH PENDING REQUESTS WITH DEBUGGING
echo "<!-- Current time: " . date('Y-m-d H:i:s') . " -->\n";

$query = "SELECT user_id, email, name, reset_token_expires 
          FROM users 
          WHERE reset_token IS NOT NULL 
          AND reset_token_expires > NOW()
          ORDER BY reset_token_expires ASC";

error_log("Admin Reset Query: " . $query);
$requests = $conn->query($query);

if (!$requests) {
    $error = "Query failed: " . $conn->error;
    error_log($error);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Password Reset | GymMate</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .expiry-warning { color: #dc3545; font-weight: bold; }
        .debug-info { font-size: 0.8rem; color: #6c757d; }
    </style>
</head>
<body>
    <div class="container py-5">
        <div class="card shadow">
            <div class="card-header bg-primary text-white">
                <h3 class="mb-0"><i class="fas fa-user-shield me-2"></i>Admin Password Reset</h3>
                <div class="debug-info">
                    <?php 
                    echo "DB Time: " . $conn->query("SELECT NOW() AS time")->fetch_assoc()['time']; 
                    ?>
                </div>
            </div>
            <div class="card-body">

                <!-- Success/Error Alerts -->
                <?php if ($success): ?>
                    <div class="alert alert-success"><?= $success ?></div>
                <?php endif; ?>
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?= $error ?></div>
                <?php endif; ?>

                <!-- Pending Requests Table -->
                <h4 class="mb-4"><i class="fas fa-clock me-2"></i>Pending Requests</h4>
                
                <?php if ($requests && $requests->num_rows > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th>User ID</th>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Expires In</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($row = $requests->fetch_assoc()): ?>
                                    <tr>
                                        <td><?= $row['user_id'] ?></td>
                                        <td><?= htmlspecialchars($row['name']) ?></td>
                                        <td><?= htmlspecialchars($row['email']) ?></td>
                                        <td class="<?= (strtotime($row['reset_token_expires']) - time() < 3600) ? 'expiry-warning' : '' ?>">
                                            <?= formatExpiryTime($row['reset_token_expires']) ?>
                                        </td>
                                        <td>
                                            <form method="POST">
                                                <input type="hidden" name="reset_user_id" value="<?= $row['user_id'] ?>">
                                                <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Reset password for <?= htmlspecialchars($row['email']) ?>?')">
                                                    <i class="fas fa-sync-alt me-1"></i> Reset
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info">
                        No pending password reset requests.
                        <?php if ($requests): ?>
                            <!-- Show query info if no results -->
                            <div class="debug-info mt-2">
                                Query executed successfully but returned no results.<br>
                                Current time: <?= date('Y-m-d H:i:s') ?><br>
                                Checking for tokens expiring after: <?= date('Y-m-d H:i:s') ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <a href="admin_dashboard.php" class="btn btn-secondary mt-3">
                    <i class="fas fa-arrow-left me-1"></i> Back to Dashboard
                </a>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php
function formatExpiryTime($expiry) {
    $now = new DateTime();
    $expiry_time = new DateTime($expiry);
    $interval = $now->diff($expiry_time);

    if ($interval->invert) {
        return "Expired";
    } else {
        return $interval->format('%h hours %i minutes');
    }
}
?>