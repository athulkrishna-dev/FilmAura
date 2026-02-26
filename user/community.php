<?php
include 'C:\xampp\htdocs\FilmAura\user\connection.php';
include 'header.php';
include 'header_html.php';

if (isset($_GET['search']) && isset($_GET['refresh_clear'])) {
    header("Location: community.php");
    exit();
}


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
                $sql = "INSERT INTO community_rooms(room_name, room_description, room_icon, room_tag, room_admin) VALUES (?, ?, ?, ?, ?)";
                $stmt = $conn->prepare($sql);

                if ($stmt) {
                    $stmt->bind_param("ssssi", $new_room, $new_des, $new_icon, $new_tag, $room_admin);
                    if ($stmt->execute()) {
                        $room_id = $conn->insert_id; //  Get the new room id
                        // Set success message in session and redirect
                        $_SESSION['success_message'] = "Room created successfully!";

// Insert into room_members table
$insertMember = $conn->prepare("
    INSERT INTO room_members (room_id, user_id, role, is_active, is_banned)
    VALUES (?, ?, 'Admin', 0, 0)
");

$insertMember->bind_param("ii", $room_id, $room_admin);
$insertMember->execute();
$insertMember->close();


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


// SEARCH FEATURE
$search_query = "";
$search_results = [];

if (isset($_GET['search']) && !empty(trim($_GET['search']))) {
    $search_query = trim($_GET['search']);

    // Search rooms that are not created by user
    $sql = "SELECT room_id, room_name, room_description, room_icon 
            FROM community_rooms 
            WHERE room_admin != ?
            AND (room_name LIKE ? OR room_description LIKE ?)
            ORDER BY room_name ASC";

    $stmt = $conn->prepare($sql);

    if ($stmt) {
        $like = "%$search_query%";
        $stmt->bind_param("iss", $_SESSION['user_id'], $like, $like);
        $stmt->execute();
        $stmt->bind_result($room_id, $room_name, $room_description, $room_icon);

        while ($stmt->fetch()) {
            $search_results[] = [
                'room_id' => $room_id,
                'room_name' => $room_name,
                'room_description' => $room_description,
                'room_icon' => $room_icon
            ];
        }

        $stmt->close();
    }
}



// Get existing rooms
$rooms = [];
if (isset($_SESSION['user_id'])) {
    $room_admin = $_SESSION['user_id'];
    $sql = "SELECT room_id,room_name, room_description, room_icon FROM community_rooms WHERE room_admin != ? ORDER BY RAND() LIMIT 12";
    $stmt = $conn->prepare($sql);

    if ($stmt === false) {
        die("Prepare failed: (" . $conn->errno . ") " . $conn->error);
    }
    $stmt->bind_param("i", $room_admin);
    $stmt->execute();
    $stmt->bind_result($room_id, $room_name, $room_description, $room_icon);

    while ($stmt->fetch()) {
        $rooms[] = [
            'room_id' => $room_id,
            'room_name' => $room_name,
            'room_description' => $room_description,
            'room_icon' => $room_icon
        ];
    }
    $stmt->close();
}
// Get user rooms
$user_rooms = [];
if (isset($_SESSION['user_id'])) {
    $room_admin = $_SESSION['user_id'];
    $sql = "SELECT room_id,room_name, room_description, room_icon, 
                   (SELECT COUNT(*) FROM community_rooms WHERE room_admin = ?) as total_rooms
            FROM community_rooms WHERE room_admin = ? ORDER BY RAND()";
    $stmt = $conn->prepare($sql);

    if ($stmt === false) {
        die("Prepare failed: (" . $conn->errno . ") " . $conn->error);
    }

    $stmt->bind_param("ii", $room_admin, $room_admin);
    $stmt->execute();
    $stmt->bind_result($room_id, $room_name, $room_description, $room_icon, $total_rooms);

    while ($stmt->fetch()) {
        $user_rooms[] = [
            'room_id' => $room_id,
            'room_name' => $room_name,
            'room_description' => $room_description,
            'room_icon' => $room_icon,
            'total_rooms' => $total_rooms
        ];
    }
    $stmt->close();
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
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="stylesuser.css">
</head>

<body>
    <div class="container py-5 body">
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
                <h2 class=" mb-1"><i class="bi bi-people-fill"></i> FilmAura Community</h2>
                <p class=" mb-2">
                    Join discussions, create rooms, and connect with movie lovers!
                </p>
            </div>
        </div>

        <div class="row mb-4 d-flex justify-content-between align-items-center">
            <div class="col-md-6 ">
                <form method="GET" class="d-flex gap-2">
                    <input type="text" class="form-control" name="search"
                        placeholder="Search discussions..." value="<?= htmlspecialchars($search_query) ?>">
                    <button class="btn" style="background-color: var(--main-color);">Search</button>
                </form>

            </div>
            <div class="col-md-3 text-end">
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
                <button class="btn w-100 button" data-bs-toggle="modal" data-bs-target="#createRoomModal"
                    <?= ($user_room_count >= 3) ? 'disabled title="Maximum room limit reached (3/3)"' : '' ?>>
                    <i class="bi bi-plus-circle bi-icons"></i> Create Discussions
                    <?php if ($user_room_count >= 3): ?>
                        <span class="badge bg-danger ms-1">3/3</span>
                    <?php endif; ?>
                </button>
            </div>
        </div>

        <!-- Community Rooms Section -->
        <?php if (!empty($user_rooms)): ?>
            <div class="row g-4 pt-3">
                <div class="col-12">
                    <h3 class=" mb-3">
                        <i class="bi bi-house-door-fill"></i> Your Rooms
                    </h3>
                </div>
                <?php foreach ($user_rooms as $room): ?>
                    <div class="col-md-4">
                        <div class="card chatroom-card p-3">
                            <h5 style="color: var(--text-color);">
                                <i class="<?= htmlspecialchars($room['room_icon']) ?>" style="color: var(--main-color);"></i>
                                <?= htmlspecialchars($room['room_name']) ?>
                            </h5>
                            <p class="text-secondary"><?= htmlspecialchars($room['room_description']) ?></p>
                            
                            <div class="mt-3">
                                <button class="btn btn-sm w-100 button" onclick="window.location.href='community_room.php?id=<?= $room['room_id'] ?>'">
                                    <i class="bi bi-door-open"></i> Join Room
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <?php if (!empty($search_query)): ?>
            <h3 class="mt-4">
                <i class="bi bi-search"></i> Search Results for:
                <span class="text-info">"<?= htmlspecialchars($search_query) ?>"</span>
            </h3>

            <?php if (empty($search_results)): ?>
                <p class="text-warning">No rooms found.</p>
            <?php else: ?>
                <div class="row g-4 pt-3">
                    <?php foreach ($search_results as $room): ?>
                        <div class="col-md-4">
                            <div class="card chatroom-card p-3">
                                <h5 style="color: var(--text-color);">
                                    <i class="<?= htmlspecialchars($room['room_icon']) ?>" style="color: var(--main-color);"></i>
                                    <?= htmlspecialchars($room['room_name']) ?>
                                </h5>
                                <p class="text-secondary"><?= htmlspecialchars($room['room_description']) ?></p>

                                <div class="mt-3">
                                    <button
                                        class="btn btn-sm w-100 button"
                                        onclick="window.location.href='join_room.php?id=<?= $room['room_id'] ?>'">
                                        <i class="bi bi-door-open"></i> Join Room
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>


        <!-- Other rooms Section -->
        <div class="mt-5">
            <h3 class="mb-3"><i class="bi bi-globe2"></i> Other Rooms</h3>
            <div class="row g-4 pt-3">
                <?php foreach ($rooms as $room): ?>
                    <div class="col-md-4">
                        <div class="card chatroom-card p-3">
                            <h5 style="color: var(--text-color);">
                                <i class="<?= htmlspecialchars($room['room_icon']) ?>" style="color: var(--main-color);"></i>
                                <?= htmlspecialchars($room['room_name']) ?>
                            </h5>
                            <p class="text-secondary"><?= htmlspecialchars($room['room_description']) ?></p>
                            <!-- <small style="color: var(--text-color);">8 Active Members</small> -->
                            <div class="mt-3">
                         <button
                                        class="btn btn-sm w-100 button"
                                        onclick="window.location.href='join_room.php?id=<?= $room['room_id'] ?>'">
                                        <i class="bi bi-door-open"></i> Join Room
                                    </button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Create Room Modal -->
    <div class="modal fade" id="createRoomModal" tabindex="-1" aria-labelledby="createRoomModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content bg-dark text-white">
                <div class="modal-header">
                    <h5 class="modal-title" id="createRoomModalLabel" style="color: var(--text-color);">
                        Create New Room
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <form action="" method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="roomName" class="form-label">Room Name</label>
                            <input type="text" class="form-control" id="roomName" name="room_name" required maxlength="100">
                        </div>
                        <div class="mb-3">
                            <label for="roomDescription" class="form-label">Description</label>
                            <textarea class="form-control" id="roomDescription" name="room_description" rows="3" required minlength="10" maxlength="500"></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="roomIcon" class="form-label">Icon</label>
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
                            <label for="roomTag" class="form-label">Tag</label>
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
                        <button type="button" class="btn btn-outline-light" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn button">Create Room</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <!-- Auto-close modal after successful creation -->
    <?php if ($success_message): ?>
        <script>
            // Close the modal if it's open after successful creation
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
    

    <footer class="pt-5 pb-4" id="footer">
        <?php include 'footer.php'; ?>
    </footer>
</body>
<script>
if (performance.navigation.type === 1) { 
    window.location.href = "community.php?refresh_clear=1";
}
</script>

</html>
