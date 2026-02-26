<?php
require 'C:\xampp\htdocs\FilmAura\connection.php';
require 'admin_header.php';

$room_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($room_id <= 0) {
    die("Room ID is required.");
}

function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function time_ago($datetime) {
    if (!$datetime) return 'N/A';
    $ts = is_numeric($datetime) ? (int)$datetime : strtotime($datetime);
    if ($ts <= 0) return 'N/A';
    $diff = time() - $ts;
    if ($diff < 60) return $diff . 's ago';
    if ($diff < 3600) return floor($diff/60) . 'm ago';
    if ($diff < 86400) return floor($diff/3600) . 'h ago';
    if ($diff < 604800) return floor($diff/86400) . 'd ago';
    return date('M j, Y', $ts);
}

/* 1) Room details */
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
        COUNT(DISTINCT m.user_id) AS member_count
    FROM community_rooms r
    LEFT JOIN users u ON r.room_admin = u.user_id
    LEFT JOIN room_members m ON r.room_id = m.room_id
    WHERE r.room_id = ?
    GROUP BY r.room_id
";
$stmt = $conn->prepare($sql);
if (!$stmt) die("Prepare failed: (" . $conn->errno . ") " . $conn->error);
$stmt->bind_param("i", $room_id);
$stmt->execute();
$stmt->bind_result($rid,$room_name,$room_description,$room_icon,$date,$is_closed,$admin_id,$admin_username,$member_count);

$room = null;
if ($stmt->fetch()) {
    $room = [
        'room_id' => $rid,
        'room_name' => $room_name,
        'room_description' => $room_description,
        'room_icon' => $room_icon,
        'date' => $date,
        'is_closed' => (int)$is_closed,
        'admin_id' => (int)$admin_id,
        'admin_username' => $admin_username,
        'member_count' => (int)$member_count
    ];
}
$stmt->close();

if (!$room) die("Room not found.");

/* 2) Participants */
$members = [];
$msql = "
    SELECT rm.member_id, rm.user_id, u.username, rm.role, rm.is_active, rm.last_seen, rm.is_banned
    FROM room_members rm
    JOIN users u ON rm.user_id = u.user_id
    WHERE rm.room_id = ?
    ORDER BY (rm.user_id = ?) DESC, (rm.role = 'Admin') DESC, u.username ASC
";
$stmt = $conn->prepare($msql);
$stmt->bind_param("ii", $room_id, $room['admin_id']);
$stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) {
    $members[] = $row;
}
$stmt->close();

/* 3) Message count */
$total_messages = 0;
$csql = "SELECT COUNT(*) FROM room_messages WHERE room_id = ? AND is_deleted = 0";
$stmt = $conn->prepare($csql);
$stmt->bind_param("i", $room_id);
$stmt->execute();
$stmt->bind_result($total_messages);
$stmt->fetch();
$stmt->close();

/* 4) Recent messages */
$recent_messages = [];
$rsql = "
    SELECT m.message_id, m.message, m.created_at, u.user_id, u.username
    FROM room_messages m
    JOIN users u ON m.user_id = u.user_id
    WHERE m.room_id = ? AND m.is_deleted = 0
    ORDER BY m.created_at DESC
    LIMIT 10
";
$stmt = $conn->prepare($rsql);
$stmt->bind_param("i", $room_id);
$stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) {
    $recent_messages[] = $row;
}
$stmt->close();

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Chat Room View</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
  <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Bonheur+Royale&family=Tinos:wght@400;700&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Kumar+One&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="newadmin.css">
