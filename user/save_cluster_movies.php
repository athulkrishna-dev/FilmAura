<?php
session_start();
header('Content-Type: application/json');

try {
    // Validate request method
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405); // Method Not Allowed
        echo json_encode(['success' => false, 'message' => 'Invalid request method']);
        exit;
    }

    // Validate input
    if (empty($_POST['cluster_id']) || empty($_POST['movies']) || !is_array($_POST['movies'])) {
        http_response_code(400); // Bad Request
        echo json_encode(['success' => false, 'message' => 'Missing required data']);
        exit;
    }

    $cluster_id = intval($_POST['cluster_id']);
    $movies = array_map('intval', $_POST['movies']); // Ensure all are integers

    if ($cluster_id <= 0 || empty($movies)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid cluster ID or no movies provided']);
        exit;
    }

    require 'connection.php';

    $sql = "INSERT INTO cluster_movies (cluster_id, movie_id) VALUES (?, ?)";
    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Database prepare failed: ' . $conn->error]);
        exit;
    }

    $savedCount = 0;
    foreach ($movies as $movie_id) {
        $stmt->bind_param("ii", $cluster_id, $movie_id);
        if ($stmt->execute()) {
            $savedCount++;
        }
    }

    $stmt->close();
    $conn->close();

    echo json_encode([
        'success' => true,
        'message' => "Saved {$savedCount} movies to cluster?",
        'count' => $savedCount
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
