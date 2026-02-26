<?php
require 'C:\xampp\htdocs\FilmAura\connection.php';
require 'admin_header.php';

$rooms = [];

// Single query to get all required data in one go
$sql = "
    SELECT 
        r.room_id,
        r.room_name,
        r.room_description,
        r.room_icon,
        r.created_at,
        r.is_closed,
        r.room_admin,
        u.username AS admin_username,
        COUNT(m.user_id) AS member_count
    FROM community_rooms r
    LEFT JOIN users u ON r.room_admin = u.user_id
    LEFT JOIN room_members m ON r.room_id = m.room_id
    GROUP BY r.room_id
";

$stmt = $conn->prepare($sql);

if ($stmt === false) {
    die("Prepare failed: (" . $conn->errno . ") " . $conn->error);
}

$stmt->execute();
$stmt->bind_result($room_id, $room_name, $room_description, $room_icon, $date, $status, $admin_id, $admin_username, $member_count);

while ($stmt->fetch()) {
    $rooms[] = [
        'room_id' => $room_id,
        'room_name' => $room_name,
        'room_description' => $room_description,
        'room_icon' => $room_icon,
        'date' => $date,
        'status' => $status,
        'admin_id' => $admin_id,
        'admin_username' => $admin_username,
        'member_count' => $member_count
    ];
}

$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Manage Community</title>
  <!-- Bootstrap CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Bootstrap Icons -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css"/>
  <!-- fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Bonheur+Royale&family=Tinos:ital,wght@0,400;0,700;1,400;1,700&display=swap" rel="stylesheet">
  <!-- font2 -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Kumar+One&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="newadmin.css">
</head>
<body class="">

<div class="container my-4 ">
  <!-- Heading -->
  <div class="card shadow-sm mb-4 heading">
    <div class="card-body">
      <h2 class="h4 mb-0 fw-bold">Manage Community</h2>
    </div>
  </div>

  <!-- Table -->
  <div class="card shadow-sm">
    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-dark">
            <tr>
              <th scope="col">Room id</th>
              <th scope="col">Room Name</th>
              <th scope="col">Created by</th>
              <th scope="col">Date Created</th>
              <th scope="col">Members</th>
              <th scope="col" >Status</th>
              <th scope="col" class="text-center">Actions</th>
            </tr>
          </thead>
          <tbody>
            <!-- Example Row -->
             <?php foreach($rooms as $room): ?>
            <tr>
              <td><?= htmlspecialchars($room['room_id']) ?></td>
              <td>
                <div class="d-flex align-items-center">

                  <span><i class="<?= htmlspecialchars($room['room_icon']) ?>">  </i><?= htmlspecialchars($room['room_name']) ?></span>
                </div>
              </td>
              <td><?= htmlspecialchars($room['admin_username']) ?></td>
              <td><?= ($room['date']) ?></td>
              <td><?= htmlspecialchars($room['member_count']) ?></td>
              <?php
                if($room['status'] == 0){
                  $color = "green";
                  $status = "Active";
                }
                else{
                  $color = "red";
                  $status = "Closed";
                }
            ?>
              <td style="color:<?= $color ?>;"><?= $status ?></td>
              <td class="text-center">
                <!-- Dropdown -->
                <div class="dropdown">
                  <button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="bi bi-three-dots" style="color: black;"></i>
                  </button>
                  <ul class="dropdown-menu dropdown-menu-end">
                    <li><button class="dropdown-item" onclick="window.location.href='view_community.php?id=<?= htmlspecialchars($room['room_id']) ?>'">
                        <i class="bi bi-eye me-2" style="color: black;"></i>View
                        </button>

                    <li>
                        <button class="dropdown-item text-danger" onclick="deleteRoom(<?= htmlspecialchars($room['room_id']) ?>)">
                            <i class="bi bi-trash me-2" style="color: black;"></i>Delete
                        </button>
                    </li>

                  </ul>
                </div>
              </td>
            </tr>
                <?php endforeach ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
async function deleteRoom(roomId) {
  if (!confirm("Are you sure you want to delete this room? This action cannot be undone.")) {
    return;
  }

  try {
    const response = await fetch("delete_roomad.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ room_id: roomId })
    });

    const result = await response.json();

    if (result.success) {
      alert("Room deleted successfully!");
      location.reload();
    } else {
      alert("Failed to delete room: " + (result.message || "Unknown error"));
    }
  } catch (error) {
    alert("An error occurred while deleting the room.");
    console.error(error);
  }
}
</script>

</body>
</html>