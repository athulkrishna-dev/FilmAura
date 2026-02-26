<?php
include 'connection.php';

$q = isset($_GET['q']) ? trim($_GET['q']) : "";

if ($q === "") {
    echo json_encode([]);
    exit;
}

$sql = "
    SELECT user_id, username, email, profile_pic
    FROM users
    WHERE (username LIKE ? OR email LIKE ?)
      AND is_deleted = 0
    LIMIT 10
";

$stmt = $conn->prepare($sql);

$search = "%".$q."%";
$stmt->bind_param("ss", $search, $search);
$stmt->execute();

$result = $stmt->get_result();
$users = [];

while ($row = $result->fetch_assoc()) {
    $users[] = $row;
}

echo json_encode($users);
