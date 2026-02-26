<?php
include 'C:\xampp\htdocs\FilmAura\user\connection.php';
include 'header.php'; 
include 'header_html.php'; 

// Handle new room creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['room_name'])) {
    $new_room = $_POST['room_name'];
    $new_des = $_POST['room_description'];
    $new_icon = $_POST['room_icon'];
    $new_tag = $_POST['room_tag'];

    // Get user ID from session
    if (isset($_SESSION['user_id'])) {
        $room_admin = $_SESSION['user_id'];
    } else {
        // Set error in session and redirect
        $_SESSION['error_message'] = "You must be logged in to create a room!";
        // header("Location: " . $_SERVER['PHP_SELF']);
        // exit();
    }

    if (!empty($new_room) && !empty($new_des) && !empty($new_icon) && !empty($new_tag)) {
        // Check if user has reached the maximum room limit (3 rooms)
        $sql = "SELECT COUNT(*) as room_count FROM community_rooms WHERE room_admin = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $room_admin);
        $stmt->execute();
        $stmt->bind_result($room_count);
        $stmt->fetch();
        $stmt->close();

        if ($room_count >= 3) {
            $_SESSION['error_message'] = "You can only create a maximum of 3 rooms!";
        } else {
            //First check if the room already exists
            $sql = "SELECT room_id FROM community_rooms WHERE room_name = ? AND room_admin = ? LIMIT 1";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("si", $new_room, $room_admin);
            $stmt->execute();
            $stmt->store_result();

            if ($stmt->num_rows > 0) {
                // Room already exists
                $_SESSION['error_message'] = "Room already exists!";
            } else {
                $sql = "INSERT INTO community_rooms(room_name, room_description, room_icon, room_tag, room_admin, created_at) VALUES (?, ?, ?, ?, ?, NOW())";
                $stmt = $conn->prepare($sql);
                
                if ($stmt) {
                    $stmt->bind_param("ssssi", $new_room, $new_des, $new_icon, $new_tag, $room_admin);
                    if ($stmt->execute()) {
                        $room_id = $conn->insert_id; //  Get the new room id
                        // Set success message in session and redirect
                        $_SESSION['success_message'] = "Room created successfully!";
                        // Try header redirect first
                        if (!headers_sent()) {
                            header("Location: community_room.php?id=" . $room_id);
                            exit();
                        } else {
                            // Fallback to JavaScript if headers already sent
                            echo "<script>window.location.href = 'community_room.php?id=" . $room_id . "';</script>";
                            exit();
                        }
                    } else {
                        $_SESSION['error_message'] = "Error creating room: " . $stmt->error;
                        // header("Location: " . $_SERVER['PHP_SELF']);
                        // exit();
                    }
                    $stmt->close();
                } else {
                    $_SESSION['error_message'] = "Database error: " . $conn->error;
                    // header("Location: " . $_SERVER['PHP_SELF']);
                    // exit();
                }
            }
        }
    } else {
        $_SESSION['error_message'] = "Please fill all fields!";
        // header("Location: " . $_SERVER['PHP_SELF']);
        // exit();
    }
}

// Get filter parameters
$search_query = isset($_GET['search']) ? trim($_GET['search']) : '';
$sort_by = isset($_GET['sort']) ? $_GET['sort'] : 'newest';
$filter_tag = isset($_GET['tag']) ? $_GET['tag'] : '';

// Get messages from session and clear them
$success_message = '';
$error_message = '';

if (isset($_SESSION['success_message'])) {
    $success_message = $_SESSION['success_message'];
    unset($_SESSION['success_message']);
}

if (isset($_SESSION['error_message'])) {
    $error_message = $_SESSION['error_message'];
    unset($_SESSION['error_message']);
}

