<?php
session_start();
require 'connection.php'; // Your DB connection
// Make sure user is logged in
if (!isset($_SESSION['user_id'])) {
    echo "Not logged in";
    exit;
}

$user_id = $_SESSION['user_id'];
$movie_id = intval($_POST['movie_id']);
// Check if already added
$stmt = $conn->prepare("SELECT id FROM watch_later WHERE user_id = ? AND movie_id = ?");
$stmt->bind_param("ii", $user_id, $movie_id);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows > 0) {
    // If exists → remove
    $stmt = $conn->prepare("DELETE FROM watch_later WHERE user_id = ? AND movie_id = ?");
    $stmt->bind_param("ii", $user_id, $movie_id);
    $stmt->execute();
    echo "Removed from Watch Later";
} else {
    // If not exists → add
    $stmt = $conn->prepare("INSERT INTO watch_later (user_id, movie_id) VALUES (?, ?)");
    $stmt->bind_param("ii", $user_id, $movie_id);
    $stmt->execute();
    echo "Added to Watch Later";
}
?>
