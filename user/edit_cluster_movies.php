<?php
// edit_cluster_movies.php
require 'connection.php';
require 'header.php';
include 'header_html.php';

$cluster_id = intval($_GET['cluster_id'] ?? 0);
if ($cluster_id <= 0) {
    die("Invalid cluster ID");
}

// Fetch cluster details
$cluster_sql = "SELECT clus_name, clus_descr FROM clusters WHERE cluster_id = ?";
$cluster_stmt = $conn->prepare($cluster_sql);
$cluster_stmt->bind_param("i", $cluster_id);
$cluster_stmt->execute();
$cluster_result = $cluster_stmt->get_result();
$cluster = $cluster_result->fetch_assoc();
$cluster_stmt->close();

// Fetch cluster movies
$sql = "SELECT m.movie_id, m.title, m.release_year, m.poster
        FROM movies m
        INNER JOIN cluster_movies cm ON m.movie_id = cm.movie_id
        WHERE cm.cluster_id = ?";
$stmt = $conn->prepare($sql);
if (!$stmt) {
    die("SQL prepare failed: " . $conn->error);
}
$stmt->bind_param("i", $cluster_id);
$stmt->execute();
$result = $stmt->get_result();
$movies = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Cluster Movies</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="\FilmAura\user\styles.css">
    <link rel="stylesheet" href="stylesuser.css">
    <style>

        .cluster-header {
            margin-bottom: 20px;
            text-align: center;
        }

        .cluster-header h1 {
            margin: 0;
            color: var(--main-color);
            font-weight: 400;
            line-height: 2;
        }

        .cluster-header p {
            margin: 5px 0 0;
            color: #bbb;
            font-weight: 400;
        }

        #search-container {
            position: relative;
            max-width: 680px;
            margin: 0 auto;
            z-index: 1000;
        }

        #movieSearch {
            width: 100%;
            padding: 12px 16px;
            border-radius: 10px;
            border: 2px solid rgba(242, 242, 242, 0.14);
            background: var(--container-color);
            color: var(--dark-color);
        }

        #movieSearch:focus {
            outline: none;
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.6);
        }


        #searchResults {
            background: #222;
            border-radius: 5px;
            margin-bottom: 20px;
        }

        .search-result-item {
            padding: 10px;
            border-bottom: 1px solid #333;
            cursor: pointer;
        }

        .search-result-item:hover {
            background: #333;
        }

        .movie-card1 {
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: #2a2a2a;
            padding: 10px;
            border-radius: 8px;
            margin: 8px 0;
        }

        .movie-card1 img {
            width: 60px;
            height: 90px;
            border-radius: 4px;
            object-fit: cover;
        }

        .movie-info {
            flex-grow: 1;
            margin-left: 10px;
        }

        .movie-title {
            font-weight: bold;
            color: #f5c518;
        }

        .delete-movie{
            color: #fff;
            background: #444;
            padding: 6px 10px;
            border-radius: 5px;
            cursor: pointer;
            transition: background 0.2s ease;
        }

        .delete-movie:hover {
            background: #e74c3c;
        }

        .save-btn {
            display: block;
            margin: 20px auto;
            padding: 10px 20px;
            background: #129d4cff;
            border: none;
            border-radius: 6px;
            color: #fff;
            font-size: 16px;
            cursor: pointer;
        }

        .save-btn:disabled {
            background: #555;
            cursor: not-allowed;
        }

        .new {
            border: 2px solid #129d4cff;
        }
    </style>
</head>

