<?php
session_start();
header('Content-Type: application/json');

if (!isset($_POST['cluster_id'], $_POST['movie_id'])) {
    echo json_encode(['success' => false, 'message' => 'Missing required data']);
    exit;
}

require 'connection.php';

$cluster_id = intval($_POST['cluster_id']);
$movie_id   = intval($_POST['movie_id']);

try {
    $sql = "DELETE FROM cluster_movies WHERE cluster_id = ? AND movie_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $cluster_id, $movie_id);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Database delete failed']);
    }
    $stmt->close();
    $conn->close();
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
