<?php
// add_movie.php
require 'C:\xampp\htdocs\FilmAura\connection.php'; 
require 'admin_header.php';
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Inputs
    $title       = trim($_POST['title'] ?? '');
    $genres      = trim($_POST['genresHidden'] ?? '');  
    $actors      = trim($_POST['actors'] ?? '');         
    $director    = trim($_POST['director'] ?? '');
    $writer      = trim($_POST['writer'] ?? '');
    $year        = intval($_POST['year'] ?? 0);
    $description = trim($_POST['description'] ?? '');
    $trailer     = trim($_POST['trailer'] ?? '');

    $rating  = 0.0;
    $runtime = 0;

    // Trailer cleaning
    $cleanUrl = null;
    if (!empty($trailer)) {
        if (preg_match('/src="([^"]+)"/', $trailer, $match)) {
            $url = $match[1];
        } else {
            $url = $trailer;
        }

        $parts = explode("?", $url, 2);
        $cleanUrl = $parts[0];
        if (isset($parts[1]) && $parts[1] !== "") {
            $cleanUrl .= "?";
        }
    }

    // Validation
    if (empty($title) || empty($genres) || empty($description)) {
        $message = "⚠️ Please fill all required fields.";
        $messageType = "error";
    } else {

        // Poster upload
        $posterPath = null;
        if (!empty($_FILES['poster']['name']) && $_FILES['poster']['error'] === UPLOAD_ERR_OK) {

            $uploadDir = "C:/xampp/htdocs/FilmAura/uploads/";
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }

            $check = getimagesize($_FILES['poster']['tmp_name']);
            if ($check === false) {
                $message = "❌ Invalid poster image.";
                $messageType = "error";
            } else {

                $ext = strtolower(pathinfo($_FILES['poster']['name'], PATHINFO_EXTENSION));
                $allowedExt = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

                if (!in_array($ext, $allowedExt)) {
                    $message = "❌ Allowed formats: JPG, PNG, GIF, WEBP";
                    $messageType = "error";
                } else {
                    $safeName = uniqid("poster_", true) . "." . $ext;
                    $destination = $uploadDir . $safeName;
                    $posterPath  = "/FilmAura/uploads/" . $safeName;

                    if (!move_uploaded_file($_FILES['poster']['tmp_name'], $destination)) {
                        $message = "❌ Failed to upload image.";
                        $messageType = "error";
                    }
                }
            }
        }

        // DATABASE INSERT
        if (empty($message)) {

            // Insert movie (NO actors column)
            $sql = "INSERT INTO movies 
            (title, release_year, rating, runtime, director, writer, poster, trailer_link, description)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";

            $stmt = $conn->prepare($sql);
            $stmt->bind_param(
                "sidiissss",
                $title,
                $year,
                $rating,
                $runtime,
                $director,
                $writer,
                $posterPath,
                $cleanUrl,
                $description
            );

            if ($stmt->execute()) {

                $movieId = $conn->insert_id;

                // Insert genres
                $genreIds = explode(",", $genres);
                foreach ($genreIds as $gid) {
                    $gid = intval($gid);
                    if ($gid > 0) {
                        $pivot = $conn->prepare("INSERT INTO genre_movie (movie_id, genre_id) VALUES (?, ?)");
                        $pivot->bind_param("ii", $movieId, $gid);
                        $pivot->execute();
                        $pivot->close();
                    }
                }

                // Insert actors into movie_actors table
                $actorIds = explode(",", $actors);
                foreach ($actorIds as $aid) {
                    $aid = intval($aid);
                    if ($aid > 0) {
                        $pivot = $conn->prepare("INSERT INTO movie_actors (movie_id, actor_id) VALUES (?, ?)");
                        $pivot->bind_param("ii", $movieId, $aid);
                        $pivot->execute();
                        $pivot->close();
                    }
                }

                $message = "✅ Movie added successfully!";
                $messageType = "success";

            } else {
                $message = "❌ Database Error: " . $stmt->error;
                $messageType = "error";
            }

            $stmt->close();
        }
    }
}
?>