</head>
<body class="">
<div class="container py-4">

  <div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="fw-bold">Chat Room Details</h2>
    <div class="d-flex gap-2">
      <button class="btn btn-outline-secondary" onclick="toggleRoom(<?=h($room_id)?>, <?= $room['is_closed'] ? 'false' : 'true' ?>)">
        <i class="bi bi-x-circle"></i> <?= $room['is_closed'] ? 'Reopen Room' : 'Close Room' ?>
      </button>
      <button class="btn btn-danger" onclick="deleteRoom(<?= h($room_id) ?>)"><i class="bi bi-trash"></i> Delete Room</button>
    </div>
  </div>

  <div class="card mb-4 shadow-sm">
    <div class="card-body room">
      <h5 class="card-title">Room Information</h5>
      <p><strong>Room ID:</strong> <?=h($room['room_id'])?></p>
      <p><strong>Name:</strong> <?=h($room['room_name'])?></p>
      <p><strong>Description:</strong> <?=h($room['room_description'])?></p>
      <p><strong>Created By:</strong>
        <a href="view_user.php?user_id=<?=h($room['admin_id'])?>" style="text-decoration: none; color:var(--text-color)">
          <?=h($room['admin_username'])?> (User ID: <?=h($room['admin_id'])?>)
        </a>
      </p>
      <p><strong>Created On:</strong> <?=h($room['date'])?></p>
      <p><strong>Status:</strong>
        <?php if ($room['is_closed']): ?>
          <span class="badge bg-danger">Closed</span>
        <?php else: ?>
          <span class="badge bg-success">Open</span>
        <?php endif; ?>
      </p>
    </div>
  </div>

  <div class="card mb-4 shadow-sm">
    <div class="card-body room">
      <h5 class="card-title">Participants (<?=h($room['member_count'])?>)</h5>
      <div class="table-responsive">
        <table class="table table-hover align-middle">
          <thead class="table table-secondary">
            <tr>
              <th>User</th>
              <th>Role</th>
              <th>Status</th>
              <th>Last seen</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
          <?php if (!$members): ?>
            <tr><td colspan="5" class="text-center text-muted">No participants yet.</td></tr>
          <?php else: ?>
            <?php foreach ($members as $m): ?>
              <?php
                $role = ($m['user_id'] == $room['admin_id']) ? 'Owner' : ($m['role'] ?: 'Member');
                $statusBadge = $m['is_banned'] ? '<span class="badge bg-danger">Banned</span>' :
                               ($m['is_active'] ? '<span class="badge bg-success">Online</span>' : '<span class="badge bg-secondary">Offline</span>');
              ?>
              <tr>
                <td>
                  <a href="view_user.php?user_id=<?=h($m['user_id'])?>" class="text-decoration-none">
                    <?=h($m['username'])?> (<?=h($m['user_id'])?>)
                  </a>
                </td>
                <td><?=h($role)?></td>
                <td><?=$statusBadge?></td>
                <td><?= h(time_ago($m['last_seen'])) ?></td>
                <td class="d-flex gap-2">
                  <!-- Ban/Unban -->
                  <?php if ($m['is_banned']): ?>
                    <button class="btn btn-sm btn-success" onclick="unbanMember(<?=h($m['member_id'])?>, <?=h($room_id)?>)">
                      <i class="bi bi-person-check"></i> Unban
                    </button>
                  <?php else: ?>
                    <button class="btn btn-sm btn-danger" onclick="banMember(<?=h($m['member_id'])?>, <?=h($room_id)?>)">
                      <i class="bi bi-slash-circle"></i> Ban
                    </button>
                  <?php endif; ?>

                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="card mb-4 shadow-sm">
    <div class="card-body room">
      <h5 class="card-title">Activity Overview</h5>
      <p><strong>Total Messages:</strong> <?=h($total_messages)?></p>

      <h6 class="mt-3">Recent Messages</h6>
      <?php if (!$recent_messages): ?>
        <div class="text-muted">No messages yet.</div>
      <?php else: ?>
        <ul class="list-group">
          <?php foreach ($recent_messages as $msg): ?>
            <li class="list-group-item">
              <strong><?=h($msg['username'])?>:</strong>
              <?=h($msg['message'])?>
              <small class="text-muted">(<?=h(time_ago($msg['created_at']))?>)</small>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </div>
  </div>

  <div class="card shadow-sm">
    <div class="card-body room">
      <h5 class="card-title">Admin Controls</h5>
      <div class="d-flex gap-2">
        <button class="btn btn-secondary" onclick="clearMessages(<?=h($room_id)?>)">
          <i class="bi bi-eraser"></i> Clear Messages
        </button>
        <button class="btn btn-outline-secondary" onclick="toggleRoom(<?=h($room_id)?>, <?= $room['is_closed'] ? 'false' : 'true' ?>)">
          <i class="bi bi-x-circle"></i> <?= $room['is_closed'] ? 'Reopen Room' : 'Close Room' ?>
        </button>
      </div>
    </div>
  </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
async function apiPost(url, payload) {
  const res = await fetch(url, {
    method: "POST",
    headers: {"Content-Type":"application/json"},
    body: JSON.stringify(payload)
  });
  return res.json();
}

async function deleteRoom(roomId) {
  if (!confirm("Are you sure you want to delete this room? This action cannot be undone.")) return;
  try {
    const result = await apiPost("delete_roomad.php", { room_id: roomId });
    if (result.success) {
      alert("Room deleted successfully!");
      window.location.href = "manage_communities.php";
    } else {
      alert("Failed to delete room: " + (result.message || "Unknown error"));
    }
  } catch (e) {
    console.error(e);
    alert("An error occurred while deleting the room.");
  }
}

async function banMember(memberId, roomId) {
  if (!confirm("Ban this member from the room?")) return;
  try {
    const result = await apiPost("room_member_action.php", { action: "ban", member_id: memberId, room_id: roomId });
    if (result.success) location.reload();
    else alert(result.message || "Failed to ban member.");
  } catch (e) {
    console.error(e);
    alert("Error banning member.");
  }
}

async function unbanMember(memberId, roomId) {
  try {
    const result = await apiPost("room_member_action.php", { action: "unban", member_id: memberId, room_id: roomId });
    if (result.success) location.reload();
    else alert(result.message || "Failed to unban member.");
  } catch (e) {
    console.error(e);
    alert("Error unbanning member.");
  }
}

async function clearMessages(roomId) {
  if (!confirm("Clear all messages in this room? This cannot be undone.")) return;
  try {
    const result = await apiPost("messages_action.php", { action: "clear", room_id: roomId });
    if (result.success) {
      alert("Messages cleared.");
      location.reload();
    } else {
      alert(result.message || "Failed to clear messages.");
    }
  } catch (e) {
    console.error(e);
    alert("Error clearing messages.");
  }
}

async function toggleRoom(roomId, closeIt) {
  const action = closeIt ? "close" : "open";
  try {
    const result = await apiPost("toggle_room.php", { action, room_id: roomId });
    if (result.success) location.reload();
    else alert(result.message || "Failed to update room status.");
  } catch (e) {
    console.error(e);
    alert("Error updating room status.");
  }
}
</script>
</body>
</html>