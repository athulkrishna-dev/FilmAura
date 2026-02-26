<?php
session_start();
include 'connection.php';

header('Content-Type: application/json');

$current_user_id = $_SESSION['user_id'] ?? 0;
$cluster_id = isset($_POST['cluster_id']) ? (int)$_POST['cluster_id'] : 0;

if ($current_user_id <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Not logged in']);
    exit;
}

if ($cluster_id <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid cluster']);
    exit;
}

// Check if user is the creator
$stmt = $conn->prepare("SELECT cluster_creator FROM clusters WHERE cluster_id = ?");
$stmt->bind_param("i", $cluster_id);
$stmt->execute();
$stmt->bind_result($owner);
$stmt->fetch();
$stmt->close();

if ($owner != $current_user_id) {
    echo json_encode(['status' => 'error', 'message' => 'You cannot delete this cluster.']);
    exit;
}


// Delete movies from cluster_movies
$stmt = $conn->prepare("DELETE FROM cluster_movies WHERE cluster_id = ?");
$stmt->bind_param("i", $cluster_id);
$stmt->execute();
$stmt->close();

// Delete cluster saves
$stmt = $conn->prepare("DELETE FROM cluster_saves WHERE cluster_id = ?");
$stmt->bind_param("i", $cluster_id);
$stmt->execute();
$stmt->close();

// Delete cluster itself
$stmt = $conn->prepare("DELETE FROM clusters WHERE cluster_id = ?");
$stmt->bind_param("i", $cluster_id);
$stmt->execute();
$stmt->close();


echo json_encode(['status' => 'ok']);
exit;
?>
