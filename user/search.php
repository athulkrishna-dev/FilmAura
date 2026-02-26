<?php //search.php
require 'connection.php';
if (isset($_POST['query'])) {
    $search = $conn->real_escape_string($_POST['query']);
    $sql = "SELECT movie_id, title, poster FROM movies WHERE title LIKE '%$search%' LIMIT 10";
    $result = $conn->query($sql);
    
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $title = htmlspecialchars($row['title']);
            $poster = htmlspecialchars($row['poster']);
            $movie_id = $row['movie_id'];
            $url = "movie_details.php?id=" . urlencode($movie_id);

            echo "<a href='$url' class='search-result-link'>";
            echo "<div class='search-result-item'>";
            echo "<img src='$poster' alt='$title' class='search-result-poster'>";
            echo "<span class='search-result-title'>$title</span>";
            echo "</div>";
            echo "</a>";
        }
    } else {
        echo "<div class='search-result-item no-results'>No results found.</div>";
    }
}

$conn->close();
?>