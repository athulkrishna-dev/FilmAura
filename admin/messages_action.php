<?php
require 'C:\xampp\htdocs\FilmAura\connection.php';
header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);
$action = $data['action'] ?? '';
$room_id = isset($data['room_id']) ? (int)$data['room_id'] : 0;

if ($action !== 'clear' || !$room_id) {
    echo json_encode(['success'=>false,'message'=>'Invalid request']); exit;
}

// TODO: Permission check

$sql = "UPDATE room_messages SET is_deleted = 1 WHERE room_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $room_id);
$ok = $stmt->execute();
echo json_encode(['success'=>$ok, 'affected'=>$stmt->affected_rows]);