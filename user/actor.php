<?php
require 'connection.php';
require 'header.php';
include 'header_html.php';

//get actor is from GET
$actor_id = $_GET['id'];


// Prepare query to fetch actor info and movies
$sql = "
SELECT a.actor_id, a.name AS actor_name, a.bio, a.profile_pic,
       m.movie_id, m.title AS movie_title, m.release_year, m.poster, m.rating,m.trailer_link
FROM actors a
LEFT JOIN movie_actors ma ON a.actor_id = ma.actor_id
LEFT JOIN movies m ON ma.movie_id = m.movie_id
WHERE a.actor_id = ?
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $actor_id);
$stmt->execute();
$result = $stmt->get_result();


// Initialize actor info
$actor_info = [];
$movies = [];

while ($row = $result->fetch_assoc()) {
  if (empty($actor_info)) {
    $actor_info = [
      'actor_id' => $row['actor_id'],
      'name' => $row['actor_name'],
      'bio' => $row['bio'],
      'profile_pic' => $row['profile_pic'],
    ];
  }

  if (!empty($row['movie_id'])) {
    $movies[] = [
      'movie_id' => $row['movie_id'],
      'title' => $row['movie_title'],
      'release_year' => $row['release_year'],
      'poster' => $row['poster'],
      'rating' => $row['rating'],
      'trailer_link' => $row['trailer_link']
    ];
  }
}

// Attach movies to actor info
$actor_info['movies'] = $movies;

$most_relevant_movie = null;

if (!empty($movies)) {
  usort($movies, function ($a, $b) {
    return $b['release_year'] <=> $a['release_year']; // newest first
  });

  $most_relevant_movie = $movies[0];
}

$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Cast</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <link rel="stylesheet" href="\FilmAura\user\styles.css">
  <!-- <link rel="stylesheet" href="movie_details.css"> -->
  <link rel="stylesheet" href="stylesuser.css">
  <style>
    :root {
      --main-color: #F99417;
      --hover-color: #DC7C12;
      --section-color: #1F1F1F;
      --container-color: #FFEAD2;
      --text-color: #FFF4E6;
      --text-color2: #6A6A6A;
      --dark-color: #1A1A1A;
      --body-color: #2D2D2D;
      --watch-btn-hover: #357ABD;
    }

    body {
      background-color: var(--body-color);
    }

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

    .card.card-movie {
      background: var(--section-color);
      color: var(--text-color);
      border: 2px solid var(--dark-color);
      border-radius: 10px;
      overflow: hidden;
    }

    .card.card-movie img {
      height: 450px;
      width: 100%;
      object-fit: cover;
    }

    .card.card-movie:hover {
      transition: 0.3s ease;
      transform: scale(1.02);
    }

    .card-img-top {
      border-bottom: 2px solid var(--dark-color);
    }

    .card-body h5 {
      color: var(--text-color);
      font-size: 1.1rem;
    }

    .card-body p {
      color: var(--text-color2);
      font-size: 0.9rem;
    }

    .watch-btn {
      background-color: var(--main-color);
      color: white;
      border: none;
      padding: 8px 16px;
      border-radius: 6px;
      font-size: 0.9rem;
      font-weight: 500;
      cursor: pointer;
      transition: all 0.3s ease;
      width: 100%;
      margin-top: 8px;
    }

    .watch-btn:hover {
      background-color: var(--hover-color);
      transform: translateY(-1px);
      box-shadow: 0 4px 8px rgba(220, 124, 18, 0.3);
    }
  </style>
</head>

<body>

  <!-- Movie Details Section -->
  <div class="container py-5">
    <div class="row align-items-start g-4">

      <!-- Movie Info -->
      <div class="col-lg-12 ps-3">
        <h1 class="display-5 fw-bold"><?= htmlspecialchars($actor_info['name']) ?></h1>
        <p class="text-light">Actor</p>
      </div>

      <!-- Poster Image -->
      <div class="col-md-3 col-lg-4">
        <img src="<?= htmlspecialchars($actor_info['profile_pic']) ?>" alt="Actor" class="img-fluid shadow Poster">
      </div>

      <!-- Trailer Video -->
      <div class="col-md-3 col-lg-8">
        <div class="ratio ratio-16x9 shadow trailer">
          <iframe id="myvideo"
            src="<?= $most_relevant_movie['trailer_link'] ?>autoplay=1&mute=1&controls=1&loop=1&modestbranding=1&rel=0"
            frameborder="0" allow="autoplay; encrypted-media" allowfullscreen>
          </iframe>

        </div>
      </div>

    </div>
  </div>

  <div class="container my-4">
    <div class="row g-4">

      <!-- Left Column -->
      <div class="col-lg-11">

        <!-- Actor Biography -->
        <div class="card  mb-4">
          <div class="d-flex justify-content-between align-items-center mb-4 heading">
            <h2 class="fw-bold">Actor Biography</h2>
          </div>
          <div class="card-body">
            <p>
              <?= htmlspecialchars($actor_info['bio']) ?>
            </p>
          </div>
        </div>
        <!-- movies -->
        <div class="d-flex align-items-center justify-content-between mb-3">
          <h2 class="h4 mb-0">Filmography</h2>
        </div>
        <div class="row g-4">
          <?php foreach ($movies as $movie): ?>
            <div class="col-md-3">
              <div class="card card-movie">
                <img src="<?= htmlspecialchars($movie['poster']) ?>" class="card-img-top" alt="Movie Poster">
                <div class="card-body">
                  <h5 class="card-title"><?= htmlspecialchars($movie['title']) ?></h5>
                  <p class="card-text"><?= htmlspecialchars($movie['release_year']) ?> </p>
                  <div class="note-area">
                    <button class="watch-btn bi bi-play "
                      onclick="window.location.href='movie_details.php?id=<?= $movie['movie_id'] ?>'">
                      Play Trailer
                    </button>
                  </div>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>

      </div>


    </div>
  </div>

  <footer class="pt-5 pb-4" id="footer">
    <?php include 'footer.php'; ?>
  </footer>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>