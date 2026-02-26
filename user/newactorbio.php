<?php
require 'connection.php';
require 'header.php'; 
include 'header_html.php'; 

//get actor is from GET
$actor_id = $_GET['id'];
$nope = "hello";

// Prepare query to fetch actor info and movies
$sql = "
SELECT a.actor_id, a.name AS actor_name, a.bio, a.profile_pic,
       m.movie_id, m.title AS movie_title, m.release_year, m.poster, m.rating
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
            'rating' => $row['rating']
        ];
    }
}

// Attach movies to actor info
$actor_info['movies'] = $movies;

$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Actor Biography</title>
  <!-- Bootstrap CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- bootstrap icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css"/>
  <style>
    .Poster {
      width: 100%;
      height: 30rem;
      border-radius: 1rem;
    }
    .trailer{
    width: 100%;
    height: 100%;
    }

    .trailer #myvideo{
      width: 100%;
    height: 100%;
      border-radius: 1rem;
    }

.card-neon{
  background: var(--bg-800);
  border-radius: 18px;
  overflow: hidden;
  transition: transform .25s ease, box-shadow .25s ease, border-color .25s ease;
  border: 1px solid rgba(255,255,255,.06);
}

.card-neon img{
  width:100%; height:100%; object-fit: cover;
  filter: saturate(1.05) contrast(1.05);
}

.card-neon .card-body{
  border-top: 1px solid rgba(255,255,255,.06);
}

.movie-card:hover{
  transform: translateY(-6px);
  box-shadow:
    0 18px 50px rgba(0,0,0,.55),
    0 0 36px rgba(125,249,255,.18);
  border-color: rgba(125,249,255,.35);
}


.btn-neon{
  background: linear-gradient(90deg, var(--neon), var(--accent));
  color:#081015;
  border: none;
  border-radius: 999px;
  padding:.6rem 1.4rem;
  font-weight: 600;
  box-shadow: 0 0 30px rgba(125,249,255,.25);
}
.btn-neon:hover{ opacity:.9; color:#081015; }

.shadow-xxl{ box-shadow: 0 24px 80px rgba(0,0,0,.6)!important; }
.ratio-2x3{ aspect-ratio: 2 / 3; }
.object-fit-cover{ object-fit: cover; }
  </style>
</head>
<body>
  <!-- Movie Details Section -->
<div class="container py-5">
  <div class="row align-items-start g-4">
    
    <!-- Movie Info -->
    <div class="col-lg-12 ps-5">
      <h1 class="display-5 fw-bold"><?=htmlspecialchars($actor_info['name'])?></h1>
      <p class="text-light">Actor</p>
    </div>

    <!-- Poster Image -->
    <div class="col-md-3 col-lg-3">
      <img src="coming6.jpeg" alt="Spiderman Poster" class="img-fluid shadow Poster">
    </div>

    <!-- Trailer Video -->
    <div class="col-md-3 col-lg-8">
      <div class="ratio ratio-16x9 shadow trailer">
        <iframe id="myvideo" 
          src="https://www.youtube.com/embed/0JmKW3K-4Lw?autoplay=0&mute=1&controls=1&loop=1&modestbranding=1&rel=0" 
          allowfullscreen>
        </iframe>
      </div>
    </div>

  </div>
</div>

<div class="container my-4">
  <div class="row g-4">
    
    <!-- Left Column -->
    <div class="col-lg-11">
      
      <!-- Plot Summary -->
      <div class="card bg-dark text-light mb-4">
        <div class="card-header bg-light text-dark">
          <h2 class="h5 mb-0">Biography</h2>
        </div>
        <div class="card-body">
          <p>
            Dom Cobb is a skilled thief, the absolute best in the dangerous art of extraction, 
            stealing valuable secrets from deep within the subconscious during the dream state...
          </p>
        </div>
      </div>
      <!-- movies -->
      <div class="d-flex align-items-center justify-content-between mb-3">
        <h2 class="h4 mb-0">Filmography</h2>
      </div>
      <div class="row g-4">
      <?php foreach ($actor_info['movies'] as $movie): ?>
      <div class="col-6 col-md-4 col-lg-3">
        <a href="movie_details.php?id=<?=htmlspecialchars($movie['movie_id'])?>">
        <article class="movie-card card border-0 h-100 card-neon">
          <div class="ratio ratio-2x3">
            <img src="<?=htmlspecialchars($movie['poster'])?>" class="rounded-top object-fit-cover" alt="Poster 1">
          </div>
           </a>
          <div class="card-body">
            <h6 class="mb-1"><?=htmlspecialchars($movie['title'])?></h6>
            <p class="small text-muted-lean mb-0"><?=htmlspecialchars($movie['release_year'])?> • <?=htmlspecialchars($movie['rating'])?> / 5</p>
          </div>
        </article>
      </div>
      
      <?php endforeach ?>
      </div>
            
    </div>
    

  </div>
</div>

</body>
</html>