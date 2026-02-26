<?php //profile.php
require 'connection.php';
require 'header.php';
include 'header_html.php';
$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT username,profile_pic,created_at FROM users WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($username, $profile_pic, $created_at);
$stmt->fetch();
$stmt->close();

$date = new DateTime($created_at);
$joined_at = $date->format("F Y");


// Get stats counts
$ratings_count = 0;
$watchlist_count = 0;
$lists_count = 0;
$favorites_count = 0;

// Count ratings
$stmt = $conn->prepare("SELECT COUNT(*) FROM ratings WHERE reviewer_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($ratings_count);
$stmt->fetch();
$stmt->close();

// Count watchlist items
$stmt = $conn->prepare("SELECT COUNT(*) FROM watch_later WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($watchlist_count);
$stmt->fetch();
$stmt->close();

// Count favorites
$stmt = $conn->prepare("SELECT COUNT(*) FROM favorites WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($favorites_count);
$stmt->fetch();
$stmt->close();

// Count lists (assuming you have a lists table)
$stmt = $conn->prepare("SELECT COUNT(*) FROM clusters WHERE cluster_creator = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($lists_count);
$stmt->fetch();
$stmt->close();

//Clusters
$clusters = [];

$sql = "SELECT cluster_id,clus_name,cluster_cov
        FROM clusters WHERE cluster_creator = ?";

$stmt = $conn->prepare($sql);

if ($stmt === false) {
    die("Prepare failed: (" . $conn->errno . ") " . $conn->error);
}
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($clus_id, $clus_name, $cluster_cov);

while ($stmt->fetch()) {
    $clusters[] = [
        'cluster_id' => $clus_id,
        'clus_name'   => $clus_name,
        'cluster_cov'    => $cluster_cov
    ];
}
$stmt->close();

//saved clusters
$saved_clusters = [];

$sql = "SELECT c.cluster_id, c.clus_name, c.cluster_cov
        FROM cluster_saves cs
        INNER JOIN clusters c ON cs.cluster_id = c.cluster_id
        WHERE cs.user_id = ?";

$stmt = $conn->prepare($sql);

if ($stmt === false) {
    die("Prepare failed: (" . $conn->errno . ") " . $conn->error);
}

$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($clus_id, $clus_name, $cluster_cov);

while ($stmt->fetch()) {
    $saved_clusters[] = [
        'cluster_id'  => $clus_id,
        'clus_name'   => $clus_name,
        'cluster_cov' => $cluster_cov
    ];
}

$stmt->close();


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

//Favorites
$Favorites = [];

$sql = "SELECT m.movie_id, m.poster, m.title 
        FROM movies m
        INNER JOIN favorites f ON m.movie_id = f.movie_id
        WHERE f.user_id = ?";

$stmt = $conn->prepare($sql);

if ($stmt === false) {
    die("Prepare failed: (" . $conn->errno . ") " . $conn->error);
}
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($movie_id, $poster, $title);

while ($stmt->fetch()) {
    $Favorites[] = [
        'movie_id' => $movie_id,
        'poster'   => $poster,
        'title'    => $title
    ];
}
$stmt->close();

//review
$reviews = [];

$sql = "SELECT m.movie_id, m.title, r.rating_id, r.rating, r.review
        FROM movies m
        INNER JOIN ratings r ON m.movie_id = r.movie_id
        WHERE r.reviewer_id = ?
        ORDER BY r.review_date DESC LIMIT 4";

$stmt = $conn->prepare($sql);

if ($stmt === false) {
    die("Prepare failed: (" . $conn->errno . ") " . $conn->error);
}
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($movie_id, $title, $rating_id, $rating, $review_txt);

while ($stmt->fetch()) {
    $reviews[] = [
        'movie_id' => $movie_id,
        'title'    => $title,
        'rating_id' => $rating_id,
        'rating'   => $rating,
        'review'   => $review_txt
    ];
}
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="stylesuser.css">
    <style>
        .hero-section {
            position: relative;
            height: 300px;
            border-radius: 15px;
            overflow: hidden;
            margin-bottom: 30px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
        }

        .hero-overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(45deg, rgba(129, 129, 129, 0.7), var(--section-color));
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .hero-text {
            text-align: center;
            z-index: 2;

        }

        .hero-text h1 {
            font-size: 3rem;
            font-weight: bold;
            margin-bottom: 10px;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.8);
            color: var(--main-color);
        }

        .profile-sidebar {
            background-color: var(--section-color);
            border-radius: 20px;
            padding: 30px 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            position: sticky;
            top: 20px;
        }

        .profile-image {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            margin-bottom: 20px;
            transition: transform 0.3s ease;
        }

        .profile-image:hover {
            transform: scale(1.05);
        }

        .btn-custom {
            background-color: var(--main-color);
            border: none;
            border-radius: 25px;
            color: var(--dark-color);
            font-weight: 600;
            padding: 12px 20px;
            margin: 8px 0;
            transition: all 0.3s ease;

        }

        .btn-custom .bi {
            color: var(--dark-color);
        }

        .btn-custom:hover {
            transform: translateY(-2px);
            background-color: var(--hover-color);
            color: var(--dark-color);
        }

        /* Stats Dashboard Styles */
        .stats-dashboard {
            margin-top: 30px;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin-top: 20px;
        }

        .stat-card {
            background-color: var(--body-color);
            border-radius: 12px;
            padding: 20px;
            text-align: center;
            transition: all 0.3s ease;
            cursor: pointer;
            border: 2px solid transparent;
        }

        .stat-card:hover {
            transform: translateY(-3px);
        }

        .stat-label {
            color: var(--text-color);
            font-size: 0.9rem;
            font-weight: 500;
            margin-bottom: 8px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .stat-number {
            color: var(--text-color);
            font-size: 2rem;
            font-weight: bold;
            line-height: 1;
        }

        .more-options {
            position: relative;
            margin-top: 15px;
        }

        .more-btn {
            background-color: var(--section-color);
            border-radius: 12px;
            padding: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
            cursor: pointer;
            border: 2px solid transparent;
            text-decoration: none;
            color: var(--text-color);
        }

        .more-btn:hover {
            transform: translateY(-3px);
            border-color: #ffc107;
            color: #ffffff;
            text-decoration: none;
        }

        .more-icon {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 3px;
            margin-right: 10px;
        }

        .more-dot {
            width: 4px;
            height: 4px;
            background-color: currentColor;
            border-radius: 1px;
        }

        .content-section {
            background-color: var(--section-color);
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
        }

        .section-title {
            color: var(--text-color);
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 25px;
            position: relative;
            padding-bottom: 10px;
        }

        .section-title::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 50px;
            height: 3px;
            background-color: var(--main-color);
            border-radius: 2px;
        }

        .cards-container {
            display: flex;
            gap: 15px;
            overflow-x: auto;
            padding: 10px 0;


        }

        .cards-container a {
            text-decoration: none;
            color: var(--text-color);
        }

        .media-card {
            min-width: 140px;
            height: 200px;
            border-radius: 12px;
            background-color: var(--body-color);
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

        .post-card {
            background-color: var(--section-color);
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            border-left: 4px solid var(--main-color);
        }

        .post-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
        }

        .post-author {
            display: flex;
            align-items: center;
            margin-bottom: 15px;
        }

        .post-author img {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            border: 2px solid var(--main-color);
            margin-right: 12px;
        }

        .post-author h6 {
            color: var(--text-color);
            font-weight: 600;
            margin: 0;
        }

        .post-content {
            color: var(--text-color);
            line-height: 1.6;
            margin-bottom: 15px;
        }

        .post-actions {
            display: flex;
            gap: 10px;
        }

        .action-btn {
            border: none;
            border-radius: 20px;
            padding: 10px;
            font-size: 0.85rem;
            font-weight: 600;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .btn-report {
            background-color: var(--text-color);
            color: #dc3545;
            border: 1px solid #000;
        }

        .btn-report .bi {
            color: var(--dark-color);
        }

        .action-btn:hover {
            transform: translateY(-2px);
            background-color: #dc3545;
            color: var(--text-color);
        }

        .placeholder-card {
            background-color: #000;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #888;
            font-size: 0.8rem;
        }

        @media (max-width: 768px) {
            .hero-text h1 {
                font-size: 2rem;
            }

            .profile-sidebar {
                margin-bottom: 20px;
                position: relative;
            }

            .content-section {
                padding: 20px;
            }

            .stats-grid {
                gap: 10px;
            }

            .stat-card {
                padding: 15px;
            }

            .stat-number {
                font-size: 1.5rem;
            }
        }

        /* Profile Edit Modal Styles */
        .profile-edit-image {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            transition: all 0.3s ease;
        }

        .profile-pic-container {
            display: inline-block;
        }

        .profile-pic-container:hover .profile-edit-image {
            filter: brightness(0.7);
        }

        .profile-pic-overlay {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .profile-pic-container:hover .profile-pic-overlay {
            opacity: 1;
        }

        .form-control {
            background-color: var(--container-color);
            color: var(--dark-color);
        }

        .form-control:focus,
        .form-select:focus {
            box-shadow: 0 0 0 0.2rem rgba(123, 123, 123, 0.25) !important;

        }

        /* Username validation styles */
        .username-available {
            color: #28a745 !important;
            font-size: 0.875rem;
        }

        .username-taken {
            color: #dc3545 !important;
            font-size: 0.875rem;
        }

        .username-checking {
            color: var(--main-color) !important;
            font-size: 0.875rem;
        }

        /* Loading spinner */
        .btn-loading {
            position: relative;
            color: transparent !important;
        }

        .btn-loading::after {
            content: "";
            position: absolute;
            width: 16px;
            height: 16px;
            top: 50%;
            left: 50%;
            margin-left: -8px;
            margin-top: -8px;
            border-radius: 50%;
            border: 2px solid transparent;
            border-top-color: #000;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% {
                transform: rotate(0deg);
            }

            100% {
                transform: rotate(360deg);
            }
        }

        /* Success/Error Messages */
        .alert-floating {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 9999;
            min-width: 300px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
        }

        .modal-content {
            background-color: var(--body-color);
            color: var(--text-color);
        }

        .button2:hover {
            color: #dc3545;
        }

        .button2 .bi {
            color: var(--text-color);
        }

        .button2:hover {
            .bi {
                color: var(--dark-color);
            }
        }
    </style>

</head>

<body>

    <div class="container px-4 py-4 body">
        <!-- Hero Section -->
        <div class="hero-section">
            <video autoplay muted loop>
                <source src="C:\xampp\htdocs\FilmAura\uploads\videos\john wick.webm" type="video/webm">
            </video>
            <div class="hero-overlay">
                <div class="hero-text">
                    <h1>Welcome Back <?= htmlspecialchars($username) ?>!</h1>
                    <p class="lead">Continue watching your favorite content</p>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Profile Sidebar -->
            <div class="col-lg-3 col-md-4">
                <div class="profile-sidebar text-center">
                    <img src="<?= htmlspecialchars($profile_pic) ?>" alt="Profile Picture" class="profile-image">

                    <h5 class="text-white mb-3"><?= htmlspecialchars($username) ?></h5>
                    <p class="text-secondary">Member since <?= htmlspecialchars($joined_at) ?></p>

                    <button class="btn btn-custom w-100" onclick="openProfileEditModal()">
                        <i class="bi bi-pencil me-2"></i>Edit Profile
                    </button>

                    <button class="btn btn-custom w-100" onclick="logOut()">
                        <i class="bi bi-box-arrow-right me-2"></i>Log Out
                    </button>

                    <!-- Stats Dashboard -->
                    <div class="stats-dashboard">
                        <div class="stats-grid">
                            <div class="stat-card">
                                <div class="stat-label">Ratings</div>
                                <div class="stat-number"><?= $ratings_count ?></div>
                            </div>
                            <div class="stat-card">
                                <div class="stat-label">Watchlist</div>
                                <div class="stat-number"><?= $watchlist_count ?></div>
                            </div>
                            <div class="stat-card">
                                <div class="stat-label">Clusters</div>
                                <div class="stat-number"><?= $lists_count ?></div>
                            </div>
                            <div class="stat-card">
                                <div class="stat-label">Favorites</div>
                                <div class="stat-number"><?= $favorites_count ?></div>
                            </div>
                        </div>
                        <div class="more-options">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Main Content -->
            <div class="col-lg-9 col-md-8">
                <!-- Recently Viewed -->
                <div class="content-section">
                    <h2 class="section-title">Recently Viewed</h2>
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

                <!-- Watch Later -->
                <div class="content-section">
                    <h2 class="section-title">Watchlater</h2>
                    <div class="cards-container">
                        <?php foreach ($watchlater as $watch): ?>
                            <a href="movie_details.php?id=<?= $watch['movie_id'] ?>">
                                <div class="media-card">
                                    <img src="<?= htmlspecialchars($watch['poster']) ?>" alt="<?= htmlspecialchars($watch['title']) ?>">
                                </div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Favorites -->
                <div class="content-section">
                    <h2 class="section-title">Favorites</h2>
                    <div class="cards-container">
                        <?php foreach ($Favorites as $Favorite): ?>
                            <a href="movie_details.php?id=<?= $Favorite['movie_id'] ?>">
                                <div class="media-card">
                                    <img src="<?= htmlspecialchars($Favorite['poster']) ?>" alt="<?= htmlspecialchars($Favorite['title']) ?>">
                                </div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Clusters -->

                <div class="content-section">
                    <h2 class="section-title"> Your Clusters</h2>
                    <div class="cards-container">
                        <?php foreach ($clusters as $cluster): ?>
                            <div class="col-md-4">
                                <a href="cluster_details.php?id=<?= $cluster['cluster_id'] ?>">
                                    <div class="media-card">
                                        <img src="<?= htmlspecialchars($cluster['cluster_cov']) ?>" alt="<?= htmlspecialchars($cluster['clus_name']) ?>">
                                    </div>
                                    <p><?= htmlspecialchars($cluster['clus_name']) ?></p>
                                </a>
                            </div>
                        <?php endforeach; ?>



                    </div>
                </div>

                <!-- saved clusters -->
                <div class="content-section">
                    <h2 class="section-title"> Saved Clusters</h2>
                    <div class="cards-container">
                        <?php foreach ($saved_clusters as $saved_clus): ?>
                            <div class="col-md-4">
                                <a href="cluster_details.php?id=<?= $saved_clus['cluster_id'] ?>">
                                    <div class="media-card">
                                        <img src="<?= htmlspecialchars($saved_clus['cluster_cov']) ?>" alt="<?= htmlspecialchars($saved_clus['clus_name']) ?>">
                                    </div>
                                    <p><?= htmlspecialchars($saved_clus['clus_name']) ?></p>
                                </a>
                            </div>
                        <?php endforeach; ?>



                    </div>
                </div>

                <!-- Recent Reviews -->
                <div class="content-section">
                    <h2 class="section-title"> Recent Reviews</h2>
                    <div class="row">
                        <?php foreach ($reviews as $review): ?>
                            <div class="col-md-6">
                                <div class="post-card">
                                    <div class="post-author">
                                        <img src="<?= htmlspecialchars($profile_pic) ?>" alt="User Avatar">
                                        <div>
                                            <h6>Your Review</h6>
                                            <small class="text-secondary"><?= htmlspecialchars($review['title']) ?> - 2 hours ago</small>
                                        </div>
                                    </div>
                                    <div class="mb-2">
                                        <div class="d-flex align-items-center mb-2">
                                            <span class="me-2">Rating:</span>
                                            <div class="text-warning">
                                                <?php
                                                $rating = (float)$review['rating']; // rating from DB
                                                $maxStars = 5;
                                                for ($i = 1; $i <= $maxStars; $i++) {
                                                    if ($rating >= $i) {
                                                        echo '<i class="bi bi-star-fill"></i>';   // full star
                                                    } elseif ($rating >= ($i - 0.5)) {
                                                        echo '<i class="bi bi-star-half"></i>';   // half star
                                                    } else {
                                                        echo '<i class="bi bi-star"></i>';        // empty star
                                                    }
                                                }
                                                ?>
                                                <span class="text-secondary ms-2"><?= htmlspecialchars($review['rating']) ?>/5</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="post-content">
                                        <?= htmlspecialchars($review['review']) ?>
                                    </div>
                                    <div class="post-actions">
                                        <button class="action-btn btn-report"
                                            onclick="deleteReview(<?= (int)$review['rating_id'] ?>, this)">
                                            <i class="bi bi-trash me-1"></i>Delete
                                        </button>

                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

            </div>
        </div>
    </div>
    <!-- Profile Edit Modal -->
    <div class="modal fade" id="profileEditModal" tabindex="-1" aria-labelledby="profileEditModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header border-bottom border-secondary">
                    <h5 class="modal-title" id="profileEditModalLabel">
                        <i class="bi bi-person-gear me-2"></i>Edit Profile
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <form id="profileEditForm" enctype="multipart/form-data">
                    <div class="modal-body">
                        <!-- Profile Picture Section -->
                        <div class="row mb-4">
                            <div class="col-md-4 text-center">
                                <div class="profile-pic-container position-relative">
                                    <img src="<?= htmlspecialchars($profile_pic) ?>" alt="Profile Picture"
                                        class="profile-edit-image mb-3" id="profilePreview">
                                    <div class="profile-pic-overlay">
                                        <label for="profilePicInput" class="btn btn-sm">
                                            <i class="bi bi-camera"></i> Change
                                        </label>
                                        <small class="d-block" style="color: var(--text-color);">JPG,PNG (max:5mb)</small>
                                    </div>
                                </div>
                                <input type="file" id="profilePicInput" name="profile_pic" accept="image/*" class="d-none">

                            </div>

                            <div class="col-md-8">
                                <!-- Username -->
                                <div class="mb-3">
                                    <label for="username" class="form-label ">Username</label>
                                    <input type="text" class="form-control  border-0"
                                        id="username" name="username" value="<?= htmlspecialchars($username) ?>" required>
                                    <div id="usernameStatus" class="mt-1"></div>
                                </div>
                            </div>
                        </div>

                        <!-- Data Management Section -->
                        <div class="data-management-section mb-4">
                            <h6 class=" mb-3">Data Management</h6>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <button type="button" class="btn btn-outline-light button2  w-100" onclick="clearRecentlyWatched()">
                                        <i class="bi bi-clock-history me-2"></i>Clear Recently Watched
                                    </button>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <button type="button" class="btn btn-outline-light button2 w-100" onclick="clearFavorites()">
                                        <i class="bi bi-heart me-2"></i>Clear Favorites
                                    </button>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <button type="button" class="btn btn-outline-light button2 w-100" onclick="clearWatchlist()">
                                        <i class="bi bi-bookmark me-2"></i>Clear Watchlist
                                    </button>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <button type="button" class="btn btn-outline-light button2 w-100" onclick="deleteAllClusters()">
                                        <i class="bi bi-collection me-2"></i>Delete All Clusters
                                    </button>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <button type="button" class="btn btn-outline-light button2 w-100" onclick="deleteAllReviews()">
                                        <i class="bi bi-star me-2"></i>Delete All Reviews
                                    </button>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <button type="button" class="btn btn-outline-light button2 w-100" onclick="deleteAllData()">
                                        <i class="bi bi-trash me-2"></i>Delete All Data
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Account Deletion -->
                        <div class="danger-zone">
                            <h6 class="text-danger mb-3">
                                <i class="bi bi-exclamation-triangle me-2"></i>Warning
                            </h6>
                            <button type="button" class="btn btn-danger w-100" onclick="showDeleteAccountModal()">
                                <i class="bi bi-person-x me-2"></i>Delete Account
                            </button>
                            <small class="text-secondary d-block mt-2">This action cannot be undone. All your data will be permanently deleted.</small>
                        </div>
                    </div>

                    <div class="modal-footer border-top border-secondary">
                        <button type="button" class="btn btn-outline-light" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn button" id="saveChangesBtn">
                            <i class="bi bi-check-circle me-2"></i>Save Changes
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Delete Account Confirmation Modal -->
    <div class="modal fade" id="deleteAccountModal" tabindex="-1" aria-labelledby="deleteAccountModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content ">
                <div class="modal-header border-bottom ">
                    <h5 class="modal-title text-danger" id="deleteAccountModalLabel">
                        <i class="bi bi-exclamation-triangle me-2"></i>Delete Account
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-danger">
                        <h6 class="alert-heading">Are you absolutely sure?</h6>
                        <p class="mb-0">This action <strong>cannot be undone</strong>. This will permanently delete your account and remove all your data including:</p>
                        <ul class="mt-2 mb-0">
                            <li>Profile information</li>
                            <li>All ratings and reviews</li>
                            <li>Watchlist and favorites</li>
                            <li>All clusters you've created</li>
                            <li>Recently watched history</li>
                        </ul>
                    </div>
                    <div class="mb-3">
                        <label for="confirmUsername" class="form-label text-white">Type your username <strong><?= htmlspecialchars($username) ?></strong> to confirm:</label>
                        <input type="text" class="form-control  "
                            id="confirmUsername" placeholder="Enter your username">
                    </div>
                </div>
                <div class="modal-footer border-top border-danger">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-danger" id="confirmDeleteBtn" disabled onclick="deleteAccount()">
                        <i class="bi bi-person-x me-2"></i>I understand, delete my account
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Add interactive functionality
        document.querySelectorAll('.action-btn').forEach(btn => {
            btn.addEventListener('click', function(e) {
                e.preventDefault();

                // Add click feedback
                this.style.transform = 'scale(0.95)';
                setTimeout(() => {
                    this.style.transform = 'translateY(-2px)';
                }, 150);

                // Handle like/dislike logic
                if (this.classList.contains('btn-like')) {
                    const count = parseInt(this.textContent.match(/\d+/)[0]) + 1;
                    this.innerHTML = `<i class="bi bi-hand-thumbs-up me-1"></i>${count}`;
                } else if (this.classList.contains('btn-dislike')) {
                    const count = Math.max(0, parseInt(this.textContent.match(/\d+/)[0]) + 1);
                    this.innerHTML = `<i class="bi bi-hand-thumbs-down me-1"></i>${count}`;
                }
            });
        });

        // Add hover effects to media cards
        document.querySelectorAll('.media-card').forEach(card => {
            card.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-5px) scale(1.02)';
            });

            card.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0) scale(1)';
            });
        });

        // Add hover effects to stat cards
        document.querySelectorAll('.stat-card').forEach(card => {
            card.addEventListener('click', function() {
                // Add click feedback
                this.style.transform = 'scale(0.95)';
                setTimeout(() => {
                    this.style.transform = 'translateY(-3px)';
                }, 150);
            });
        });

        function logOut() {
            window.location.href = "logout.php";
        }

        document.addEventListener('DOMContentLoaded', function() {
            const originalUsername = '<?= htmlspecialchars($username) ?>';
            let usernameCheckTimeout;

            // Profile picture preview
            const profilePicInput = document.getElementById('profilePicInput');
            const profilePreview = document.getElementById('profilePreview');

            profilePicInput.addEventListener('change', function(e) {
                const file = e.target.files[0];
                if (file) {
                    // Validate file size (5MB)
                    if (file.size > 5 * 1024 * 1024) {
                        showAlert('File size must be less than 5MB', 'error');
                        return;
                    }

                    // Validate file type
                    if (!file.type.startsWith('image/')) {
                        showAlert('Please select a valid image file', 'error');
                        return;
                    }

                    const reader = new FileReader();
                    reader.onload = function(e) {
                        profilePreview.src = e.target.result;
                    };
                    reader.readAsDataURL(file);
                }
            });

            // Username validation
            const usernameInput = document.getElementById('username');
            const usernameStatus = document.getElementById('usernameStatus');
            const saveBtn = document.getElementById('saveChangesBtn');

            usernameInput.addEventListener('input', function() {
                const username = this.value.trim();

                // Clear previous timeout
                clearTimeout(usernameCheckTimeout);

                if (username === originalUsername) {
                    usernameStatus.innerHTML = '';
                    saveBtn.disabled = false;
                    return;
                }

                if (username.length < 3) {
                    usernameStatus.innerHTML = '<small class="username-taken"><i class="bi bi-x-circle me-1"></i>Username must be at least 3 characters</small>';
                    saveBtn.disabled = true;
                    return;
                }

                usernameStatus.innerHTML = '<small class="username-checking"><i class="bi bi-clock me-1"></i>Checking availability...</small>';
                saveBtn.disabled = true;

                // Debounce username check
                usernameCheckTimeout = setTimeout(() => {
                    checkUsernameAvailability(username);
                }, 500);
            });

            // Delete account confirmation
            const confirmUsernameInput = document.getElementById('confirmUsername');
            const confirmDeleteBtn = document.getElementById('confirmDeleteBtn');

            confirmUsernameInput.addEventListener('input', function() {
                confirmDeleteBtn.disabled = this.value !== originalUsername;
            });

            // Form submission
            const profileEditForm = document.getElementById('profileEditForm');
            profileEditForm.addEventListener('submit', function(e) {
                e.preventDefault();

                if (saveBtn.disabled) {
                    showAlert('Please fix the errors before saving', 'error');
                    return;
                }

                // Show loading state
                saveBtn.classList.add('btn-loading');
                saveBtn.disabled = true;

                // Create FormData object
                const formData = new FormData(this);

                // Send data to PHP backend
                fetch('update_profile.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.text())
                    .then(text => {
                        // Try to parse as JSON, if it fails show the raw response
                        try {
                            return JSON.parse(text);
                        } catch (e) {
                            console.error('Server response:', text);
                            throw new Error('Invalid server response');
                        }
                    })
                    .then(data => {
                        // Reset button
                        saveBtn.classList.remove('btn-loading');
                        saveBtn.disabled = false;

                        if (data.success) {
                            showAlert(data.message, 'success');

                            // Close modal
                            const modal = bootstrap.Modal.getInstance(document.getElementById('profileEditModal'));
                            modal.hide();

                            // Reload page to reflect changes
                            setTimeout(() => {
                                location.reload();
                            }, 1500);
                        } else {
                            showAlert(data.message, 'error');
                        }
                    })
                    .catch(error => {
                        // Reset button
                        saveBtn.classList.remove('btn-loading');
                        saveBtn.disabled = false;

                        showAlert('An error occurred. Please try again.', 'error');
                        console.error('Error:', error);
                    });
            });
        });

        function checkUsernameAvailability(username) {
            fetch('check_username.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'username=' + encodeURIComponent(username)
                })
                .then(response => response.text())
                .then(text => {
                    try {
                        return JSON.parse(text);
                    } catch (e) {
                        console.error('Server response:', text);
                        throw new Error('Invalid server response');
                    }
                })
                .then(data => {
                    const usernameStatus = document.getElementById('usernameStatus');
                    const saveBtn = document.getElementById('saveChangesBtn');

                    if (data.available) {
                        usernameStatus.innerHTML = '<small class="username-available"><i class="bi bi-check-circle me-1"></i>Username is available</small>';
                        saveBtn.disabled = false;
                    } else {
                        usernameStatus.innerHTML = '<small class="username-taken"><i class="bi bi-x-circle me-1"></i>Username is already taken</small>';
                        saveBtn.disabled = true;
                    }
                })
                .catch(error => {
                    console.error('Error checking username:', error);
                    const usernameStatus = document.getElementById('usernameStatus');
                    usernameStatus.innerHTML = '<small class="username-taken"><i class="bi bi-exclamation-triangle me-1"></i>Error checking username</small>';
                });
        }

        function clearRecentlyWatched() {
            if (confirm('Are you sure you want to clear your recently watched history? This action cannot be undone.')) {
                performDataAction('clear_recently_watched');
            }
        }

        function clearFavorites() {
            if (confirm('Are you sure you want to clear all your favorites? This action cannot be undone.')) {
                performDataAction('clear_favorites');
            }
        }

        function clearWatchlist() {
            if (confirm('Are you sure you want to clear your watchlist? This action cannot be undone.')) {
                performDataAction('clear_watchlist');
            }
        }

        function deleteAllClusters() {
            if (confirm('Are you sure you want to delete all your clusters? This action cannot be undone.')) {
                performDataAction('delete_all_clusters');
            }
        }

        function deleteAllReviews() {
            if (confirm('Are you sure you want to delete all your Reviews? This action cannot be undone.')) {
                performDataAction('delete_all_reviews');
            }
        }

        function deleteAllData() {
            if (confirm('Are you sure you want to clear all your data? This action cannot be undone.')) {
                performDataAction('delete_all_data');
            }
        }

        function performDataAction(action) {
            fetch('profile_actions.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'action=' + encodeURIComponent(action)
                })
                .then(response => response.text())
                .then(text => {
                    try {
                        return JSON.parse(text);
                    } catch (e) {
                        console.error('Server response:', text);
                        throw new Error('Invalid server response');
                    }
                })
                .then(data => {
                    if (data.success) {
                        showAlert(data.message, 'success');
                        setTimeout(() => location.reload(), 1500);
                    } else {
                        showAlert(data.message, 'error');
                    }
                })
                .catch(error => {
                    showAlert('An error occurred. Please try again.', 'error');
                    console.error('Error:', error);
                });
        }

        function showDeleteAccountModal() {
            const modal = new bootstrap.Modal(document.getElementById('deleteAccountModal'));
            modal.show();
        }

        function deleteAccount() {
            const confirmUsername = document.getElementById('confirmUsername').value;
            const originalUsername = '<?= htmlspecialchars($username) ?>';

            if (confirmUsername !== originalUsername) {
                showAlert('Username confirmation does not match', 'error');
                return;
            }

            fetch('delete_account.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'confirm=true'
                })
                .then(response => response.text())
                .then(text => {
                    try {
                        return JSON.parse(text);
                    } catch (e) {
                        console.error('Server response:', text);
                        throw new Error('Invalid server response');
                    }
                })
                .then(data => {
                    if (data.success) {
                        showAlert('Account deleted successfully. Redirecting...', 'success');
                        setTimeout(() => {
                            window.location.href = 'login-register.php';
                        }, 2000);
                    } else {
                        showAlert(data.message, 'error');
                    }
                })
                .catch(error => {
                    showAlert('An error occurred. Please try again.', 'error');
                    console.error('Error:', error);
                });
        }

        function showAlert(message, type) {
            // Remove existing alerts
            const existingAlerts = document.querySelectorAll('.alert-floating');
            existingAlerts.forEach(alert => alert.remove());

            const alertClass = type === 'success' ? 'alert-success' : 'alert-danger';
            const iconClass = type === 'success' ? 'bi-check-circle' : 'bi-exclamation-triangle';

            const alert = document.createElement('div');
            alert.className = `alert ${alertClass} alert-floating alert-dismissible fade show`;
            alert.innerHTML = `
                <i class="bi ${iconClass} me-2"></i>
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            `;

            document.body.appendChild(alert);

            // Auto remove after 5 seconds
            setTimeout(() => {
                if (alert.parentNode) {
                    alert.remove();
                }
            }, 5000);
        }

        // Update the Edit Profile button click handler
        function openProfileEditModal() {
            const modal = new bootstrap.Modal(document.getElementById('profileEditModal'));
            modal.show();
        }

        function deleteReview(reviewId, button) {
            if (!confirm("Are you sure you want to delete this review?")) return;

            fetch("delete_review.php", {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json"
                    },
                    body: JSON.stringify({
                        rating_id: reviewId
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // remove the review card from DOM
                        let card = button.closest(".col-md-6");
                        card.remove();
                        alert("Review deleted successfully!");
                    } else {
                        alert("Error: " + data.message);
                    }
                })
                .catch(error => {
                    console.error("Error:", error);
                    alert("Something went wrong. Try again.");
                });
        }
    </script>
</body>
<footer class="pt-5 pb-4" id="footer">
    <?php include 'footer.php'; ?>
</footer>

</html>