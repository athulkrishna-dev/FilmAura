<?php
require '../connection.php';
require 'admin_header.php';

// Search handler
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

$query = "
    SELECT actor_id, name, bio, profile_pic
    FROM actors
";

if ($search !== '') {
    $query .= " WHERE name LIKE '%$search%'";
}

$query .= " ORDER BY actor_id DESC";

$result = $conn->query($query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Actors - FilmAura</title>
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
  <style>
    .searchbox {
      background-color: var(--container-color);
    }

    .searchbox input {
      background-color: var(--body-color);
      color: var(--text-color);
    }

    .searchbox input:focus {
      background-color: var(--body-color);
      color: var(--text-color);
    }

    .searchbox ::placeholder {
      color: var(--text-color);
    }

    .searchbox .btn {
      background-color: var(--body-color);
      color: var(--text-color);
      width: 40px;
      height: 40px;
    }
    .searchbox .btn{padding: 0;}

    .button {
      width: 140px;
      height: 45px;
    }

    .button span {
      font-size: 16px;
    }
  </style>
</head>

<body>

<!-- MAIN CONTENT WRAPPER -->
<div class="container my-4">
<!-- Heading -->
    <div class="card shadow-sm mb-4 heading">
      <div class="card-body">

        <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">

          <!-- Title -->
          <h2 class="h4 mb-0 fw-bold">Manage Actors</h2>
          <!-- Search Box -->
           <form method="GET" class="d-flex align-items-center searchbox  rounded" role="search" id="search-container">
            <input type="text" name="search" class="form-control" placeholder="Search actors..." value="<?= htmlspecialchars($search) ?>">
            <button class="btn" type="submit">
              <i class="bi bi-search"></i>
            </button>
            </form>

          <!-- Add Movie Button -->
          <button onclick="window.location.href='insert_actor.php'" class="btn btn-dark button d-flex align-items-center justify-content-center gap-2">
            <i class="bi bi-plus-circle"></i>
            <span>Add Actor</span>
          </button>

        </div>

        <!-- Search Results (placed outside form) -->
        <div id="results" class="mt-2"></div>

      </div>
    </div>



    <!-- Table -->
    <div class="card shadow-sm">
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-dark">
              <tr>
                <th scope="col">Profile</th>
                <th scope="col">Name</th>
                <th scope="col">biography</th>
                <th scope="col" class="text-center">Actions</th>
              </tr>
            </thead>
            <tbody>

            <?php if ($result->num_rows > 0): ?>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td>
                            <?php if (!empty($row['profile_pic'])): ?>
                                <img src="<?= $row['profile_pic'] ?>" width="55" height="55" style="object-fit:cover; border-radius:50%;">
                            <?php else: ?>
                                <div style="width:55px; height:55px; background:#777; border-radius:8px;"></div>
                            <?php endif; ?>
                        </td>

                        <td><?= htmlspecialchars($row['name']) ?></td>

                        <td><?= strlen($row['bio']) > 80 ? substr($row['bio'], 0, 80).'...' : $row['bio'] ?></td>
                        <td class="text-center">
                            <div class="dropdown">
                                <button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="bi bi-three-dots" style="color: black;"></i>
                                </button>

                            <ul class="dropdown-menu dropdown-menu-end">
                                <li>
                                    <button class="dropdown-item" onclick="window.location.href='edit_actor.php?id=<?= $row['actor_id'] ?>'">
                                    <i class="bi bi-eye me-2" style="color: black;"></i>View
                                    </button>
                                </li>

                                <li>
                                    <button class="dropdown-item" onclick="window.location.href='delete_actor.php?id=<?= $row['actor_id'] ?>' //return confirm('Delete this actor?');//" style="background-color: red; color: white;">
                                    <i class="bi bi-trash me-2"></i>Delete
                                    </button>
                                </li>
                            </ul>
                            </div>
                        </td>
                    </tr>
                <?php endwhile; ?>

            <?php else: ?>
                <tr>
                    <td colspan="4" class="text-center text-muted py-4">
                        No actors found.
                    </td>
                </tr>
            <?php endif; ?>

            </tbody>
          </table>
        </div>
      </div>
    </div>



    <!-- ACTORS TABLE -->
    <!-- <div class="table-responsive">
        <table class="table align-middle table-hover">
            <thead class="table-dark">
                <tr>
                    <th>Profile</th>
                    <th>Name</th>
                    <th>Bio</th>
                    <th scope="col" class="text-center">Actions</th>
                </tr>
            </thead>
            <tbody>

            <?php if ($result->num_rows > 0): ?>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td>
                            <?php if (!empty($row['profile_pic'])): ?>
                                <img src="<?= $row['profile_pic'] ?>" width="55" height="55" style="object-fit:cover; border-radius:8px;">
                            <?php else: ?>
                                <div style="width:55px; height:55px; background:#777; border-radius:8px;"></div>
                            <?php endif; ?>
                        </td>

                        <td><?= htmlspecialchars($row['name']) ?></td>

                        <td><?= strlen($row['bio']) > 80 ? substr($row['bio'], 0, 80).'...' : $row['bio'] ?></td>

                        <td>
                            <div class="btn-group">
                                <a href="edit_actor.php?id=<?= $row['actor_id'] ?>" class="btn btn-sm btn-primary">
                                    <i class="bi bi-pencil-fill"></i>
                                </a>
                                <a href="delete_actor.php?id=<?= $row['actor_id'] ?>" 
                                   class="btn btn-sm btn-danger"
                                   onclick="return confirm('Delete this actor?');">
                                    <i class="bi bi-trash-fill"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                <?php endwhile; ?>

            <?php else: ?>
                <tr>
                    <td colspan="4" class="text-center text-muted py-4">
                        No actors found.
                    </td>
                </tr>
            <?php endif; ?>

            </tbody>
        </table>
    </div> -->
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
