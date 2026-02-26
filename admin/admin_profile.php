<?php
if (session_status() === PHP_SESSION_NONE) session_start();

require 'C:\xampp\htdocs\FilmAura\user\connection.php';
require 'admin_header.php';

function h($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function starts_with($haystack, $needle){ return substr($haystack, 0, strlen($needle)) === $needle; }

$admin_id = isset($_SESSION['admin_id']) ? (int)$_SESSION['admin_id'] : (isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0);
if (!$admin_id) die("You must be logged in as admin to view this page.");

/* Fetch current admin row */
function fetch_admin(mysqli $conn, int $uid){
  $sql = "SELECT user_id, username, email, password, location1, profile_pic, created_at, is_admin, is_suspended, is_deleted
          FROM users WHERE user_id = ? LIMIT 1";
  $stmt = $conn->prepare($sql);
  $stmt->bind_param('i', $uid);
  $stmt->execute();
  $row = $stmt->get_result()->fetch_assoc();
  $stmt->close();
  return $row;
}

$flash = ['type'=>null,'msg'=>null];
$user = fetch_admin($conn, $admin_id);
if (!$user) die("Admin not found.");
if ((string)$user['is_admin'] !== '1') die("Access denied. Admins only.");
if ((int)$user['is_deleted'] === 1) die("Account is deleted.");

/* Upload paths */
$docRoot = rtrim(str_replace('\\','/', $_SERVER['DOCUMENT_ROOT'] ?? 'C:/xampp/htdocs'), '/');
$webBase = '/FilmAura'; 
$uploadWebDir = $webBase . '/uploads/profiles';
$uploadAbsDir = $docRoot . $uploadWebDir;
$defaultAvatarWeb = $webBase . '/uploads/profiles/default_profile.jpg';

/* Handle POST: profile update + change password */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $action = $_POST['action'] ?? '';

  if ($action === 'update_profile') {
    $username  = trim($_POST['username'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $location1 = trim($_POST['location1'] ?? '');

    if ($username === '') {
      $flash = ['type'=>'danger','msg'=>'Username cannot be empty.'];
    } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
      $flash = ['type'=>'danger','msg'=>'Please enter a valid email address.'];
    } else {
      $newAvatarWebPath = null;
      if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] !== UPLOAD_ERR_NO_FILE) {
        $err = $_FILES['profile_pic']['error'];
        if ($err === UPLOAD_ERR_OK) {
          $tmp  = $_FILES['profile_pic']['tmp_name'];
          $name = $_FILES['profile_pic']['name'];
          $size = (int)$_FILES['profile_pic']['size'];
          $ext  = strtolower(pathinfo($name, PATHINFO_EXTENSION));
          $allowed = ['jpg','jpeg','png','webp'];

          $finfo = finfo_open(FILEINFO_MIME_TYPE);
          $mime  = $finfo ? finfo_file($finfo, $tmp) : '';
          if ($finfo) finfo_close($finfo);
          $allowedMimes = ['image/jpeg','image/png','image/webp'];

          if (!in_array($ext, $allowed, true) || ($mime && !in_array($mime, $allowedMimes, true))) {
            $flash = ['type'=>'danger','msg'=>'Invalid image format. Use JPG, PNG, or WEBP.'];
          } elseif ($size > 2*1024*1024) {
            $flash = ['type'=>'danger','msg'=>'Image too large. Max 2MB.'];
          } else {
            if (!is_dir($uploadAbsDir)) @mkdir($uploadAbsDir, 0775, true);
            $rand = function_exists('random_bytes') ? bin2hex(random_bytes(4)) : uniqid();
            $fileName = 'admin_'.$admin_id.'_'.time().'_'.$rand.'.'.$ext;
            $destAbs  = $uploadAbsDir . '/' . $fileName;
            $destWeb  = $uploadWebDir . '/' . $fileName;

            if (move_uploaded_file($tmp, $destAbs)) {
              // delete old avatar if custom and in profiles folder
              $oldWeb = (string)($user['profile_pic'] ?? '');
              if ($oldWeb && $oldWeb !== $defaultAvatarWeb && starts_with($oldWeb, $uploadWebDir)) {
                $oldAbs = $docRoot . $oldWeb;
                if (is_file($oldAbs)) @unlink($oldAbs);
              }
              $newAvatarWebPath = $destWeb;
            } else {
              $flash = ['type'=>'danger','msg'=>'Failed to save uploaded image.'];
            }
          }
        } else {
          $flash = ['type'=>'danger','msg'=>'Upload error. Please try again.'];
        }
      }

      if (!$flash['type']) {
        $fields = "username=?, email=?, location1=?";
        $types  = "sss";
        $params = [$username, $email, $location1];
        if ($newAvatarWebPath) { $fields .= ", profile_pic=?"; $types .= "s"; $params[] = $newAvatarWebPath; }

        $sql = "UPDATE users SET $fields WHERE user_id=?";
        $types .= "i"; $params[] = $admin_id;

        $stmt = $conn->prepare($sql);
        if ($stmt) {
          $stmt->bind_param($types, ...$params);
          if ($stmt->execute()) {
            $flash = ['type'=>'success','msg'=>'Profile updated successfully.'];
            $user = fetch_admin($conn, $admin_id);
          } else {
            $flash = ['type'=>'danger','msg'=>'Update failed. Please try again.'];
          }
          $stmt->close();
        } else {
          $flash = ['type'=>'danger','msg'=>'Prepare failed: '.$conn->error];
        }
      }
    }
  }

  if ($action === 'change_password') {
    $current = $_POST['current_password'] ?? '';
    $new     = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if (strlen($new) < 8) {
      $flash = ['type'=>'danger','msg'=>'New password must be at least 8 characters.'];
    } elseif ($new !== $confirm) {
      $flash = ['type'=>'danger','msg'=>'Passwords do not match.'];
    } else {
      $dbPass   = (string)($user['password'] ?? '');
      $isHashed = password_get_info($dbPass)['algo'] !== 0;
      $ok = $isHashed ? password_verify($current, $dbPass) : hash_equals($dbPass, $current);

      if (!$ok) {
        $flash = ['type'=>'danger','msg'=>'Current password is incorrect.'];
      } else {
        $newHash = password_hash($new, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET password=? WHERE user_id=?");
        $stmt->bind_param('si', $newHash, $admin_id);
        if ($stmt->execute()) {
          $flash = ['type'=>'success','msg'=>'Password updated successfully.'];
          $user = fetch_admin($conn, $admin_id);
        } else {
          $flash = ['type'=>'danger','msg'=>'Failed to update password.'];
        }
        $stmt->close();
      }
    }
  }
}

