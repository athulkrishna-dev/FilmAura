<?php
session_start();
require __DIR__ . '/../user/connection.php';

header('Content-Type: application/json');

$input = json_decode(file_get_contents("php://input"), true);

if (!isset($input['cluster_id'])) {
    echo json_encode(['success' => false, 'message' => 'CLUSTER ID MISSING']);
    exit;
}

$cluster_id = (int)$input['cluster_id'];


$stmt = $conn->prepare("DELETE FROM clusters WHERE cluster_id = ?");
if (!$stmt) {
    echo json_encode(['success' => false, 'message' => 'Prepare failed: ' . $conn->error]);
    exit;
}

$stmt->bind_param("i", $cluster_id);

if ($stmt->execute()) {
    if ($stmt->affected_rows > 0) {
        echo json_encode(['success' => true, 'message' => 'Cluster deleted successfully']);
    } 
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to delete cluster']);
}

$stmt->close();
$conn->close();
exit;
