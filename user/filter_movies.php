<?php

include 'C:\xampp\htdocs\FilmAura\user\connection.php';

// --- Read & sanitize inputs ---
$genre_raw = isset($_GET['genre']) ? trim($_GET['genre']) : '';
$year_raw  = isset($_GET['year']) ? trim($_GET['year']) : '';
$rating_raw = isset($_GET['rating']) ? trim($_GET['rating']) : '';
$offset = isset($_GET['offset']) ? (int)$_GET['offset'] : 0;
$limit  = isset($_GET['limit']) ? (int)$_GET['limit'] : 20;

// Safety clamps
if ($offset < 0) $offset = 0;
if ($limit <= 0) $limit = 20;
$limit = min($limit, 100); // prevent excessive load

// --- Normalize genre(s) ---
// Accepts: empty string, "5", or "1,2,3"
$genres = null;
if ($genre_raw !== '') {
    $parts = preg_split('/\s*,\s*/', $genre_raw);
    $ids = [];
    foreach ($parts as $p) {
        if ($p === '') continue;
        if (is_numeric($p)) $ids[] = (int)$p;
    }
    $ids = array_values(array_unique($ids));
    if (count($ids) > 0) $genres = $ids;
}

// --- Normalize year & rating ---
$year = (is_numeric($year_raw) ? (int)$year_raw : null);
if ($year !== null && ($year < 1800 || $year > 2100)) $year = null; // sanity

$rating = (is_numeric($rating_raw) ? (float)$rating_raw : null);

// --- Build SQL dynamically ---
$sql = "SELECT m.movie_id, m.title, m.poster, m.release_year, m.rating,
               GROUP_CONCAT(DISTINCT g.name ORDER BY g.name SEPARATOR ', ') AS genres
        FROM movies m
        LEFT JOIN genre_movie gm ON m.movie_id = gm.movie_id
        LEFT JOIN genres g ON gm.genre_id = g.genre_id";

$conditions = [];
$params = [];
$types = "";

// If genres specified, require movie to have at least one of them
if ($genres !== null) {
    // create placeholders for IN(...)
    $placeholders = implode(',', array_fill(0, count($genres), '?'));
    $conditions[] = "EXISTS (
                        SELECT 1 FROM genre_movie gm2
                        WHERE gm2.movie_id = m.movie_id
                          AND gm2.genre_id IN ($placeholders)
                     )";
    foreach ($genres as $g) {
        $params[] = $g;
        $types .= 'i';
    }
}

if ($year !== null) {
    $conditions[] = "m.release_year = ?";
    $params[] = $year;
    $types .= 'i';
}

if ($rating !== null) {
    $conditions[] = "m.rating >= ?";
    $params[] = $rating;
    $types .= 'd';
}

if (!empty($conditions)) {
    $sql .= " WHERE " . implode(" AND ", $conditions);
}

$sql .= " GROUP BY m.movie_id
          ORDER BY m.movie_id DESC
          LIMIT ? OFFSET ?";

$params[] = $limit;
$types .= 'i';
$params[] = $offset;
$types .= 'i';

// --- Prepare and bind safely ---
$stmt = $conn->prepare($sql);
if (!$stmt) {
    error_log("filter_movies.php prepare failed: " . $conn->error . " | SQL: $sql");
    echo ''; // empty response for discover.php to handle
    exit;
}

// mysqli bind_param requires references
$bind_names = [];
$bind_names[] = $types;
for ($i = 0; $i < count($params); $i++) {
    $bind_names[] = &$params[$i];
}
call_user_func_array([$stmt, 'bind_param'], $bind_names);

if (!$stmt->execute()) {
    error_log("filter_movies.php execute failed: " . $stmt->error);
    echo '';
    exit;
}

$result = $stmt->get_result();
if (!$result) {
    error_log("filter_movies.php get_result failed: " . $stmt->error);
    echo '';
    exit;
}

if ($result->num_rows === 0) {
    // Return empty string when no results (discover.js checks this)
    echo '';
    $stmt->close();
    exit;
}

while ($movie = $result->fetch_assoc()) {
    // Sanitize values for HTML
    $movie_id = (int)$movie['movie_id'];
    $title = htmlspecialchars($movie['title'] ?? 'Untitled', ENT_QUOTES, 'UTF-8');
    $poster = htmlspecialchars($movie['poster'] ?? '', ENT_QUOTES, 'UTF-8');
    $genresText = htmlspecialchars($movie['genres'] ?? 'No Genre', ENT_QUOTES, 'UTF-8');
    $yearText = htmlspecialchars($movie['release_year'] ?? '', ENT_QUOTES, 'UTF-8');
    $ratingText = isset($movie['rating']) && $movie['rating'] > 0 ? number_format((float)$movie['rating'], 1) : '';
    $ratings_count = isset($movie['ratings_count']) ? (int)$movie['ratings_count'] : 0;
    $poster = !empty($movie['poster']) ? htmlspecialchars($movie['poster'], ENT_QUOTES, 'UTF-8') : 'uploads\posters\defaultposter.jpg';

    echo '<div class="col-md-3 col-6">';
    echo '<a href="movie_details.php?id=' . $movie_id . '">';
    echo '  <div class="card card-movie">';
    echo '    <img src="' . $poster . '" class="card-img-top" alt="Movie Poster">';
    echo '    <div class="card-body">';
    echo '      <h5 class="card-title text-secondary">' . $title . '</h5>';
    echo '      <p class="card-text small text-secondary">' . $yearText;

    if ($ratingText !== '') {
        echo ' · <i class="bi bi-star-fill text-warning"></i> ' . $ratingText . ' (' . $ratings_count . ' Ratings)';
    }

    echo '      </p>';
    echo '    </div>';
    echo '  </div>';
    echo '</a>';
    echo '</div>';
}




$stmt->close();
