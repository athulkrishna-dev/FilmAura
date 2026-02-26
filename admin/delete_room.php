<?php
session_start();
require __DIR__ . '/../user/connection.php';

$input = json_decode(file_get_contents("php://input"), true);

if (!isset($input['room_id'])) {
    echo json_encode(['success' => false, 'message' => 'Room ID missing']);
    exit;
}

$room_id = (int)$input['room_id'];

$stmt = $conn->prepare("UPDATE community_rooms SET is_closed = 1 WHERE room_id = ?");
if (!$stmt) {
    echo json_encode(['success' => false, 'message' => 'Prepare failed: ' . $conn->error]);
    exit;
}

$stmt->bind_param("i", $room_id);

if ($stmt->execute()) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to delete room: ' . $stmt->error]);
}

$stmt->close();
$conn->close();
