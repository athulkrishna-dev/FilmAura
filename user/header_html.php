<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>FILM AURA</title>
  <!-- jQuery CDN -->
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
  <link rel="stylesheet" href="styles.css">
  <link rel="stylesheet" href="stylesuser.css">
</head>

<body>

  <nav class="col-md-1 d-none d-md-block sidebar position-fixed h-100 ">
    <!-- Sidebar content -->
    <div class="sidebar-nav">
      <a href="index.php" class="nav-link nav-active"><i class="bi bi-house"></i> <span class="nav-links-title">Home</span></a>
      <a href="discover.php" class="nav-link"><i class="bi bi-compass"></i> <span class="nav-links-title">Discover</span></a>
      <a href="community.php" class="nav-link"><i class="bi bi-people"></i> <span class="nav-links-title">Community</span></a>
      <a href="clusters.php" class="nav-link"><i class="bi bi-collection-play"></i> <span class="nav-links-title">Clusters</span></a>
      <a href="profile.php" class="nav-link"><i class="bi bi-person"></i> <span class="nav-links-title">Profile</span></a>
    </div>

  </nav>

  <!-- navbar -->
  <nav class="navbar navbar-expand-lg ">
    <div class="container">
      <!-- Logo (left side) -->
      <a class="navbar-brand logo" href="index.php">
        FILM<span class="highlight">AURA</span>
      </a>



      <form class="d-flex searchbox" role="search" id="search-container">
        <input class="form-control" type="text" placeholder="Search" aria-label="Search" id="search" autocomplete="off" />
        <button class="btn" type="submit"><i class="bi bi-search"></i></button>
        <div id="results"></div>
      </form>
      <!-- Toggle for mobile view -->
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
        <span class="navbar-toggler-icon"></span>
      </button>

      <!-- Navbar links (right side) -->
      <div class="collapse navbar-collapse justify-content-end" id="navbarNav">
        <ul class="navbar-nav">
          <li class="nav-item" onclick="toggleUserMenu()">
            <a class="nav-link"><img src="<?= htmlspecialchars($profile_pict) ?>" alt="User Profile" height="40" width="40" class="rounded-circle"></a>
          </li>
        </ul>
      </div>
    </div>
  </nav>


  <script>
    $(document).ready(function() {
      // Search functionality
      $('#search').on('input', function() {
        let query = $(this).val().trim();
        if (query.length > 0) {
          $.ajax({
            url: 'search.php',
            method: 'POST',
            data: {
              query: query
            },
            success: function(data) {
              $('#results').html(data).show();
            },
            error: function() {
              $('#results').html('<div class="search-result-item">Search temporarily unavailable</div>').show();
            }
          });
        } else {
          $('#results').hide();
        }
      });

      // Hide dropdown if clicked outside
      $(document).on('click', function(e) {
        if (!$(e.target).closest('#search-container').length) {
          $('#results').hide();
        }
      });

      // Handle Enter key press in search
      $('#search').on('keypress', function(e) {
        if (e.key === 'Enter') {
          const searchTerm = $(this).val().trim();
          if (searchTerm) {
            // Redirect to search results page
            window.location.href = 'search_results.php?q=' + encodeURIComponent(searchTerm);
          }
        }
      });

      // Handle escape key to close search results
      $('#search').on('keydown', function(e) {
        if (e.key === 'Escape') {
          $('#results').hide();
        }
      });
    });

    // User menu functionality
    function toggleUserMenu() {
      window.location.href = 'profile.php';
    }

    // Function to handle search result clicks
    function selectSearchResult(movieId, movieTitle) {
      window.location.href = 'movie_details.php?id=' + movieId;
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