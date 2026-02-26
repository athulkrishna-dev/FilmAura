<?php
require 'C:\xampp\htdocs\FilmAura\connection.php';
header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);
$action = $data['action'] ?? '';
$member_id = isset($data['member_id']) ? (int)$data['member_id'] : 0;
$room_id   = isset($data['room_id']) ? (int)$data['room_id'] : 0;

if (!$member_id || !$room_id || !in_array($action, ['ban','unban'], true)) {
    echo json_encode(['success'=>false,'message'=>'Invalid request']); exit;
}

// TODO: Permission check (ensure current user is the room owner/admin)

$flag = ($action === 'ban') ? 1 : 0;
$sql = "UPDATE room_members SET is_banned = ? WHERE member_id = ? AND room_id = ?";
$stmt = $conn->prepare($sql);
if (!$stmt) { echo json_encode(['success'=>false,'message'=>$conn->error]); exit; }

$stmt->bind_param("iii", $flag, $member_id, $room_id);
$ok = $stmt->execute();
echo json_encode(['success'=>$ok]);