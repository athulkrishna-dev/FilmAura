<?php
require 'C:\xampp\htdocs\FilmAura\user\connection.php';
require 'header.php';
include 'header_html.php';
$user_id = $_SESSION['user_id'];
$movie_id = $_GET['id'];
$stmt = $stmt = $conn->prepare("SELECT title,poster,release_year,description,rating,trailer_link,runtime,director,writer FROM movies WHERE movie_id = ?");
$stmt->bind_param("i", $movie_id);
$stmt->execute();
$stmt->bind_result($title, $poster, $release_year, $description, $rating, $trailer_link, $runtime, $director, $writer);
$stmt->fetch();
$stmt->close();

//fetch genres for the movie
$sql = "
    SELECT g.genre_id, g.name
    FROM genres g
    INNER JOIN genre_movie gm ON g.genre_id = gm.genre_id
    WHERE gm.movie_id = ?
";

$stmt = $conn->prepare($sql);

// Check if prepare succeeded
if (!$stmt) {
    die("Prepare failed: " . $conn->error);
}

$stmt->bind_param("i", $movie_id);
$stmt->execute();
$result = $stmt->get_result();

$genres = [];
while ($row = $result->fetch_assoc()) {
    $genres[] = $row;
}

$stmt->close();

// Insert or update
$sql = "INSERT INTO recently_viewed (user_id, movie_id) 
        VALUES (?, ?)
        ON DUPLICATE KEY UPDATE watched_at = CURRENT_TIMESTAMP";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $user_id, $movie_id);
$stmt->execute();

// Delete old if >20
$sql = "DELETE FROM recently_viewed
        WHERE user_id = ?
        AND id NOT IN (
            SELECT id FROM (
                SELECT id 
                FROM recently_viewed
                WHERE user_id = ? 
                ORDER BY watched_at DESC 
                LIMIT 20
            ) AS t
        )";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $user_id, $user_id);
$stmt->execute();

//actors
$actors = [];
$sql = "SELECT a.actor_id, a.name, a.profile_pic
        FROM movie_actors ma
        INNER JOIN actors a ON ma.actor_id = a.actor_id
        WHERE ma.movie_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $movie_id);
$stmt->execute();
$stmt->bind_result($act_id, $act_name, $act_profile);

while ($stmt->fetch()) {
    $actors[] = [
        'actor_id' => $act_id,
        'name' => $act_name,
        'profile_pic' => $act_profile
    ];
}
$stmt->close();


//you might also like
$recommended = [];

if (!empty($genres)) {
    // Get genre IDs as comma-separated integers
    $genre_ids = array_column($genres, 'genre_id');
    $in = implode(',', array_map('intval', $genre_ids));

    // Fetch random 4 movies in these genres excluding current movie
    $sql = "
        SELECT m.movie_id, m.title, m.poster, m.rating
        FROM movies m
        INNER JOIN genre_movie gm ON m.movie_id = gm.movie_id
        WHERE gm.genre_id IN ($in) AND m.movie_id != ?
        GROUP BY m.movie_id
        ORDER BY RAND()
        LIMIT 4
    ";

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        die("Prepare failed: " . $conn->error);
    }

    $stmt->bind_param("i", $movie_id);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $recommended[] = $row;
    }

    $stmt->close();
}


//reviews
$reviews = [];

$sql = "SELECT u.username, r.rating, r.review, r.review_date,u.profile_pic
        FROM ratings r
        INNER JOIN users u ON r.reviewer_id = u.user_id
        WHERE r.movie_id = ?
        ORDER BY r.review_date DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $movie_id);


if ($stmt === false) {
    die("Prepare failed: (" . $conn->errno . ") " . $conn->error);
}

$stmt->execute();
$stmt->bind_result($reviewer_name, $rating, $review_text, $review_date, $profile_pic);

while ($stmt->fetch()) {
    $reviews[] = [
        'reviewer_name' => $reviewer_name,
        'rating' => $rating,
        'review_text' => $review_text,
        'review_date' => $review_date,
        'profile_pic' => $profile_pic
    ];
}
$stmt->close();

