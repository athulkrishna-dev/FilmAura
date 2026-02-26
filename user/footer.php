<?php
// footer.php
require 'connection.php';

// Fetch Recently Viewed Movies
$recent_view = [];
$sql = "
    SELECT m.movie_id, m.poster, m.title
    FROM movies m
    INNER JOIN recently_viewed r ON m.movie_id = r.movie_id
    WHERE r.user_id = ?
    ORDER BY r.watched_at DESC
";

$stmt = $conn->prepare($sql);
if (!$stmt) die("SQL error: " . $conn->error);

$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($movie_id, $poster, $title);

while ($stmt->fetch()) {
    $recent_view[] = [
        'movie_id' => $movie_id,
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
    <title>Footer</title>

    <link rel="stylesheet" href="styleuser.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">

    <style>
        :root {
            --footer-bg: #0e0e0e;
            --footer-light-text: #bdbdbd;
            --footer-heading: #ffffff;
            --footer-accent: #ffc107;
        }

        /* ===== Recently Viewed ===== */
        .content-section {
            background-color: var(--section-color);
            border-radius: 20px;
            padding: 25px;
            margin-bottom: 35px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.35);
        }

        .cards-container {
            display: flex;
            gap: 18px;
            overflow-x: auto;
            padding: 10px 4px;
        }

        .media-card {
            min-width: 150px;
            height: 220px;
            border-radius: 14px;
            overflow: hidden;
            background-color: #111;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.4);
            transition: transform .3s ease;
        }

        .media-card:hover {
            transform: translateY(-5px);
        }

        .media-card img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        /* ===== Footer Styling ===== */
        #footer {
            background: var(--footer-bg);
            padding: 60px 20px 20px;
            /* margin-top: 50px; */
            color: var(--footer-light-text);
        }

        #footer h5 {
            color: var(--footer-heading);
            font-weight: 700;
            margin-bottom: 20px;
        }

        #footer a {
            color: var(--footer-light-text);
            text-decoration: none;
        }

        #footer a:hover {
            color: var(--footer-accent);
        }

        .social-icons a {
            font-size: 20px;
            margin-right: 15px;
            color: var(--footer-light-text);
            transition: .3s;
        }

        .social-icons a:hover {
            color: var(--footer-accent);
        }

        .footer-bottom {
            border-top: 1px solid #333;
            margin-top: 35px;
            padding-top: 15px;
        }
    </style>
</head>

<body>

    <div class="container" id="footer">

        <!-- Recently Viewed -->
        <div class="row text-center">
            <h2 class="text-uppercase font-weight-bold mb-3">Recently Watched</h2>
            <div class="content-section">
                <div class="cards-container">
                    <?php foreach ($recent_view as $recent): ?>
                        <a href="movie_details.php?id=<?= $recent['movie_id'] ?>">
                            <div class="media-card">
                                <img src="<?= htmlspecialchars($recent['poster']) ?>" alt="<?= htmlspecialchars($recent['title']) ?>">
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Footer Main Grid -->
        <div class="row mt-4">

            <!-- Brand -->
            <div class="col-md-3 mt-3">
                <h5>FilmAura</h5>
                <p>A modern movie platform to explore films, share reviews, and connect with the movie community.</p>

                <!-- Social Icons -->
                <div class="social-icons mt-2">
                    <a href="#"><i class="bi bi-facebook"></i></a>
                    <a href="#"><i class="bi bi-instagram"></i></a>
                    <a href="#"><i class="bi bi-twitter-x"></i></a>
                    <a href="#"><i class="bi bi-youtube"></i></a>
                </div>
            </div>

            <!-- Navigation -->
            <div class="col-md-3 mt-3">
                <h5>Explore</h5>
                <p><a href="index.php"><i class="bi bi-house-door"></i> Home</a></p>
                <p><a href="discover.php"><i class="bi bi-compass"></i> Discover</a></p>
                <p><a href="community.php"><i class="bi bi-people"></i> Community</a></p>
                <p><a href="clusters.php"><i class="bi bi-collection-play"></i> Clusters</a></p>
            </div>

            <!-- Quick Links -->
            <div class="col-md-3 mt-3">
                <h5>Quick Links</h5>
                <p><a href="#"><i class="bi bi-info-circle"></i> About Us</a></p>
                <p><a href="#"><i class="bi bi-shield-check"></i> Privacy Policy</a></p>
                <p><a href="#"><i class="bi bi-file-earmark-text"></i> Terms & Conditions</a></p>
                <p><a href="#"><i class="bi bi-envelope"></i> Support</a></p>
            </div>

            <!-- Developers -->
            <div class="col-md-3 mt-3">
                <h5>Developed By</h5>
                <p>Team FilmAura – BCA Final Year Project</p>
                <p>Athul Krishna TB</p>
                <p>Ajin p Varghese</p>
                <p>Irfan</p>
                <p>Sanub</p>
            </div>
        </div>

        <!-- Bottom Section -->
        <div class="footer-bottom row text-center">
            <div class="col-12">
                <p class="mb-0">
                    © 2025 FilmAura. All Rights Reserved.
                </p>
            </div>
        </div>

    </div>
<script>
    // MAGNETIC SCROLL EFFECT
        let isScrolling = false;
        let scrollTimeout;
        
        function magneticScroll() {
            const footer = document.getElementById('footer');
            const footerTop = footer.offsetTop;
            const scrollPos = window.scrollY + window.innerHeight;
            const triggerPoint = footerTop + 200; // Trigger zone
            
            // If user is near the footer
            if (scrollPos > triggerPoint && scrollPos < footerTop + footer.offsetHeight) {
                if (!isScrolling) {
                    isScrolling = true;
                    
                    // Smooth magnetic pull to footer
                    footer.scrollIntoView({ 
                        behavior: 'smooth',
                        block: 'start'
                    });
                    
                    // Reset after scroll completes
                    setTimeout(() => {
                        isScrolling = false;
                    }, 1000);
                }
            }
        }
        
        // Throttled scroll listener
        window.addEventListener('scroll', () => {
            clearTimeout(scrollTimeout);
            scrollTimeout = setTimeout(magneticScroll, 50);
        });
        
        // Hide scroll hint after first scroll
        let hasScrolled = false;
        window.addEventListener('scroll', () => {
            if (!hasScrolled && window.scrollY > 50) {
                hasScrolled = true;
                document.querySelector('.scroll-hint').style.opacity = '0';
                setTimeout(() => {
                    document.querySelector('.scroll-hint').style.display = 'none';
                }, 300);
            }
        });

</script>
</body>
</html>
