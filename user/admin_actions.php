<?php
session_start();
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors', 0);
header('Content-Type: application/json');

require 'connection.php';

$current_user_id = $_SESSION['user_id'] ?? 0;
$action = $_POST['action'] ?? '';
$target_user_id = intval($_POST['user_id'] ?? 0);
$room_id = intval($_POST['room_id'] ?? 0);

// Basic validation
if (!$current_user_id || !$target_user_id || !$room_id || !in_array($action, ['kick', 'ban'])) {
    echo json_encode(["status" => "error", "message" => "Invalid data"]);
    exit;
}

// Prevent admin from kicking/banning themselves
if ($current_user_id === $target_user_id) {
    echo json_encode(["status" => "error", "message" => "You cannot perform this action on yourself"]);
    exit;
}

// Check if current user is admin of this room
$sql = "SELECT role FROM room_members WHERE room_id = ? AND user_id = ? AND is_active = 0";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $room_id, $current_user_id);
$stmt->execute();
$result = $stmt->get_result();
$admin_check = $result->fetch_assoc();

if (!$admin_check || $admin_check['role'] !== 'Admin') {
    echo json_encode(["status" => "error", "message" => "Access denied. Admin privileges required."]);
    exit;
}

// Check if target user exists and is not an admin
$sql = "SELECT role FROM room_members WHERE room_id = ? AND user_id = ? AND is_active = 0";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $room_id, $target_user_id);
$stmt->execute();
$result = $stmt->get_result();
$target_check = $result->fetch_assoc();

if (!$target_check) {
    echo json_encode(["status" => "error", "message" => "Target user not found"]);
    exit;
}

if ($target_check['role'] === 'Admin') {
    echo json_encode(["status" => "error", "message" => "Cannot perform action on other admins"]);
    exit;
}

if ($action === 'kick') {
    $sql = "UPDATE room_members SET is_active = 1, last_seen = NOW() WHERE room_id = ? AND user_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $room_id, $target_user_id);

    if ($stmt->execute()) {
        echo json_encode([
            "status" => "success",
            "action" => "kick",
            "user_id" => $target_user_id,
            "message" => "User kicked successfully"
        ]);
    } else {
        echo json_encode(["status" => "error", "message" => "Failed to kick user"]);
    }

} elseif ($action === 'ban') {
    $sql = "UPDATE room_members SET is_active = 1, is_banned = 1, last_seen = NOW() WHERE room_id = ? AND user_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $room_id, $target_user_id);

    if ($stmt->execute()) {
        // Also add to banned_users table for tracking
        $sql2 = "INSERT INTO banned_users (room_id, user_id, banned_by, banned_at)
                 VALUES (?, ?, ?, NOW())
                 ON DUPLICATE KEY UPDATE banned_at = NOW(), banned_by = ?";
        $stmt2 = $conn->prepare($sql2);
        $stmt2->bind_param("iiii", $room_id, $target_user_id, $current_user_id, $current_user_id);
        $stmt2->execute();

        echo json_encode([
            "status" => "success",
            "action" => "ban",
            "user_id" => $target_user_id,
            "message" => "User banned successfully"
        ]);
    } else {
        echo json_encode(["status" => "error", "message" => "Failed to ban user"]);
    }
}
?>
