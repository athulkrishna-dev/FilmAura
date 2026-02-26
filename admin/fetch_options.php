<?php
// fetch_options.php
require 'C:\xampp\htdocs\FilmAura\connection.php';
header('Content-Type: application/json');

$type = $_GET['type'] ?? '';

if ($type === 'genres') {
    $res = $conn->query("SELECT genre_id, name FROM genres ORDER BY name ASC");
    $genres = [];
    while ($row = $res->fetch_assoc()) $genres[] = $row;
    echo json_encode($genres);
    exit;
}

if ($type === 'movies') {
    $search = $_GET['q'] ?? '';
    $res = $conn->query("SELECT movie_id, title FROM movies WHERE title LIKE '%".$conn->real_escape_string($search)."%' ORDER BY title ASC LIMIT 10");
    $movies = [];
    while ($row = $res->fetch_assoc()) $movies[] = $row;
    echo json_encode($movies);
    exit;
}
?>
