<?php
require 'connection.php';
require 'header.php';
include 'header_html.php';
//Home movie 
$sql = "SELECT movie_id,poster,title FROM movies WHERE status = 'upcoming' ORDER BY RAND() LIMIT 1";
$stmt = $conn->prepare($sql);

if ($stmt === false) {
    die("Prepare failed: (" . $conn->errno . ") " . $conn->error);
}

$stmt->execute();
$stmt->bind_result($hmovie_id, $hposter, $htitle);
$stmt->fetch();
$stmt->close();

//NewArrivals
$NewArrivals = [];

// Fetch latest movies with all their genres
$sql = "
    SELECT m.movie_id, m.poster, m.title, GROUP_CONCAT(g.name SEPARATOR ', ') AS genres
    FROM movies m
    LEFT JOIN genre_movie gm ON m.movie_id = gm.movie_id
    LEFT JOIN genres g ON gm.genre_id = g.genre_id
    GROUP BY m.movie_id
    ORDER BY m.release_year DESC
    LIMIT 6
";

$stmt = $conn->prepare($sql);
if (!$stmt) {
    die("Prepare failed: (" . $conn->errno . ") " . $conn->error);
}

$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $NewArrivals[] = [
        'movie_id' => $row['movie_id'],
        'poster' => $row['poster'],
        'title' => $row['title'],
        'genres' => $row['genres']  // comma-separated genres
    ];
}

$stmt->close();


//Thriller
$thrillers = [];
$sql = "
    SELECT m.movie_id, m.poster, m.title, GROUP_CONCAT(g.name SEPARATOR ', ') AS genres
    FROM movies m
    INNER JOIN genre_movie gm ON m.movie_id = gm.movie_id
    INNER JOIN genres g ON gm.genre_id = g.genre_id
    WHERE g.name LIKE '%thriller%'
    GROUP BY m.movie_id
    ORDER BY RAND()
    LIMIT 6
";

$stmt = $conn->prepare($sql);
if (!$stmt) {
    die("Prepare failed: (" . $conn->errno . ") " . $conn->error);
}

$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $thrillers[] = [
        'movie_id' => $row['movie_id'],
        'poster' => $row['poster'],
        'title' => $row['title'],
        'genre' => $row['genres']  // multiple genres as comma-separated string
    ];
}

$stmt->close();


//Dramas
$Dramas = [];

// Fetch movies that belong to the "Drama" genre using the new genre tables
$sql = "
    SELECT m.movie_id, m.poster, m.title, GROUP_CONCAT(g.name SEPARATOR ', ') AS genres
    FROM movies m
    INNER JOIN genre_movie gm ON m.movie_id = gm.movie_id
    INNER JOIN genres g ON gm.genre_id = g.genre_id
    WHERE g.name LIKE '%drama%'
    GROUP BY m.movie_id
    ORDER BY RAND()
    LIMIT 6
";

$stmt = $conn->prepare($sql);
if (!$stmt) {
    die("Prepare failed: (" . $conn->errno . ") " . $conn->error);
}

$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $Dramas[] = [
        'movie_id' => $row['movie_id'],
        'poster' => $row['poster'],
        'title' => $row['title'],
        'genre' => $row['genres']  // comma-separated genres
    ];
}

$stmt->close();


//sci-fi
$sci_fis = [];

// Fetch movies that belong to the "Sci-Fi" genre using the new genre tables
$sql = "
    SELECT m.movie_id, m.poster, m.title, GROUP_CONCAT(g.name SEPARATOR ', ') AS genres
    FROM movies m
    INNER JOIN genre_movie gm ON m.movie_id = gm.movie_id
    INNER JOIN genres g ON gm.genre_id = g.genre_id
    WHERE g.name LIKE '%sci fi%'
    GROUP BY m.movie_id
    ORDER BY RAND()
    LIMIT 6
";

$stmt = $conn->prepare($sql);
if (!$stmt) {
    die("Prepare failed: (" . $conn->errno . ") " . $conn->error);
}

$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $sci_fis[] = [
        'movie_id' => $row['movie_id'],
        'poster' => $row['poster'],
        'title' => $row['title'],
        'genre' => $row['genres']  // comma-separated genres
    ];
}

$stmt->close();


//Actor
$actors = [];