// Get existing rooms with filters
$rooms = [];
if (isset($_SESSION['user_id'])) {
    $room_admin = $_SESSION['user_id'];
    
    // Build the query based on filters
    $base_sql = "SELECT r.room_id, r.room_name, r.room_description, r.room_icon, r.room_tag, r.created_at,
                        COUNT(DISTINCT m.member_id) as member_count,
                        MAX(COALESCE(msg.created_at, r.created_at)) as last_activity
                 FROM community_rooms r 
                 LEFT JOIN room_members m ON r.room_id = m.room_id 
                 LEFT JOIN room_messages msg ON r.room_id = msg.room_id
                 WHERE r.room_admin != ?";
    
    $params = [$room_admin];
    $param_types = "i";
    
    // Add search filter
    if (!empty($search_query)) {
        $base_sql .= " AND (r.room_name LIKE ? OR r.room_description LIKE ?)";
        $search_param = "%" . $search_query . "%";
        $params[] = $search_param;
        $params[] = $search_param;
        $param_types .= "ss";
    }
    
    // Add tag filter
    if (!empty($filter_tag)) {
        $base_sql .= " AND r.room_tag = ?";
        $params[] = $filter_tag;
        $param_types .= "s";
    }
    
    $base_sql .= " GROUP BY r.room_id, r.room_name, r.room_description, r.room_icon, r.room_tag, r.created_at";
    
    // Add sorting
    switch ($sort_by) {
        case 'most_active':
            $base_sql .= " ORDER BY member_count DESC, last_activity DESC";
            break;
        case 'oldest':
            $base_sql .= " ORDER BY r.created_at ASC";
            break;
        case 'genre':
            $base_sql .= " ORDER BY r.room_tag ASC, r.room_name ASC";
            break;
        case 'newest':
        default:
            $base_sql .= " ORDER BY r.created_at DESC";
            break;
    }
    
    $base_sql .= " LIMIT 12";
    
    $stmt = $conn->prepare($base_sql);
    
    if ($stmt === false) {
        die("Prepare failed: (" . $conn->errno . ") " . $conn->error);
    }
    
    $stmt->bind_param($param_types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $rooms[] = $row;
    }
    $stmt->close();
}

// Get user rooms
$user_rooms = [];
if (isset($_SESSION['user_id'])) {
    $room_admin = $_SESSION['user_id'];
    $sql = "SELECT r.room_id, r.room_name, r.room_description, r.room_icon, r.room_tag, r.created_at,
                   COUNT(DISTINCT m.member_id) as member_count,
                   (SELECT COUNT(*) FROM community_rooms WHERE room_admin = ?) as total_rooms
            FROM community_rooms r
            LEFT JOIN room_members m ON r.room_id = m.room_id
            WHERE r.room_admin = ? 
            GROUP BY r.room_id, r.room_name, r.room_description, r.room_icon, r.room_tag, r.created_at
            ORDER BY r.created_at DESC";
    $stmt = $conn->prepare($sql);

    if ($stmt === false) {
        die("Prepare failed: (" . $conn->errno . ") " . $conn->error);
    }

    $stmt->bind_param("ii", $room_admin, $room_admin);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $user_rooms[] = $row;
    }
    $stmt->close();
}

