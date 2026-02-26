<?php
session_start();
require __DIR__ . '/../user/connection.php';

header('Content-Type: application/json');

$input = json_decode(file_get_contents("php://input"), true);

if (!isset($input['rating_id'])) {
    echo json_encode(['success' => false, 'message' => 'Review ID missing']);
    exit;
}

$rating_id = (int)$input['rating_id'];

//  If it's admin, delete directly without restricting reviewer_id
$stmt = $conn->prepare("DELETE FROM ratings WHERE rating_id = ?");
if (!$stmt) {
    echo json_encode(['success' => false, 'message' => 'Prepare failed: ' . $conn->error]);
    exit;
}

$stmt->bind_param("i", $rating_id);

if ($stmt->execute()) {
    if ($stmt->affected_rows > 0) {
        echo json_encode(['success' => true, 'message' => 'Review deleted successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Review not found']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to delete review']);
}

$stmt->close();
$conn->close();
exit;