<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FilmAura - Add New Movie</title>
  <!-- Bootstrap CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Bootstrap Icons -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css"/>
    <!--stylesheets -->
  <link rel="stylesheet" href="newadmin.css">
    <style>

        /* .container {
            background: var(--container-color);
            color: var(--dark-color);
            
            border-radius: 12px;
            
        } */

        /* .header {
            background: var(--body-color);
            color: var(--text-color);
        } */
        /* .preview{
            background: var(--body-color);
            color: var(--text-color);
        } */

        .genre-tag.selected {
            background-color: #198754 !important;
        }
        .genre-tag {
            margin: 2px;
        }
        .suggestion-list {
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: #1a1a1a;
            border-radius: 8px;
            max-height: 150px;
            overflow-y: auto;
            list-style: none;
            padding: 0;
            margin: 0;
            z-index: 1000;
        }
        .suggestion-list li {
            padding: 8px 12px;
            cursor: pointer;
        }

        .suggestion-list li:hover {
            background: #454545ff;
        }



        .actor-tag {
            background: #ff9933;
            color: white;
            padding: 4px 10px;
            border-radius: 20px;
            margin: 3px;
            display: inline-block;
        }
        .actor-tag span {
            margin-left: 8px;
            cursor: pointer;
        }
        .genre-tag {
            background: #ff9933;
            color: white;
            border-radius: 15px;
            font-size: 12px;
            font-weight: 500;
            transition: all 0.3s ease;
            border: none;
        }

        .genre-tag:hover {
            background: #e6851f;
        }

        .genre-tag.selected {
            background: #28a745;
        }
        .preview-card {
            background: #2a2a2a;
            border-radius: 8px;
        }
        #posterPreview {
            width: 100%;
            height: 30rem;
            background: #404040;
            font-size: 30px;
            color: #999;
        }
        #posterPreview img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .trailer-preview {
            background: #404040;
            border: 1px solid #555;
            border-radius: 6px;
            padding: 15px;
            text-align: center;
            color: #ccc;
            font-size: 20px;
            min-height: 230px;
        }

        .trailer-preview iframe {
            width: 100%;
            height: 200px;
            border: none;
            border-radius: 6px;
        }

        .description-preview {
            margin-top: 20px;
            padding: 15px;
            background: #404040;
            border: 1px solid #555;
            border-radius: 6px;
        }

        

        .description-preview h4 {
            margin-bottom: 10px;
            color: #ff9933;
        }


        .message {
            padding: 15px;
            margin: 20px 0;
            border-radius: 6px;
            font-weight: 600;
        }

        .message.success {
            background: #28a745;
            color: white;
            border: 1px solid #1e7e34;
        }

        .message.error {
            background: #dc3545;
            color: white;
            border: 1px solid #c82333;
        }

        

        /* Hide scrollbar */
        ::-webkit-scrollbar {
            display: none;
        }

        /* Hide scrollbar for IE, Edge and Firefox */
        body {
            -ms-overflow-style: none;  /*IE and Edge*/
            scrollbar-width: none;  /*Firefox*/
        }

        
    </style>
</head>
<body >
    


    <div class="container py-5 ">
    <div class="header rounded p-4 mb-4">
      <h1 class="mb-2">🎬 Add New Movie</h1>
      <p class="text-light">Fill in the movie details and upload media.</p>
    </div>

    <?php if (!empty($message)): ?>
        <div class="message <?php echo $messageType; ?>" style="grid-column: 1 / -1;">
            <?php echo $message; ?>
        </div>
    <?php endif; ?>

    <div class="row">
      <div class="col-md-8">
        <form method="POST" enctype="multipart/form-data" id="movieForm">
          <div class="mb-3">
            <label for="title" class="form-label">Movie Title</label>
            <input type="text" class="form-control" id="title" name="title" placeholder="Movie title" required>
          </div>

          <div class="mb-3">
            <label class="form-label">Select Genres</label>
            <input type="text" class="form-control mb-2" id="genreSearch" placeholder="Select genres...">
            <div id="genreButtons" class="d-flex flex-wrap">
             <?php
