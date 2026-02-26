<?php //header.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require 'C:\xampp\htdocs\FilmAura\user\connection.php';
if ($_SESSION['admin_logged_in'] != true) {
    // if user is not logged in, redirect to login page 
    header("Location: admin_login.php");
    exit(); 
}
$user_id = $_SESSION['user_id']; 

$stmt = $conn->prepare("SELECT username, profile_pic, created_at FROM users WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($username, $profile_pic, $created_at);
$stmt->fetch();
$stmt->close();

$date = new DateTime($created_at);
$joined_at = $date->format("F Y");

if ($profile_pic == NULL) {
    $profile_pic = $_SESSION['default_profile'] ?? 'images/default.png';
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FILM AURA</title>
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

    <!-- jQuery CDN -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
</head>
<body>

 <nav class="col-md-1 d-none d-md-block sidebar position-fixed h-100 ">
      <!-- Sidebar content -->
       <div class="sidebar-nav">
    <a href="admin_index.php" class="nav-link">
        <i class="bi bi-house"></i>
        <span class="nav-links-title">Dashboard</span> 
   </a>
    <a href="manage_movies.php" class="nav-link">
        <i class="bi bi-film"></i>
        <span class="nav-links-title">Movies</span>
    </a>
    
    <a href="manage_users.php" class="nav-link">
        <i class="bi bi-clipboard2-data"></i>
        <span class="nav-links-title">User</span>
    </a>
    <a href="manage_actors.php" class="nav-link">
        <i class="bi bi-person-video2"></i>
        <span class="nav-links-title">Actors</span>
    </a>
    <a href="manage_communities.php" class="nav-link">
        <i class="bi bi-people"></i>
        <span class="nav-links-title">Community</span>
    </a>
    <a href="reports.php" class="nav-link">
        <i class="bi bi-file-earmark-arrow-down"></i>
        <span class="nav-links-title">Reports</span>
    </a>
    </div>
    
    </nav>


<!-- navbar -->
    <nav class="navbar navbar-expand-lg ">
    <div class="container">
      <!-- Logo (left side) -->
      <a class="navbar-brand logo" href="index.php">
        FILM<span class="highlight">AURA</span>
        <span class="text-secondary badge">Admin</span>
      </a>
      <!-- Toggle for mobile view -->
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
        <span class="navbar-toggler-icon"></span>
      </button>

      <!-- Navbar links (right side) -->
      <div class="collapse navbar-collapse justify-content-end" id="navbarNav">
        <ul class="navbar-nav">
          <li class="nav-item" onclick="toggleUserMenu()">
            <a  class="nav-link"><img src="<?= htmlspecialchars($profile_pic) ?>" alt="User Profile" height="40" width="40" class="rounded-circle"></a>
          </li>
        </ul>
      </div>
    </div>
  </nav>

 
<script>
// User menu functionality
function toggleUserMenu() {
    window.location.href = 'admin_profile.php';
}

</script>
<script>
    document.addEventListener("DOMContentLoaded", function() {
      // Get current page filename (e.g., "index.php")
      const currentPage = window.location.pathname.split("/").pop();

      // Select all sidebar links
      const navLinks = document.querySelectorAll(".sidebar-nav .nav-link");

      navLinks.forEach(link => {
        // Get link's target file
        const linkPage = link.getAttribute("href");

        // If it matches the current page, mark it active
        if (linkPage === currentPage) {
          link.classList.add("nav-active");
        } else {
          link.classList.remove("nav-active");
        }
        if (window.location.href.includes(linkPage)) {
          link.classList.add("nav-active");
        }

      });
    });
  </script>
</body>
</html>