<?php
require '../connection.php';
require 'admin_header.php';

$message = '';
$type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name = trim($_POST['name'] ?? '');
    $bio  = trim($_POST['bio'] ?? '');

    // --- Validate Required Fields ---
    if (empty($name) || empty($bio) || empty($_FILES['profile_pic']['name'])) {
        $message = " All fields are required. Please fill everything.";
        $type = "error";
    } else {

        // --- Upload profile picture ---
        $uploadDir = "C:/xampp/htdocs/FilmAura/uploads/actors/";
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

        $profilePic = null;
        $check = getimagesize($_FILES['profile_pic']['tmp_name']);

        if ($check === false) {
            $message = " Invalid image file.";
            $type = "error";
        } else {

            $ext = strtolower(pathinfo($_FILES['profile_pic']['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg','jpeg','png','webp'];

            if (!in_array($ext, $allowed)) {
                $message = " Only JPG, PNG, WEBP images are allowed.";
                $type = "error";
            } else {
                $fileName = uniqid("actor_", true) . "." . $ext;
                $dest = $uploadDir . $fileName;

                if (move_uploaded_file($_FILES['profile_pic']['tmp_name'], $dest)) {
                    $profilePic = "/FilmAura/uploads/actors/" . $fileName;

                    // Insert actor
                    $stmt = $conn->prepare("INSERT INTO actors (name, bio, profile_pic) VALUES (?, ?, ?)");
                    $stmt->bind_param("sss", $name, $bio, $profilePic);

                    if ($stmt->execute()) {
                        $message = "🎉 Actor added successfully!";
                        $type = "success";
                    } else {
                        $message = " Database Error: " . $stmt->error;
                        $type = "error";
                    }

                    $stmt->close();
                } else {
                    $message = " Failed to upload image.";
                    $type = "error";
                }
            }
        }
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

    <h2 class="mb-4">Add Actor</h2>

    <?php if ($message): ?>
        <div class="alert alert-<?php echo $type == 'success' ? 'success' : 'danger'; ?>">
            <?php echo $message; ?>
        </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data" class="border p-4 rounded  needs-validation" novalidate>

        <div class="mb-3">
            <label class="form-label">Actor Name</label>
            <input type="text" name="name" class="form-control" placeholder="Actor Name" required>
            <div class="invalid-feedback">Please enter the actor's name.</div>
        </div>

        <div class="mb-3">
            <label class="form-label">biography</label>
            <textarea name="bio" class="form-control" rows="4" placeholder="biography" required></textarea>
            <div class="invalid-feedback">Please enter a short bio.</div>
        </div>

        <div class="mb-3">
            <label class="form-label">Profile Picture</label>
            <input type="file" name="profile_pic" class="form-control" accept="image/*" required>
            <div class="invalid-feedback">Please upload a profile image.</div>
        </div>

        <button class="btn btn-warning" type="submit">Add Actor</button>
        <a href="manage_actors.php" class="btn btn-secondary">Cancel</a>
    </form>
</div>

<script>
// Bootstrap validation
(() => {
    'use strict';
    const forms = document.querySelectorAll('.needs-validation');
    Array.from(forms).forEach(form => {
        form.addEventListener('submit', event => {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        }, false);
    });
})();
</script>

</body>
</html>
