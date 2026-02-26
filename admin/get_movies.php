<?php 
//get_movies.php
include 'C:\xampp\htdocs\FilmAura\user\connection.php';

$offset = isset($_GET['offset']) ? (int)$_GET['offset'] : 0;
$limit = 20;

// Join movies with genres
$sql = "
    SELECT m.movie_id, m.title, m.poster, m.release_year, m.rating,
           GROUP_CONCAT(g.name SEPARATOR ', ') AS genres
    FROM movies m
    LEFT JOIN genre_movie gm ON m.movie_id = gm.movie_id
    LEFT JOIN genres g ON gm.genre_id = g.genre_id
    GROUP BY m.movie_id
    LIMIT $limit OFFSET $offset
";

$result = $conn->query($sql);

while ($movie = $result->fetch_assoc()): 
?>
<tr id="movie-row-<?= $movie['movie_id'] ?>">
  <td>
    <div class="title-box">
      <img src="<?= htmlspecialchars($movie['poster']) ?>" class="title-box-img" />
      <span><?= htmlspecialchars($movie['title']) ?></span>
    </div>
  </td>
  <td><?= htmlspecialchars($movie['genres']) ?></td>
  <td><?= htmlspecialchars($movie['release_year']) ?></td>
  <td><i class="bi bi-star-fill" style="color: var(--main-color);"></i> <?= number_format($movie['rating'], 1) ?></td>
  <td class="text-center">
    <!-- Dropdown -->
    <div class="dropdown">
    <button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="dropdown" aria-expanded="false">
      <i class="bi bi-three-dots" style="color: black;"></i>
    </button>
    <ul class="dropdown-menu dropdown-menu-end" >
    <li><button class="dropdown-item" onclick="window.location.href='view_movie.php?id=<?= $movie['movie_id'] ?>'">
      <i class="bi bi-eye me-2" style="color: black;"></i>View
      </button>
    <li>
      <button class="dropdown-item " onclick="deleteMovie(<?= $movie['movie_id'] ?>)" style="background-color: red; color: white;">
      <i class="bi bi-trash me-2" ></i>Delete
      </button>
    </li>
    </ul>
    </div>
  </td>
</tr>
<?php endwhile; ?>