// Get available tags for filter dropdown
$available_tags = [];
$tag_sql = "SELECT DISTINCT room_tag FROM community_rooms WHERE room_tag IS NOT NULL AND room_tag != '' ORDER BY room_tag";
$tag_result = $conn->query($tag_sql);
if ($tag_result) {
    while ($tag_row = $tag_result->fetch_assoc()) {
        $available_tags[] = $tag_row['room_tag'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FilmAura Community</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <link rel="stylesheet" href="community.css">
</head>

<body>
    <div class="container py-5">
        <!-- Success/Error Messages -->
        <?php if ($success_message): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="bi bi-check-circle-fill"></i> <?= htmlspecialchars($success_message) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if ($error_message): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle-fill"></i> <?= htmlspecialchars($error_message) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="d-flex justify-content-between align-items-start mb-4">
            <div>
                <h2 class="text-warning mb-1"><i class="bi bi-people-fill"></i> FilmAura Community</h2>
                <p class="text-white mb-2">
                    Join discussions, create rooms, and connect with movie lovers!
                </p>
            </div>
        </div>

        <!-- Filter Form -->
        <form method="GET" action="" class="mb-4">
            <div class="row mb-4">
                <div class="col-md-4">
                    <input type="text" name="search" class="form-control" placeholder="Search discussions..." 
                           value="<?= htmlspecialchars($search_query) ?>">
                </div>
                <div class="col-md-2">
                    <select name="sort" class="form-select">
                        <option value="newest" <?= ($sort_by == 'newest') ? 'selected' : '' ?>>Newest</option>
                        <option value="oldest" <?= ($sort_by == 'oldest') ? 'selected' : '' ?>>Oldest</option>
                        <option value="most_active" <?= ($sort_by == 'most_active') ? 'selected' : '' ?>>Most Active</option>
                        <option value="genre" <?= ($sort_by == 'genre') ? 'selected' : '' ?>>By Genre</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="tag" class="form-select">
                        <option value="">All Tags</option>
                        <?php foreach ($available_tags as $tag): ?>
                            <option value="<?= htmlspecialchars($tag) ?>" <?= ($filter_tag == $tag) ? 'selected' : '' ?>>
                                <?= ucfirst(htmlspecialchars($tag)) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-outline-warning w-100">
                        <i class="bi bi-search"></i> Filter
                    </button>
                </div>
                <div class="col-md-2 text-end">
                    <?php 
                    $user_room_count = 0;
                    if (isset($_SESSION['user_id'])) {
                        $temp_sql = "SELECT COUNT(*) as count FROM community_rooms WHERE room_admin = ?";
                        $temp_stmt = $conn->prepare($temp_sql);
                        $temp_stmt->bind_param("i", $_SESSION['user_id']);
                        $temp_stmt->execute();
                        $temp_stmt->bind_result($user_room_count);
                        $temp_stmt->fetch();
                        $temp_stmt->close();
                    }
                    ?>
                    <button type="button" class="btn btn-warning w-100" data-bs-toggle="modal" data-bs-target="#createRoomModal" 
                            <?= ($user_room_count >= 3) ? 'disabled title="Maximum room limit reached (3/3)"' : '' ?>>
                        <i class="bi bi-plus-circle"></i> Create
                        <?php if ($user_room_count >= 3): ?>
                            <span class="badge bg-danger ms-1">3/3</span>
                        <?php endif; ?>
                    </button>
                </div>
            </div>
        </form>

        <!-- Active Filters Display -->
        <?php if (!empty($search_query) || !empty($filter_tag) || $sort_by != 'newest'): ?>
            <div class="mb-3">
                <small class="text-muted">Active filters: </small>
                <?php if (!empty($search_query)): ?>
                    <span class="badge bg-secondary me-2">
                        Search: "<?= htmlspecialchars($search_query) ?>"
                        <a href="?<?= http_build_query(array_merge($_GET, ['search' => ''])) ?>" class="text-white ms-1">×</a>
                    </span>
                <?php endif; ?>
                <?php if (!empty($filter_tag)): ?>
                    <span class="badge bg-secondary me-2">
                        Tag: <?= ucfirst(htmlspecialchars($filter_tag)) ?>
                        <a href="?<?= http_build_query(array_merge($_GET, ['tag' => ''])) ?>" class="text-white ms-1">×</a>
                    </span>
                <?php endif; ?>
                <?php if ($sort_by != 'newest'): ?>
                    <span class="badge bg-secondary me-2">
                        Sort: <?= ucfirst(str_replace('_', ' ', $sort_by)) ?>
                        <a href="?<?= http_build_query(array_merge($_GET, ['sort' => 'newest'])) ?>" class="text-white ms-1">×</a>
                    </span>
                <?php endif; ?>
                <a href="?" class="btn btn-sm btn-outline-secondary ms-2">Clear All</a>
            </div>
        <?php endif; ?>

        <!-- Community Rooms Section -->
        <?php if (!empty($user_rooms)): ?>
            <div class="row g-4 pt-3">
                <div class="col-12">
                    <h3 class="text-warning mb-3">
                        <i class="bi bi-house-door-fill"></i> Your Rooms 
                        <small class="text-muted">(<?= count($user_rooms) ?>/3)</small>
                    </h3>
                </div>
                <?php foreach ($user_rooms as $room): ?>
                    <div class="col-md-4">
                        <div class="card chatroom-card p-3">
                            <h5 class="text-warning">
                                <i class="<?= htmlspecialchars($room['room_icon']) ?>"></i> 
                                <?= htmlspecialchars($room['room_name']) ?>
                            </h5>
                            <p class="text-secondary"><?= htmlspecialchars($room['room_description']) ?></p>
                            <div class="d-flex justify-content-between align-items-center">
                                <small class="text-warning">
                                    <?= (int)$room['member_count'] ?> Members
                                </small>
                                <small class="text-muted">
                                    <?= ucfirst(htmlspecialchars($room['room_tag'])) ?>
                                </small>
                            </div>
                            <div class="mt-3">
                                <a href="community_room.php?id=<?= (int)$room['room_id'] ?>" class="btn btn-outline-warning btn-sm w-100">
                                    <i class="bi bi-door-open"></i> Manage Room
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <!-- Other rooms Section -->
        <div class="mt-5">
            <h3 class="text-warning mb-3">
                <i class="bi bi-globe2"></i> Other Rooms 
                <small class="text-muted">(<?= count($rooms) ?> results)</small>
            </h3>
            <?php if (!empty($rooms)): ?>
                <div class="row g-4 pt-3">
                    <?php foreach ($rooms as $room): ?>
                        <div class="col-md-4">
                            <div class="card chatroom-card p-3">
                                <h5 class="text-warning">
                                    <i class="<?= htmlspecialchars($room['room_icon']) ?>"></i> 
                                    <?= htmlspecialchars($room['room_name']) ?>
                                </h5>
                                <p class="text-secondary"><?= htmlspecialchars($room['room_description']) ?></p>
                                <div class="d-flex justify-content-between align-items-center">
                                    <small class="text-warning">
                                        <?= (int)$room['member_count'] ?> Members
                                    </small>
                                    <small class="text-muted">
                                        <?= ucfirst(htmlspecialchars($room['room_tag'])) ?>
                                    </small>
                                </div>
                                <small class="text-muted d-block">
                                    Created: <?= date('M j, Y', strtotime($room['created_at'])) ?>
                                </small>
                                <div class="mt-3">
                                    <a href="community_room.php?id=<?= (int)$room['room_id'] ?>" class="btn btn-outline-warning btn-sm w-100">
                                        <i class="bi bi-door-open"></i> Join Room
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="alert alert-info">
                    <i class="bi bi-info-circle"></i> 
                    No rooms found matching your criteria. Try adjusting your filters or 
                    <a href="?" class="alert-link">clear all filters</a>.
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Create Room Modal -->
    <div class="modal fade" id="createRoomModal" tabindex="-1" aria-labelledby="createRoomModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content bg-dark text-white">
                <div class="modal-header">
                    <h5 class="modal-title text-warning" id="createRoomModalLabel">
                        <i class="bi bi-plus-circle"></i> Create New Room
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <form action="" method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="roomName" class="form-label text-warning">Room Name</label>
                            <input type="text" class="form-control" id="roomName" name="room_name" required maxlength="100">
                        </div>
                        <div class="mb-3">
                            <label for="roomDescription" class="form-label text-warning">Description</label>
                            <textarea class="form-control" id="roomDescription" name="room_description" rows="3" required minlength="10" maxlength="500"></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="roomIcon" class="form-label text-warning">Icon</label>
                            <select class="form-select" id="roomIcon" name="room_icon" required>
                                <option value="">Select an icon</option>
                                <option value="bi-film">🎬 Film</option>
                                <option value="bi-star-fill">⭐ Star</option>
                                <option value="bi-heart-fill">❤️ Heart</option>
                                <option value="bi-fire">🔥 Fire</option>
                                <option value="bi-trophy-fill">🏆 Trophy</option>
                                <option value="bi-camera-fill">📷 Camera</option>
                                <option value="bi-music-note">🎵 Music</option>
                                <option value="bi-lightning-fill">⚡ Lightning</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="roomTag" class="form-label text-warning">Tag</label>
                            <select class="form-select" id="roomTag" name="room_tag" required>
                                <option value="">Select a tag</option>
                                <option value="action">Action</option>
                                <option value="comedy">Comedy</option>
                                <option value="drama">Drama</option>
                                <option value="horror">Horror</option>
                                <option value="romance">Romance</option>
                                <option value="sci-fi">Sci-Fi</option>
                                <option value="thriller">Thriller</option>
                                <option value="animation">Animation</option>
                                <option value="documentary">Documentary</option>
                                <option value="general">General Discussion</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-warning">Create Room</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Auto-close modal after successful creation -->
    <?php if ($success_message): ?>
        <script>
            var modal = bootstrap.Modal.getInstance(document.getElementById('createRoomModal'));
            if (modal) {
                modal.hide();
            }
        </script>
    <?php endif; ?>
    
    <?php if (!empty($error_message)): ?>
        <script>
            document.addEventListener("DOMContentLoaded", function() {
                var myModal = new bootstrap.Modal(document.getElementById('createRoomModal'));
                myModal.show();
            });
        </script>
    <?php endif; ?>

    <footer class="bg-dark text-white pt-5 pb-4">
        <?php include 'footer.php'; ?>
    </footer>
</body>
</html>