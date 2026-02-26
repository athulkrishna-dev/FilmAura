
// Handle movie addition
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['title'])) {
    $title = $_POST['title'];
    $genre = $_POST['genre'];
    $year = $_POST['Year'];
    $trailer = $_POST['trailer'];

    // Poster image handling
    $posterPath = '';
    if (isset($_FILES['poster']) && $_FILES['poster']['error'] === 0) {
        $uploadDir = 'uploads/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        $filename = basename($_FILES['poster']['name']);
        $targetFile = $uploadDir . time() . '_' . $filename;
        if (move_uploaded_file($_FILES['poster']['tmp_name'], $targetFile)) {
            $posterPath = $targetFile;
        }
    }

    $stmt = $conn->prepare("INSERT INTO movies (title, genre, release_year, trailer, poster) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("ssiss", $title, $genre, $year, $trailer, $posterPath);
    $stmt->execute();
    $stmt->close();



    <!-- Add Movies Section -->
<section class="managemovies container hidden" id="add-movies">
  <div class="heading" style="border: 1px solid;">
    <h2 class="heading-title">Add Movies</h2>
    <button onclick="toggleSection('edit-table')" class="action-btn" style="border: none;">Manage Movies</button>
  </div>

  <div class="form-container">
    <div class="wrapper">
      <form action="" method="POST" enctype="multipart/form-data">
        <div class="input-box">
          <input type="text" name="title" required />
          <label>Title:</label>
        </div>
        <div class="input-box">
          <select name="genre" required>
            <option value="">Select Genre</option>
            <option value="Action">Action</option>
            <option value="Comedy">Comedy</option>
            <option value="Drama">Drama</option>
            <option value="Sci-Fi">Sci-Fi</option>
            <option value="Thriller">Thriller</option>
          </select>
          <label style="top: -20px;">Genre:</label>
        </div>

        <div class="input-box">
          <input type="text" name="Year" required />
          <label>Year:</label>
        </div>

        <div class="input-box">
          <input type="file" name="poster" id="imageInput" accept="image/*" />
          <label style="top: -20px;">Poster Image:</label>
        </div>

        <div class="input-box">
          <input type="text" name="trailer" id="trailerLink" placeholder="https://www.youtube.com/embed/VIDEO_ID" required />
          <label>Trailer URL (YouTube):</label>
        </div>

        <button type="submit" class="btn">Add Movie</button>
      </form>
    </div>

    <div class="video-container">
      <div class="video-box">
        <iframe id="trailerPreview" src="" frameborder="0" allowfullscreen></iframe>
        <img id="imagePreview" alt="Image Preview" />
      </div>
    </div>
  </div>
</section>

<script>
  function toggleSection(id) {
    const sections = document.querySelectorAll('.managemovies');
    sections.forEach(section => section.classList.add('hidden'));
    document.getElementById(id).classList.remove('hidden');
  }

  // Image preview
  document.getElementById('imageInput').addEventListener('change', function(event) {
    const file = event.target.files[0];
    if (file) {
      const reader = new FileReader();
      reader.onload = function(e) {
        document.getElementById('imagePreview').src = e.target.result;
        document.getElementById('imagePreview').style.display = 'block';
      };
      reader.readAsDataURL(file);
    }
  });

  // Trailer preview
  document.getElementById('trailerLink').addEventListener('input', function() {
    const link = this.value.trim();
    document.getElementById('trailerPreview').src = link;
  });
</script>
