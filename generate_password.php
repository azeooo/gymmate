<?php
$password = "12345678"; // You can change this to any password
$hashed = password_hash($password, PASSWORD_DEFAULT);
echo "Your hashed password is: " . $hashed;
?>
