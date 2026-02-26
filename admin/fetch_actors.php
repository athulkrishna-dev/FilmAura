<?php
// fetch_actors.php
header('Content-Type: application/json');

require 'C:\xampp\htdocs\FilmAura\connection.php'; // adjust path if needed

$q = isset($_GET['q']) ? trim($_GET['q']) : '';
$response = [];

try {
    if ($q !== '') {
        $stmt = $conn->prepare("SELECT actor_id, name FROM actors WHERE name LIKE CONCAT('%', ?, '%') LIMIT 10");
        if (!$stmt) {
            echo json_encode(["error" => "Prepare failed: " . $conn->error]);
            exit;
        }
        $stmt->bind_param("s", $q);
        $stmt->execute();
        $result = $stmt->get_result();

        while ($row = $result->fetch_assoc()) {
            $response[] = ["id" => $row['actor_id'], "name" => $row['name']];
        }
    }

    echo json_encode($response);
} catch (Throwable $e) {
    echo json_encode(["error" => $e->getMessage()]);
}
