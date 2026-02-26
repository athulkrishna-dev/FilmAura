<?php
include 'C:\xampp\htdocs\FilmAura\user\connection.php';
require 'admin_header.php';
//fetching total movies
$count_mov = "SELECT COUNT(*) AS total_movies FROM movies";
$count_result = $conn->query($count_mov);
$total_movies = 0;

if ($count_result) {
    $total_movies = $count_result->fetch_assoc()['total_movies'];
}
//fetching total no.of users
$count_user = "SELECT COUNT(*) AS total_users FROM users";
$count_result = $conn->query($count_user);
$total_user = 0;

if ($count_result) {
    $total_user = $count_result->fetch_assoc()['total_users'];
}

//fetch total no.of reviews
$count_rev = "SELECT COUNT(*) AS total_rev FROM ratings";
$count_result = $conn->query($count_rev);
$total_rev = 0;

if ($count_result) {
    $total_rev = $count_result->fetch_assoc()['total_rev'];
}
//fetching total no.of clusters
$count_mov = "SELECT COUNT(*) AS total_clusters FROM clusters";
$count_result = $conn->query($count_mov);
$total_clusters = 0;

if ($count_result) {
    $total_clusters = $count_result->fetch_assoc()['total_clusters'];
}

//fetching total no.of rooms
$count_room = "SELECT COUNT(*) AS total_rooms FROM community_rooms where is_closed=0";
$count_result = $conn->query($count_room);
$total_clusters = 0;

if ($count_result) {
    $total_rooms = $count_result->fetch_assoc()['total_rooms'];
}
// Fetch top 4 movies released this week based on user ratings and reviews
$top_movies_query = "
    SELECT 
        m.movie_id,
        m.title,
        m.poster,
        m.release_year,
        m.rating as movie_rating,
        COALESCE(AVG(r.rating), 0) as avg_user_rating,
        COUNT(r.rating_id) as total_user_ratings,
        m.created_at
    FROM movies m 
    LEFT JOIN ratings r ON m.movie_id = r.movie_id 
    WHERE m.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) 
    AND m.status = 'released'
    GROUP BY m.movie_id, m.title, m.poster, m.release_year, m.rating, m.created_at
    ORDER BY total_user_ratings DESC, avg_user_rating DESC, m.rating DESC
    LIMIT 4
";

// Execute the query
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
            'views' => rand(1500, 3000) // Simulated view count since no view column exists
        ];
    }
} else {
    // Fallback: get top 4 movies by highest ratings if no movies from this week
    $fallback_query = "
        SELECT 
            m.movie_id,
            m.title,
            m.poster,
            m.release_year,
            m.rating as movie_rating,
            COALESCE(AVG(r.rating), 0) as avg_user_rating,
            COUNT(r.rating_id) as total_user_ratings
        FROM movies m 
        LEFT JOIN ratings r ON m.movie_id = r.movie_id 
        WHERE m.status = 'released'
        GROUP BY m.movie_id, m.title, m.poster, m.release_year, m.rating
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
                'views' => rand(1500, 3000) // Simulated view count
            ];
        }
    }
}

// If still no movies, create some default entries
if (empty($top_movies)) {
    $default_query = "SELECT movie_id, title, poster, release_year, rating FROM movies WHERE status = 'released' ORDER BY movie_id DESC LIMIT 4";
    $default_result = $conn->query($default_query);
    
    if ($default_result && $default_result->num_rows > 0) {
        while ($row = $default_result->fetch_assoc()) {
            $top_movies[] = [
                'movie_id' => $row['movie_id'],
                'title' => $row['title'],
                'poster' => $row['poster'],
                'release_year' => $row['release_year'],
                'avg_rating' => $row['rating'] ?? 4.0,
                'total_ratings' => rand(50, 200),
                'views' => rand(1500, 3000)
            ];
        }
    }
}

// Fetch ratings breakdown
$ratings_breakdown_query = "
    SELECT rating, COUNT(*) as count 
    FROM ratings 
    GROUP BY rating
    ORDER BY rating DESC
";
$ratings_result = $conn->query($ratings_breakdown_query);

