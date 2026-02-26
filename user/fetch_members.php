<?php
session_start();
header('Content-Type: application/json');
require 'connection.php';

$room_id = intval($_GET['room_id'] ?? 0);
$current_user_id = $_SESSION['user_id'] ?? 0;

if (!$room_id) {
    echo json_encode([]);
    exit;
}

// Fetch all active members
$sql = "SELECT rm.member_id, rm.user_id, u.username, rm.role, rm.is_active, rm.is_banned, rm.joined_at, rm.last_seen
        FROM room_members rm
        JOIN users u ON rm.user_id = u.user_id
        WHERE rm.room_id = ? AND rm.is_active = 0
        ORDER BY CASE WHEN rm.role='Admin' THEN 0 ELSE 1 END, u.username ASC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $room_id);
$stmt->execute();
$result = $stmt->get_result();

$members = [];
$current_user_is_admin = false;

while ($row = $result->fetch_assoc()) {
    $row['is_admin'] = ($row['role'] === 'Admin') ? 1 : 0;
    $members[] = $row;

    if ($row['user_id'] == $current_user_id && $row['role'] === 'Admin') {
        $current_user_is_admin = true;
    }
}

echo json_encode([
    'members' => $members,
    'current_user_is_admin' => $current_user_is_admin
]);
