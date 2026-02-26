<?php
require 'C:\xampp\htdocs\FilmAura\connection.php';

header('Content-Type: application/json');

// Get room_id from POST
$data = json_decode(file_get_contents("php://input"), true);
$room_id = $data['room_id'] ?? null;

if (!$room_id) {
    echo json_encode(['success' => false, 'message' => 'Room ID missing']);
    exit;
}

//  delete all members from room_members
$deleteMembers = $conn->prepare("DELETE FROM room_members WHERE room_id = ?");
$deleteMembers->bind_param("i", $room_id);
$deleteMembers->execute();
$deleteMembers->close();

// Then delete the room itself
$deleteRoom = $conn->prepare("DELETE FROM community_rooms WHERE room_id = ?");
$deleteRoom->bind_param("i", $room_id);

if ($deleteRoom->execute()) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => 'Database error']);
}

$deleteRoom->close();
$conn->close();
?>