<body>
    <div class="container">

        <!-- Cluster Name & Description -->
        <div class="cluster-header">
            <h1 class="display-4"><?= htmlspecialchars($cluster['clus_name']) ?></h1>
            <p><?= htmlspecialchars($cluster['clus_descr']) ?></p>
        </div>

        <div id="search-container">
            <input type="text" id="movieSearch" placeholder="Search for movies to add...">
            <div id="searchResults"></div>
        </div>


        <h2>Movies in this Cluster</h2>
        <div id="clusterMovies">
            <?php foreach ($movies as $movie): ?>
                <div class="movie-card1" data-movie-id="<?= $movie['movie_id'] ?>">
                    <img src="<?= htmlspecialchars($movie['poster']) ?>" alt="<?= htmlspecialchars($movie['title']) ?>">
                    <div class="movie-info">
                        <div class="movie-title"><?= htmlspecialchars($movie['title']) ?></div>
                        <div>Year: <?= htmlspecialchars($movie['release_year']) ?></div>
                    </div>
                    <i class="bi bi-trash delete-movie" title="Remove"></i>
                </div>
            <?php endforeach; ?>
        </div>

        <button class="save-btn" id="saveChanges" disabled>💾 Save Changes</button>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        const clusterId = <?= $cluster_id ?>;
        let pendingMovies = [];

        // SEARCH & ADD FUNCTIONALITY
        $("#movieSearch").on("keyup", function() {
            let query = $(this).val().trim();
            if (query.length < 2) {
                $("#searchResults").empty();
                return;
            }

            $.post("clus_search.php", {
                query: query
            }, function(data) {
                $("#searchResults").html(data);

                $(".search-result-item").off("click").on("click", function() {
                    if ($(this).hasClass("no-hover")) return;

                    const movieId = $(this).data("id");
                    const title = $(this).find(".search-result-title").text();
                    const year = $(this).data("year");
                    const poster = $(this).data("poster");

                    if (pendingMovies.includes(movieId) || $(`.movie-card[data-movie-id='${movieId}']`).length > 0) {
                        alert("Movie already added.");
                        return;
                    }

                    pendingMovies.push(movieId);

                    $("#clusterMovies").append(`
                <div class="movie-card1 new" data-movie-id="${movieId}">
                    <img src="${poster}" alt="${title}">
                    <div class="movie-info">
                        <div class="movie-title">${title}</div>
                        <div>Year: ${year}</div>
                    </div>
                    <button class="remove-temp btn btn-sm btn-warning">Remove</button>
                </div>
            `);

                    $(".remove-temp").last().on("click", function() {
                        const card = $(this).closest(".movie-card1");
                        const idToRemove = card.data("movie-id");
                        pendingMovies = pendingMovies.filter(id => id !== idToRemove);
                        card.remove();
                        toggleSaveButton();
                    });

                    $("#searchResults").empty();
                    $("#movieSearch").val("");
                    toggleSaveButton();
                });
            });
        });

        // SAVE CHANGES
        $("#saveChanges").on("click", function() {
            if (pendingMovies.length === 0) return;

            $.ajax({
                url: "save_cluster_movies.php",
                type: "POST",
                data: {
                    cluster_id: clusterId,
                    movies: pendingMovies
                },
                dataType: "json",
                success: function(response) {
                    if (response.success) {
                        alert(response.message);
                        location.reload();
                    } else {
                        alert("Error: " + response.message);
                    }
                },
                error: function(xhr) {
                    alert("Request failed: " + xhr.statusText);
                }
            });
        });

        // DELETE EXISTING MOVIE
        $(document).on("click", ".delete-movie", function() {
            if (!confirm("Remove this movie from cluster?")) return;

            const card = $(this).closest(".movie-card1");
            const movieId = card.data("movie-id");

            $.post("delete_cluster_movie.php", {
                    cluster_id: clusterId,
                    movie_id: movieId
                },
                function(result) {
                    if (result.success) {
                        card.remove();
                    } else {
                        alert(result.message);
                    }
                },
                "json"
            );
        });

        // ENABLE/DISABLE SAVE BUTTON
        function toggleSaveButton() {
            $("#saveChanges").prop("disabled", pendingMovies.length === 0);
        }
    </script>
    <footer class="pt-5 pb-4" id="footer">
    <?php include 'footer.php'; ?>
  </footer>
</body>

</html>