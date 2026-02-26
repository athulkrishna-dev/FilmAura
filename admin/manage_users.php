<?php
include 'C:\xampp\htdocs\FilmAura\user\connection.php';
require 'admin_header.php';
//fetching users
$users = [];
$sql = "
SELECT 
    u.user_id,
    u.username,
    u.email,
    u.profile_pic,
    u.created_at,
    u.is_suspended,
    u.location1 as location,
    COUNT(r.report_id) AS total_reports,
    COUNT(CASE WHEN r.is_resolved = 0 THEN 1 END) AS unresolved_reports
FROM users u
LEFT JOIN reports r ON u.user_id = r.reported_user_id
WHERE u.is_deleted = 0
GROUP BY u.user_id, u.username, u.email, u.profile_pic, u.created_at, u.is_suspended, u.location1
ORDER BY total_reports DESC;
";

$result = $conn->query($sql);

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $users[] = $row;
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Manage Users</title>
  
  <!-- Bootstrap CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Bootstrap Icons -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css"/>
  <!--stylesheets -->
  <link rel="stylesheet" href="newadmin.css">
  <style>
    .title-box-img{
      width: 50px;
      height: 50px;
      border-radius: 50%;
    }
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
<div class="container my-4 ">
    <div class="card shadow-sm mb-4 heading">
      <div class="card-body">

        <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">

          <!-- Title -->
          <h2 class="h4 mb-0 fw-bold">Manage Users</h2>
          <!-- Search Box -->
          <form class="d-flex align-items-center searchbox rounded"
      role="search" id="search-container" onsubmit="return false;">

            <!-- <input
              class="form-control"
              type="text"
              placeholder="Search"
              aria-label="Search"
              id="searchInput"
              autocomplete="off" /> -->
            <!-- <button class="btn" type="submit">
              <i class="bi bi-search"></i>
            </button> -->
          </form>

        </div>

        <!-- Search Results -->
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
              <th scope="col">User Name</th>
              <th scope="col">Email</th>
              <th scope="col">Join Date</th>
              <th scope="col">Reports</th>
              <th scope="col">Status</th>
              <th scope="col" class="text-center">Actions</th>
            </tr>
          </thead>
          <tbody>
           <!-- Rows -->
    <?php foreach ($users as $user): ?>
      <tr>
        <td class="title-box">
          <img src="<?= htmlspecialchars($user['profile_pic']) ?>" class="title-box-img"  />
          <span><?= htmlspecialchars($user['username']) ?></span>
        </td>
        <td><?= htmlspecialchars($user['email']) ?></td>
        <td><?=date("Y-m-d", strtotime($user['created_at']))?></td>
        <td>
    <?php 
        $count = (int)$user['total_reports']; 
        if ($count <= 1) {
            $color = "green"; 
        } elseif ($count <= 5) {
            $color = "orange"; 
        } else {
            $color = "red"; 
        }
    ?>
    <span style="color: <?= $color ?>; font-weight:bold;">
        <?= htmlspecialchars($count) ?>
    </span>
</td>
        
        <td>
            <?php
                if($user['is_suspended'] == 0){
                  $color = "green";
                  $status = "Active";
                }
                else{
                  $color = "red";
                  $status = "Suspended";
                }
            ?>
            <span class="action-btn p-4" style="color:<?= $color ?>;"><?=$status?></span>
        </td>
        <td class="text-center">
                <!-- Dropdown -->
                <div class="dropdown">
                  <button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="bi bi-three-dots" style="color: black;"></i>
                  </button>
                  <ul class="dropdown-menu dropdown-menu-end">
                    <li><button class="dropdown-item" onclick="viewUser(<?= $user['user_id']?>)">
                        <i class="bi bi-eye me-2" style="color: black;"></i>View
                        </button>

                    <li>
                        <button class="dropdown-item suspend-toggle" data-user-id="<?= $user['user_id'] ?>" data-status="<?= $user['is_suspended'] ?>"  style="background-color: <?= $user['is_suspended'] ? 'green' : 'red' ?>; color: white;">
                            <i class="bi <?= $user['is_suspended'] ? 'bi-check-circle' : 'bi-slash-circle' ?>"></i>
                              <span><?= $user['is_suspended'] ? 'Unsuspend' : 'Suspend' ?></span>
                        </button>
                    </li>

                  </ul>
                </div>
              </td>
      </tr>
    <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.querySelectorAll('.suspend-toggle').forEach(button => {
    button.addEventListener('click', function() {
        let userId = this.getAttribute('data-user-id');
        let row = this.closest("tr"); // get the current row
        let statusCell = row.querySelector("td:nth-child(5) span"); // status <span>

        fetch("suspend.php", {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'user_id=' + encodeURIComponent(userId)
        })
        .then(response => response.text())
        .then(data => {
            if (data.trim() === "suspended") {
                // Change button
                this.setAttribute("data-status", "1");
                this.style.backgroundColor = "green";
                this.innerHTML = '<i class="bi bi-check-circle"></i> <span>Unsuspend</span>';
                
                // Change status cell
                statusCell.textContent = "Suspended";
                statusCell.style.color = "red";
            } else if (data.trim() === "unsuspended") {
                // Change button
                this.setAttribute("data-status", "0");
                this.style.backgroundColor = "red";
                this.innerHTML = '<i class="bi bi-slash-circle"></i> <span>Suspend</span>';
                
                // Change status cell
                statusCell.textContent = "Active";
                statusCell.style.color = "green";
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert("Something went wrong!");
        });
    });
});

  function viewUser(userId) {
    // redirect to the user view page with user_id
    window.location.href = "view_user.php?user_id=" + userId;
  }


// LIVE USER SEARCH
document.getElementById("searchInput").addEventListener("input", function () {
    let query = this.value.trim();
    let resultsBox = document.getElementById("results");

    if (query === "") {
        resultsBox.innerHTML = "";
        return;
    }

    fetch("search_users.php?q=" + encodeURIComponent(query))
        .then(res => res.json())
        .then(users => {
            resultsBox.innerHTML = "";

            if (users.length === 0) {
                resultsBox.innerHTML = `<div class="p-2 text-muted">No matching users found.</div>`;
                return;
            }

            users.forEach(user => {
                resultsBox.innerHTML += `
                    <div class="p-2 border rounded d-flex align-items-center mb-2" style="background: var(--container-color); cursor:pointer;"
                         onclick="viewUser(${user.user_id})">
                        <img src="${user.profile_pic}" class="rounded-circle me-3" width="40" height="40">
                        <div>
                            <strong>${user.username}</strong><br>
                            <small>${user.email}</small>
                        </div>
                    </div>
                `;
            });
        });
});

</script>
</body>
</html>