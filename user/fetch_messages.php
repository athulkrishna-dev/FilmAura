<?php
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors', 0);

header('Content-Type: application/json');
require 'connection.php';

$room_id = intval($_GET['room_id'] ?? 0);
$last_id = intval($_GET['last_id'] ?? 0); // ✅ Get last message ID from JS

$sql = "SELECT m.message_id AS id, m.user_id, m.message, m.created_at, u.username 
        FROM room_messages m
        JOIN users u ON m.user_id = u.user_id
        WHERE m.room_id = ? AND m.message_id > ?
        ORDER BY m.message_id ASC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $room_id, $last_id);
$stmt->execute();
$result = $stmt->get_result();

$messages = [];
while ($row = $result->fetch_assoc()) {
    $messages[] = $row;
}

echo json_encode($messages);
