<?php
include 'C:\xampp\htdocs\FilmAura\user\connection.php';
require 'admin_header.php';
$user_id = $_GET['user_id'];

// Fetch user info
$stmt = $conn->prepare("SELECT username,location1,profile_pic,created_at,is_suspended FROM users WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($username, $location, $profile_pic, $created_at, $is_suspended);
$stmt->fetch();
$stmt->close();

$is_sus = ($is_suspended == 0) ? "Active" : "Suspended";

// Count reviews
$stmt = $conn->prepare("SELECT COUNT(*) FROM ratings WHERE reviewer_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($ratings_count);
$stmt->fetch();
$stmt->close();

// Count lists clusters
$stmt = $conn->prepare("SELECT COUNT(*) FROM clusters WHERE cluster_creator = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($lists_count);
$stmt->fetch();
$stmt->close();

// Rooms
$stmt = $conn->prepare("SELECT COUNT(*) FROM community_rooms WHERE room_admin = ? AND is_closed = 0");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($rooms_count);
$stmt->fetch();
$stmt->close();

// Reports Count
$stmt = $conn->prepare("SELECT COUNT(*) FROM reports WHERE reported_user_id = ? AND is_resolved = 0");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($reports_count);
$stmt->fetch();
$stmt->close();

// Reviews
$reviews = [];
$sql = "
    SELECT m.movie_id, m.title, r.rating_id, r.rating, r.review
    FROM movies m
    INNER JOIN ratings r ON m.movie_id = r.movie_id
    WHERE r.reviewer_id = ?
    ORDER BY r.review_date DESC
";

$stmt = $conn->prepare($sql);
if ($stmt === false) {
    die("Prepare failed: (" . $conn->errno . ") " . $conn->error);
}
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($movie_id, $title, $rating_id, $rating, $review_txt);

while ($stmt->fetch()) {
    $reviews[] = [
        'movie_id'   => $movie_id,
        'title'      => $title,
        'rating_id'  => $rating_id,
        'rating'     => $rating,
        'review'     => $review_txt
    ];
}
$stmt->close();

// Fetch clusters + movie count
$clusters = [];
$sql = "
    SELECT 
        c.cluster_id,
        c.clus_name,
        c.clus_priv,
        c.cluster_cov,
        c.created_at,
        COUNT(cm.movie_id) AS movie_count
    FROM clusters c
    LEFT JOIN cluster_movies cm ON c.cluster_id = cm.cluster_id
    WHERE c.cluster_creator = ?
    GROUP BY c.cluster_id, c.clus_name, c.clus_priv, c.cluster_cov, c.created_at
";

$stmt = $conn->prepare($sql);
if ($stmt === false) {
    die('Prepare failed: (' . $conn->errno . ') ' . $conn->error);
}
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($clus_id, $clus_name, $clus_priv, $cluster_cov, $clus_date, $movie_count);

while ($stmt->fetch()) {
    $clusters[] = [
        'cluster_id'   => $clus_id,
        'clus_priv'    => $clus_priv,
        'clus_name'    => $clus_name,
        'cluster_cov'  => $cluster_cov,
        'created_at'   => $clus_date,
        'movie_count'  => $movie_count
    ];
}
$stmt->close();


// Fetch rooms + members count
$rooms = [];
$sql = "
    SELECT 
        r.room_id,
        r.room_name,
        r.room_icon,
        CASE 
            WHEN r.room_admin = ? THEN 'Admin'
            ELSE COALESCE(rm.role, 'Member')
        END as role,
        r.created_at,
        COUNT(DISTINCT rm2.user_id) AS members_count
    FROM community_rooms r
    LEFT JOIN room_members rm ON r.room_id = rm.room_id AND rm.user_id = ?
    LEFT JOIN room_members rm2 ON r.room_id = rm2.room_id
    WHERE (r.room_admin = ? OR rm.user_id = ?)
        AND r.is_closed = 0
    GROUP BY r.room_id, r.room_name, r.room_icon, rm.role, r.created_at, r.room_admin
    ORDER BY r.created_at DESC
";

$stmt = $conn->prepare($sql);
if ($stmt === false) {
    die('Prepare failed: (' . $conn->errno . ') ' . $conn->error);
}

// Bind 4 parameters since user_id appears 4 times in the query
$stmt->bind_param("iiii", $user_id, $user_id, $user_id, $user_id);
$stmt->execute();
$stmt->bind_result($room_id, $room_name, $room_icon, $room_role, $room_date, $members_count);

while ($stmt->fetch()) {
    $rooms[] = [
        'room_id'       => $room_id,
        'room_name'     => $room_name,
        'room_icon'     => $room_icon,
        'role'          => $room_role,
        'created_at'    => $room_date,
        'members_count' => $members_count
    ];
}
$stmt->close();

// Fetch reports + user + room info
$reports = [];
$sql = "
    SELECT 
        u.username AS reported_by,
        r.report_id,
        r.reason,
        cr.room_name,
        r.reported_at
    FROM reports r
    JOIN users u 
        ON r.reported_by = u.user_id
    JOIN community_rooms cr 
        ON r.room_id = cr.room_id
    WHERE r.reported_user_id = ? AND r.is_resolved = 0
    ORDER BY r.reported_at DESC
";

$stmt = $conn->prepare($sql);
if ($stmt === false) {
    die('Prepare failed: (' . $conn->errno . ') ' . $conn->error);
}

$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($reported_by, $report_id, $reason, $room_name, $report_date);

while ($stmt->fetch()) {
    $reports[] = [
        'reported_by' => $reported_by,
        'report_id'   => $report_id,
        'reason'      => $reason,
        'room_name'   => $room_name,
        'reported_at'  => $report_date
    ];
}
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>View User</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
  <link rel="stylesheet" href="view_user.css">
  <link rel="stylesheet" href="newadmin.css">
  <style>
    .container{
      max-width: 80rem;
    }
  </style>
</head>
<body>
  <div class="container-fluid container">
    <!-- User Section -->
    <div class="row min-vh-100">
      <div class="col-md-4 col-lg-3 sidebar p-5">
        <div class="text-center">
          <img src="<?= htmlspecialchars($profile_pic) ?>" alt="pic" class="pfp mt-5 mb-3">  
          <h2 class="mb-3"><?= htmlspecialchars($username) ?></h2>
        </div> 
        <p id="text-colo"><b>User ID:</b> <?= htmlspecialchars($user_id) ?></p>
         <?php
                if($is_suspended == 0){
                  $color = "green";
                  $status = "Active";
                }
                else{
                  $color = "red";
                  $status = "Suspended";
                }
            ?>
        <p id="text-colo"><b>Status: </b>
        <span id="user-status" style="color:<?= $color ?>;"><?= $status ?></span>
        </p>
        <p id="text-colo"><b>Joined:</b> <?= htmlspecialchars($created_at) ?></p>
        <p id="text-colo"><b>Location:</b> <?= htmlspecialchars($location) ?></p>
        <p id="text-colo"><b>Last Login:</b> <?= htmlspecialchars($user_id) ?></p>
        <div class="d-flex justify-content-around mt-3">
          <button 
            class="btn suspend-toggle <?= ($is_suspended == 1 ? 'btn-success' : 'btn-danger') ?> btn-sm rounded-pill px-3"
            data-user-id="<?= $user_id ?>" 
            data-status="<?= $is_suspended ?>">
            <i class="bi <?= ($is_suspended == 1 ? 'bi-check-circle' : 'bi-slash-circle') ?>"></i>
            <span><?= ($is_suspended == 1 ? 'Unsuspend' : 'Suspend') ?></span>
          </button>
          <button class="btn btn-danger btn-sm" onclick="deleteUser(<?= $user_id ?>, this)">Delete</button>
        </div>
      </div>
      <div class="col-md-8 col-lg-9 p-3 main">

        <!-- Stats -->
        <div class="row text-center text-warning mb-4">
          <div class="col-md-3">
            <div class="card stat-card">
              <h6>Review</h6>
              <h4 class="inner"><?= htmlspecialchars($ratings_count) ?></h4>
            </div>
          </div>
          <div class="col-md-3">
            <div class="card stat-card">
              <h6>Cluster</h6>
              <h4 class="inner"><?= htmlspecialchars($lists_count) ?></h4>
            </div>
          </div>
          <div class="col-md-3">
            <div class="card stat-card">
              <h6>Rooms</h6>
              <h4 class="inner"><?= htmlspecialchars($rooms_count) ?></h4>
            </div>
          </div>
          <div class="col-md-3">
            <div class="card stat-card">
              <h6>Report</h6>
              <h4 class="inner"><?= htmlspecialchars($reports_count) ?></h4>
            </div>
          </div>
        </div>

        <!-- Reviews Section -->
        <div class="mb-4">
          <!-- Heading -->
          <div class="card shadow-sm mb-4 heading">
            <div class="card-body">
              <h2 class="h4 mb-0 fw-bold">Reviews</h2>
            </div>
          </div>
          <div class="row">
            <?php if (!empty($reviews)): ?>
            <?php foreach ($reviews as $review): ?>
              <div class="col-md-6 mb-3">
                <div class="card revi-card">
                  <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                      <div class="d-flex align-items-center">
                        <img src="<?= htmlspecialchars($profile_pic) ?>" alt="<?= htmlspecialchars($username) ?>" class="review-pfp me-2">
                        <div>
                          <h6 class="mb-0 fw-bold"><?= htmlspecialchars($username) ?></h6>
                          <small class="text-muted"><?= htmlspecialchars($review['title']) ?></small>
                        </div>
                      </div>
                      <div class="rating">
                        <?php
                          $rating = (float)$review['rating'];
                          $maxStars = 5;
                          for ($i = 1; $i <= $maxStars; $i++) {
                            if ($rating >= $i) {
                              echo '<i class="bi bi-star-fill" style="color: orange;"></i>';
                            } elseif ($rating >= ($i - 0.5)) {
                              echo '<i class="bi bi-star-half" style="color: orange;"></i>';
                            } else {
                              echo '<i class="bi bi-star" style="color: orange;"></i>';
                            }
                          }
                        ?>
                        <span class="ms-1"><?= htmlspecialchars($review['rating']) ?>/5</span>
                      </div>
                    </div>
                    <p class="mb-3"><?= htmlspecialchars($review['review']) ?></p>
                    <div class="text-end">
                      <button class="btn btn-outline-danger rounded-pill px-3" onclick="deleteReview(<?= (int)$review['rating_id'] ?>, this)">
                        <i class="bi bi-trash" style="color: black;"></i> Delete
                      </button>
                    </div>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
            <?php else: ?>
            <div class="col-12">
                <div class="card shadow-sm border-0 text-center p-4">
                  <i class="bi bi-chat-dots text-muted fs-2 mb-2"></i>
                  <p class="text-muted mb-0">No reviews found.</p>
                </div>
              </div>
            <?php endif; ?>
          </div>
        </div>

        <!-- Clusters Section -->
        <div class="mb-4">
          <!-- Heading -->
          <div class="card shadow-sm mb-4 heading">
            <div class="card-body">
              <h2 class="h4 mb-0 fw-bold">Clusters</h2>
            </div>
          </div>
          <div class="row">
            <?php if (!empty($clusters)): ?>
            <?php foreach ($clusters as $cluster): ?>
              <div class="col-md-4 mb-3">
                <div class="card cluster-card p-0 d-flex flex-row">
                  <div class="cluster-poster">
                    <img src="<?= htmlspecialchars($cluster['cluster_cov']) ?>" alt="Cluster Poster" class="poster-img">
                  </div>
                  <div class="p-3 flex-grow-1 d-flex flex-column justify-content-between">
                    <div>
                      <h5 class="fw-bold mb-1"><?= htmlspecialchars($cluster['clus_name']) ?></h5>
                      <p class="mb-1 text-muted">
                        <?= htmlspecialchars($cluster['movie_count']) ?> MOVIES
                        <i class="bi <?= ($cluster['clus_priv'] == 0) ? 'bi-globe' : 'bi-lock-fill' ?> ms-1"></i> 
                        <?= ($cluster['clus_priv'] == 0) ? 'Public' : 'Private' ?>
                      </p>
                      <small class="text-secondary">created at: <?= date("d M Y", strtotime($cluster['created_at'])) ?></small>
                    </div>
                    <div class="d-flex justify-content-end gap-2 mt-3">
                      <!-- <button class="btn btn-outline-primary rounded btn-sm">
                        <i class="bi bi-eye" style="color: black;"></i> View
                      </button> -->
                      <button class="btn btn-outline-danger rounded  btn-sm" onclick="deleteCluster(<?= $cluster['cluster_id'] ?>, this)">
                        <i class="bi bi-trash" style="color: black;"></i> Delete
                      </button>
                    </div>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
            <?php else: ?>
              <div class="col-12">
                <div class="card shadow-sm border-0 text-center p-4">
                  <i class="bi bi-collection-play text-muted fs-2 mb-2"></i>
                  <p class="text-muted mb-0">No clusters available.</p>
                </div>
              </div>
            <?php endif; ?>
          </div>
        </div>

        <!-- Rooms Section -->
        <div class="mb-4">
          <!-- Heading -->
          <div class="card shadow-sm mb-4 heading">
            <div class="card-body">
              <h2 class="h4 mb-0 fw-bold">Rooms</h2>
            </div>
          </div>
          <div class="row">
            <?php if (!empty($rooms)): ?>
            <?php foreach ($rooms as $room): ?>
              <div class="col-md-4 mb-3">
                <div class="card room-card p-3 d-flex flex-column justify-content-between">
                  <h5 class="room-title">
                    <i class="<?= htmlspecialchars($room['room_icon']) ?>"></i> 
                    <?= htmlspecialchars($room['room_name']) ?>
                  </h5>
                  <p class="room-info mb-1"><strong>Role:</strong> <?= htmlspecialchars($room['role']) ?></p>
                  <p class="room-info mb-1"><strong>Members:</strong> <?= htmlspecialchars($room['members_count']) ?> Active</p>
                  <p class="room-info mb-1"><strong>Created at:</strong> <?= date("d M Y", strtotime($room['created_at'])) ?></p>
                  <div class="d-flex justify-content-end gap-2 mt-3">
                    <!-- <button class="btn btn-outline-primary rounded-pill px-3 btn-sm">
                      <i class="bi bi-eye" style="color: black;"></i> View
                    </button> -->
                    <button class="btn btn-outline-danger rounded-pill px-3 btn-sm" onclick="deleteRoom(<?= $room['room_id'] ?>, this)">
                      <i class="bi bi-x-circle" style="color: black;"></i> Close
                    </button>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12">
                  <div class="card shadow-sm border-0 text-center p-4">
                    <i class="bi bi-door-closed text-muted fs-2 mb-2"></i>
                    <p class="text-muted mb-0">No rooms joined or created yet.</p>
                  </div>
                </div>
            <?php endif; ?>
          </div>
        </div>

        <!-- Reports Section -->
        <div class="row mb-3">
          <!-- Heading -->
          <div class="card shadow-sm mb-4 heading">
            <div class="card-body">
              <h2 class="h4 mb-0 fw-bold">Reports</h2>
            </div>
          </div>
          <?php if (!empty($reports)): ?>
          <?php foreach ($reports as $report): ?>
            <div class="col-md-4 mb-4">
              <div class="card shadow-sm border-0 rounded-3 p-3 h-100">
                <div class="d-flex justify-content-between align-items-center mb-2">
                  <span class="fw-bold text-dark">
                    Reported by: <span class="text-primary"><?= htmlspecialchars($report['reported_by']) ?></span>
                  </span>
                  <?php 
                  $report_date_obj = new DateTime($report['reported_at']);
                  $now = new DateTime();
                  $interval = $now->diff($report_date_obj);
                      if ($interval->days <= 3) {
                          echo '<span class="badge bg-danger-subtle text-danger">New (' . $interval->days . ' days ago)</span>';
                      } else {
                          echo '<span class="badge bg-dark text-light">Old (' . $interval->days . ' days ago)</span>';
                      }
                   ?>
                </div>
                <p class="mb-1"><strong>Reason:</strong> <span class="text-muted"><?= htmlspecialchars($report['reason']) ?></span></p>
                <p class="mb-1"><strong>Room:</strong> <span class="text-muted"><?= htmlspecialchars($report['room_name']) ?></span></p>
                <div class="d-flex justify-content-end text-muted small mb-2 gap-3">
                  <span><i class="bi bi-calendar-event"></i> <?= date("Y-m-d", strtotime($report['reported_at'])) ?></span>
                  <span><i class="bi bi-clock"></i> <?= date("H:i", strtotime($report['reported_at'])) ?></span>
                </div>
                <div class="d-flex justify-content-end gap-2 mt-3">
                  <button class="btn btn-outline-warning btn-sm rounded-pill px-3" onclick="warnUser()">
                    <i class="bi bi-exclamation-triangle"></i> Warn
                  </button>
                  <button class="btn btn-outline-primary btn-sm rounded-pill px-3">
                    <i class="bi bi-eye"></i> View
                  </button>
                  <button class="btn btn-outline-danger rounded-pill px-3 btn-sm" onclick="resolveReport(<?= $report['report_id'] ?>, this)">
                    <i class="bi bi-trash"></i> Delete
                  </button>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
          <?php else: ?>
            <div class="col-12">
              <div class="card shadow-sm border-0 text-center p-4">
                <i class="bi bi-flag text-muted fs-2 mb-2"></i>
                <p class="text-muted mb-0">No reports found.</p>
              </div>
            </div>
          <?php endif; ?>
        </div>

      </div>
    </div>
  </div>

  <script>
    function deleteReview(reviewId, button) {
      if (!confirm("Are you sure you want to delete this review?")) return;
      fetch("delete_review.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ rating_id: reviewId })
      })
      .then(response => response.json())
      .then(data => {
        if (data.success) {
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

    function deleteCluster(clusterId, button) {
      if (!confirm("Are you sure you want to delete this cluster?")) return;
      fetch("delete_cluster.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ cluster_id: clusterId })
      })
      .then(response => response.json())
      .then(data => {
        if (data.success) {
          let card = button.closest(".col-md-4");
          card.remove();
          alert("Cluster deleted successfully!");
        } else {
          alert("Error: " + data.message);
        }
      })
      .catch(error => {
        console.error("Error:", error);
        alert("Something went wrong. Try again.");
      });
    }

    function deleteRoom(roomId, button) {
      if (!confirm("Are you sure you want to delete this room?")) return;
      fetch("delete_room.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ room_id: roomId })
      })
      .then(response => response.json())
      .then(data => {
        if (data.success) {
          let card = button.closest(".col-md-4");
          if (card) card.remove();
          alert("Room deleted successfully!");
        } else {
          alert("Error: " + data.message);
        }
      })
      .catch(error => {
        console.error("Error:", error);
        alert("Something went wrong. Try again.");
      });
    }

    function resolveReport(reportId, button) {
    if (!confirm("Are you sure you want to mark this report as resolved?")) return;

    fetch("resolve_report.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ report_id: reportId })
    })
      .then(response => response.json())
      .then(data => {
        if (data.success) {
          // Find the outer card wrapper 
          let card = button.closest(".col-md-4");
          if (card) {
            card.remove();
          }
          alert(" Report resolved successfully!");
        } else {
          alert(" Error: " + data.message);
        }
      })
      .catch(error => {
        console.error("Error:", error);
        alert("Something went wrong. Please try again.");
      });
    }

    document.querySelectorAll('.suspend-toggle').forEach(button => {
      button.addEventListener('click', function() {
        let userId = this.getAttribute('data-user-id');

        fetch("suspend.php", {
          method: 'POST',
          headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
          body: 'user_id=' + encodeURIComponent(userId)
        })
        .then(response => response.text())
        .then(data => {
          let statusSpan = document.getElementById("user-status");

          if (data.trim() === "suspended") {
            this.setAttribute("data-status", "1");
            this.style.backgroundColor = "green";
            this.innerHTML = '<i class="bi bi-check-circle"></i> <span>Unsuspend</span>';
            statusSpan.textContent = "Suspended";
            statusSpan.style.color = "red";
          } else if (data.trim() === "unsuspended") {
            this.setAttribute("data-status", "0");
            this.style.backgroundColor = "red";
            this.innerHTML = '<i class="bi bi-slash-circle"></i> <span>Suspend</span>';
            statusSpan.textContent = "Active";
            statusSpan.style.color = "green";
          }
        })
        .catch(error => {
          console.error('Error:', error);
          alert("Something went wrong!");
        });
      });
    });
  </script>
  <script>
  function warnUser(userId) {
    // If userId is not provided, get it from the page
    if (!userId) {
        userId = <?= $user_id ?>; // Use the PHP variable
    }
    
    if (!confirm("Are you sure you want to send a warning to this user?")) return;

    fetch("warn_user.php", {
        method: "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded" },
        body: "user_id=" + userId
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert("Warning email sent successfully!");
        } else {
            alert("Error: " + data.message);
        }
    })
    .catch(error => {
        console.error("Error:", error);
        alert("Something went wrong.");
    });
}

function deleteUser(userId, button) {
    if (!userId) {
        alert("User ID is missing!");
        return;
    }

    // Strong confirmation dialog
    if (!confirm("⚠️ WARNING: This will permanently delete the user account!\n\nThis action cannot be undone. Are you absolutely sure you want to delete this user?")) {
        return;
    }

    // Second confirmation for critical action
    if (!confirm("🚨 FINAL CONFIRMATION: Delete user permanently?")) {
        return;
    }

    // Disable button to prevent multiple clicks
    if (button) {
        button.disabled = true;
        button.innerHTML = '<i class="bi bi-hourglass-split"></i> Deleting...';
    }

    fetch("delete_user.php", {
        method: "POST",
        headers: { 
            "Content-Type": "application/json",
            "Accept": "application/json"
        },
        body: JSON.stringify({ user_id: userId })
    })
    .then(response => {
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        return response.json();
    })
    .then(data => {
        if (data.success) {
            alert(" User deleted successfully!");
            
            //  to users list or refresh page
            window.location.href = "manage_users.php";
        } else {
            alert(" Error: " + (data.message || "Failed to delete user"));
            
            // Re-enable button on error
            if (button) {
                button.disabled = false;
                button.innerHTML = '<i class="bi bi-trash"></i> Delete';
            }
        }
    })
    .catch(error => {
        console.error("Error:", error);
        alert(" Something went wrong. Please try again.");
        
        // Re-enable button on error
        if (button) {
            button.disabled = false;
            button.innerHTML = '<i class="bi bi-trash"></i> Delete';
        }
    });
}
  </script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
