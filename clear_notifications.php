<?php
session_start();
include 'config.php';

$conn->query("DELETE FROM notifications WHERE user_id = {$_SESSION['user_id']}");
header("Location: notifications.php");
exit();
?>