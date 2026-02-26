<?php
require 'connection.php';

if (isset($_POST['query'])) {
    $search = $conn->real_escape_string($_POST['query']);
    $sql = "SELECT movie_id, title, poster, release_year FROM movies WHERE title LIKE '%$search%' LIMIT 10";
    $result = $conn->query($sql);
    
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $title = htmlspecialchars($row['title']);
            $poster = htmlspecialchars($row['poster']);
            $movieId = $row['movie_id'];
            $year = $row['release_year'] ?? 'N/A';

            echo '<div class="search-result-item" data-id="' . $movieId . '" data-year="' . $year . '" data-poster="' . $poster . '">';
            echo '  <div class="d-flex align-items-center">';
            echo '    <img src="' . $poster . '" alt="' . $title . '" style="width: 50px; height: 75px; object-fit: cover; border-radius: 4px; margin-right: 15px;">';
            echo '    <div class="search-result-info">';
            echo '      <div class="search-result-title">' . $title . '</div>';
            echo '      <div class="search-result-details">Year: ' . $year . '</div>';
            echo '    </div>';
            echo '  </div>';
            echo '</div>';
        }
    } else {
        echo '<div class="search-result-item no-hover" style="cursor: default;">';
        echo '  <div class="search-result-info">';
        echo '    <div class="search-result-title" style="color: rgba(255,255,255,0.6);">No results found</div>';
        echo '    <div class="search-result-details">Try a different search term</div>';
        echo '  </div>';
        echo '</div>';
    }
} else {
    echo '<div class="search-result-item no-hover" style="cursor: default;">';
    echo '  <div class="search-result-info">';
    echo '    <div class="search-result-title" style="color: rgba(255,255,255,0.6);">Invalid request</div>';
    echo '  </div>';
    echo '</div>';
}

$conn->close();
?>