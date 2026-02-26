<?php
require '../connection.php';
require 'admin_header.php';

if (!isset($_GET['id'])) {
    die("Actor ID missing.");
}

$actorId = intval($_GET['id']);

// Fetch actor
$actor = $conn->query("SELECT * FROM actors WHERE actor_id = $actorId")->fetch_assoc();

if (!$actor) {
    die("Actor not found.");
}

$message = '';
$type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name = trim($_POST['name']);
    $bio = trim($_POST['bio']);
    $profilePic = $actor['profile_pic'];

    if (empty($name)) {
        $message = "Name cannot be empty.";
        $type = "error";
    } else {

        // If new file uploaded
        if (!empty($_FILES['profile_pic']['name'])) {

            $uploadDir = "C:/xampp/htdocs/FilmAura/uploads/actors/";
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

            $check = getimagesize($_FILES['profile_pic']['tmp_name']);

            if ($check !== false) {

                $ext = strtolower(pathinfo($_FILES['profile_pic']['name'], PATHINFO_EXTENSION));
                $fileName = uniqid("actor_", true) . "." . $ext;

                $dest = $uploadDir . $fileName;

                if (move_uploaded_file($_FILES['profile_pic']['tmp_name'], $dest)) {
                    $profilePic = "/FilmAura/uploads/actors/" . $fileName;
                }
            }
        }

        // Update DB
        $stmt = $conn->prepare("UPDATE actors SET name=?, bio=?, profile_pic=? WHERE actor_id=?");
        $stmt->bind_param("sssi", $name, $bio, $profilePic, $actorId);

        if ($stmt->execute()) {
            $message = "Actor updated!";
            $type = "success";
        } else {
            $message = "Error: " . $stmt->error;
            $type = "error";
        }

        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html>
<head>
      <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>insert actors</title>
    <!--Google Fonts Poppins-->
  <link rel="preload" href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" as="style" onload="this.onload=null;this.rel='stylesheet'">
  <noscript>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap">
  </noscript>

  <!-- Bootstrap CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Bootstrap Icons -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css" />
  <noscript>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
  </noscript>

  <!--stylesheets -->
  <link rel="stylesheet" href="newadmin.css">
</head>

<body>

<div class="container py-4">

    <h2 class="mb-4">Edit Actor</h2>

    <?php if ($message): ?>
        <div class="alert alert-<?php echo $type == "success" ? "success" : "danger"; ?>">
            <?php echo $message; ?>
        </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data" class="border p-4 rounded">

        <div class="mb-3">
            <label class="form-label">Actor Name</label>
            <input type="text" name="name" class="form-control" value="<?= $actor['name'] ?>" required>
        </div>

        <div class="mb-3">
            <label class="form-label">Bio</label>
            <textarea name="bio" class="form-control" rows="4"><?= $actor['bio'] ?></textarea>
        </div>

        <div class="mb-3">
            <label class="form-label">Profile Picture</label><br>

            <?php if ($actor['profile_pic']): ?>
                <img src="<?= $actor['profile_pic'] ?>" width="350" class="mb-2 rounded">
            <?php endif; ?>

            <input type="file" name="profile_pic" class="form-control" accept="image/*">
        </div>

        <button class="btn btn-warning">Save Changes</button>
        <a href="manage_actors.php" class="btn btn-secondary">Cancel</a>
    </form>

</div>

</body>
</html>
