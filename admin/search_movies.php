<?php
include 'C:\xampp\htdocs\FilmAura\user\connection.php';

$query = isset($_POST['query']) ? $_POST['query'] : '';
$query = "%$query%";

// Search movies and fetch genres
$sql = "
    SELECT m.movie_id, m.title, m.poster, m.release_year, m.rating,
           GROUP_CONCAT(g.name SEPARATOR ', ') AS genres
    FROM movies m
    LEFT JOIN genre_movie gm ON m.movie_id = gm.movie_id
    LEFT JOIN genres g ON gm.genre_id = g.genre_id
    WHERE m.title LIKE ?
    GROUP BY m.movie_id
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $query);
$stmt->execute();
$result = $stmt->get_result();

while ($movie = $result->fetch_assoc()) {
    echo '<tr>
        <td>
            <div class="title-box">
                <img src="' . htmlspecialchars($movie['poster']) . '" class="title-box-img" />
                <span>' . htmlspecialchars($movie['title']) . '</span>
            </div>
        </td>
        <td>' . htmlspecialchars($movie['genres']) . '</td>
        <td>' . htmlspecialchars($movie['release_year']) . '</td>
        <td><i class="bi bi-star-fill" style="color: var(--main-color);"></i> ' . number_format($movie['rating'], 1) . '</td>
        <td class="text-center">
    <!-- Dropdown -->
    <div class="dropdown">
    <button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="dropdown" aria-expanded="false">
      <i class="bi bi-three-dots" style="color: black;"></i>
    </button>
    <ul class="dropdown-menu dropdown-menu-end" >
    <li><a href="view_movie.php?id=' . $movie['movie_id'] . '" class="action-btn d-flex align-items-center justify-content-left p-2" style="color: black;">
              <i class="bi bi-eye me-2" style="color: black;"></i>View
            </a>
    <li>
      <a href="delete_movie.php?id=' . $movie['movie_id'] . '" class="action-btn d-flex align-items-center justify-content-left p-2" style="background-color: red; color: white;" onclick="return confirm(\'Are you sure you want to delete this movie?\');">
              <i class="bi bi-trash"></i> <span>Delete</span>
            </a>
    </li>
    </ul>
    </div>
  </td>
    </tr>';
}
?>

