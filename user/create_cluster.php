<?php
include 'C:\xampp\htdocs\FilmAura\user\connection.php';
require 'header.php';
include 'header_html.php';

$cluster_creator = $_SESSION['user_id'];
$cluster_cover = "/FilmAura/uploads/cluster_default.png";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['title'])) {
    $new_clus = trim($_POST['title']);
    $new_des = trim($_POST['description']);
    $new_priv = isset($_POST['Privacy']) ? intval($_POST['Privacy']) : 0; // 0 or 1
    $cluster_cover = "";

    // ✅ Handle Image Upload
    if (!empty($_FILES['cluster_cover']['name'])) {
        $upload_dir = "C:/xampp/htdocs/FilmAura/uploads/clusters/";
        $file_name = time() . "_" . basename($_FILES['cluster_cover']['name']);
        $target_path = $upload_dir . $file_name;

        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true); // Create folder if not exists
        }

        if (move_uploaded_file($_FILES['cluster_cover']['tmp_name'], $target_path)) {
            $cluster_cover = "/FilmAura/uploads/clusters/" . $file_name; // ✅ Store relative path in DB
        } else {
            $_SESSION['error_message'] = "Failed to upload image.";
            header("Location: " . $_SERVER['PHP_SELF']);
            exit();
        }
    }

    $sql = "INSERT INTO clusters (clus_name, clus_descr, clus_priv, cluster_creator, cluster_cov) 
            VALUES (?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);

    if ($stmt) {
        $stmt->bind_param("ssiss", $new_clus, $new_des, $new_priv, $cluster_creator, $cluster_cover);
        if ($stmt->execute()) {
            $_SESSION['success_message'] = "Cluster created successfully!";
            $last_cluster_id = $conn->insert_id;
            echo "<meta http-equiv='refresh' content='0;url=add_cluster_movies.php?cluster_id={$last_cluster_id}'>";
            exit();
        } else {
            $_SESSION['error_message'] = "Error creating cluster: " . $stmt->error;
            header("Location: " . $_SERVER['PHP_SELF']);
            exit();
        }
        $stmt->close();
    } else {
        $_SESSION['error_message'] = "Error preparing statement: " . $conn->error;
    }
}

// Display messages if they exist
$success_message = $_SESSION['success_message'] ?? '';
$error_message = $_SESSION['error_message'] ?? '';
unset($_SESSION['success_message'], $_SESSION['error_message']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Create Cluster</title>
<link rel="shortcut icon" href="logo filmaura.png" type="image/x-icon">
    <!-- bootstrap icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css" />
    <!-- bootsrap css -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.6/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-4Q6Gf2aSP4eDXB8Miphtr37CMZZQ5oXLH2yaXMJ2w8e2ZtHTl7GptT4jmndRuHDT" crossorigin="anonymous">

    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="stylesuser.css">
  <style>
    .cluster-form {
      background: rgba(0, 0, 0, 0.7);
      padding: 30px;
      border-radius: 12px;
    }
    .cluster-form .form-label {
      font-weight: 500;
    }
    .btn-warning {
      background: linear-gradient(45deg, #ffc107, #ff8f00);
      border: none;
      font-weight: 600;
    }
  </style>
</head>
<body>
  <div class="container">
    <h2 class="text-center  mb-4">Create a New Cluster</h2>

    <?php if ($success_message): ?>
      <div class="alert alert-success"><?= htmlspecialchars($success_message) ?></div>
    <?php endif; ?>

    <?php if ($error_message): ?>
      <div class="alert alert-danger"><?= htmlspecialchars($error_message) ?></div>
    <?php endif; ?>

    <form action="" method="POST" class="cluster-form" enctype="multipart/form-data">
      <div class="mb-3">
        <label for="title" class="form-label">Cluster Name</label>
        <input type="text" class="form-control" id="title" name="title" required>
      </div>

      <div class="mb-3">
        <label for="description" class="form-label">Cluster Description</label>
        <textarea class="form-control" id="description" name="description" rows="3"></textarea>
      </div>

      <div class="mb-3">
        <label for="cluster_cover" class="form-label">Cover Image</label>
        <input type="file" class="form-control" id="cluster_cover" name="cluster_cover" accept="image/*">
      </div>

      <h5 class="mt-4 ">Privacy Setting</h5>
      <div class="form-check">
        <input class="form-check-input" type="radio" name="Privacy" id="public" value="0" required>
        <label class="form-check-label" for="public">
          Public <small class="text-secondary d-block">Visible to everyone</small>
        </label>
      </div>

      <div class="form-check mb-4">
        <input class="form-check-input" type="radio" name="Privacy" id="private" value="1" required>
        <label class="form-check-label" for="private">
          Private <small class="text-secondary d-block">Only you can view it</small>
        </label>
      </div>

      <button type="submit" class="btn button w-100">Create</button>
    </form>
  </div>
  <footer class="" id="footer">
        <?php include 'footer.php'; ?>
    </footer>
</body>
</html>
