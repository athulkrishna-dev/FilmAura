<?php
session_start();
require 'connection.php';
$user_id = $_SESSION['user_id'];
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'User not logged in.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $user_id = $_SESSION['user_id'];
    $action = $_POST['action'];
    
    try {
function clearRecentlyWatched($conn, $user_id) {
    $stmt = $conn->prepare("DELETE FROM recently_viewed WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
}

function clearFavorites($conn, $user_id) {
    $stmt = $conn->prepare("DELETE FROM favorites WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
}

function clearWatchlist($conn, $user_id) {
    $stmt = $conn->prepare("DELETE FROM watch_later WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
}

function deleteAllClusters($conn, $user_id) {
    $stmt = $conn->prepare("DELETE FROM clusters WHERE cluster_creator = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
}

function deleteAllReviews($conn, $user_id) {
    $stmt = $conn->prepare("DELETE FROM ratings WHERE reviewer_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
}

switch ($action) {
    case 'clear_recently_watched':
        clearRecentlyWatched($conn, $user_id);
        echo json_encode(['success' => true, 'message' => 'Recently watched cleared successfully!']);
        break;

    case 'clear_favorites':
        clearFavorites($conn, $user_id);
        echo json_encode(['success' => true, 'message' => 'Favorites cleared successfully!']);
        break;

    case 'clear_watchlist':
        clearWatchlist($conn, $user_id);
        echo json_encode(['success' => true, 'message' => 'Watchlist cleared successfully!']);
        break;

    case 'delete_all_clusters':
        deleteAllClusters($conn, $user_id);
        echo json_encode(['success' => true, 'message' => 'All clusters deleted successfully!']);
        break;

    case 'delete_all_reviews':
        deleteAllReviews($conn, $user_id);
        echo json_encode(['success' => true, 'message' => 'All reviews deleted successfully!']);
        break;

    case 'delete_all_data':
        clearRecentlyWatched($conn, $user_id);
        clearFavorites($conn, $user_id);
        clearWatchlist($conn, $user_id);
        deleteAllClusters($conn, $user_id);
        deleteAllReviews($conn, $user_id);
        echo json_encode(['success' => true, 'message' => 'All user data deleted successfully!']);
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action.']);
}

        
        if (isset($stmt)) {
            $stmt->close();
        }
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'An error occurred: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
}
?>