$genreQuery = $conn->query("SELECT genre_id, name FROM genres ORDER BY name ASC");
while ($row = $genreQuery->fetch_assoc()) {
    echo '<button type="button" 
            class="btn btn-outline-warning genre-tag"
            data-id="' . $row['genre_id'] . '"
            data-name="' . $row['name'] . '">' 
            . $row['name'] . 
         '</button>';
}
?>

            </div>
            <input type="hidden" name="genresHidden" id="genresHidden">
          </div>

          <div class="mb-3 position-relative">
            <label for="actorInput" class="form-label">Actors</label>
            <input type="text" id="actorInput" class="form-control" placeholder="Type actor name...">
            <ul id="actorSuggestions" class="suggestion-list list-group mt-1"></ul>
            <input type="hidden" name="actors" id="selectedActors">
            <div id="actorTags" class="mt-2"></div>
          </div>

          <div class="mb-3">
            <label for="director" class="form-label">Director</label>
            <input type="text" class="form-control" id="director" name="director" placeholder="type directors">
          </div>

          <div class="mb-3">
            <label for="writer" class="form-label">Writer</label>
            <input type="text" class="form-control" id="writer" name="writer" placeholder="writer">
          </div>

          <div class="mb-3">
            <label for="year" class="form-label">Release Year</label>
            <input type="number" class="form-control" id="year" name="year" min="1900" max="2030" placeholder="Release Year">
          </div>

          <div class="mb-3">
            <label for="description" class="form-label">Description</label>
            <textarea class="form-control" id="description" name="description" rows="4" placeholder="Description" ></textarea>
          </div>

          <div class="mb-3">
            <label for="poster" class="form-label">Upload Poster</label>
            <input class="form-control" type="file" id="poster" name="poster" accept="image/*">
          </div>

          <div class="mb-3">
            <label for="trailer" class="form-label">Trailer (YouTube URL or Embed)</label>
            <input type="text" class="form-control" id="trailer" name="trailer" placeholder="Embed">
          </div>

          <button type="submit" class="btn btn-warning">Submit Movie</button>
        </form>
      </div>

      <!-- Live Preview -->
      <div class="col-md-4">
        <div class="preview rounded p-3">
          <h4 >Live Preview</h4>
          <div class="preview-card my-3">
            <div id="posterPreview" class="d-flex align-items-center justify-content-center text-secondary">
              <span>🎞️ Poster Preview</span>
            </div>
            <div class="mt-2">
              <h5 id="titlePreview">Movie Title</h5>
              <div id="genresPreview" class="d-flex flex-wrap"></div>
            </div>
          </div>

          <div class="trailer-preview my-3" id="trailerPreview">
            <p class="text-secondary">🎥 Trailer preview will appear here</p>
          </div>

          <div class="description-preview">
            <h6 >Description</h6>
            <p id="descriptionPreview" class="text-secondary">Movie description will appear here...</p>
          </div>
        </div>
      </div>
    </div>
  </div>