$sql = "SELECT actor_id,name,profile_pic FROM actors ORDER BY RAND() LIMIT 8";
$stmt = $conn->prepare($sql);

if ($stmt === false) {
    die("Prepare failed: (" . $conn->errno . ") " . $conn->error);
}

$stmt->execute();
$stmt->bind_result($actor_id, $Name, $profile);

while ($stmt->fetch()) {
    $actors[] = [
        'actor_id' => $actor_id,
        'name' => $Name,
        'profile' => $profile
    ];
}
$stmt->close();

//watchlater
$watchlater = [];

$sql = "SELECT m.movie_id, m.poster, m.title
        FROM movies m
        INNER JOIN watch_later w ON m.movie_id = w.movie_id
        WHERE w.user_id = ?";

$stmt = $conn->prepare($sql);

if ($stmt === false) {
    die("Prepare failed: (" . $conn->errno . ") " . $conn->error);
}
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($movie_id, $poster, $title);

while ($stmt->fetch()) {
    $watchlater[] = [
        'movie_id' => $movie_id,
        'poster'   => $poster,
        'title'    => $title
    ];
}
$stmt->close();
$watchLaterIDs = array_column($watchlater, 'movie_id');

// review
$recent_reviews = [];

$sql = "SELECT r.rating_id, r.review, r.movie_id,r.rating,m.title
        FROM ratings r
        INNER JOIN movies m ON r.movie_id = m.movie_id
        ORDER BY r.review_date DESC LIMIT 4";

$stmt = $conn->prepare($sql);

if ($stmt === false) {
    die("Prepare failed: (" . $conn->errno . ") " . $conn->error);
}
// $stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($rating_id, $review, $movie_id, $rating, $title);

while ($stmt->fetch()) {
    $recent_reviews[] = [
        'rating_id' => $rating_id,
        'review'   => $review,
        'movie_id'    => $movie_id,
        'rating'    => $rating,
        'title'    => $title
    ];
}
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>index</title>

    <link rel="shortcut icon" href="logo filmaura.png" type="image/x-icon">
    <!-- bootstrap icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css" />
    <!-- bootsrap css -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.6/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-4Q6Gf2aSP4eDXB8Miphtr37CMZZQ5oXLH2yaXMJ2w8e2ZtHTl7GptT4jmndRuHDT" crossorigin="anonymous">

    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="stylesuser.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

</head>

