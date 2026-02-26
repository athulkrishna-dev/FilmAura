<?php
require 'connection.php'; // Your DB connection

$movie_id = 2;
if ($movie_id <= 0) {
    die("Invalid movie ID");
}



// Display
if (!empty($genres)) {
    echo "<ul>";
    foreach ($genres as $genre) {
        echo "<li>" . htmlspecialchars($genre['name']) . "</li>";
    }
    echo "</ul>";
} else {
    echo "<p>No genres found for this movie.</p>";
}
?>
