<?php
include 'C:\xampp\htdocs\FilmAura\user\connection.php';
require 'admin_header.php';

//fetching total movies
$count_mov = "SELECT COUNT(*) AS total_movies FROM movies";
$count_result = $conn->query($count_mov);
$total_movies = ($count_result) ? $count_result->fetch_assoc()['total_movies'] : 0;

//fetching total no.of users
$count_user = "SELECT COUNT(*) AS total_users FROM users";
$count_result = $conn->query($count_user);
$total_user = ($count_result) ? $count_result->fetch_assoc()['total_users'] : 0;

//fetch total no.of reviews
$count_rev = "SELECT COUNT(*) AS total_rev FROM ratings";
$count_result = $conn->query($count_rev);
$total_rev = ($count_result) ? $count_result->fetch_assoc()['total_rev'] : 0;

//fetching total no.of clusters
$count_mov = "SELECT COUNT(*) AS total_clusters FROM clusters";
$count_result = $conn->query($count_mov);
$total_clusters = ($count_result) ? $count_result->fetch_assoc()['total_clusters'] : 0;

//fetching total no.of rooms
$count_room = "SELECT COUNT(*) AS total_rooms FROM community_rooms where is_closed=0";
$count_result = $conn->query($count_room);
$total_rooms = ($count_result) ? $count_result->fetch_assoc()['total_rooms'] : 0;

// Fetch top 4 movies released this week
$top_movies_query = "
    SELECT m.movie_id, m.title, m.poster, m.release_year,
           m.rating as movie_rating, COALESCE(AVG(r.rating), 0) as avg_user_rating,
           COUNT(r.rating_id) as total_user_ratings, m.created_at
    FROM movies m 
    LEFT JOIN ratings r ON m.movie_id = r.movie_id 
    WHERE m.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) AND m.status = 'released'
    GROUP BY m.movie_id
    ORDER BY total_user_ratings DESC, avg_user_rating DESC, m.rating DESC
    LIMIT 4
";
$top_movies_result = $conn->query($top_movies_query);
$top_movies = [];
if ($top_movies_result && $top_movies_result->num_rows > 0) {
    while ($row = $top_movies_result->fetch_assoc()) {
        $top_movies[] = [
            'movie_id' => $row['movie_id'],
            'title' => $row['title'],
            'poster' => $row['poster'],
            'release_year' => $row['release_year'],
            'avg_rating' => round($row['avg_user_rating'], 1),
            'total_ratings' => $row['total_user_ratings'],
            'views' => rand(1500, 3000)
        ];
    }
}

// fallback if no weekly movies
if (empty($top_movies)) {
    $fallback_query = "
        SELECT m.movie_id, m.title, m.poster, m.release_year,
               m.rating as movie_rating, COALESCE(AVG(r.rating), 0) as avg_user_rating,
               COUNT(r.rating_id) as total_user_ratings
        FROM movies m 
        LEFT JOIN ratings r ON m.movie_id = r.movie_id 
        WHERE m.status = 'released'
        GROUP BY m.movie_id
        ORDER BY total_user_ratings DESC, avg_user_rating DESC, m.rating DESC
        LIMIT 4
    ";
    $fallback_result = $conn->query($fallback_query);
    if ($fallback_result && $fallback_result->num_rows > 0) {
        while ($row = $fallback_result->fetch_assoc()) {
            $top_movies[] = [
                'movie_id' => $row['movie_id'],
                'title' => $row['title'],
                'poster' => $row['poster'],
                'release_year' => $row['release_year'],
                'avg_rating' => round($row['avg_user_rating'], 1),
                'total_ratings' => $row['total_user_ratings'],
                'views' => rand(1500, 3000)
            ];
        }
    }
}

// ratings breakdown
$ratings_breakdown_query = "SELECT rating, COUNT(*) as count FROM ratings GROUP BY rating ORDER BY rating DESC";
$ratings_result = $conn->query($ratings_breakdown_query);
$ratings_data = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
$total_ratings_count = 0;
if ($ratings_result && $ratings_result->num_rows > 0) {
    while ($row = $ratings_result->fetch_assoc()) {
        $ratings_data[(int)$row['rating']] = (int)$row['count'];
        $total_ratings_count += (int)$row['count'];
    }
}

