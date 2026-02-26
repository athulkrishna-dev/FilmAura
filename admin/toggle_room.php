<?php
require 'C:\xampp\htdocs\FilmAura\connection.php';
header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);
$action = $data['action'] ?? '';
$room_id = isset($data['room_id']) ? (int)$data['room_id'] : 0;

if (!in_array($action, ['open','close'], true) || !$room_id) {
    echo json_encode(['success'=>false,'message'=>'Invalid request']); exit;
}

// TODO: Permission check

$flag = ($action === 'close') ? 1 : 0;
$sql = "UPDATE community_rooms SET is_closed = ? WHERE room_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $flag, $room_id);
$ok = $stmt->execute();
echo json_encode(['success'=>$ok]);