<script>
document.addEventListener("DOMContentLoaded", () => {

    // DOM Elements
    const form = document.getElementById('movieForm');
    const titleInput = document.getElementById('title');
    const descriptionInput = document.getElementById('description');
    const posterInput = document.getElementById('poster');
    const trailerInput = document.getElementById('trailer');
    const genreButtons = document.querySelectorAll('.genre-tag');
    const genreSearch = document.getElementById('genreSearch');
    const genresHidden = document.getElementById('genresHidden');

    const titlePreview = document.getElementById('titlePreview');
    const genresPreview = document.getElementById('genresPreview');
    const posterPreview = document.getElementById('posterPreview');
    const trailerPreview = document.getElementById('trailerPreview');
    const descriptionPreview = document.getElementById('descriptionPreview');

    // Genre Arrays
    let selectedGenres = [];        // store IDs
    let selectedGenreNames = [];    // store names for preview

    //  ACTOR SYSTEM
    const actorInput = document.getElementById('actorInput');
    const suggestionsBox = document.getElementById('actorSuggestions');
    const actorTagsContainer = document.getElementById('actorTags');
    const hiddenActorsField = document.getElementById('selectedActors');
    let selectedActors = [];

    if (actorInput) {
        actorInput.addEventListener('input', async () => {
            const query = actorInput.value.trim();
            suggestionsBox.innerHTML = "";
            if (query.length < 1) return;

            try {
                const res = await fetch(`fetch_actors.php?q=${encodeURIComponent(query)}`);
                const text = await res.text();

                let actors;
                try {
                    actors = JSON.parse(text);
                } catch (e) {
                    console.error("❌ Invalid JSON:", text);
                    return;
                }

                if (!Array.isArray(actors)) return;

                if (actors.length === 0) {
                    const li = document.createElement('li');
                    li.textContent = `➕ Add "${query}" as new actor`;
                    li.style.fontWeight = "bold";
                    li.addEventListener('click', () => addNewActor(query));
                    suggestionsBox.appendChild(li);

                } else {
                    actors.forEach(actor => {
                        const li = document.createElement('li');
                        li.textContent = actor.name;
                        li.addEventListener('click', () => selectActor(actor));
                        suggestionsBox.appendChild(li);
                    });
                }

            } catch (err) {
                console.error("❌ Actor fetch failed:", err);
            }
        });
    }

    function selectActor(actor) {
        if (selectedActors.some(a => a.id === actor.id)) return;
        selectedActors.push(actor);
        updateActorTags();
        suggestionsBox.innerHTML = "";
        actorInput.value = "";
    }

    async function addNewActor(name) {
        try {
            const res = await fetch('insert_actor.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({name})
            });

            const data = await res.json();
            if (data.success) {
                selectActor({id: data.id, name});
            } else {
                alert("Failed to add new actor!");
            }

        } catch (err) {
            console.error("❌ Insert actor failed:", err);
            alert("Error while adding actor.");
        }
    }

    function updateActorTags() {
        actorTagsContainer.innerHTML = "";
        selectedActors.forEach(actor => {
            const tag = document.createElement('div');
            tag.className = 'actor-tag';
            tag.innerHTML = `${actor.name} <span>&times;</span>`;
            tag.querySelector('span').addEventListener('click', () => {
                selectedActors = selectedActors.filter(a => a.id !== actor.id);
                updateActorTags();
            });
            actorTagsContainer.appendChild(tag);
        });

        hiddenActorsField.value = selectedActors.map(a => a.id).join(",");
    }

    //LIVE PREVIEW 
    titleInput.addEventListener('input', e =>
        titlePreview.textContent = e.target.value || 'Movie Title'
    );

    descriptionInput.addEventListener('input', e =>
        descriptionPreview.textContent = e.target.value || 'Movie description will appear here...'
    );

    posterInput.addEventListener('change', (e) => {
        const file = e.target.files[0];
        if (!file) return;

        const reader = new FileReader();
        reader.onload = (e) => {
            posterPreview.innerHTML = `<img src="${e.target.result}" alt="Movie Poster">`;
        };
        reader.readAsDataURL(file);
    });

    trailerInput.addEventListener('input', (e) => {
        const url = e.target.value;

        if (url.includes('youtube.com') || url.includes('youtu.be')) {
            let videoId;

            if (url.includes('embed/'))
                videoId = url.split('embed/')[1].split('?')[0];
            else if (url.includes('watch?v='))
                videoId = url.split('v=')[1].split('&')[0];
            else if (url.includes('youtu.be/'))
                videoId = url.split('youtu.be/')[1].split('?')[0];

            trailerPreview.innerHTML =
                `<iframe src="https://www.youtube.com/embed/${videoId}" allowfullscreen></iframe>`;
        } else {
            trailerPreview.innerHTML = '<div>🎥 Trailer preview will appear here</div>';
        }
    });

    //FIXED GENRE HANDLING 
    genreButtons.forEach(button => {
        button.addEventListener('click', () => {

            const id = parseInt(button.dataset.id);
            const name = button.dataset.name;

            if (selectedGenres.includes(id)) {
                // REMOVE GENRE
                selectedGenres = selectedGenres.filter(g => g !== id);
                selectedGenreNames = selectedGenreNames.filter(n => n !== name);
                button.classList.remove('selected');

            } else {
                // ADD GENRE
                selectedGenres.push(id);
                selectedGenreNames.push(name);
                button.classList.add('selected');
            }

            // Update hidden field
            genresHidden.value = selectedGenres.join(",");

            // Update preview
            genresPreview.innerHTML =
                selectedGenreNames.map(g => `<span class="genre-pill">${g}</span>`).join('');
        });
    });

    // Genre search filter
    genreSearch.addEventListener('input', (e) => {
        const searchTerm = e.target.value.toLowerCase();
        genreButtons.forEach(button => {
            const genre = button.textContent.toLowerCase();
            button.style.display = genre.includes(searchTerm) ? 'inline-block' : 'none';
        });
    });

    // Before form submit, ensure genresHidden is updated
    form.addEventListener('submit', () => {
        genresHidden.value = selectedGenres.join(",");
    });

});
</script>

</body>
</html>
