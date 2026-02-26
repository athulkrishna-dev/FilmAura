<?php
session_start();
include 'C:\xampp\htdocs\FilmAura\user\connection.php';

$cluster_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$current_user_id = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;

/*
  AJAX handler: Toggle Save (no form)
  Expects: POST action=toggle_save_cluster & cluster_id=<id>
  Returns: JSON {status:'ok', saved:true|false}
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'toggle_save_cluster') {
  header('Content-Type: application/json; charset=utf-8');
  ob_clean(); // Clear any accidental output before sending JSON

  $save_cluster_id = isset($_POST['cluster_id']) ? (int)$_POST['cluster_id'] : 0;

  if ($current_user_id <= 0) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Please log in to save clusters.']);
    exit;
  }
  if ($save_cluster_id <= 0) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Invalid cluster.']);
    exit;
  }

  // Check cluster and owner
  $ownStmt = $conn->prepare("SELECT cluster_creator FROM clusters WHERE cluster_id = ?");
  if (!$ownStmt) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Server error (prepare).']);
    exit;
  }
  $ownStmt->bind_param("i", $save_cluster_id);
  $ownStmt->execute();
  $ownStmt->bind_result($owner_id);
  if (!$ownStmt->fetch()) {
    $ownStmt->close();
    http_response_code(404);
    echo json_encode(['status' => 'error', 'message' => 'Cluster not found.']);
    exit;
  }
  $ownStmt->close();

  if ((int)$owner_id === $current_user_id) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'You cannot save your own cluster.']);
    exit;
  }

  // Determine current state
  $isSaved = false;
  $chk = $conn->prepare("SELECT 1 FROM cluster_saves WHERE user_id = ? AND cluster_id = ? LIMIT 1");
  if ($chk) {
    $chk->bind_param("ii", $current_user_id, $save_cluster_id);
    $chk->execute();
    $chk->bind_result($dummy);
    if ($chk->fetch()) $isSaved = true;
    $chk->close();
  }

  if ($isSaved) {
    // Unsave
    $del = $conn->prepare("DELETE FROM cluster_saves WHERE user_id = ? AND cluster_id = ? LIMIT 1");
    if ($del) {
      $del->bind_param("ii", $current_user_id, $save_cluster_id);
      $del->execute();
      $del->close();
    }
    echo json_encode(['status' => 'ok', 'saved' => false]);
  } else {
    // Save (idempotent)
    $ins = $conn->prepare("INSERT IGNORE INTO cluster_saves (user_id, cluster_id, saved_at) VALUES (?, ?, NOW())");
    if (!$ins) {
      http_response_code(500);
      echo json_encode(['status' => 'error', 'message' => 'Server error (prepare insert).']);
      exit;
    }
    $ins->bind_param("ii", $current_user_id, $save_cluster_id);
    $ins->execute();
    $ins->close();

    echo json_encode(['status' => 'ok', 'saved' => true]);
  }
  exit;
}

// ---------- Normal Page Rendering Below ----------
include 'header.php';
include 'header_html.php';

/* Fetch cluster meta first */
$clus_name = '';
$clus_descr = '';
$clus_owner = 0;

$stmt = $conn->prepare("SELECT clus_name, clus_descr, cluster_creator FROM clusters WHERE cluster_id = ?");
if ($stmt === false) {
  die('Prepare failed: (' . $conn->errno . ') ' . $conn->error);
}
$stmt->bind_param("i", $cluster_id);
$stmt->execute();
$stmt->bind_result($clus_name, $clus_descr, $clus_owner);
$stmt->fetch();
$stmt->close();

/* Get cluster owner username and admin flag */
$username = 'Unknown';
$clus_own = 0;
$sql = "SELECT username, is_admin FROM users WHERE user_id = ?";
$stmt = $conn->prepare($sql);
if ($stmt === false) {
  die('Prepare failed: (' . $conn->errno . ') ' . $conn->error);
}
$stmt->bind_param("i", $clus_owner);
$stmt->execute();
$stmt->bind_result($username, $clus_own);
$stmt->fetch();
$stmt->close();

