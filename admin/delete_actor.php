<?php
require '../connection.php';

if (!isset($_GET['id'])) {
    die("ID missing.");
}

$actorId = intval($_GET['id']);

// Check if actor linked to movies
$linked = $conn->query("SELECT * FROM movie_actors WHERE actor_id = $actorId");

if ($linked->num_rows > 0) {
    echo "<script>alert('Cannot delete. Actor is linked to movies.'); window.location='manage_actors.php';</script>";
    exit;
}

// Delete actor
$conn->query("DELETE FROM actors WHERE actor_id = $actorId");

echo "<script>alert('Actor deleted.'); window.location='manage_actors.php';</script>";
exit;
