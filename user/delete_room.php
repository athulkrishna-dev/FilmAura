<?php
session_start();
include 'C:\xampp\htdocs\FilmAura\user\connection.php';

$user_id = $_SESSION['user_id'] ?? 0;
$room_id = $_POST['room_id'] ?? 0;

if (!$user_id || !$room_id) {
    echo json_encode(["status" => "error", "message" => "Invalid request"]);
    exit;
}

// Check if user is admin of the room
$stmt = $conn->prepare("SELECT room_admin FROM community_rooms WHERE room_id = ?");
$stmt->bind_param("i", $room_id);
$stmt->execute();
$stmt->bind_result($room_admin);
$stmt->fetch();
$stmt->close();

if ($room_admin != $user_id) {
    echo json_encode(["status" => "error", "message" => "Not authorized"]);
    exit;
}

// Delete room (you may also delete members + messages here if needed)
$conn->query("DELETE FROM community_rooms WHERE room_id = $room_id");
$conn->query("DELETE FROM room_members WHERE room_id = $room_id");
$conn->query("DELETE FROM room_messages WHERE room_id = $room_id");

echo json_encode(["status" => "success"]);
?>
