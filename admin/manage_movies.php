<?php
//manage_movies.php
include 'C:\xampp\htdocs\FilmAura\user\connection.php';
require 'admin_header.php';
// Fetching movies
$movies = [];
$result = $conn->query("
    SELECT m.movie_id, m.title, m.poster, m.release_year, m.rating,
           GROUP_CONCAT(g.name SEPARATOR ', ') AS genres
    FROM movies m
    LEFT JOIN genre_movie gm ON m.movie_id = gm.movie_id
    LEFT JOIN genres g ON gm.genre_id = g.genre_id
    GROUP BY m.movie_id
");


?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Manage Movies</title>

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
  <div class="container my-4 ">
    <!-- Heading -->
    <div class="card shadow-sm mb-4 heading">
      <div class="card-body">

        <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">

          <!-- Title -->
          <h2 class="h4 mb-0 fw-bold">Manage Movies</h2>

          <!-- Search Box -->
          <form class="d-flex align-items-center searchbox  rounded" role="search" id="search-container">
            <input
              class="form-control"
              type="text"
              placeholder="Search"
              aria-label="Search"
              id="searchInput"
              oninput="searchMovies(this.value)"
              autocomplete="off" />
            <button class="btn" type="submit">
              <i class="bi bi-search"></i>
            </button>
          </form>

          <!-- Add Movie Button -->
          <button onclick="window.location.href='add_movies.php'" class="btn btn-dark button d-flex align-items-center justify-content-center gap-2">
            <i class="bi bi-plus-circle"></i>
            <span>Add Movie</span>
          </button>

        </div>

        <!-- Search Results  -->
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
                <th scope="col">Movie Name</th>
                <th scope="col">Genre</th>
                <th scope="col">Released Year</th>
                <th scope="col">Rating</th>
                <th scope="col" class="text-center">Actions</th>
              </tr>
            </thead>
            <tbody id="movieTableBody">
            </tbody>
          </table>
        </div>
      </div>
    </div>

  </div>

  <!-- Bootstrap JS -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
<script>
  function searchMovies(query) {
    const xhr = new XMLHttpRequest();
    xhr.open("POST", "search_movies.php", true);
    xhr.setRequestHeader("Content-Type", "application/x-www-form-urlencoded");

    xhr.onload = function() {
      if (xhr.status === 200) {
        document.querySelector("#movieTableBody").innerHTML = xhr.responseText;
      }
    };

    xhr.send("query=" + encodeURIComponent(query));
  }

  let offset = 0;
  const limit = 20;
  let isLoading = false;

  function loadMoreMovies() {
    if (isLoading) return;
    isLoading = true;

    const xhr = new XMLHttpRequest();
    xhr.open("GET", `get_movies.php?offset=${offset}`, true);

    xhr.onload = function() {
      if (xhr.status === 200) {
        const rows = xhr.responseText;
        document.getElementById('movieTableBody').insertAdjacentHTML('beforeend', rows);
        offset += limit;
        isLoading = false;
      }
    };
    xhr.send();
  }

  // Load first set
  loadMoreMovies();

  // Detect scroll
  window.addEventListener("scroll", () => {
    const scrollBottom = window.innerHeight + window.scrollY >= document.body.offsetHeight - 100;
    if (scrollBottom) {
      loadMoreMovies();
    }
  });

  function deleteMovie(movieId) {
    if (confirm('Are you sure you want to delete this movie?')) {

      // Find the delete button and change its text
      var deleteButton = document.querySelector('button[onclick="deleteMovie(' + movieId + ')"]');
      if (!deleteButton) {
        console.log('Delete button not found for movie ID: ' + movieId);
        return;
      }

      var originalHtml = deleteButton.innerHTML;
      deleteButton.innerHTML = '<i class="bi bi-hourglass-split"></i> <span>Deleting...</span>';
      deleteButton.disabled = true;
      deleteButton.style.opacity = '0.6';

      // Create XMLHttpRequest
      var xhr = new XMLHttpRequest();

      xhr.onreadystatechange = function() {
        console.log('ReadyState: ' + xhr.readyState + ', Status: ' + xhr.status);

        if (xhr.readyState == 4) {
          if (xhr.status == 200) {
            var response = xhr.responseText;
            console.log('Response: ' + response);

            if (response.indexOf('success:') === 0) {
              // Get success message
              var message = response.replace('success:', '');
              showMessage(message, 'success');

              // Find and remove the movie row with animation
              var movieRow = deleteButton.closest('tr');
              if (movieRow) {
                movieRow.style.transition = 'opacity 0.5s ease-out, transform 0.5s ease-out';
                movieRow.style.opacity = '0';
                movieRow.style.transform = 'translateX(-100%)';

                setTimeout(function() {
                  movieRow.remove();
                }, 500);
              }

            } else if (response.indexOf('error:') === 0) {
              // Get error message
              var message = response.replace('error:', '');
              showMessage(message, 'error');

              // Reset button
              deleteButton.innerHTML = originalHtml;
              deleteButton.disabled = false;
              deleteButton.style.opacity = '1';
            } else {
              console.log('Unexpected response: ' + response);
              showMessage('Unexpected server response: ' + response, 'error');

              // Reset button
              deleteButton.innerHTML = originalHtml;
              deleteButton.disabled = false;
              deleteButton.style.opacity = '1';
            }
          } else {
            console.log('HTTP Error: ' + xhr.status);
            showMessage('Server error: HTTP ' + xhr.status, 'error');

            // Reset button
            deleteButton.innerHTML = originalHtml;
            deleteButton.disabled = false;
            deleteButton.style.opacity = '1';
          }
        }
      };

      xhr.onerror = function() {
        console.log('Network error occurred');
        showMessage('Network error occurred', 'error');

        // Reset button
        deleteButton.innerHTML = originalHtml;
        deleteButton.disabled = false;
        deleteButton.style.opacity = '1';
      };

      // Send POST request
      console.log('Sending delete request for movie ID: ' + movieId);
      xhr.open('POST', 'delete_movie.php', true);
      xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
      xhr.send('movie_id=' + movieId);
    }
  }

  // Function to show floating messages
  function showMessage(message, type) {
    var messageDiv = document.createElement('div');
    messageDiv.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        padding: 15px 20px;
        border-radius: 8px;
        z-index: 1000;
        min-width: 300px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        font-family: Arial, sans-serif;
        font-size: 14px;
        animation: slideIn 0.3s ease-out;
    `;

    if (type === 'success') {
      messageDiv.style.backgroundColor = '#d4edda';
      messageDiv.style.color = '#155724';
      messageDiv.style.border = '1px solid #c3e6cb';
    } else {
      messageDiv.style.backgroundColor = '#f8d7da';
      messageDiv.style.color = '#721c24';
      messageDiv.style.border = '1px solid #f5c6cb';
    }

    messageDiv.innerHTML = `
        <div style="display: flex; justify-content: space-between; align-items: center;">
            <span>${message}</span>
            <button onclick="this.parentElement.parentElement.remove()" style="
                background: none;
                border: none;
                font-size: 18px;
                cursor: pointer;
                color: inherit;
                margin-left: 10px;
                padding: 0;
                width: 20px;
                height: 20px;
                display: flex;
                align-items: center;
                justify-content: center;
            ">&times;</button>
        </div>
    `;

    //  animation keyframes
    if (!document.querySelector('#messageAnimation')) {
      var style = document.createElement('style');
      style.id = 'messageAnimation';
      style.textContent = `
            @keyframes slideIn {
                from { transform: translateX(100%); opacity: 0; }
                to { transform: translateX(0); opacity: 1; }
            }
        `;
      document.head.appendChild(style);
    }

    document.body.appendChild(messageDiv);

    // Auto remove after 5 seconds
    setTimeout(function() {
      if (messageDiv.parentElement) {
        messageDiv.style.animation = 'slideIn 0.3s ease-out reverse';
        setTimeout(function() {
          if (messageDiv.parentElement) {
            messageDiv.remove();
          }
        }, 300);
      }
    }, 5000);
  }
</script>

</html>