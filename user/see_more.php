<?php
include 'C:\xampp\htdocs\FilmAura\user\connection.php';
include 'C:\xampp\htdocs\FilmAura\user\filter_movies.php'
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Filtered Movies</title>
    <link rel="stylesheet" href="adminpanel.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css"/>
</head>
<body>
    <section class="movies container">
        <div class="heading">
            <h2 class="heading-title">All Filtered Movies</h2>
        </div>

        <div class="movies-content">
            <?php if ($result && $result->num_rows > 0): ?>
                <?php while ($movie = $result->fetch_assoc()): ?>
                    <div class="movie-box">
                        <img src="<?= htmlspecialchars($movie['poster']) ?>" class="movie-box-img" alt="<?= htmlspecialchars($movie['title']) ?>">
                        <div class="box-text">
                            <button class="watchlater"><i class="bi bi-bookmark"></i></button>
                            <h2 class="movie-title"><?= htmlspecialchars($movie['title']) ?></h2>
                            <span class="movie-type"><?= htmlspecialchars($movie['genre']) ?></span>
                            <a href="#" class="watch-btn play-btn"><i class="bi bi-play-btn-fill"></i></a>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p style="text-align:center; font-weight:bold;">No movies found matching your filters.</p>
            <?php endif; ?>
        </div>
    </section>
</body>
</html>
