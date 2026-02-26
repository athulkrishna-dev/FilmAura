<?php
require 'admin_header.php';
?>


<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Reports Dashboard</title>
<!-- Bootstrap CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Bootstrap Icons -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css"/>
  <!-- fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Bonheur+Royale&family=Tinos:ital,wght@0,400;0,700;1,400;1,700&display=swap" rel="stylesheet">
  <!-- font2 -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Kumar+One&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="newadmin.css">
<style>
#movieDropdown { position:absolute; z-index:1000; background:white; border:1px solid #ccc; width:100%; display:none; max-height:150px; overflow-y:auto; }
#movieDropdown div { padding:5px; cursor:pointer; }
#movieDropdown div:hover { background:#f1f1f1; }

</style>
</head>
<body>

<div class="container py-5">
<h1 class="mb-4 text-center"> Reports Dashboard</h1>

<form id="reportForm" class="card shadow p-4 ">
  <div class="mb-3">
    <label for="action" class="form-label">Select Report</label>
    <select id="action" name="action" class="form-select" required>
      <option value="">-- Choose Report --</option>
      <option value="users">Users</option>
      <option value="movies">Movies</option>
      <option value="ratings">Ratings</option>
      <option value="top_movies">Top Movies</option>
    </select>
  </div>

  <div id="filters"></div>

  <div class="mb-3">
    <label for="format" class="form-label">Export Format</label>
    <select id="format" name="format" class="form-select" required>
      <option value="csv">CSV</option>
      <option value="pdf">PDF</option>
    </select>
  </div>

  <button type="submit" class="btn btn-primary w-100">Download Report</button>
</form>
</div>

<div id="movieDropdown"></div>

<script>
const filtersContainer = document.getElementById("filters");
const actionSelect = document.getElementById("action");

actionSelect.addEventListener("change", () => {
  let action = actionSelect.value;
  filtersContainer.innerHTML = "";

  if (action === "users") {
    filtersContainer.innerHTML = `
      <div class="row">
        <div class="col-md-4 mb-3">
          <label>Status</label>
<select name="status" class="form-select">
  <option value="">All</option>
  <option value="0">Active</option>
  <option value="1">Suspended</option>
</select>


        </div>
        <div class="col-md-4 mb-3">
          <label>From Date</label>
          <input type="date" name="from" class="form-control">
        </div>
        <div class="col-md-4 mb-3">
          <label>To Date</label>
          <input type="date" name="to" class="form-control">
        </div>
      </div>`;
  }

  if (action === "movies") {
    // fetch genres from server
    fetch('fetch_options.php?type=genres').then(res=>res.json()).then(data=>{
      const options = data.map(g=>`<option value="${g.genre_id}">${g.name}</option>`).join('');
      filtersContainer.innerHTML = `
        <div class="row">
          <div class="col-md-6 mb-3">
            <label>Genre</label>
            <select name="genre" class="form-select">
              <option value="">All Genres</option>${options}
            </select>
          </div>
          <div class="col-md-3 mb-3">
            <label>Year From</label>
            <input type="number" name="yearFrom" class="form-control" min="1900" max="2099">
          </div>
          <div class="col-md-3 mb-3">
            <label>Year To</label>
            <input type="number" name="yearTo" class="form-control" min="1900" max="2099">
          </div>
        </div>`;
    });
  }

  if (action === "ratings") {
    filtersContainer.innerHTML = `
      <div class="row position-relative">
        <div class="col-md-6 mb-3">
          <label>Movie Title</label>
          <input type="text" name="title" id="movieSearch" class="form-control" placeholder="Search by title" autocomplete="off">
          <div id="movieDropdown"></div>
        </div>
        <div class="col-md-3 mb-3">
          <label>Min Rating</label>
          <input type="number" name="min" class="form-control" min="0" max="10">
        </div>
        <div class="col-md-3 mb-3">
          <label>Max Rating</label>
          <input type="number" name="max" class="form-control" min="0" max="10">
        </div>
      </div>`;

    const searchInput = document.getElementById("movieSearch");
    const dropdown = document.getElementById("movieDropdown");

    searchInput.addEventListener("input", () => {
      const query = searchInput.value.trim();
      if (!query) { dropdown.style.display="none"; return; }
      fetch(`fetch_options.php?type=movies&q=${query}`).then(res=>res.json()).then(data=>{
        if (!data.length) { dropdown.style.display="none"; return; }
        dropdown.innerHTML = data.map(m=>`<div data-id="${m.movie_id}">${m.title}</div>`).join('');
        dropdown.style.display="block";

        Array.from(dropdown.children).forEach(div=>{
          div.addEventListener("click", ()=>{
            searchInput.value = div.textContent;
            dropdown.style.display="none";
          });
        });
      });
    });

    document.addEventListener("click", e=>{
      if (!filtersContainer.contains(e.target)) dropdown.style.display="none";
    });
  }
});

document.getElementById("reportForm").addEventListener("submit", function(e){
  e.preventDefault();
  const params = new URLSearchParams(new FormData(this));
  window.location.href = "download_reports.php?" + params.toString();
});
</script>

</body>
</html>