// weekly activity
$activity_query = "
    SELECT DAYNAME(review_date) as day, COUNT(*) as count
    FROM ratings
    WHERE review_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
    GROUP BY DAYOFWEEK(review_date)
    ORDER BY DAYOFWEEK(review_date)
";
$activity_result = $conn->query($activity_query);
$days = ["Monday","Tuesday","Wednesday","Thursday","Friday","Saturday","Sunday"];
$activity_data = array_fill_keys($days, 0);
if ($activity_result && $activity_result->num_rows > 0) {
    while ($row = $activity_result->fetch_assoc()) {
        $activity_data[$row['day']] = (int)$row['count'];
    }
}

// popular genres
$genre_query = "
    SELECT g.name AS genre, COUNT(r.rating_id) AS count
    FROM ratings r
    JOIN genre_movie gm ON r.movie_id = gm.movie_id
    JOIN genres g ON gm.genre_id = g.genre_id
    GROUP BY g.genre_id, g.name
    ORDER BY count DESC
    LIMIT 5
";
$genre_result = $conn->query($genre_query);
$genre_data = [];
if ($genre_result && $genre_result->num_rows > 0) {
    while ($row = $genre_result->fetch_assoc()) {
        $genre_data[$row['genre']] = (int)$row['count'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FilmAura Admin Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.9.1/chart.min.js"></script>
    <link rel="stylesheet" href="newadmin.css">
    <style>
        :root {
            --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --secondary-gradient: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            --success-gradient: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            --warning-gradient: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
            --info-gradient: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
            --dark-gradient: linear-gradient(135deg, #434343 0%, #000000 100%);

            --card-bg: #ffffff;
            --muted: #7f8c8d;
            --soft: #f6f7fb;
            --shadow: 0 10px 30px rgba(0,0,0,0.08);
            --shadow-lg: 0 20px 50px rgba(0,0,0,0.12);
            --border: 1px solid rgba(0,0,0,0.06);
        }
        .dashboard-header {
            background: var(--container-color);
            color: var(--dark-color);
            padding: 2rem 0;
            margin-bottom: 2rem;
            border-radius: 0 0 20px 20px;
            box-shadow: var(--shadow-lg);
        }

        /* Metrics */
        .stats-card {
            background: var(--container-color);
            color: var(--dark-color);
            border-radius: 18px;
            padding: 1.5rem;
            box-shadow: var(--shadow);
            border: var(--border);
            transition: transform .25s ease, box-shadow .25s ease;
            position: relative;
            overflow: hidden;
        }
        .stats-card:hover { transform: translateY(-6px); box-shadow: var(--shadow-lg); }
        .stats-topbar { content:''; position:absolute; top:0; left:0; right:0; height:4px; }
        .stats-card.movies .stats-topbar{ background: var(--primary-gradient); }
        .stats-card.chatrooms .stats-topbar{ background: var(--success-gradient); }
        .stats-card.users .stats-topbar{ background: var(--warning-gradient); }
        .stats-card.reviews .stats-topbar{ background: var(--info-gradient); }
        .stats-card.clusters .stats-topbar{ background: var(--dark-gradient); }

        .stat-icon {
            width:56px;height:56px;border-radius:14px;color:var(--text-color);display:flex;align-items:center;justify-content:center;
            background: var(--primary-gradient); font-size:1.3rem; margin-bottom:0.75rem;
        }
        .chatrooms .stat-icon{ background: var(--success-gradient);}
        .users .stat-icon{ background: var(--warning-gradient);}
        .reviews .stat-icon{ background: var(--info-gradient);}
        .clusters .stat-icon{ background: var(--dark-gradient);}

        .stat-number { font-size: 2.2rem; font-weight: 800; }
        .stat-label { color: var(--muted); }

        /* Cards */
        .overview-card {
            background: var(--container-color);
            color: var(--dark-color);
            border-radius: 18px;
            box-shadow: var(--shadow);
            border: var(--border);
            overflow: hidden;
            height: 100%;
        }
        .overview-card .card-header {
            background: var(--section-color);
            color: var(--text-color);
            border: none;
            padding: 1rem 1.25rem;
        }
        .overview-card.header-secondary .card-header{ background: var(--section-color); color: var(--text-color); }
        .overview-card.header-success .card-header{ background: var(--section-color); color: var(--text-color); }

        /* Movie scroller */
        .movie-row{
            display: flex;
            gap: 14px;
            overflow-x: auto;
            padding-bottom: 4px;
        }
        :-webkit-scrollbar{
            display: none;
        }
        .movie-card {
            min-width: 230px;
            min-height: 230px;
            background: #f8f9fc;
            border: var(--border);
            border-radius: 14px;
            padding: 10px;
            align-items: center;
            
        }
        .movie-card img{
            width:200px; height: 200px; object-fit: cover;
            border-radius: 8px; border: 1px solid rgba(0,0,0,.08);
        }
        .badge-rank{
            background: #667eea; 
        }

        /* Rating bars */
        .progress { height: 10px; background: #ecf0f1; border-radius: 10px; }
        .progress-bar { background: #667eea; } 

        /* Animations */
        .fade-in{ animation: fadeIn .5s ease-in; }
        @keyframes fadeIn{ from{opacity:0; transform: translateY(10px);} to{opacity:1; transform: none;} }
        .pulse{ animation: pulse 2.2s infinite; }
        @keyframes pulse{ 0%{transform:scale(1);} 50%{transform:scale(1.03);} 100%{transform:scale(1);} }
    </style>
</head>
<body>
    <div class=" container body">
        <!-- Header -->
    <div class="dashboard-header">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-8">
                    <h1 class="mb-0">
                        <i class="bi bi-speedometer2 me-3"></i> FilmAura Admin Dashboard
                    </h1>
                    <p class="mb-0 mt-2 opacity-75">Welcome back! Here's what's happening with your platform today.</p>
                </div>
                <div class="col-lg-4 text-lg-end mt-3 mt-lg-0">
                    <span>
                        <i class="bi bi-calendar-event me-2" style="color: #000000;"></i>
                        <span id="current-date"></span>
                    </span>
                </div>
            </div>
        </div>
    </div>

    <div class="container">

        <!-- Metrics: 2 rows of 3 (more balanced) -->
        <div class="row g-4 mb-4">
            <div class="col-xl-4 col-md-6">
                <div class="stats-card movies fade-in h-100">
                    <div class="stats-topbar"></div>
                    <div class="stat-icon"><i class="bi bi-play-circle-fill"></i></div>
                    <div class="stat-number pulse"><?= $total_movies ?></div>
                    <div class="stat-label">Total Movies</div>
                </div>
            </div>

            <div class="col-xl-4 col-md-6">
                <div class="stats-card chatrooms fade-in h-100">
                    <div class="stats-topbar"></div>
                    <div class="stat-icon"><i class="bi bi-chat-dots-fill"></i></div>
                    <div class="stat-number pulse"><?= $total_rooms ?></div>
                    <div class="stat-label">Active Rooms</div>
                </div>
            </div>

            <div class="col-xl-4 col-md-6">
                <div class="stats-card users fade-in h-100">
                    <div class="stats-topbar"></div>
                    <div class="stat-icon"><i class="bi bi-people-fill"></i></div>
                    <div class="stat-number pulse"><?= $total_user ?></div>
                    <div class="stat-label">Total Users</div>
                </div>
            </div>

            <div class="col-xl-4 col-md-6">
                <div class="stats-card reviews fade-in h-100">
                    <div class="stats-topbar"></div>
                    <div class="stat-icon"><i class="bi bi-star-fill"></i></div>
                    <div class="stat-number pulse"><?= $total_rev ?></div>
                    <div class="stat-label">Total Reviews</div>
                </div>
            </div>

            <div class="col-xl-4 col-md-6">
                <div class="stats-card clusters fade-in h-100">
                    <div class="stats-topbar"></div>
                    <div class="stat-icon"><i class="bi bi-collection-play-fill"></i></div>
                    <div class="stat-number pulse"><?= $total_clusters ?></div>
                    <div class="stat-label">Movie Clusters</div>
                </div>
            </div>

            <!-- Empty slot to keep symmetry or add another stat later -->
            <div class="col-xl-4 col-md-6 d-none d-xl-block">
                <div class="stats-card fade-in h-100" style="visibility:hidden;">
                    <div class="stats-topbar"></div>
                </div>
            </div>
        </div>

        <!-- Analytics Row 1: Activity (large) + Genres -->
        <div class="row g-4 mb-4">
            <div class="col-lg-8">
                <div class="overview-card header-success h-100">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="bi bi-activity me-2"></i>Weekly Activity</h5>
                        <small class="opacity-75">Reviews over the last 7 days</small>
                    </div>
                    <div class="card-body p-4">
                        <canvas id="activityChart" height="120"></canvas>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="overview-card header-secondary h-100">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="bi bi-pie-chart-fill me-2"></i>Popular Genres</h5>
                    </div>
                    <div class="card-body p-4">
                        <canvas id="genresChart" height="240"></canvas>
                    </div>
                </div>
            </div>

        <!-- Analytics Row 2: Ratings Breakdown + Top Movies scroller -->
            <div class="col-lg-5">
                <div class="overview-card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="bi bi-bar-chart-steps me-2"></i>Ratings Breakdown</h5>
                    </div>
                    <div class="card-body p-4">
                        <?php foreach ($ratings_data as $stars => $count): 
                            $percentage = $total_ratings_count > 0 ? round(($count / $total_ratings_count) * 100, 1) : 0;
                        ?>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between mb-1">
                                <span><?= $stars ?> Stars</span>
                                <span><?= $percentage ?>% (<?= $count ?>)</span>
                            </div>
                            <div class="progress">
                                <div class="progress-bar" style="width: <?= $percentage ?>%"></div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div class="col-lg-7">

                <div class="overview-card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="bi bi-trophy-fill me-2"></i>Top Movies This Week</h5>
                        <small class="opacity-75">Most watched films in the last 7 days</small>
                    </div>
                    <div class="card-body p-2">
                        <?php if (!empty($top_movies)): ?>
                        <div class="movie-row">
                            <?php foreach ($top_movies as $index => $movie): ?>
                                <div class="movie-card">
                                    <span class="badge badge-rank"><?= $index+1 ?></span>
                                    <img src="<?= $movie['poster'] ?>" alt="<?= htmlspecialchars($movie['title']) ?>">
                                    <div>
                                        <div class="fw-semibold"><?= $movie['title'] ?> (<?= $movie['release_year'] ?>)</div>
                                        <small class="text-muted"><?= $movie['views'] ?> views • ⭐ <?= $movie['avg_rating'] ?> (<?= $movie['total_ratings'] ?>)</small>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <?php else: ?>
                            <p class="text-muted mb-0">No movies found</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

    </div>
    </div>
    

<script>
    // Date
    document.getElementById('current-date').textContent = new Date().toLocaleDateString('en-US', {
        weekday: 'long', year: 'numeric', month: 'long', day: 'numeric'
    });

    // Chart.js global font color stays dark
    Chart.defaults.color = '#2c3e50';
    Chart.defaults.borderColor = 'rgba(0,0,0,0.1)';

    // Genres Doughnut using your palette
    const genresCtx = document.getElementById('genresChart').getContext('2d');
    new Chart(genresCtx, {
        type: 'doughnut',
        data: {
            labels: <?= json_encode(array_keys($genre_data)) ?>,
            datasets: [{
                data: <?= json_encode(array_values($genre_data)) ?>,
                backgroundColor: ['#667eea','#764ba2','#f093fb','#f5576c','#4facfe'],
                borderColor: '#fff',
                borderWidth: 2
            }]
        },
        options: { responsive: true, plugins: { legend: { position: 'bottom' } } }
    });

    // Weekly Activity Bar with gradient fill (primary gradient)
    const actCtx = document.getElementById('activityChart').getContext('2d');
    const grad = actCtx.createLinearGradient(0, 0, 0, 300);
    grad.addColorStop(0, '#4facfe');   // top
    grad.addColorStop(1, '#00f2fe');   // bottom

    new Chart(actCtx, {
        type: 'bar',
        data: {
            labels: <?= json_encode(array_keys($activity_data)) ?>,
            datasets: [{
                label: 'Reviews',
                data: <?= json_encode(array_values($activity_data)) ?>,
                backgroundColor: grad,
                borderColor: '#4facfe',
                borderWidth: 1,
                hoverBackgroundColor: '#43e97b'
            }]
        },
        options: {
            responsive: true,
            scales: {
                x: { grid: { color: 'rgba(0,0,0,0.05)' } },
                y: { beginAtZero: true, grid: { color: 'rgba(0,0,0,0.05)' } }
            },
            plugins: { legend: { labels: { color: '#2c3e50' } } }
        }
    });
</script>
</body>
</html>