/* Fetch cluster movies */
$movies = [];
$sql = "SELECT m.movie_id, m.title, m.release_year, m.rating, m.poster, COUNT(r.rating_id) AS ratings_count
        FROM movies m
        INNER JOIN cluster_movies cm ON m.movie_id = cm.movie_id
        LEFT JOIN ratings r ON m.movie_id = r.movie_id
        WHERE cm.cluster_id = ?
        GROUP BY m.movie_id";
$stmt = $conn->prepare($sql);
if ($stmt === false) {
  die('Prepare failed: (' . $conn->errno . ') ' . $conn->error);
}
$stmt->bind_param("i", $cluster_id);
$stmt->execute();
$stmt->bind_result($mov_id, $mov_tit, $mov_year, $mov_rat, $mov_pos, $rat_count);
while ($stmt->fetch()) {
  $movies[] = [
    'movie_id' => $mov_id,
    'title' => $mov_tit,
    'release_year' => $mov_year,
    'rating' => $mov_rat,
    'poster' => $mov_pos,
    'ratings_count' => $rat_count
  ];
}
$stmt->close();

/* Check if current user already saved this cluster */
$is_saved = false;
if ($current_user_id > 0 && $current_user_id !== $clus_owner) {
  $s = $conn->prepare("SELECT 1 FROM cluster_saves WHERE user_id = ? AND cluster_id = ? LIMIT 1");
  if ($s) {
    $s->bind_param("ii", $current_user_id, $cluster_id);
    $s->execute();
    $s->bind_result($dummy);
    if ($s->fetch()) $is_saved = true;
    $s->close();
  }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($clus_name ?: 'Cluster') ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Asset&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="stylesuser.css">
  <link rel="stylesheet" href="styles.css">
  <style>
    /* :root {
      --main-color: #F99417;
      --hover-color: #DC7C12;
      --section-color: #1F1F1F;
      --container-color: #FFEAD2;
      --text-color: #FFF4E6;
      --text-color2: #6A6A6A;
      --dark-color: #1A1A1A;
      --body-color: #2D2D2D;
      --watch-btn-hover: #357ABD;
    }
    body{
        background-image: url('/FilmAura/uploads/money heist1.jpg');
        position: relative;
        width: 100%;
        background-size: cover;       
        background-position: center; 
        background-repeat: no-repeat;
        color: var(--text-color);
    } */
    .banner {
      height: 100vh;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      color: var(--main-color);
    }

    .banner h1 {
      font-family: "Asset", serif;
      font-weight: 400;
      line-height: 2;
      margin-bottom: 10px;
    }

    .banner p {
      font-weight: 400;
      color: var(--text-color);
    }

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

    .watch-btn {
      background-color: var(--main-color);
      color: white;
      border: none;
      padding: 8px 16px;
      border-radius: 6px;
      font-size: 0.9rem;
      font-weight: 500;
      cursor: pointer;
      transition: all 0.3s ease;
      width: 100%;
      margin-top: 8px;
    }

    .watch-btn:hover {
      background-color: var(--hover-color);
      transform: translateY(-1px);
      box-shadow: 0 4px 8px rgba(220, 124, 18, 0.3);
    }

    /* footer {
      margin-top: 50px;
      background: var(--section-color);
      padding: 15px;
      text-align: center;
      color: var(--text-color2);
      border-top: 2px solid var(--dark-color);
    } */
  </style>
</head>

<body>
  <section class="banner">
    <div class="container text-center my-4">
      <h1 class="display-4"><?= htmlspecialchars($clus_own == 0 ? "User Picks:" : "Staff Picks:") ?><br><?= htmlspecialchars($clus_name) ?></h1>
      <p class="lead"><?= htmlspecialchars($clus_descr) ?></p>
      <h6 class="display-7">Created by : <?= htmlspecialchars($username) ?></h6>

      <?php if ($current_user_id == $clus_owner): ?>
        <a href="edit_cluster_movies.php?cluster_id=<?= $cluster_id ?>" class="btn btn-warning mt-3">
  <i class="bi bi-pencil-square"></i> Edit Cluster
</a>

<!--  DELETE BUTTON -->
<button class="btn btn-danger mt-3"
        onclick="deleteCluster(<?= $cluster_id ?>)">
  <i class="bi bi-trash"></i> Delete Cluster
</button>

      <?php elseif ($current_user_id): ?>
        <button
          type="button"
          id="saveClusterBtn"
          class="btn btn-warning mt-3"
          data-cluster-id="<?= $cluster_id ?>"
          data-saved="<?= $is_saved ? '1' : '0' ?>"
          onclick="toggleSaveCluster(this)">
          <i class="bi <?= $is_saved ? 'bi-bookmark-check' : 'bi-bookmark-plus' ?>"></i>
          <?= $is_saved ? 'Saved' : 'Save Cluster' ?>
        </button>
      <?php endif; ?>
    </div>
  </section>

  <div class="container">
    <div class="row g-4">
      <?php foreach ($movies as $movie): ?>
        <div class="col-md-3">
          <div class="card card-movie">
            <img src="<?= htmlspecialchars($movie['poster']) ?>" class="card-img-top" alt="Movie Poster">
            <div class="card-body">
              <h5 class="card-title"><?= htmlspecialchars($movie['title']) ?></h5>
              <p class="card-text"><?= htmlspecialchars($movie['release_year']) ?> ·
                <i class="bi bi-star-fill text-warning"></i> <?= htmlspecialchars($movie['rating']) ?>
                (<?= htmlspecialchars($movie['ratings_count']) ?> Ratings)
              </p>
              <div class="note-area">
                <button class="watch-btn bi bi-play"
                  onclick="window.location.href='movie_details.php?id=<?= $movie['movie_id'] ?>'">
                  Play Trailer
                </button>
              </div>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    async function toggleSaveCluster(btn) {
      const clusterId = btn.dataset.clusterId;
      if (!clusterId) return;

      const currentlySaved = btn.dataset.saved === '1';
      const originalHtml = btn.innerHTML;

      btn.disabled = true;
      btn.innerHTML = `<i class="bi ${currentlySaved ? 'bi-bookmark' : 'bi-bookmark-plus'}"></i> ${currentlySaved ? 'Removing...' : 'Saving...'}`;

      try {
        const res = await fetch(window.location.pathname, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
          },
          body: 'action=toggle_save_cluster&cluster_id=' + encodeURIComponent(clusterId)
        });
        const data = await res.json();

        if (res.ok && data.status === 'ok') {
          const nowSaved = !!data.saved;
          btn.dataset.saved = nowSaved ? '1' : '0';
          btn.innerHTML = `<i class="bi ${nowSaved ? 'bi-bookmark-check' : 'bi-bookmark-plus'}"></i> ${nowSaved ? 'Saved' : 'Save Cluster'}`;
          btn.disabled = false;
        } else {
          btn.innerHTML = originalHtml;
          btn.disabled = false;
          alert((data && data.message) ? data.message : 'Could not toggle save.');
        }
      } catch (err) {
        btn.innerHTML = originalHtml;
        btn.disabled = false;
        alert('Network error. Please try again.');
      }
    }
  </script>
<script>
  function deleteCluster(id) {
    if (!confirm("Are you sure you want to delete this cluster? This action cannot be undone.")) {
      return;
    }

    fetch('delete_cluster.php', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/x-www-form-urlencoded'
      },
      body: 'cluster_id=' + encodeURIComponent(id)
    })
    .then(res => res.json())
    .then(data => {
      if (data.status === 'ok') {
        alert("Cluster deleted successfully.");
        window.location.href = "clusters.php"; // redirect to cluster list
      } else {
        alert(data.message || "Error deleting cluster.");
      }
    })
    .catch(err => alert("Network error. Please try again."));
  }
</script>

  <footer class="pt-5 pb-4" id="footer">
    <?php include 'footer.php'; ?>
  </footer>
</body>

</html>