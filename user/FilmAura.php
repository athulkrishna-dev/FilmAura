<?php
include 'C:\xampp\htdocs\FilmAura\user\connection.php';

//Thriller
$movies = [];

$sql = "SELECT movie_id,poster,title FROM movies ORDER BY RAND() LIMIT 12";
$stmt = $conn->prepare($sql);

if ($stmt === false) {
    die("Prepare failed: (" . $conn->errno . ") " . $conn->error);
}

$stmt->execute();
$stmt->bind_result($movie_id,$poster,$title);

while ($stmt->fetch()) {
    $movies[] = [

        'movie_id'=>$movie_id,
        'poster' => $poster,
        'title' => $title
    ];
}
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="launching.css">
    <link rel="stylesheet" href="styles.css">
    <link rel="shortcut icon" href="logofilmaura.png" type="image/x-icon">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">

    <title>FilmAura</title>
</head>
<body>
    <script src="script.js"></script>
    <header>
        <video src="\FilmAura\uploads\videos\john wick.webm" autoplay muted> </video>
        </nav>
    <div class="content">
        <h1 id="tittle">FilmAura</h1>
        <p>Discover the soul of cinema.
Film Aura brings you honest reviews, ratings, and insights into the world of movies from blockbusters to hidden gems. 
Dive deep into stories, explore viewer opinions, and find your next favorite film.</p>
        <div class="butns">
             <a href="login-register.php" id="register">Login<i class="bi bi-box-arrow-in-right"></i></a>
             <!-- <a href="dis.php" id="home">Explore <i class="bi bi-film"></i></a> -->
        </div>
    </div>
 <section >
    <h4>Trending now</h4>
    <div class="cards"> 
        <?php foreach ($movies as $movie): ?>
            <a href="movie_details.php?id=<?= htmlspecialchars($movie['movie_id']) ?>" class="card">
                <img src="<?= htmlspecialchars($movie['poster']) ?>" alt="<?= htmlspecialchars($movie['title']) ?>" class="poster">
            </a>
        <?php endforeach; ?>
    </div>
</section>



    </header>
        
    
</body>
</html>