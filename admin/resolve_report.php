<?php
session_start();
require __DIR__ . '/../user/connection.php';

$input = json_decode(file_get_contents("php://input"), true);

// Validate input
if (!isset($input['report_id'])) {
    echo json_encode(['success' => false, 'message' => 'Report ID missing']);
    exit;
}

$report_id = (int)$input['report_id'];


// Prepare update query
$stmt = $conn->prepare("UPDATE reports SET is_resolved = 1 WHERE report_id = ?");
if (!$stmt) {
    echo json_encode(['success' => false, 'message' => 'Prepare failed: ' . $conn->error]);
    exit;
}

$stmt->bind_param("i", $report_id);

// Execute and respond
if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Report marked as resolved']);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to update report: ' . $stmt->error]);
}

$stmt->close();
$conn->close();
