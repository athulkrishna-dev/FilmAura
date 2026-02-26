<?php
require 'C:\xampp\htdocs\FilmAura\user\connection.php';
session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo 'error';
    exit;
}

$user_id = $_SESSION['user_id'];// Replace with $_SESSION['user_id'] when ready
$movie_id = $_POST['movie_id'] ?? null;

if (!$movie_id) {
    echo 'error';
    exit;
}

try {
    // Check if already in watch_later (your table name)
    $check_stmt = $conn->prepare("SELECT id FROM watch_later WHERE user_id = ? AND movie_id = ?");
    $check_stmt->bind_param("ii", $user_id, $movie_id);
    $check_stmt->execute();
    $result = $check_stmt->get_result();
    
    if ($result->num_rows > 0) {
        // Remove from watchlist
        $delete_stmt = $conn->prepare("DELETE FROM watch_later WHERE user_id = ? AND movie_id = ?");
        $delete_stmt->bind_param("ii", $user_id, $movie_id);
        
        if ($delete_stmt->execute()) {
            echo 'removed';
        } else {
            echo 'error';
        }
        $delete_stmt->close();
    } else {
        // Add to watchlist
        $insert_stmt = $conn->prepare("INSERT INTO watch_later (user_id, movie_id) VALUES (?, ?)");
        $insert_stmt->bind_param("ii", $user_id, $movie_id);
        
        if ($insert_stmt->execute()) {
            echo 'added';
        } else {
            echo 'error';
        }
        $insert_stmt->close();
    }
    
    $check_stmt->close();
} catch (Exception $e) {
    echo 'error';
}

$conn->close();
?>
