<?php
session_start();
require __DIR__ . '/../user/connection.php';

header('Content-Type: application/json');

$input = json_decode(file_get_contents("php://input"), true);

if (!isset($input['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'User ID missing']);
    exit;
}

$user_id = (int)$input['user_id'];

$stmt = $conn->prepare("UPDATE users SET is_deleted = 1 WHERE user_id = ?");
if (!$stmt) {
    echo json_encode(['success' => false, 'message' => 'Prepare failed: ' . $conn->error]);
    exit;
}

$stmt->bind_param("i", $user_id);

if ($stmt->execute()) {
    if ($stmt->affected_rows > 0) {
        echo json_encode(['success' => true, 'message' => 'User deleted successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'User not found']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to delete User']);
}

$stmt->close();
$conn->close();
exit;