/* Fetch other admins */
$admins = [];
$stmt = $conn->prepare("
  SELECT user_id, username, email, profile_pic, created_at, is_suspended
  FROM users
  WHERE is_admin='1' AND is_deleted=0 AND user_id <> ?
  ORDER BY created_at DESC
");
$stmt->bind_param('i', $admin_id);
$stmt->execute();
$res = $stmt->get_result();
$admins = $res->fetch_all(MYSQLI_ASSOC);
$stmt->close();

/* View model */
$avatar = $user['profile_pic'] ?: $defaultAvatarWeb;
$initials = strtoupper(substr($user['username'] ?? 'A', 0, 2));
$isSuspended = (int)$user['is_suspended'] === 1;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Admin Profile</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
  <link rel="stylesheet" href="newadmin.css">
  <style>
    :root {
      --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      --secondary-gradient: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
      --success-gradient: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
      --warning-gradient: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
      --info-gradient: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
      --shadow: 0 10px 30px rgba(0,0,0,.08);
      --shadow-lg: 0 20px 60px rgba(0,0,0,.12);
      --border: 1px solid rgba(0,0,0,.06);
    }

    .header{
      background: var(--container-color); color:var(--dark-color); padding:2rem 0; margin-bottom:2rem;
      border-radius:0 0 20px 20px; box-shadow: var(--shadow-lg);
    }
    .card-soft{ background:var(--container-color); border:var(--border); border-radius:18px; box-shadow:var(--shadow); overflow:hidden;  }
    .card-soft .card-header{ background: var(--section-color); color:var(--text-color); border:none; }
    .profile-avatar{
      width:120px;height:120px;border-radius:16px;background:var(--secondary-gradient);
      color:#fff;display:flex;align-items:center;justify-content:center;font-size:34px;
      box-shadow:var(--shadow); border:3px solid rgba(255,255,255,.85); overflow:hidden;
    }
    .profile-avatar img{ width:100%; height:100%; object-fit:cover; display:block; }
    .btn-gradient{ background: var(--primary-gradient); color:#fff; border:none; }
    .btn-gradient:hover{ opacity:.95; color:#fff; }
    .small-muted{ color:#6c7a89; font-size:.95rem; }

    /* Other admins */
    .admin-card {
      background:var(--container-color);color: var(--dark-color); border:var(--border); border-radius:14px; box-shadow:var(--shadow);
      padding:16px; display:flex; gap:14px; align-items:center; height:100%;
    }
    .avatar { width:62px; height:62px; border-radius:14px; overflow:hidden; background:#eee; border:1px solid rgba(0,0,0,.05); }
    .avatar img { width:100%; height:100%; object-fit:cover; display:block; }
    .muted { color:#6c7a89; }
  </style>
</head>
<body>
  <div class="container body">
    <div class="header">
  <div class="container">
    <div class="d-flex justify-content-between align-items-center flex-wrap">
      <div>
        <h2 class="mb-1">Admin Profile</h2>
        <div class="opacity-75">Manage your account details and security</div>
      </div>
      <div class="d-flex align-items-center gap-2">
        <span class="badge <?= $isSuspended ? 'bg-danger' : 'bg-success' ?>">
          <?= $isSuspended ? 'Suspended' : 'Active' ?>
        </span>
        <span class="badge bg-dark"><?= ($user['is_admin'] ?? '0') === '1' ? 'Admin' : 'User' ?></span>
      </div>
    </div>
  </div>
</div>

<div class="container">

  <?php if ($flash['type']): ?>
    <div class="alert alert-<?= h($flash['type']) ?> alert-dismissible fade show" role="alert">
      <?= h($flash['msg']) ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  <?php endif; ?>

  <div class="row g-4">
    <!-- Left: summary -->
    <div class="col-lg-4">
      <div class="card card-soft" style="height: 20.5rem;">
        <div class="card-body d-flex  justify-content-center p-4">
          <div class="d-flex align-items-center justify-content-center gap-3">
            <div class="profile-avatar">
              <?php if (!empty($avatar)): ?>
                <img src="<?= h($avatar) ?>" alt="Avatar">
              <?php else: ?>
                <span><?= h($initials) ?></span>
              <?php endif; ?>
            </div>
            <div>
              <h4 class="mb-1"><?= h($user['username'] ?? '') ?></h4>
              <div class="small-secondary"><i class="bi bi-envelope me-1" style="color: black;"></i><?= h($user['email'] ?? '') ?></div>
              <div class="small-secondary mt-1"><i class="bi bi-geo-alt me-1" style="color: black;"></i><?= h($user['location1'] ?? '—') ?></div>
              <div class="small-secondary mt-1">
                <i class="bi bi-calendar-event me-1 " style="color: black;"></i>
                Joined: <?= !empty($user['created_at']) ? date('M j, Y', strtotime($user['created_at'])) : 'N/A' ?>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Right: forms -->
    <div class="col-lg-8">
      <div class="card card-soft mb-4">
        <div class="card-header">
          <h5 class="mb-0"><i class="bi bi-person-lines-fill me-2"></i>Profile Details</h5>
        </div>
        <div class="card-body p-4">
          <form action="" method="post" enctype="multipart/form-data" class="row g-3">
            <input type="hidden" name="action" value="update_profile">
            <input type="hidden" name="MAX_FILE_SIZE" value="<?= 2*1024*1024 ?>">
            <div class="col-md-6">
              <label class="form-label">Username</label>
              <input type="text" class="form-control" name="username" value="<?= h($user['username'] ?? '') ?>" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Email</label>
              <input type="email" class="form-control" name="email" value="<?= h($user['email'] ?? '') ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label">Location</label>
              <input type="text" class="form-control" name="location1" value="<?= h($user['location1'] ?? '') ?>" placeholder="City, Country">
            </div>
            <div class="col-md-6">
              <label class="form-label">Profile Image</label>
              <input type="file" class="form-control" name="profile_pic" accept="image/png,image/jpeg,image/webp">
              <div class="form-text">JPG/PNG/WEBP up to 2MB.</div>
            </div>
            <div class="col-12 d-flex gap-2">
              <button class="btn btn-gradient"><i class="bi bi-save me-2"></i>Save Changes</button>
              <a href="javascript:location.reload()" class="btn btn-outline-secondary"><i class="bi bi-arrow-clockwise me-2"></i>Reset</a>
            </div>
          </form>
        </div>
      </div>
    </div>
    <div class="col-lg-8">
      <div class="card card-soft">
        <div class="card-header">
          <h5 class="mb-0"><i class="bi bi-shield-lock-fill me-2"></i>Change Password</h5>
        </div>
        <div class="card-body p-4">
          <form action="" method="post" class="row g-3">
            <input type="hidden" name="action" value="change_password">
            <div class="col-md-4">
              <label class="form-label">Current Password</label>
              <input type="password" class="form-control" name="current_password" required>
            </div>
            <div class="col-md-4">
              <label class="form-label">New Password</label>
              <input type="password" class="form-control" name="new_password" minlength="8" required>
            </div>
            <div class="col-md-4">
              <label class="form-label">Confirm Password</label>
              <input type="password" class="form-control" name="confirm_password" minlength="8" required>
            </div>
            <div class="col-12">
              <button class="btn btn-gradient"><i class="bi bi-key-fill me-2"></i>Update Password</button>
              <span class="form-text ms-2">Use at least 8 characters with a mix of letters and numbers.</span>
            </div>
          </form>
        </div>
      </div>
    </div>

    <div class="col-4" id="other-admins">
      <div class="card card-soft" style="height: 13.7rem;">
        <div class="card-header d-flex justify-content-between align-items-center">
          <h5 class="mb-0"><i class="bi bi-people-fill me-2"></i>Other Admins</h5>
          <small class="opacity-75"><?= count($admins) ?> found</small>
        </div>

        <div class="p-3">
          <div class="row g-3">
            <?php if (!$admins): ?>
              <div class="col-12"><div class="alert alert-info mb-0">No other admins found.</div></div>
            <?php else: ?>
              <?php foreach ($admins as $a):
                $av = $a['profile_pic'] ?: '/FilmAura/uploads/profiles/default_profile.jpg';
                $badge = ((int)$a['is_suspended'] === 1)
                  ? '<span class="badge bg-danger">Suspended</span>'
                  : '<span class="badge bg-success">Active</span>';
              ?>
                <div class="col-xl-4 col-md-6">
                  <div class="admin-card">
                    <div class="avatar"><img src="<?= h($av) ?>" alt="<?= h($a['username']) ?>"></div>
                    <div class="flex-grow-1">
                      <div class="d-flex justify-content-between">
                        <h6 class="mb-1"><?= h($a['username']) ?></h6>
                        <?= $badge ?>
                      </div>
                      <div class="small muted"><i class="bi bi-envelope me-1"></i><?= h($a['email'] ?? '-') ?></div>
                      <div class="small muted"><i class="bi bi-calendar-event me-1"></i>
                        Joined: <?= $a['created_at'] ? date('M j, Y', strtotime($a['created_at'])) : 'N/A' ?>
                      </div>
                      <div class="mt-2">
                        <a class="btn btn-sm btn-outline-primary" style="border-color:#667eea;color:#667eea"
                           href="view_user.php?user_id=<?= (int)$a['user_id'] ?>">
                          <i class="bi bi-eye me-1"></i> View
                        </a>
                      </div>
                    </div>
                  </div>
                </div>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>
        </div>

      </div>
    </div>

  </div>

  <div class="my-5"></div>
</div>
  </div>



<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>