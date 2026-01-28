<?php
session_start();
include 'config.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

// Handle delete action
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $conn->query("DELETE FROM users WHERE user_id = $id");
    header("Location: manage_users.php");
    exit();
}

// Fetch all users
$users = $conn->query("SELECT user_id, name, email, role, profile_pic FROM users ORDER BY created_at DESC");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Manage Users</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/admin_dashboard.css">
</head>
<style>
   
    .role-badge {
        padding: 4px 12px;
        border-radius: 15px;
        font-size: 0.85em;
        font-weight: 500;
    }

    .role-badge.student {
        background-color: rgba(0, 212, 255, 0.1);
        color: #00d4ff;
    }

    .role-badge.staff {
        background-color: rgba(255, 193, 7, 0.1);
        color: #ffc107;
    }

    .role-badge.admin {
        background-color: rgba(220, 53, 69, 0.1);
        color: #dc3545;
    }

    /* Consistent Table Styles */
    table th {
        padding: 15px;
        font-size: 0.95em;
    }

    table td {
        padding: 12px 15px;
        vertical-align: middle;
    }

    /*  photo holder */
    .photo-holder {
        width: 40px;  
        height: 40px; 
        border-radius: 50%;
        background: #f0f0f0;
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
    }

    .photo-holder img {
        width: 100%;
        height: 100%;
        object-fit: cover; 
    }

    .photo-holder i {
        font-size: 1.2rem;
        color: #666;
    }

</style>
<body>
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
                <li><a href="manage_users.php" class="active"><i class="fas fa-users-cog"></i> Manage Users</a></li>
                <li><a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </div>
    </nav>
    
    <div class="dashboard-container">
        <div class="header">
            <h1><i class="fas fa-users"></i> Manage Users</h1>
            <a href="add_user.php" class="btn-primary">
                <i class="fas fa-plus"></i> Add User
            </a>
        </div>

        <!-- Users List -->
        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Photo</th>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($user = $users->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <div class="photo-holder">
                                        <?php if($user['profile_pic']): ?>
                                            <img src="<?= htmlspecialchars($user['profile_pic']) ?>" alt="User Photo">
                                        <?php else: ?>
                                            <i class="fas fa-user"></i>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>#<?= htmlspecialchars($user['user_id']) ?></td>
                                <td><?= htmlspecialchars($user['name']) ?></td>
                                <td><?= htmlspecialchars($user['email']) ?></td>
                                <td>
                                    <span class="role-badge <?= strtolower($user['role']) ?>">
                                        <?= htmlspecialchars($user['role']) ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="edit_user.php?id=<?= $user['user_id'] ?>" class="btn-edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="?delete=<?= $user['user_id'] ?>" class="btn-danger" 
                                       onclick="return confirm('Delete this user?')">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</body>
</html>