<?php
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors', 0);

header('Content-Type: application/json');
require 'connection.php';
session_start();

$user_id = $_SESSION['user_id'] ?? 0;
$room_id = intval($_POST['room_id'] ?? 0);
$message = trim($_POST['message'] ?? '');

if (!$user_id || !$room_id || $message === '') {
    echo json_encode(["status" => "error", "message" => "Invalid data"]);
    exit;
}

$sql = "INSERT INTO room_messages (room_id, user_id, message, created_at)
        VALUES (?, ?, ?, NOW())";
$stmt = $conn->prepare($sql);
$stmt->bind_param("iis", $room_id, $user_id, $message);

if ($stmt->execute()) {
    $inserted_id = $stmt->insert_id;

    // Fetch the inserted message with username
    $sql2 = "SELECT m.message_id, m.message, m.created_at, m.user_id, u.username
             FROM room_messages m
             JOIN users u ON m.user_id = u.user_id
             WHERE m.message_id = ?";
    $stmt2 = $conn->prepare($sql2);
    $stmt2->bind_param("i", $inserted_id);
    $stmt2->execute();
    $result = $stmt2->get_result();
    $msg = $result->fetch_assoc();

    echo json_encode([
        "status" => "success",
        "message" => $msg
    ]);
} else {
    echo json_encode(["status" => "error", "message" => "Failed to send message"]);
}
