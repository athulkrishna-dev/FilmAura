<?php
session_start();
require 'C:\xampp\htdocs\FilmAura\connection.php';
header('Content-Type: application/json');

$action = $_POST['action'] ?? '';
$movie_id = intval($_POST['movie_id'] ?? 0);

if (!$movie_id) {
    echo json_encode(['success' => false, 'message' => 'Movie ID missing']);
    exit;
}

// === UPDATE MOVIE DETAILS ===
if ($action === 'update_movie') {
    $title         = trim($_POST['title']);
    $release_year  = intval($_POST['release_year']);
    $runtime       = intval($_POST['runtime']);
    $rating        = floatval($_POST['rating']);
    $director      = trim($_POST['director']); 
    $writer        = trim($_POST['writer']);
    $trailer_link  = trim($_POST['trailer_link']);
    $status        = trim($_POST['status']);
    $description   = trim($_POST['description']);

    $sql = "UPDATE movies SET 
                title=?, release_year=?, runtime=?, rating=?, 
                director=?, writer=?, trailer_link=?, status=?, description=?
            WHERE movie_id=?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param(
        "siidsssssi", 
        $title, $release_year, $runtime, $rating,
        $director, $writer, $trailer_link, $status, $description, $movie_id
    );

    echo json_encode([
        'success' => $stmt->execute(),
        'message' => $stmt->execute() ? 'Movie updated successfully!' : 'Failed to update movie.'
    ]);
    exit;
}

// === POSTER UPLOAD ===
if ($action === 'update_poster' && isset($_FILES['poster'])) {

    // REAL FILE SYSTEM PATH (required for move_uploaded_file)
    $realPath = "C:/xampp/htdocs/FilmAura/uploads/posters/";

    // DB path (backslashes as you want)
    $dbPathPrefix = "\\FilmAura\\uploads\\posters\\";

    // Create folder if missing
    if (!is_dir($realPath)) mkdir($realPath, 0777, true);

    // Validate file
    $extension = strtolower(pathinfo($_FILES['poster']['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg','jpeg','png','webp'];

    if (!in_array($extension, $allowed)) {
        echo json_encode(['success' => false, 'message' => 'Invalid file type.']);
        exit;
    }

    // Generate filename
    $filename = uniqid("poster_") . "." . $extension;

    // Full real file path
    $fullFilePath = $realPath . $filename;

    // Save file
    if (!move_uploaded_file($_FILES['poster']['tmp_name'], $fullFilePath)) {
        echo json_encode(['success' => false, 'message' => 'Upload failed.']);
        exit;
    }

    // Path stored in DB (BACKSLASH format as you required)
    $finalDbPath = $dbPathPrefix . $filename;

    // Update DB
    $stmt = $conn->prepare("UPDATE movies SET poster=? WHERE movie_id=?");
    $stmt->bind_param("si", $finalDbPath, $movie_id);
    $stmt->execute();

    echo json_encode([
        'success'   => true,
        'message'   => 'Poster updated!',
        'newPoster' => $finalDbPath
    ]);
    exit;
}


// === ADD GENRE ===
if ($action === 'add_genre') {
    $genre_id = intval($_POST['genre_id']);
    $stmt = $conn->prepare("INSERT IGNORE INTO genre_movie (movie_id, genre_id) VALUES (?, ?)");
    $stmt->bind_param("ii", $movie_id, $genre_id);
    echo json_encode(['success' => $stmt->execute(), 'message' => $stmt->execute() ? 'Genre added!' : 'Failed to add genre.']);
    exit;
}

// === REMOVE GENRE ===
if ($action === 'remove_genre') {
    $genre_id = intval($_POST['genre_id']);
    $stmt = $conn->prepare("DELETE FROM genre_movie WHERE movie_id=? AND genre_id=?");
    $stmt->bind_param("ii", $movie_id, $genre_id);
    echo json_encode(['success' => $stmt->execute(), 'message' => $stmt->execute() ? 'Genre removed!' : 'Failed to remove genre.']);
    exit;
}

// === ADD ACTOR ===
if ($action === 'add_actor') {
    $actor_id = intval($_POST['actor_id']);
    $stmt = $conn->prepare("INSERT IGNORE INTO movie_actors (movie_id, actor_id) VALUES (?, ?)");
    $stmt->bind_param("ii", $movie_id, $actor_id);
    echo json_encode(['success' => $stmt->execute(), 'message' => $stmt->execute() ? 'Actor added!' : 'Failed to add actor.']);
    exit;
}

// === REMOVE ACTOR ===
if ($action === 'remove_actor') {
    $actor_id = intval($_POST['actor_id']);
    $stmt = $conn->prepare("DELETE FROM movie_actors WHERE movie_id=? AND actor_id=?");
    $stmt->bind_param("ii", $movie_id, $actor_id);
    echo json_encode(['success' => $stmt->execute(), 'message' => $stmt->execute() ? 'Actor removed!' : 'Failed to remove actor.']);
    exit;
}

// === DELETE MOVIE ===
if ($action === 'delete_movie') {
    $conn->query("DELETE FROM genre_movie WHERE movie_id=$movie_id");
    $conn->query("DELETE FROM movie_actors WHERE movie_id=$movie_id");
    $stmt = $conn->prepare("DELETE FROM movies WHERE movie_id=?");
    $stmt->bind_param("i", $movie_id);

    echo json_encode([
        'success' => $stmt->execute(),
        'message' => $stmt->execute() ? 'Movie deleted. Redirecting...' : 'Failed to delete movie.',
        'redirect' => $stmt->execute() ? 'manage_movies.php' : null
    ]);
    exit;
}

// === FALLBACK ===
echo json_encode(['success' => false, 'message' => 'Invalid action']);
exit;
