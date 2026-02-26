 <?php //footer.php
require 'connection.php';
//recently viewed
$recent_view = [];

$sql = "SELECT m.movie_id, m.poster, m.title
        FROM movies m
        INNER JOIN recently_viewed r ON m.movie_id = r.movie_id
        WHERE r.user_id = ?
        ORDER BY r.watched_at DESC";

$stmt = $conn->prepare($sql);

if ($stmt === false) {
    die("Prepare failed: (" . $conn->errno . ") " . $conn->error);
}
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($movie_id, $poster, $title);

while ($stmt->fetch()) {
    $recent_view[] = [
        'movie_id' => $movie_id,
        'poster'   => $poster,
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
    <title>footer</title>
    <link rel="stylesheet" href="styleuser.css">
    <style>
            .content-section {
            background-color: var(--section-color);
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
        }
        .container{
            color: var(--text-color);
        }
        .cards-container {
            display: flex;
            gap: 15px;
            overflow-x: auto;
            padding: 10px 0;
            margin: 2rem;
            /* scrollbar-width: thin;
            scrollbar-color: var(--main-color) transparent; */
            

        }
        .cards-container a{
            text-decoration: none;
            color: var(--text-color);
        }
        /* .cards-container::-webkit-scrollbar {
            height: 8px;
        }

        .cards-container::-webkit-scrollbar-track {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 4px;
        }

        .cards-container::-webkit-scrollbar-thumb {
            background-color: var(--main-color);
            border-radius: 4px;
        } */

        .media-card {
            min-width: 140px;
            height: 200px;
            border-radius: 12px;
            background-color:var(--body-color) ;
            overflow: hidden;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.3);
            position: relative;
        }

        .media-card:hover {
            transform: translateY(-5px);
        }

        .media-card img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s ease;
        }

        .media-card:hover img {
            transform: scale(1.1);
        }


        .media-card:hover::after {
            opacity: 1;
        }
        

    </style>
 </head>
 <body>
    <div class="container text-center text-md-left">
        <div class="row">
            <div class="col-md-12 col-lg-12 col-xl-12 mx-auto mt-3 mb-4">
                <h2 class="text-uppercase font-weight-bold">Recently Viewed</h2>
            </div>
            <div class="col">
                <!-- Recently Viewed -->
                <div class="content-section">
                    <!-- <h2 class="section-title">Recently Viewed</h2> -->
                    <div class="cards-container">
                        <?php foreach ($recent_view as $recent): ?>
                        <a href="movie_details.php?id=<?= $recent['movie_id']?>">
                        <div class="media-card">
                            <img src="<?= htmlspecialchars($recent['poster'])?>" alt="<?= htmlspecialchars($recent['title']) ?>">
                        </div>
                        </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>                
        </div>

            <div class="row text-center text-md-left">
                <div class="col-md-3 col-lg-3 col-xl-3 mx-auto mt-3">
                    <h5 class="text-uppercase mb-4 font-weight-bold text-warning">
                        FILMAURA
                    </h5>
                    <p>
                       FilmAura is a platform where users can write and read movie reviews and chat with the community.
                    </p>
                     </div>
                    <div class="col-md-3 col-lg-2 mx-auto mt-3">
                        <h5 class="text-uppercase mb-4 font-weight-bold text-warning">
                            usefull links
                        </h5>
                        <p>
                            <a href="index.php" class="nav-link nav-active"><i class="bi bi-house"></i> <span class="nav-links-title">Home</span></a>
                        </p>
                        <p>
                            <a href="discover.php" class="nav-link"><i class="bi bi-compass"></i> <span class="nav-links-title">Discover</span></a>
                        </p>
                        <p>
                            <a href="community.php" class="nav-link"><i class="bi bi-people"></i> <span class="nav-links-title">Community</span></a>
                         </p>
                          <p>
                            <a href="clusters.php" class="nav-link"><i class="bi bi-collection-play"></i> <span class="nav-links-title">Clusters</span></a>
                         </p>
                    </div>
                        <div class="col-md-3 col-lg-3 col-xl-3 mx-auto mt-3">
                            <h5 class="mb-3 font-weight-bold text-warning text-uppercase">Developed by</h5>
                            <p>Team FilmAura | BCA Final Year Mini Project </p>
                                <p>
                            <a href="#" class="text-white" style="text-decoration: none;">Athul krishna Tb</a>
                        </p>
                        <p>
                             <a href="#" class="text-white" style="text-decoration: none;">Ajin</a>
                        </p>
                        <p>
                            <a href="#" class="text-white" style="text-decoration: none;">Irfan</a>
                         </p>
                          <p>
                            <a href="#" class="text-white" style="text-decoration: none;">Sanub</a>
                         </p>
                        </div>
                            <div class="col-md-3 col-lg-3 col-xl-3 mx-auto mt-3">
                            <h5 class="text-uppercase font-weight-bold text-warning">Contact</h5>
                            
                                <p>
                            <a href="#" class="bi bi-envelope-at-fill mr-3 text-white-50" style="text-decoration: none;">FilmAura@gmail.com</a>
                        </p>
                        <p>
                             <a href="#" class="bi bi-house text-white" style="text-decoration: none;">location</a>
                        </p>
                        <p>
                            <a href="#" class="bi bi-phone text-white" style="text-decoration: none;">contact nu1</a>
                         </p>
                          <p>
                            <a href="#" class="bi bi-phone text-white" style="text-decoration: none;">comtact nu2</a>
                         </p>
                        </div>

                 </div>
            <hr class="mb-4">
            <div class="row align-items-center">
                <div class="col-md-7 col-lg-8">
                    <p class="text-start">Copyright @2025 All rights reserved by:
                        <a href="#" style="text-decoration: none;">
                            <strong class="text-warning">Team FilmAura</strong>
                        </a>
                         
                    </p>
                </div>
                

            </div>

             </div>
        </div>
 </body>

<!-- <script>
document.addEventListener("DOMContentLoaded", function () {
  const footer = document.getElementById("footer");
  const sidebar = document.querySelector(".sidebar");

  window.addEventListener("scroll", () => {
    Detect when user reaches bottom of page
    if (window.innerHeight + window.scrollY >= document.body.offsetHeight - 10) {
      footer.classList.add("active");
      sidebar.classList.add("blur");
    } else {
      footer.classList.remove("active");
      sidebar.classList.remove("blur");
    }
  });
});
</script> -->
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

 </html>

 



    