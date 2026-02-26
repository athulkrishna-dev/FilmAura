<?php
session_start();
require 'connection.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['available' => false, 'error' => 'Not logged in']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['username'])) {
    $username = trim($_POST['username']);
    $current_user_id = $_SESSION['user_id'];
    
    if (strlen($username) < 3) {
        echo json_encode(['available' => false, 'message' => 'Username too short']);
        exit;
    }
    
    $stmt = $conn->prepare("SELECT user_id FROM users WHERE username = ? AND user_id != ?");
    $stmt->bind_param("si", $username, $current_user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    echo json_encode(['available' => $result->num_rows === 0]);
    $stmt->close();
} else {
    echo json_encode(['available' => false, 'error' => 'Invalid request']);
}
?>