$stmt = $conn->prepare("SELECT COUNT(*) AS review_count, ROUND(AVG(rating), 1) AS average_rating FROM ratings WHERE movie_id = ?;
");
$stmt->bind_param("i", $movie_id);
$stmt->execute();
$stmt->bind_result($review_count, $average_rating);
$stmt->fetch();
$stmt->close();

// Fetch count of each rating
$stmt = $conn->prepare("
    SELECT rating, COUNT(*) as count 
    FROM ratings 
    WHERE movie_id = ?
    GROUP BY rating
");
$stmt->bind_param("i", $movie_id);
$stmt->execute();
$result = $stmt->get_result();

$counts = [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0];
$total = 0;

while ($row = $result->fetch_assoc()) {
    $rating = $row['rating'];
    $counts[$rating] = $row['count'];
    $total += $row['count'];
}

// Calculate percentages
$percentages = [];
foreach ($counts as $star => $count) {
    $percentages[$star] = $total > 0 ? round(($count / $total) * 100) : 0;
}

$is_watchlisted = false;
$watchlist_stmt = $conn->prepare("SELECT id FROM watch_later WHERE user_id = ? AND movie_id = ?");
$watchlist_stmt->bind_param("ii", $user_id, $movie_id);
$watchlist_stmt->execute();
$watchlist_result = $watchlist_stmt->get_result();
$is_watchlisted = $watchlist_result->num_rows > 0;
$watchlist_stmt->close();

$is_favorite = false;
$fav_stmt = $conn->prepare("SELECT id FROM favorites WHERE user_id = ? AND movie_id = ?");
$fav_stmt->bind_param("ii", $user_id, $movie_id);
$fav_stmt->execute();
$fav_result = $fav_stmt->get_result();
$is_favorite = $fav_result->num_rows > 0;
$fav_stmt->close();
?>



<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>movie details</title>


    <link rel="shortcut icon" href="logo filmaura.png" type="image/x-icon">
    <!-- bootstrap icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css" />
    <!-- bootsrap css -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.6/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-4Q6Gf2aSP4eDXB8Miphtr37CMZZQ5oXLH2yaXMJ2w8e2ZtHTl7GptT4jmndRuHDT" crossorigin="anonymous">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Metamorphous&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="\FilmAura\user\styles.css">
    <!-- <link rel="stylesheet" href="movie_details.css"> -->
    <link rel="stylesheet" href="stylesuser.css">
    <style>
        .Poster {
            width: 100%;
            height: 30rem;
            border-radius: 1rem;
        }

        .trailer {
            width: 100%;
            height: 100%;
        }

        .trailer #myvideo {
            width: 100%;
            height: 100%;
            border-radius: 1rem;
        }

        .card {
            background-color: var(--section-color);
            color: var(--text-xolor);
        }

        .heading {
            background-color: var(--container-color);
            color: var(--dark-color);
        }

        .userimg {
            object-fit: cover;
        }

        .star-rating input {
            display: none;
        }

        .star-rating i:active {
            color: gold;
        }

        .star-rating {
            display: flex;
            gap: 10px;
            cursor: pointer;
            font-size: 25px;
        }

        .star-rating .star {
            color: gray;
        }

        .star-rating .selected {
            color: gold;
        }

        .action-btn {
            background: var(--main-color);
            color: var(--dark-color);
            display: flex;
            justify-content: center;
            width: 10rem;
            font-weight: 500;
            padding: 5px;
            border-radius: 10px;
            gap: 5px;
        }

        .action-btn:hover {
            background: var(--hover-color);
            transition: 0.3s ease;
        }
    </style>
</head>

<body>
    <section class="col-10 body">
        <!-- Movie Details Section -->
        <div class="container py-5">
            <div class="row align-items-start g-4">

                <!-- Movie Info -->
                <div class="col-lg-12 ps-5">
                    <h1 class="display-5 fw-bold"><?= $title ?></h1>
                    <p class="text-secondary">Cinematic Journes Awaits</p>

                    <!-- Ratings & Meta -->
                    <div class="d-flex flex-wrap gap-3 mb-3">
                        <div class="d-flex align-items-center">
                            <i class="bi bi-star-fill text-warning me-1"></i>
                            <span><?php $average_rating ?></span>
                            <span class=" ms-1">(<?= $review_count ?> reviews)</span>
                        </div>
                        <div class="d-flex align-items-center">
                            <i class="bi bi-clock me-1"></i>
                            <span><?= (intdiv($runtime, 60) ? intdiv($runtime, 60) . "h " : "") . ($runtime % 60) . "m" ?></span>
                        </div>
                        <div class="d-flex align-items-center">
                            <i class="bi bi-calendar me-1"></i>
                            <span><?= $release_year ?></span>
                        </div>
                    </div>

                    <!-- Tags -->
                    <div class="mb-3">
                        <?php foreach ($genres as $genre): ?>
                            <span class="badge bg-secondary me-1"><?= htmlspecialchars($genre['name']) ?></span>
                        <?php endforeach ?>
                    </div>

                    <!-- Action Buttons -->
                    <div class="d-flex flex-wrap gap-2">
                        <form action="" method="post">
                            <div class="actions">
                                <a href="#" class="action-btn <?= $is_watchlisted ? 'watchlisted' : '' ?>" id="watchlist-btn" data-movie-id="<?= $movie_id ?>" data-is-watchlisted="<?= $is_watchlisted ? 'true' : 'false' ?>">
                                    <i class="bi bi-bookmark<?= $is_watchlisted ? '-fill' : '' ?>" id="watchlist-icon"></i>
                                    <span id="watchlist-text"><?= $is_watchlisted ? 'In Watchlist' : 'Watchlist' ?></span>
                                </a>
                                <a href="#" class="action-btn <?= $is_favorite ? 'favorited' : '' ?>" id="favorite-btn" data-movie-id="<?= $movie_id ?>" data-is-favorite="<?= $is_favorite ? 'true' : 'false' ?>">
                                    <i class="bi bi-heart<?= $is_favorite ? '-fill' : '' ?>" id="heart-icon"></i>
                                    <span id="favorite-text"><?= $is_favorite ? 'Favorited' : 'Favorite' ?></span>
                                </a>
                                <a href="#" class="action-btn" id="share-btn" data-movie-id="<?= $movie_id ?>" data-movie-title="<?= htmlspecialchars($title) ?>">
                                    <i class="bi bi-share"></i>
                                    <span>Share</span>
                                </a>
                            </div>
                        </form>
                        
                    </div>
                </div>

                <!-- Poster Image -->
                <div class="col-md-3 col-lg-4">
                    <img src="<?= htmlspecialchars($poster) ?>" alt="Movie Poster" class="img-fluid shadow Poster">
                </div>

                <!-- Trailer Video -->
                <div class="col-md-3 col-lg-8">
                    <div class="ratio ratio-16x9 shadow trailer">

                        <iframe id="myvideo"
                            src="<?= htmlspecialchars($trailer_link) ?>autoplay=1&mute=1&controls=1&loop=1&modestbranding=1&rel=0"
                            frameborder="0" allow="autoplay; encrypted-media" allowfullscreen>
                        </iframe>
                    </div>
                </div>

            </div>
        </div>

        <div class="container my-4">
            <div class="row g-4">

                <!-- Left Column -->
                <div class="col-lg-8">

                    <!-- Plot Summary -->
                    <div class="card mb-4 ">
                        <div class="d-flex justify-content-between align-items-center mb-4 heading">
                            <h2 class="fw-bold">Plot Summary</h2>
                        </div>
                        <div class="card-body">
                            <p><?= $description ?></p>
                        </div>
                    </div>

                    <!-- Cast -->
                    <div class="card">
                        <!-- heading -->
                        <div class="d-flex justify-content-between align-items-center mb-4 heading">
                            <h2 class="fw-bold">Cast</h2>
                        </div>
                        <div class="card-body">
                            <div class="row text-center g-4">
                                <?php foreach ($actors as $actor): ?>
                                    <!-- Cast Member -->
                                    <div class="col-6 col-md-3">
                                        <a href="actor.php?id=<?= htmlspecialchars($actor['actor_id']) ?>" class="text-decoration-none text-dark">
                                            <div class="card h-100 border-0 castcard">
                                                <img src="<?= htmlspecialchars($actor['profile_pic']) ?>" class="img-fluid  mb-2 cast" alt="Actor">
                                                <div class="card-body text-center text-white p-2">
                                                    <p class="mb-0"><?= htmlspecialchars($actor['name']) ?></p>
                                                </div>
                                            </div>
                                        </a>
                                        
                                    </div>
                                <?php endforeach; ?>
                                
                            </div>
                        </div>
                    </div>

                    <!-- Write a Review Section -->
                    <div class="card my-5">
                        <div class="d-flex justify-content-between align-items-center mb-4 heading">
                            <h2 class="fw-bold">Write a Review</h2>
                        </div>
                        <div class="card-body">
                            <form id="reviewForm" method="post">
                                <!-- Rating -->
                                <div class="mb-3">
                                    <label class="form-label">Your Rating:</label>
                                    <div class="d-flex align-items-center">
                                        <div class="star-rating" id="rating-stars">
                                            <input type="radio" id="star1" name="rating" value="1"><i class="bi bi-star-fill star" data-value="1"></i></input>
                                            <input type="radio" id="star2" name="rating" value="2"><i class="bi bi-star-fill star" data-value="2"></i></input>
                                            <input type="radio" id="star3" name="rating" value="3"><i class="bi bi-star-fill star" data-value="3"></i></input>
                                            <input type="radio" id="star4" name="rating" value="4"><i class="bi bi-star-fill star" data-value="4"></i></input>
                                            <input type="radio" id="star5" name="rating" value="5"><i class="bi bi-star-fill star" data-value="5"></i></input>
                                        </div>
                                    </div>
                                </div>

                                <!-- Review Text -->
                                <div class="mb-3">
                                    <label for="reviewText" class="form-label">Your Review:</label>
                                    <textarea name="review_text" class="form-control " id="reviewText" rows="4" placeholder="Write your thoughts about the movie..."></textarea>
                                </div>

                                <!-- Submit Button -->
                                <button type="submit" class="btn button">
                                    <i class="bi bi-send"></i> Submit Review
                                </button>
                                <button type="button" class="btn btn-outline-light cancel-btn">Cancel</button>
                                <input type="hidden" name="movie_id" value="<?= $movie_id ?>">
                                <div id="form-message"></div>
                            </form>
                        </div>
                    </div>
                    <!-- Heading -->
                    <div class="d-flex justify-content-between align-items-center mb-4 heading">
                        <h2 class="fw-bold">Recent Reviews (<?= $review_count ?>)</h2>
                    </div>

                    <!-- Reviews Grid -->
                    <div class="row g-4">
                        <?php foreach ($reviews as $review): ?>
                            <!-- Review Card 1 -->
                            <div class="col-lg-6">

                                <div class="card h-100 shadow-sm reviewcard">

                                    <div class="card-body">
                                        <div class="d-flex align-items-center mb-3">
                                            <img src="<?= $review['profile_pic'] ?>" alt="User" class="rounded-circle me-3 userimg" width="50" height="50">
                                            <h5 class="mb-0 text-secondary"><?= $review['reviewer_name'] ?></h5>
                                        </div>

                                        
                                        <p class="mb-2 "><i class="bi bi-star-half me-1" style="color: orange;"></i> Rating: <?= $review['rating'] ?> / 5</p>

                                        <p class="review-text">
                                            <?= $review['review_text'] ?>
                                        </p>

                                    
                                    </div>
                                </div>

                            </div>
                        <?php endforeach; ?>
                    </div>



                </div>

                <!-- Right Sidebar -->
                <div class="col-lg-4">

                    <!-- Movie Details -->
                    <div class="card  mb-4">
                        <!-- Heading -->
                        <div class="d-flex justify-content-between align-items-center mb-4 heading">
                            <h2 class="fw-bold">Movie Details</h2>
                        </div>
                        <div class="card-body">
                            <h6 class="fw-bold">Director:</h6>
                            <p><?= $director ?></p>

                            <h6 class="fw-bold">Writer:</h6>
                            <p><?= $writer ?></p>

                            <h6 class="fw-bold">Release Year:</h6>
                            <p><?= $release_year ?></p>

                            <h6 class="fw-bold">Runtime:</h6>
                            <p><?= (intdiv($runtime, 60) ? intdiv($runtime, 60) . "h " : "") . ($runtime % 60) . "m" ?></p>
                        </div>
                    </div>

                    <!-- Rating Breakdown -->
                    <div class="card">
                        <!-- Heading -->
                        <div class="d-flex justify-content-between align-items-center mb-4 heading">
                            <h2 class="fw-bold">Movie Details</h2>
                        </div>
                        <?php for ($i = 5; $i >= 1; $i--): ?>
                            <div class="card-body">
                                <div class="d-flex align-items-center mb-2">
                                    <span class="me-2"><?= $i ?> <i class="bi bi-star-fill"></i></span>
                                    <div class="progress flex-grow-1 me-2" style="height: 8px;">
                                        <div class="progress-bar bg-warning" style="width:  <?= $percentages[$i] ?>%; background-color: var(--main-color);"></div>
                                    </div>
                                    <span><?= $counts[$i] ?></span>
                                </div>
                            </div>
                        <?php endfor; ?>
                    </div>

                    <!-- Similar movies -->
                    <!-- Movie Grid -->

                    <div class="row g-2">
                        <!-- heading -->
                        <div class="d-flex justify-content-between align-items-center mt-5 heading">
                            <h2 class="fw-bold">More to explore</h2>
                        </div>
                        <?php foreach ($recommended as $movie): ?>
                            <!-- <div class="col-6 col-sm-6 col-md-4 col-lg-2 mb-4"> -->
                            <div class="col-6 col-sm-6 col-md-4 col-lg-6 mb-4">
                                <div class="movie-card position-relative overflow-hidden rounded shadow-sm">
                                    

                                    <!-- Clickable Poster & Info -->
                                    <a href="movie_details.php?id=<?= $movie['movie_id'] ?>" class="text-decoration-none">
                                        <img src="<?= $movie['poster'] ?>" alt="<?= $movie['title'] ?>" class="w-100 h-100 object-fit-cover">
                                        <div class="movie-card-text position-absolute bottom-0 start-0 w-100 text-white p-2">
                                            <h5 class="mb-0 fw-bold"><?= $movie['title'] ?></h5>
                                            <small class="text-light"></small>
                                            <p class="mb-2"><i class="bi bi-star-half me-1"></i><?= $movie['rating'] ?> / 5</p>
                                        </div>
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                </div>
            </div>
        </div>


    </section>



    <script>
        console.log('Script loading...');

        // Wait for DOM to be fully loaded
        document.addEventListener('DOMContentLoaded', function() {
            console.log('DOM loaded');

            // Initialize button states
            const favoriteBtn = document.getElementById('favorite-btn');
            const watchlistBtn = document.getElementById('watchlist-btn');

            if (favoriteBtn) {
                const isFavorite = favoriteBtn.getAttribute('data-is-favorite') === 'true';
                console.log('Favorite status:', isFavorite);
                if (isFavorite) {
                    favoriteBtn.classList.add('favorited');
                }
            }

            if (watchlistBtn) {
                const isWatchlisted = watchlistBtn.getAttribute('data-is-watchlisted') === 'true';
                console.log('Watchlist status:', isWatchlisted);
                if (isWatchlisted) {
                    watchlistBtn.classList.add('watchlisted');
                }
            }
        });

        // Review form submission
        const reviewForm = document.getElementById('reviewForm');
        if (reviewForm) {
            reviewForm.addEventListener('submit', function(e) {
                e.preventDefault();
                console.log('Review form submitted');

                const form = this;
                const formData = new FormData(form);
                const messageDiv = document.getElementById('form-message');

                // Show submitting message
                messageDiv.textContent = 'Submitting...';
                messageDiv.style.color = 'blue';

                const xhr = new XMLHttpRequest();
                xhr.open('POST', 'submit_review.php', true);

                xhr.onload = function() {
                    try {
                        const response = JSON.parse(xhr.responseText);

                        if (xhr.status === 200 && response.status === "success") {
                            messageDiv.textContent = '✅ ' + response.message;
                            messageDiv.style.color = 'green';

                            form.reset();
                            updateStarSelection(0);

                            const reviewsContainer = document.querySelector('.grid-item.review');
                            if (reviewsContainer && response.html) {
                                reviewsContainer.insertAdjacentHTML('afterbegin', response.html);
                            }
                        } else if (xhr.status === 403 && response.status === "rejected") {
                            messageDiv.textContent = '❌ ' + response.message;
                            messageDiv.style.color = 'red';
                        } else {
                            messageDiv.textContent = '❌ Failed: ' + (response.message || 'Unexpected error.');
                            messageDiv.style.color = 'red';
                        }
                    } catch (e) {
                        messageDiv.textContent = '❌ Invalid response from server.';
                        messageDiv.style.color = 'red';
                        console.error('Response parse error:', e, xhr.responseText);
                    }
                };

                xhr.onerror = function() {
                    console.error("XHR network error");
                    messageDiv.textContent = '❌ Network error while submitting review.';
                    messageDiv.style.color = 'red';
                };

                // 🔑 SEND REQUEST
                xhr.send(formData);
            });
        }

        // Cancel button
        const cancelBtn = document.querySelector('.cancel-btn');
        if (cancelBtn) {
            cancelBtn.addEventListener('click', function() {
                const reviewForm = document.getElementById('reviewForm');
                const messageDiv = document.getElementById('form-message');
                if (reviewForm) reviewForm.reset();
                if (messageDiv) messageDiv.textContent = '';
                updateStarSelection(0);
            });
        }

        // Handle star selection
        const stars = document.querySelectorAll('.star-rating .star');
        stars.forEach(star => {
            star.addEventListener('click', () => {
                const ratingValue = parseInt(star.getAttribute('data-value'));
                const radioBtn = document.querySelector(`input[name="rating"][value="${ratingValue}"]`);
                if (radioBtn) radioBtn.checked = true;
                updateStarSelection(ratingValue);
            });
            // Optional: Handle hover effect
            star.addEventListener('mouseenter', () => {
                const hoverValue = parseInt(star.getAttribute('data-value'));
                updateStarSelection(hoverValue);
            });

            // Optional: Reset to selected value on mouse leave
            star.addEventListener('mouseleave', () => {
                const selected = document.querySelector('input[name="rating"]:checked');
                updateStarSelection(selected ? parseInt(selected.value) : 0);
            });
        });

        function updateStarSelection(rating) {
            stars.forEach(star => {
                const starValue = parseInt(star.getAttribute('data-value'));
                if (starValue <= rating) {
                    star.classList.add('selected');
                } else {
                    star.classList.remove('selected');
                }
            });
        }

        // WATCHLIST BUTTON
        const watchlistBtn = document.getElementById('watchlist-btn');
        if (watchlistBtn) {
            watchlistBtn.addEventListener('click', function(e) {
                e.preventDefault();
                console.log('Watchlist button clicked');

                const btn = this;
                const movieId = btn.getAttribute('data-movie-id');
                const watchlistIcon = document.getElementById('watchlist-icon');
                const watchlistText = document.getElementById('watchlist-text');

                console.log('Movie ID:', movieId);

                // Disable button temporarily
                btn.style.pointerEvents = 'none';
                btn.style.opacity = '0.7';

                const xhr = new XMLHttpRequest();
                xhr.open('POST', 'add_to_watchlist.php', true);
                xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');

                xhr.onload = function() {
                    console.log('Watchlist response:', xhr.responseText);

                    // Re-enable button
                    btn.style.pointerEvents = 'auto';
                    btn.style.opacity = '1';

                    if (xhr.status === 200) {
                        const response = xhr.responseText.trim();

                        if (response === 'added') {
                            // Movie added to watchlist
                            if (watchlistIcon) watchlistIcon.className = 'bi bi-bookmark-fill';
                            if (watchlistText) watchlistText.textContent = 'In Watchlist';
                            btn.classList.add('watchlisted');
                            btn.setAttribute('data-is-watchlisted', 'true');
                            showMessage('Added to watchlist!', 'success');

                        } else if (response === 'removed') {
                            // Movie removed from watchlist
                            if (watchlistIcon) watchlistIcon.className = 'bi bi-bookmark';
                            if (watchlistText) watchlistText.textContent = 'Watchlist';
                            btn.classList.remove('watchlisted');
                            btn.setAttribute('data-is-watchlisted', 'false');
                            showMessage('Removed from watchlist!', 'info');

                        } else {
                            console.error('Unexpected response:', response);
                            showMessage('Error updating watchlist: ' + response, 'error');
                        }
                    } else {
                        console.error('HTTP Error:', xhr.status);
                        showMessage('Failed to update watchlist', 'error');
                    }
                };

                xhr.onerror = function() {
                    console.error('Network error');
                    btn.style.pointerEvents = 'auto';
                    btn.style.opacity = '1';
                    showMessage('Network error occurred', 'error');
                };

                xhr.send('movie_id=' + encodeURIComponent(movieId));
            });
        }

        // FAVORITE BUTTON
        const favoriteBtn = document.getElementById('favorite-btn');
        if (favoriteBtn) {
            favoriteBtn.addEventListener('click', function(e) {
                e.preventDefault();
                console.log('Favorite button clicked');

                const btn = this;
                const movieId = btn.getAttribute('data-movie-id');
                const heartIcon = document.getElementById('heart-icon');
                const favoriteText = document.getElementById('favorite-text');

                console.log('Movie ID:', movieId);

                // Disable button temporarily
                btn.style.pointerEvents = 'none';
                btn.style.opacity = '0.7';

                const xhr = new XMLHttpRequest();
                xhr.open('POST', 'add_to_favorites.php', true);
                xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');

                xhr.onload = function() {
                    console.log('Favorite response:', xhr.responseText);

                    // Re-enable button
                    btn.style.pointerEvents = 'auto';
                    btn.style.opacity = '1';

                    if (xhr.status === 200) {
                        const response = xhr.responseText.trim();

                        if (response === 'added') {
                            // Movie added to favorites
                            if (heartIcon) heartIcon.className = 'bi bi-heart-fill';
                            if (favoriteText) favoriteText.textContent = 'Favorited';
                            btn.classList.add('favorited');
                            btn.setAttribute('data-is-favorite', 'true');
                            showMessage('Added to favorites!', 'success');

                        } else if (response === 'removed') {
                            // Movie removed from favorites
                            if (heartIcon) heartIcon.className = 'bi bi-heart';
                            if (favoriteText) favoriteText.textContent = 'Favorite';
                            btn.classList.remove('favorited');
                            btn.setAttribute('data-is-favorite', 'false');
                            showMessage('Removed from favorites!', 'info');

                        } else {
                            console.error('Unexpected response:', response);
                            showMessage('Error updating favorites: ' + response, 'error');
                        }
                    } else {
                        console.error('HTTP Error:', xhr.status);
                        showMessage('Failed to update favorites', 'error');
                    }
                };

                xhr.onerror = function() {
                    console.error('Network error');
                    btn.style.pointerEvents = 'auto';
                    btn.style.opacity = '1';
                    showMessage('Network error occurred', 'error');
                };

                xhr.send('movie_id=' + encodeURIComponent(movieId));
            });
        }

        // SHARE BUTTON
        const shareBtn = document.getElementById('share-btn');
        if (shareBtn) {
            shareBtn.addEventListener('click', function(e) {
                e.preventDefault();
                console.log('Share button clicked');

                const btn = this;
                const movieId = btn.getAttribute('data-movie-id');
                const movieTitle = btn.getAttribute('data-movie-title');
                const currentUrl = window.location.href;

                // Create share text
                const shareText = `Check out "${movieTitle}" on FilmAura!\n${currentUrl}`;

                // Try to use Web Share API if available
                if (navigator.share) {
                    navigator.share({
                        title: `${movieTitle} - FilmAura`,
                        text: `Check out "${movieTitle}" on FilmAura!`,
                        url: currentUrl
                    }).then(() => {
                        showMessage('Shared successfully!', 'success');
                        btn.classList.add('shared');
                        setTimeout(() => btn.classList.remove('shared'), 600);
                    }).catch((error) => {
                        console.log('Share failed:', error);
                        // If share fails, fall back to clipboard
                        copyToClipboard(shareText, btn);
                    });
                } else {
                    // Fall back to clipboard copy
                    copyToClipboard(shareText, btn);
                }
            });
        }

        // Copy to clipboard function
        function copyToClipboard(text, btn) {
            if (navigator.clipboard) {
                navigator.clipboard.writeText(text).then(() => {
                    showMessage('Link copied to clipboard!', 'success');
                    btn.classList.add('shared');
                    setTimeout(() => btn.classList.remove('shared'), 600);
                }).catch(() => {
                    fallbackCopyText(text, btn);
                });
            } else {
                fallbackCopyText(text, btn);
            }
        }

        // Fallback copy method for older browsers
        function fallbackCopyText(text, btn) {
            const textArea = document.createElement('textarea');
            textArea.value = text;
            textArea.style.position = 'fixed';
            textArea.style.opacity = '0';
            textArea.style.top = '-9999px';
            document.body.appendChild(textArea);
            textArea.select();
            textArea.setSelectionRange(0, 99999); // For mobile devices

            try {
                const successful = document.execCommand('copy');
                if (successful) {
                    showMessage('Link copied to clipboard!', 'success');
                    btn.classList.add('shared');
                    setTimeout(() => btn.classList.remove('shared'), 600);
                } else {
                    showMessage('Copy failed. Please copy manually: ' + text, 'error');
                }
            } catch (err) {
                console.error('Copy failed:', err);
                showMessage('Unable to copy. Please copy manually: ' + text, 'error');
            }

            document.body.removeChild(textArea);
        }

        // Function to show messages
        function showMessage(message, type) {
            console.log('Showing message:', message, type);

            // Remove any existing messages
            const existingMessages = document.querySelectorAll('.toast-message');
            existingMessages.forEach(msg => msg.remove());

            // Create message element
            const messageEl = document.createElement('div');
            messageEl.className = 'toast-message';
            messageEl.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        padding: 12px 20px;
        border-radius: 5px;
        color: white;
        font-weight: bold;
        z-index: 9999;
        animation: slideIn 0.3s ease;
        max-width: 300px;
        word-wrap: break-word;
    `;

            // Set color based on type
            switch (type) {
                case 'success':
                    messageEl.style.backgroundColor = '#27ae60';
                    break;
                case 'error':
                    messageEl.style.backgroundColor = '#e74c3c';
                    break;
                case 'info':
                    messageEl.style.backgroundColor = '#3498db';
                    break;
                default:
                    messageEl.style.backgroundColor = '#95a5a6';
            }

            messageEl.textContent = message;
            document.body.appendChild(messageEl);

            // Remove after 3 seconds
            setTimeout(() => {
                if (messageEl.parentNode) {
                    messageEl.style.animation = 'slideOut 0.3s ease';
                    setTimeout(() => {
                        if (messageEl.parentNode) {
                            messageEl.remove();
                        }
                    }, 300);
                }
            }, 3000);
        }

        console.log('Script fully loaded');
    </script>

    <footer class="pt-5 pb-4" id="footer">
        <?php include 'footer.php'; ?>
    </footer>

</body>

</html>