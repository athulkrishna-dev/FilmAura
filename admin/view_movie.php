<?php
session_start();
require 'C:\xampp\htdocs\FilmAura\connection.php';
require 'admin_header.php';
$movie_id = intval($_GET['id'] ?? 0);
if (!$movie_id) die("Movie ID missing.");

// === Fetch Movie Details ===
$movie = $conn->query("SELECT * FROM movies WHERE movie_id=$movie_id")->fetch_assoc();
if (!$movie) die("Movie not found.");

// === Fetch Genres & Actors ===
$movie_genres = $conn->query("SELECT g.genre_id, g.name FROM genres g JOIN genre_movie gm ON g.genre_id=gm.genre_id WHERE gm.movie_id=$movie_id")->fetch_all(MYSQLI_ASSOC);
$movie_actors = $conn->query("SELECT a.actor_id, a.name FROM actors a JOIN movie_actors ma ON a.actor_id=ma.actor_id WHERE ma.movie_id=$movie_id")->fetch_all(MYSQLI_ASSOC);

// === Fetch All Genres & Actors for Dropdowns ===
$all_genres = $conn->query("SELECT * FROM genres")->fetch_all(MYSQLI_ASSOC);
$all_actors = $conn->query("SELECT * FROM actors ORDER BY name ASC")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>View Movie Details<?= htmlspecialchars($movie['title']) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
<link rel="stylesheet" href="newadmin.css">
<style>
#poster-preview { max-height: 350px; object-fit: cover; width: 100%; }
.card{background-color: var(--container-color);}
</style>
</head>
<body>
<div class="container py-4">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="h4 mb-0 fw-bold ">Edit Movie - <?= htmlspecialchars($movie['title']) ?></h2>
        <form class="ajax-form" method="post" action="movie_actions.php" onsubmit="return confirm('Delete this movie?');">
            <input type="hidden" name="action" value="delete_movie">
            <input type="hidden" name="movie_id" value="<?= $movie_id ?>">
            <button class="btn btn-danger"><i class="bi bi-trash"></i> Delete</button>
        </form>
    </div>

    <div class="row g-4">
        <!-- === Poster Section === -->
        <div class="col-md-3">
            <div class="card shadow-sm">
                <img id="poster-preview" src="<?= htmlspecialchars($movie['poster']) ?>" class="card-img-top" alt="Poster">
                <div class="card-body">
                    <form class="ajax-form" action="movie_actions.php" method="post" enctype="multipart/form-data">
                        <input type="file" name="poster" class="form-control mb-2" accept="image/*">
                        <input type="hidden" name="movie_id" value="<?= $movie_id ?>">
                        <input type="hidden" name="action" value="update_poster">
                        <button class="btn btn-outline-primary w-100" type="submit">
                            <i class="bi bi-upload"></i> Update Poster
                        </button>
                    </form>
                    <?php if (!empty($movie['trailer_link'])): ?>
                        <a href="<?= htmlspecialchars($movie['trailer_link']) ?>" target="_blank" class="btn btn-outline-secondary w-100 mt-2">
                            <i class="bi bi-play-btn"></i> Watch Trailer
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- === Movie Details Section === -->
        <div class="col-md-8">
            <div class="card shadow-sm mb-3">
                <div class="card-body">
                    <form class="ajax-form" action="movie_actions.php" method="post">
                        <input type="hidden" name="movie_id" value="<?= $movie_id ?>">
                        <input type="hidden" name="action" value="update_movie">

                        <div class="mb-3">
                            <label class="form-label">Title</label>
                            <input type="text" name="title" class="form-control" value="<?= htmlspecialchars($movie['title']) ?>" required>
                        </div>

                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Release Year</label>
                                <input type="number" name="release_year" class="form-control" value="<?= $movie['release_year'] ?>" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Runtime (min)</label>
                                <input type="number" name="runtime" class="form-control" value="<?= $movie['runtime'] ?>" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Rating</label>
                                <input type="number" step="0.1" min="0" max="10" name="rating" class="form-control" value="<?= $movie['rating'] ?>">
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Director</label>
                                <input type="text" name="director" class="form-control" value="<?= htmlspecialchars($movie['director']) ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Writer</label>
                                <input type="text" name="writer" class="form-control" value="<?= htmlspecialchars($movie['writer']) ?>">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Trailer Link</label>
                            <input type="url" name="trailer_link" class="form-control" value="<?= htmlspecialchars($movie['trailer_link']) ?>">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-select">
                                <option value="released" <?= $movie['status'] == 'released' ? 'selected' : '' ?>>Released</option>
                                <option value="upcoming" <?= $movie['status'] == 'upcoming' ? 'selected' : '' ?>>Upcoming</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea name="description" class="form-control" rows="4"><?= htmlspecialchars($movie['description']) ?></textarea>
                        </div>

                        <button class="btn btn-success w-100"><i class="bi bi-save"></i> Save Changes</button>
                    </form>
                </div>
            </div>

            <!-- === Genre Management === -->
            <div class="card shadow-sm mb-3">
                <div class="card-body">
                    <h5>Genres</h5>
                    <ul class="list-group mb-3">
                        <?php foreach ($movie_genres as $g): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <?= htmlspecialchars($g['name']) ?>
                                <form class="ajax-form" action="movie_actions.php" method="post">
                                    <input type="hidden" name="action" value="remove_genre">
                                    <input type="hidden" name="movie_id" value="<?= $movie_id ?>">
                                    <input type="hidden" name="genre_id" value="<?= $g['genre_id'] ?>">
                                    <button class="btn btn-sm btn-danger"><i class="bi bi-x"></i></button>
                                </form>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <form class="ajax-form" action="movie_actions.php" method="post" class="row g-2">
                        <input type="hidden" name="action" value="add_genre">
                        <input type="hidden" name="movie_id" value="<?= $movie_id ?>">
                        <div class="row g-2">
                            <div class="col-8">
                                <select name="genre_id" class="form-select" required>
                                    <option value="">Select Genre</option>
                                    <?php foreach ($all_genres as $g): ?>
                                        <option value="<?= $g['genre_id'] ?>"><?= htmlspecialchars($g['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-4"><button class="btn btn-primary w-100">Add</button></div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- === Actor Management === -->
            <div class="card shadow-sm mb-3">
                <div class="card-body">
                    <h5>Actors</h5>
                    <ul class="list-group mb-3">
                        <?php foreach ($movie_actors as $a): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <?= htmlspecialchars($a['name']) ?>
                                <form class="ajax-form" action="movie_actions.php" method="post">
                                    <input type="hidden" name="action" value="remove_actor">
                                    <input type="hidden" name="movie_id" value="<?= $movie_id ?>">
                                    <input type="hidden" name="actor_id" value="<?= $a['actor_id'] ?>">
                                    <button class="btn btn-sm btn-danger"><i class="bi bi-x"></i></button>
                                </form>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <form class="ajax-form" action="movie_actions.php" method="post" class="row g-2">
                        <input type="hidden" name="action" value="add_actor">
                        <input type="hidden" name="movie_id" value="<?= $movie_id ?>">
                        <div class="row g-2">
                            <div class="col-8">
                                <select name="actor_id" class="form-select" required>
                                    <option value="">Select Actor</option>
                                    <?php foreach ($all_actors as $a): ?>
                                        <option value="<?= $a['actor_id'] ?>"><?= htmlspecialchars($a['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-4"><button class="btn btn-primary w-100">Add</button></div>
                        </div>
                    </form>
                </div>
            </div>

        </div>
    </div>
</div>

<script>
document.querySelectorAll(".ajax-form").forEach(form => {
    form.addEventListener("submit", async function (e) {
        e.preventDefault();

        const formData = new FormData(this);

        //  Fix: Always add movie_id correctly (if input exists)
        const movieIdInput = document.querySelector("#movie_id");
        if (movieIdInput) {
            formData.set("movie_id", movieIdInput.value); // Ensure correct value
        }

        //  Fix: Use a proper endpoint instead of relying on form.action if it’s wrong
        const endpoint = this.getAttribute("data-endpoint") || "movie_actions.php";

        try {
            const response = await fetch(endpoint, { method: "POST", body: formData });

            // If server accidentally sends HTML, prevent JSON parse error
            const text = await response.text();
            let result;
            try {
                result = JSON.parse(text);
            } catch {
                console.error("Server did not return JSON:", text);
                alert("Unexpected server response.");
                return;
            }

            if (result.success) {
                if (result.newPoster) {
                    document.getElementById("poster-preview").src = result.newPoster;
                }
                if (result.redirect) {
                    window.location.href = result.redirect;
                } else {
                    location.reload();
                }
            } else {
                alert(result.message || "Something went wrong.");
            }
        } catch (err) {
            console.error("Fetch error:", err);
            alert("Failed to communicate with server.");
        }
    });
});
</script>

</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