<body>
    <div class="row">

        <!-- body -->
        <div class="col-10 container">
            <!-- home -->
            <a href="movie_details.php?id=<?= $hmovie_id ?>">
                <section class="home container" id="home">
                    <!-- home image -->
                    <img src="<?= htmlspecialchars($hposter) ?>" alt="Upcoming" class="home-img">

                    <!-- home txt -->
                    <div class="home-text">
                        <h1 class="home-title"><?= $htitle ?></h1>
                        <p>Releasing 10 April</p>
                        <div class="watch-btn">
                            <i class="bi bi-play-btn-fill"></i>
                            <span>Watch the trailer</span>
                        </div>
                    </div>
                </section>
            </a>

            <!-- NewArrivals section -->
            <section class="movies container" id="new-arrivals">

                <div class="cluster-card">
                    <div class="collage-container">
                        <?php foreach ($NewArrivals as $New): ?>
                            <div class="rhombus">
                                <img src="<?= htmlspecialchars($New['poster']) ?>" alt="Thriller Movie Poster">
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="cluster-text">
                        <h2>New Arrivals</h2>
                        <p>Symmetrically stunning films where time folds in on itself.</p>
                    </div>

                </div>

                <!-- NewArrivals movies  -->
                <div class="movies-content">
                    <!-- movie boxes -->
                    <?php foreach ($NewArrivals as $New): ?>
                        <?php $isWatchLater = in_array($New['movie_id'], $watchLaterIDs); ?>
                        <a href="movie_details.php?id=<?= $New['movie_id'] ?>">
                            <div class="movie-box" data-id="<?= $New['movie_id'] ?>">
                                <img src="<?= htmlspecialchars($New['poster']) ?>" alt="" class="movie-box-img">
                                <div class="box-text">
                                    <button class="watchlater bookmark-btn btn-sm position-absolute top-0 start-0 m-2">
                                        <i class="bi <?= $isWatchLater ? 'bi-bookmark-fill' : 'bi-bookmark' ?>"></i>
                                    </button>
                                    <h2 class="movie-title"><?= htmlspecialchars($New['title']) ?></h2>
                                    <span class="movie-type"><?= htmlspecialchars($New['genres']) ?></span>
                                </div>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            </section>


            <!-- thriller section -->
            <section class="movies container" id="thrillers">

                <div class="cluster-card">
                    <div class="collage-container">
                        <?php foreach ($thrillers as $thriller): ?>
                            <div class="rhombus">
                                <img src="<?= htmlspecialchars($thriller['poster']) ?>" alt="Thriller Movie Poster">
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="cluster-text">
                        <h2>Time-Bending Thrillers</h2>
                        <p>Symmetrically stunning films where time folds in on itself.</p>
                    </div>

                </div>

                <!-- thriller movies  -->
                <div class="movies-content">


                    <?php foreach ($thrillers as $thriller): ?>
                        <?php $isWatchLater = in_array($thriller['movie_id'], $watchLaterIDs); ?>

                        <a href="movie_details.php?id=<?= $thriller['movie_id'] ?>">
                            <div class="movie-box" data-id="<?= $thriller['movie_id'] ?>">
                                <img src="<?= htmlspecialchars($thriller['poster']) ?>" alt="" class="movie-box-img">

                                <div class="box-text">

                                    <button class="watchlater bookmark-btn btn-sm position-absolute top-0 start-0 m-2">
                                        <i class="bi <?= $isWatchLater ? 'bi-bookmark-fill' : 'bi-bookmark' ?>"></i>
                                    </button>

                                    <h2 class="movie-title"><?= htmlspecialchars($thriller['title']) ?></h2>
                                    <span class="movie-type"><?= htmlspecialchars($thriller['genre']) ?></span>
                                </div>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            </section>


            <!-- Drama section -->
            <section class="movies container" id="dramas">

                <div class="cluster-card">
                    <div class="collage-container">
                        <?php foreach ($Dramas as $Drama): ?>
                            <div class="rhombus">
                                <img src="<?= htmlspecialchars($Drama['poster']) ?>" alt="Thriller Movie Poster">
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="cluster-text">
                        <h2>Super Dramas</h2>
                        <p>Symmetrically stunning films where time folds in on itself.</p>
                    </div>

                </div>

                <!-- Drama movies  -->
                <div class="movies-content">
                    <!-- movie boxes -->
                    <?php foreach ($Dramas as $Drama): ?>
                        <?php $isWatchLater = in_array($Drama['movie_id'], $watchLaterIDs); ?>
                        <a href="movie_details.php?id=<?= $Drama['movie_id'] ?>">
                            <div class="movie-box" data-id="<?= $Drama['movie_id'] ?>">
                                <img src="<?= htmlspecialchars($Drama['poster']) ?>" alt="" class="movie-box-img">
                                <div class="box-text">
                                    <!-- Bookmark Icon -->
                                    <button class="watchlater bookmark-btn btn-sm position-absolute top-0 start-0 m-2">
                                        <i class="bi <?= $isWatchLater ? 'bi-bookmark-fill' : 'bi-bookmark' ?>"></i>
                                    </button>
                                    <h2 class="movie-title"><?= htmlspecialchars($Drama['title']) ?></h2>
                                    <span class="movie-type"><?= htmlspecialchars($Drama['genre']) ?></span>
                                </div>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            </section>

            <!-- sci-fis section -->
            <section class="movies container" id="sci-fis">

                <div class="cluster-card">
                    <div class="collage-container">
                        <?php foreach ($sci_fis as $sci_fi): ?>
                            <div class="rhombus">
                                <img src="<?= htmlspecialchars($sci_fi['poster']) ?>" alt="sci-fi Movie Poster">
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="cluster-text">
                        <h2>Time-Bending Sci-fis</h2>
                        <p>Symmetrically stunning films where time folds in on itself.</p>
                    </div>

                </div>
                <!-- Movie Grid -->
                <div class="movies-content">
                    <!-- movie boxes -->
                    <?php foreach ($sci_fis as $sci_fi): ?>
                        <?php $isWatchLater = in_array($sci_fi['movie_id'], $watchLaterIDs); ?>
                        <a href="movie_details.php?id=<?= $sci_fi['movie_id'] ?>">
                            <div class="movie-box" data-id="<?= $sci_fi['movie_id'] ?>">
                                <img src="<?= htmlspecialchars($sci_fi['poster']) ?>" alt="" class="movie-box-img">
                                <div class="box-text">
                                    <!-- Bookmark Icon -->
                                    <button class="watchlater bookmark-btn btn-sm position-absolute top-0 start-0 m-2">
                                        <i class="bi <?= $isWatchLater ? 'bi-bookmark-fill' : 'bi-bookmark' ?>"></i>
                                    </button>
                                    <h2 class="movie-title"><?= htmlspecialchars($sci_fi['title']) ?></h2>
                                    <span class="movie-type"><?= htmlspecialchars($sci_fi['genre']) ?></span>
                                </div>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>


            </section>

            <!-- Cast section -->
            <section class="movies container" id="cast">
                <!-- heading -->
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2 class="fw-bold">Popular Cast</h2>
                </div>

                <div class="row g-6">
                    <?php foreach ($actors as $actor): ?>
                        <div class="col-sm-6 col-md-4 col-lg-3">
                            <a href="actor.php?id=<?= htmlspecialchars($actor['actor_id']) ?>" class="text-decoration-none text-dark">
                                <div class="card h-100 border-0 castcard">
                                    <img src="<?= htmlspecialchars($actor['profile']) ?>" class="cast" alt="">
                                    <div class="card-body text-center text-white p-2">
                                        <h6 class="card-title mb-0"><?= htmlspecialchars($actor['name']) ?></h6>
                                    </div>
                                </div>
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>

            </section>

            <!-- review -->
            <section class="container my-5" id="reviews">
                <!-- Heading -->
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2 class="fw-bold">Recent Reviews</h2>
                </div>

                <!-- Reviews Grid -->
                <div class="row g-4">
                    <?php foreach ($recent_reviews as $review): ?>
                        <!-- Review Card 1 -->
                        <div class="col-lg-6">
                            <div class="card h-100 shadow-sm reviewcard">
                                <div class="card-body">

                                    <p class="mb-1"><i class="bi bi-film me-1"></i> <strong>Movie:</strong> <?= htmlspecialchars($review['title']) ?></p>
                                    <p class="mb-2"><i class="bi bi-star-half me-1"></i> <?= htmlspecialchars($review['rating']) ?> / 5</p>

                                    <p class="text-muted review-text">
                                        <?= htmlspecialchars($review['review']) ?>
                                    </p>

                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>

                </div>
            </section>
        </div>
    </div>






    <script src="index.js"></script>
    <!-- bootstrap js -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.6/dist/js/bootstrap.bundle.min.js" integrity="sha384-j1CDi7MgGQ12Z7Qab0qlWQ/Qqz24Gc6BM0thvEMVjHnfYGF0rmFCozFSxQBxwHKO" crossorigin="anonymous"></script>
    <script>
        $(document).ready(function() {
            $('#search').on('input', function() {
                let query = $(this).val();
                if (query.length > 0) {
                    $.ajax({
                        url: 'search.php',
                        method: 'POST',
                        data: {
                            query: query
                        },
                        success: function(data) {
                            $('#results').html(data).show();
                        }
                    });
                } else {
                    $('#results').hide();
                }
            });

            // Hide dropdown if clicked outside
            $(document).on('click', function(e) {
                if (!$(e.target).closest('#search-container').length) {
                    $('#results').hide();
                }
            });
        });
        document.querySelectorAll('.watchlater').forEach(btn => {
            btn.addEventListener('click', function(event) {
                event.stopPropagation();
                event.preventDefault();

                const movieBox = this.closest('.movie-box');
                const movieId = movieBox.getAttribute('data-id');
                const icon = this.querySelector('i');

                console.log('Watch Later clicked! Movie ID:', movieId);

                // Send AJAX request to PHP
                fetch('watchlater.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded'
                        },
                        body: `movie_id=${movieId}`
                    })
                    .then(response => response.text())
                    .then(data => {
                        console.log(data);

                        // Toggle the bookmark icon
                        icon.classList.toggle('bi-bookmark');
                        icon.classList.toggle('bi-bookmark-fill');
                    })
                    .catch(error => {
                        console.error('Error adding to Watch Later:', error);
                    });
            });
        });
    </script>

    <footer class="" id="footer">
        <?php include 'footer.php'; ?>
    </footer>

</body>

</html>