$ratings_data = [
    5 => 0,
    4 => 0,
    3 => 0,
    2 => 0,
    1 => 0
];

$total_ratings_count = 0;

if ($ratings_result && $ratings_result->num_rows > 0) {
    while ($row = $ratings_result->fetch_assoc()) {
        $ratings_data[(int)$row['rating']] = (int)$row['count'];
        $total_ratings_count += (int)$row['count'];
    }
}

// Weekly activity (last 7 days)
$activity_query = "
    SELECT DAYNAME(review_date) as day, COUNT(*) as count
    FROM ratings
    WHERE review_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
    GROUP BY DAYOFWEEK(review_date)
    ORDER BY DAYOFWEEK(review_date)
";
$activity_result = $conn->query($activity_query);

// Initialize days array (Mon–Sun order)
$days = ["Monday","Tuesday","Wednesday","Thursday","Friday","Saturday","Sunday"];
$activity_data = array_fill_keys($days, 0);

if ($activity_result && $activity_result->num_rows > 0) {
    while ($row = $activity_result->fetch_assoc()) {
        $activity_data[$row['day']] = (int)$row['count'];
    }
}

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
$total_genres = 0;

if ($genre_result && $genre_result->num_rows > 0) {
    while ($row = $genre_result->fetch_assoc()) {
        $genre_data[$row['genre']] = (int)$row['count'];
        $total_genres += (int)$row['count'];
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FilmAura Admin Panel</title>
    <link rel="shortcut icon" href="logo filmaura.png" type="image/x-icon">
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.min.css">
    <!-- Chart.js for visualizations -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.9.1/chart.min.js"></script>
    
    <style>
        :root {
            --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --secondary-gradient: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            --success-gradient: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            --warning-gradient: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
            --info-gradient: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
            --dark-gradient: linear-gradient(135deg, #434343 0%, #000000 100%);
        }

        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .dashboard-header {
            background: var(--primary-gradient);
            color: white;
            padding: 2rem 0;
            margin-bottom: 2rem;
            border-radius: 0 0 20px 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }

        .stats-card {
            background: white;
            border-radius: 20px;
            padding: 2rem;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
            border: none;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .stats-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--primary-gradient);
        }

        .stats-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 50px rgba(0,0,0,0.15);
        }

        .stats-card.movies::before { background: var(--primary-gradient); }
        .stats-card.visits::before { background: var(--secondary-gradient); }
        .stats-card.chatrooms::before { background: var(--success-gradient); }
        .stats-card.users::before { background: var(--warning-gradient); }
        .stats-card.reviews::before { background: var(--info-gradient); }
        .stats-card.clusters::before { background: var(--dark-gradient); }

        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: white;
            margin-bottom: 1rem;
        }

        .movies .stat-icon { background: var(--primary-gradient); }
        .visits .stat-icon { background: var(--secondary-gradient); }
        .chatrooms .stat-icon { background: var(--success-gradient); }
        .users .stat-icon { background: var(--warning-gradient); }
        .reviews .stat-icon { background: var(--info-gradient); }
        .clusters .stat-icon { background: var(--dark-gradient); }

        .stat-number {
            font-size: 2.5rem;
            font-weight: bold;
            color: #2c3e50;
            margin-bottom: 0.5rem;
        }

        .stat-label {
            color: #7f8c8d;
            font-size: 1rem;
            font-weight: 500;
            margin-bottom: 0.5rem;
        }

        .stat-change {
            color: #27ae60;
            font-size: 0.9rem;
            font-weight: 600;
        }

        .overview-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
            border: none;
            overflow: hidden;
        }

        .overview-card .card-header {
            background: var(--primary-gradient);
            color: white;
            border: none;
            padding: 1.5rem;
            border-radius: 0;
        }

        .action-btn {
            background: var(--primary-gradient);
            border: none;
            border-radius: 15px;
            color: white;
            padding: 1rem 1.5rem;
            margin-bottom: 1rem;
            transition: all 0.3s ease;
            width: 100%;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .action-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.2);
            color: white;
        }

        .action-btn.secondary {
            background: var(--secondary-gradient);
        }

        .action-btn.success {
            background: var(--success-gradient);
        }

        .notification {
            display: flex;
            align-items: center;
            padding: 1rem;
            border-radius: 15px;
            margin-bottom: 1rem;
            transition: all 0.3s ease;
        }

        .notification:hover {
            background-color: #f8f9fa;
            transform: translateX(5px);
        }

        .notification.admin-side {
            border-left: 4px solid #3498db;
        }

        .notification.user-side {
            border-left: 4px solid #e74c3c;
        }

        .notification-icon {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: var(--primary-gradient);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 1rem;
            font-size: 1.2rem;
        }

        .user-side .notification-icon {
            background: var(--secondary-gradient);
        }

        .chart-container {
            position: relative;
            height: 300px;
            width: 100%;
        }

        .rating-bar {
            height: 25px;
            border-radius: 15px;
            margin-bottom: 1rem;
            overflow: hidden;
            background-color: #ecf0f1;
        }

        .rating-fill {
            height: 100%;
            border-radius: 15px;
            transition: width 0.5s ease;
        }

        .fade-in {
            animation: fadeIn 0.5s ease-in;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .pulse {
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <div class="dashboard-header">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h1 class="mb-0">
                        <i class="bi bi-speedometer2 me-3"></i>
                        FilmAura Admin Dashboard
                    </h1>
                    <p class="mb-0 mt-2 opacity-75">Welcome back! Here's what's happening with your platform today.</p>
                </div>
                <div class="col-md-4 text-end">
                    <div class="d-flex justify-content-end align-items-center">
                        <span class="me-3">
                            <i class="bi bi-calendar-event me-2"></i>
                            <span id="current-date"></span>
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="container">
        <!-- Statistics Cards -->
        <div class="row g-4 mb-5">
            <div class="col-lg-2 col-md-4 col-sm-6">
                <div class="stats-card movies fade-in">
                    <div class="stat-icon">
                        <i class="bi bi-play-circle-fill"></i>
                    </div>
                    <div class="stat-number pulse"><?= $total_movies ?></div>
                    <div class="stat-label">Total Movies</div>
                    <div class="stat-change">
                    </div>
                </div>
            </div>
            
            <!-- <div class="col-lg-2 col-md-4 col-sm-6">
                <div class="stats-card visits fade-in">
                    <div class="stat-icon">
                        <i class="bi bi-eye-fill"></i>
                    </div>
                    <div class="stat-number pulse">1,132</div>
                    <div class="stat-label">Daily Visits</div>
                    <div class="stat-change">
                    
                    </div>
                </div>
            </div> -->
            
            <div class="col-lg-2 col-md-4 col-sm-6">
                <div class="stats-card chatrooms fade-in">
                    <div class="stat-icon">
                        <i class="bi bi-chat-dots-fill"></i>
                    </div>
                    <div class="stat-number pulse"><?= $total_rooms?></div>
                    <div class="stat-label">Active Rooms</div>
                    <div class="stat-change">
                       
                    </div>
                </div>
            </div>
            
            <div class="col-lg-2 col-md-4 col-sm-6">
                <div class="stats-card users fade-in">
                    <div class="stat-icon">
                        <i class="bi bi-people-fill"></i>
                    </div>
                    <div class="stat-number pulse"><?= $total_user ?></div>
                    <div class="stat-label">Total Users</div>
                    <div class="stat-change">
                    </div>
                </div>
            </div>
            
            <div class="col-lg-2 col-md-4 col-sm-6">
                <div class="stats-card reviews fade-in">
                    <div class="stat-icon">
                        <i class="bi bi-star-fill"></i>
                    </div>
                    <div class="stat-number pulse"><?= $total_rev ?></div>
                    <div class="stat-label">Total Reviews</div>
                </div>
            </div>
            
            <div class="col-lg-2 col-md-4 col-sm-6">
                <div class="stats-card clusters fade-in">
                    <div class="stat-icon">
                        <i class="bi bi-collection-play-fill"></i>
                    </div>
                    <div class="stat-number pulse"><?= $total_clusters ?></div>
                    <div class="stat-label">Movie Clusters</div>
                </div>
            </div>
        </div>

        <!-- Overview Section -->
        <div class="row g-4">
            <!-- Top Movies This Week -->
            <div class="col-lg-4 col-md-6">
                <div class="overview-card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="bi bi-trophy-fill me-2"></i>
                            Top Movies This Week
                        </h5>
                        <small class="opacity-75">Most watched films in the last 7 days</small>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($top_movies)): ?>
                            <?php foreach ($top_movies as $index => $movie): ?>
                                <div class="movie-item d-flex align-items-center mb-3 p-2 rounded" style="background-color: #f8f9fa;">
                                    <div class="movie-rank me-3">
                                        <?php 
                                        $gradients = [
                                            'var(--primary-gradient)',
                                            'var(--secondary-gradient)', 
                                            'var(--success-gradient)',
                                            'var(--warning-gradient)'
                                        ];
                                        ?>
                                        <span class="badge" style="background: <?= $gradients[$index] ?>; font-size: 1rem;"><?= $index + 1 ?></span>
                                    </div>
                                    <div class="movie-poster me-3">
                                        <?php if (!empty($movie['poster']) && file_exists($movie['poster'])): ?>
                                            <img src="<?= htmlspecialchars($movie['poster']) ?>" alt="<?= htmlspecialchars($movie['title']) ?>" 
                                                 style="width: 40px; height: 60px; object-fit: cover; border-radius: 8px;">
                                        <?php else: ?>
                                            <div style="width: 40px; height: 60px; background: <?= $gradients[$index] ?>; border-radius: 8px; display: flex; align-items: center; justify-content: center; color: white;">
                                                <i class="bi bi-play-fill"></i>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="flex-grow-1">
                                        <h6 class="mb-1"><?= htmlspecialchars($movie['title']) ?> (<?= $movie['release_year'] ?>)</h6>
                                        <small class="text-muted">
                                            <?= number_format($movie['views']) ?> views • 
                                            ⭐ <?= $movie['avg_rating'] > 0 ? $movie['avg_rating'] : 'No ratings' ?>
                                            <?php if ($movie['total_ratings'] > 0): ?>
                                                (<?= $movie['total_ratings'] ?> reviews)
                                            <?php endif; ?>
                                        </small>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="text-center text-muted">
                                <i class="bi bi-film mb-2" style="font-size: 2rem;"></i>
                                <p>No movies found for this week</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- User Engagement Analytics -->
            <div class="col-lg-4 col-md-6">
                <div class="overview-card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="bi bi-people-fill me-2"></i>
                            User Engagement
                        </h5>
                        <small class="opacity-75">User activity metrics this month</small>
                    </div>
                    <div class="card-body">
                        <div class="engagement-metric mb-4">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="fw-semibold">Average Session Duration</span>
                                <span class="text-primary fw-bold">24m 32s</span>
                            </div>
                            <div class="progress" style="height: 8px; background-color: #e9ecef;">
                                <div class="progress-bar" style="width: 78%; background: var(--primary-gradient);"></div>
                            </div>
                            <small class="text-muted">+12% from last month</small>
                        </div>
                        
                        <div class="engagement-metric mb-4">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="fw-semibold">Movies per User</span>
                                <span class="text-success fw-bold">3.7</span>
                            </div>
                            <div class="progress" style="height: 8px; background-color: #e9ecef;">
                                <div class="progress-bar" style="width: 85%; background: var(--success-gradient);"></div>
                            </div>
                            <small class="text-muted">+8% from last month</small>
                        </div>
                        
                        <div class="engagement-metric mb-4">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="fw-semibold">Review Rate</span>
                                <span class="text-info fw-bold">67%</span>
                            </div>
                            <div class="progress" style="height: 8px; background-color: #e9ecef;">
                                <div class="progress-bar" style="width: 67%; background: var(--info-gradient);"></div>
                            </div>
                            <small class="text-muted">+15% from last month</small>
                        </div>
                        
                        <div class="engagement-metric">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="fw-semibold">Return Visitors</span>
                                <span class="text-warning fw-bold">82%</span>
                            </div>
                            <div class="progress" style="height: 8px; background-color: #e9ecef;">
                                <div class="progress-bar" style="width: 82%; background: var(--warning-gradient);"></div>
                            </div>
                            <small class="text-muted">+5% from last month</small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Popular Genres Chart -->
            <div class="col-lg-4 col-md-12">
                <div class="overview-card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="bi bi-pie-chart-fill me-2"></i>
                            Popular Genres
                        </h5>
                        <small class="opacity-75">Most watched genres this month</small>
                        <!-- <?php include 'C:\xampp\htdocs\FilmAura\trys\chart.php';?> -->
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="genresChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Ratings Breakdown -->
        <div class="card-body">
    <?php foreach ($ratings_data as $stars => $count): ?>
        <?php 
            $percentage = $total_ratings_count > 0 ? round(($count / $total_ratings_count) * 100, 1) : 0;
            $colors = [
                5 => "linear-gradient(90deg, #f39c12, #e67e22)",
                4 => "linear-gradient(90deg, #3498db, #2980b9)",
                3 => "linear-gradient(90deg, #2ecc71, #27ae60)",
                2 => "linear-gradient(90deg, #f1c40f, #f39c12)",
                1 => "linear-gradient(90deg, #e74c3c, #c0392b)"
            ];
        ?>
        <div class="mb-3">
            <div class="d-flex justify-content-between mb-1">
                <span><?= $stars ?> Stars</span>
                <span class="fw-bold"><?= $percentage ?>% (<?= $count ?>)</span>
            </div>
            <div class="rating-bar">
                <div class="rating-fill" style="width: <?= $percentage ?>%; background: <?= $colors[$stars] ?>;"></div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

            
            <div class="col-lg-6">
                <div class="overview-card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="bi bi-activity me-2"></i>
                            Weekly Activity
                        </h5>
                        <small class="opacity-75">User engagement over the past week</small>
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="activityChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Set current date
        document.getElementById('current-date').textContent = new Date().toLocaleDateString('en-US', {
            weekday: 'long',
            year: 'numeric',
            month: 'long',
            day: 'numeric'
        });

        // Initialize Charts
        document.addEventListener('DOMContentLoaded', function() {
            // Genres Chart
            const genresCtx = document.getElementById('genresChart').getContext('2d');
            new Chart(genresCtx, {
                type: 'doughnut',
                data: {
                    labels: ['Action', 'Drama', 'Comedy', 'Horror', 'Sci-Fi', 'Romance'],
                    datasets: [{
                        data: [25, 20, 18, 12, 15, 10],
                        backgroundColor: [
                            'rgba(102, 126, 234, 0.8)',
                            'rgba(118, 75, 162, 0.8)',
                            'rgba(240, 147, 251, 0.8)',
                            'rgba(245, 87, 108, 0.8)',
                            'rgba(79, 172, 254, 0.8)',
                            'rgba(0, 242, 254, 0.8)'
                        ],
                        borderWidth: 0
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                padding: 20,
                                usePointStyle: true
                            }
                        }
                    }
                }
            });

            // Activity Chart
const activityLabels = <?= json_encode(array_keys($activity_data)) ?>;
const activityCounts = <?= json_encode(array_values($activity_data)) ?>;

const ctx = document.getElementById('activityChart').getContext('2d');
new Chart(ctx, {
    type: 'bar',
    data: {
        labels: activityLabels,
        datasets: [{
            label: 'Reviews',
            data: activityCounts,
            backgroundColor: 'rgba(52, 152, 219, 0.6)',
            borderColor: 'rgba(41, 128, 185, 1)',
            borderWidth: 1,
            borderRadius: 6
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { display: false }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: { precision: 0 }
            }
        }
    }
});
        });

        // Add smooth scrolling and animations
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };

        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0)';
                }
            });
        }, observerOptions);

        document.querySelectorAll('.stats-card, .overview-card').forEach(card => {
            card.style.opacity = '0';
            card.style.transform = 'translateY(20px)';
            card.style.transition = 'all 0.5s ease';
            observer.observe(card);
        });
    </script>
</body>
</html>



