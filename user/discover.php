<?php
include 'C:\xampp\htdocs\FilmAura\user\connection.php';
require 'header.php';
include 'header_html.php';
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Discover</title>
    <!-- bootstrap icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css" />
    <!-- bootsrap css -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.6/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-4Q6Gf2aSP4eDXB8Miphtr37CMZZQ5oXLH2yaXMJ2w8e2ZtHTl7GptT4jmndRuHDT" crossorigin="anonymous">
    <link rel="stylesheet" href="stylesuser.css">
    <link rel="stylesheet" href="styles.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <style>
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
    </style>
</head>

<body>

    <div class="container my-4 body">

        <!-- Filter Toggle -->
        <button class="btn button mb-3" type="button" data-bs-toggle="collapse" data-bs-target="#filterSection">
            <i class="bi bi-funnel"></i> Filters
        </button>

        <!-- Filter Section -->
        <div class="collapse mb-4" id="filterSection">
            <div class="card card-body " style="background-color: var(--section-color);">
                <form id="filterForm" class="row g-3">
                    <!-- Genre -->
                    <div class="col-md-4">
                        <label class="form-label">Genre</label>
                        <select class="form-select" name="genre" id="genre-filter">
                            <option value="">All</option>
                            <?php
                            $genres = $conn->query("SELECT * FROM genres ORDER BY name");
                            while ($g = $genres->fetch_assoc()) {
                                echo "<option value='{$g['genre_id']}'>{$g['name']}</option>";
                            }
                            ?>
                        </select>
                    </div>
                    <!-- Year -->
                    <div class="col-md-4">
                        <label class="form-label">Year</label>
                        <input type="number" class="form-control" name="year" id="year-filter"
                            placeholder="e.g. 2023" min="1900" max="2030">
                    </div>
                    <!-- Rating -->
                    <div class="col-md-4">
                        <label class="form-label">Min Rating</label>
                        <select class="form-select" name="rating" id="rating-filter">
                            <option value="">Any</option>
                            <option value="1">1+</option>
                            <option value="2">2+</option>
                            <option value="3">3+</option>
                            <option value="4">4+</option>
                            <option value="5">5+</option>
                        </select>
                    </div>
                    <!-- Clear Button -->
                    <div class="col-12">
                        <button type="button" class="btn btn-outline-light btn-sm" id="clearFilters">
                            Clear All
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Movies -->
        <div id="movie-container" class="row g-4"></div>

        <div id="loading" class="text-center my-3" style="display:none;">
            <div class="spinner-border text-light"></div>
        </div>

        <div id="no-results" class="text-center text-muted my-5" style="display:none;">
            <i class="bi bi-search display-1"></i>
            <h5>No movies found.</h5>
        </div>

    </div>

    <script>
        $(function() {
            let offset = 0;
            const limit = 20;
            let loading = false;
            let endReached = false;
            let debounceTimer;

            function getFilters() {
                return {
                    genre: $("#genre-filter").val(),
                    year: $("#year-filter").val(),
                    rating: $("#rating-filter").val(),
                    offset: offset,
                    limit: limit
                };
            }

            function loadMovies(reset = false) {
                if (loading) return;
                if (reset) {
                    offset = 0;
                    endReached = false;
                    $("#movie-container").empty();
                    $("#no-results").hide();
                }
                if (endReached) return;

                loading = true;
                $("#loading").show();

                $.get("filter_movies.php", getFilters(), function(data) {
                    loading = false;
                    $("#loading").hide();

                    if (!data.trim()) {
                        if (offset === 0) $("#no-results").show();
                        endReached = true;
                        return;
                    }

                    $("#movie-container").append(data);
                    offset += limit;
                });
            }

            function filterChanged() {
                clearTimeout(debounceTimer);
                debounceTimer = setTimeout(() => loadMovies(true), 400);
            }

            $("#genre-filter, #rating-filter").on("change", filterChanged);
            $("#year-filter").on("input", filterChanged);

            $("#clearFilters").click(function() {
                $("#filterForm")[0].reset();
                filterChanged();
            });

            $(window).on("scroll", function() {
                if ($(window).scrollTop() + $(window).height() >= $(document).height() - 150) {
                    loadMovies();
                }
            });

            // Initial load
            loadMovies();
        });
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>