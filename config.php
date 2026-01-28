<?php
$servername = "localhost";
$username = "root";
$password = "Azenurain2003";
$database = "gymmate_db";

$conn = new mysqli($servername, $username, $password, $database);

if ($conn->connect_error){
    die("Connection failed: ". $conn->connect_error);
}
?>