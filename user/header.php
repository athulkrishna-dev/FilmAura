<?php //header.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require 'connection.php';
if (!isset($_SESSION['user_id'])) {
    // if user is not logged in, redirect to login page 
    header("Location: login-register.php");
    exit(); 
}
$user_id = $_SESSION['user_id']; 

$stmt = $conn->prepare("SELECT username, profile_pic, created_at FROM users WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($username, $profile_pict, $created_at);
$stmt->fetch();
$stmt->close();

$date = new DateTime($created_at);
$joined_at = $date->format("F Y");

if ($profile_pict == NULL) {
    $profile_pict = $_SESSION['default_profile'] ?? 'images/default.png';
}
?>

