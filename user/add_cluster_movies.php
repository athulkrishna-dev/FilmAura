<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Add Cluster Movies</title>
<!-- bootstrap icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css"/>
    <!-- bootsrap css -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.6/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-4Q6Gf2aSP4eDXB8Miphtr37CMZZQ5oXLH2yaXMJ2w8e2ZtHTl7GptT4jmndRuHDT" crossorigin="anonymous">
    <link rel="stylesheet" href="stylesuser.css">
    <link rel="stylesheet" href="styles.css">
  <style>

.cluster-header {
    background-color: var(--section-color);
    border-radius: 12px;
    padding: 28px;
    margin-bottom: 22px;
    text-align: center;
    backdrop-filter: blur(6px);
}
.cluster-header h2 {
    color: var(--main-color);
    font-weight: 600;
    margin-bottom: 6px;
}

.card-panel {
  overflow: visible !important;
  position: relative; 
  background: var(--section-color);
  border-radius: 12px;
  padding: 20px;
  border: 1px solid rgba(255,255,255,0.04);
}



#search-container {
    position: relative;
    max-width: 680px;
    margin: 0 auto;
    z-index: 1000;
}
#search {
    width: 100%;
    padding: 12px 16px;
    border-radius: 10px;
    border: 2px solid rgba(242, 242, 242, 0.14);
    background: var(--container-color);
    color: var(--dark-color);
}
#search:focus {
    outline: none;
    box-shadow: 0 6px 20px rgba(0,0,0,0.6);
}

#results {
    position: absolute;
    left: 0;
    right: 0;
    top: calc(100% + 8px);
    background: var(--body-color);
    border-radius: 10px;
    border: 1px solid rgba(115, 115, 115, 0.08);
    max-height: 300px;
    overflow: auto;
    display: none;
    z-index: 1100;
    padding: 6px;
}
.search-result-item {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 10px;
    border-radius: 8px;
    cursor: pointer;
}
.search-result-item:hover {
    background: rgba(0, 0, 0, 0.06);
    /* border-left: 3px solid var(--accent); */
}
.search-result-thumb {
    width: 44px;
    height: 66px;
    object-fit: cover;
    border-radius: 6px;
    flex: 0 0 44px;
}
.search-result-meta {
    flex: 1;
}
.search-result-title {
    font-weight: 600;
    margin: 0;
}
.search-result-sub {
    font-size: 13px;
    color: rgba(255,255,255,0.65);
    margin: 2px 0 0;
}

.list-section {
    margin-top: 18px;
}
.movie-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 12px;
    border-radius: 10px;
    border: 1px solid rgba(255,255,255,0.04);
    margin-bottom: 10px;
    background: rgba(255,255,255,0.02);
}
.movie-info {
    display: flex;
    align-items: center;
    gap: 12px;
}
.movie-info img {
    width: 56px;
    height: 82px;
    object-fit: cover;
    border-radius: 6px;
}
.movie-info h5 {
    margin: 0;
    color: var(--text-color);
    font-size: 16px;
}
.movie-info p {
    margin: 0;
    font-size: 13px;
    color: rgba(255,255,255,0.7);
}

.btn {
    border-radius: 8px;
}
.empty-state {
    padding: 30px;
    text-align: center;
    color: rgba(255,255,255,0.6);
}

/* Loading overlay */
.loading-overlay {
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,0.78);
    display: none;
    align-items: center;
    justify-content: center;
    z-index: 2000;
}
.loading-box {
    background: rgba(255,255,255,0.03);
    padding: 22px;
    border-radius: 12px;
    border: 1px solid rgba(255,255,255,0.04);
    text-align: center;
}
.spinner {
    border: 4px solid rgba(255,193,7,0.2);
    border-top: 4px solid var(--main-color);
    border-radius: 50%;
    width: 44px;
    height: 44px;
    animation: spin 1s linear infinite;
    margin: 0 auto 12px;
}
@keyframes spin {
    to { transform: rotate(360deg); }
}

/* Small screens tweaks */
@media (max-width: 576px) {
    .movie-info img {
        width: 44px;
        height: 64px;
    }
}

  </style>
</head>
<body>
  <!-- Loading Overlay -->
  <div class="loading-overlay" id="loadingOverlay" aria-hidden="true">
    <div class="loading-box" role="status" aria-live="polite">
      <div class="spinner" aria-hidden="true"></div>
      <h5 style="color:var(--accent);margin:0 0 6px">Saving Movies to Cluster...</h5>
      <div style="color:rgba(255,255,255,0.75)">Please wait while we add your movies to the cluster</div>
    </div>
  </div>

  <div class="container">
    <section id="add-cluster">
      <div class="cluster-header">
        <h2 id="clusterName">Add Movies </h2>
        <!-- <p id="clusterDescription">A collection of my favorite movies and must-watch recommendations</p> -->
      </div>

      <div class="card-panel">
        <h4 class="text-center mb-3"><i class="bi bi-search"></i> Search & Add Movies</h4>
        <div id="search-container">
          <input id="search" type="search" placeholder="Type movie name (min 3 chars)..." autocomplete="off" aria-label="Search movies">
          <div id="results" role="listbox" aria-label="Search results"></div>
        </div>
        <div class="text-center mt-3"><small class="text-secondary"><i class="bi bi-info-circle"></i> Search for a movie and click a result to add it</small></div>
      </div>

      <div class="list-section card-panel mt-3">
        <div class="d-flex justify-content-between align-items-center mb-3">
          <div>
            <div class="h6 mb-0">Movies in cluster</div>
            <div class="fw-bold text-secondary" id="countText">0 movies</div>
          </div>
          <div class="d-flex align-items-center gap-3">
            <label class="mb-0"><input type="checkbox" id="selectAll"> Select all</label>
            <button id="deleteSelected" class="btn btn-outline-danger btn-sm" title="Delete selected"> <i class="bi bi-trash"></i> Delete Selected</button>
          </div>
        </div>

        <div id="list">
          <div class="empty-state">
            <i class="bi bi-film" style="font-size:36px;color:var(--main-color)"></i>
            <h5 style="margin-top:8px">No movies added yet</h5>
            <p style="margin:0">Search and click on movies from the results to add them to your cluster</p>
          </div>
        </div>

      </div>

      <div class="card-panel text-center mt-3">
        <h5 style="color:var(--text-color)"><i class="bi bi-database-check"></i> Save To Cluster</h5>
        <p class="text-secondary">Click the button below to add all movies to the cluster</p>
        <button id="doneBtn" class="btn btn-success" disabled><i class="bi bi-check-circle"></i> SAVE</button>
        <div class="mt-2"><small class="text-secondary">Add at least one movie to enable the save button</small></div>
      </div>
    </section>
  </div>

  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script>

  (function($){
    'use strict';

    let movieList = []; // { id: string, title: string, year: string, poster: string, selected: boolean }
    const $search = $('#search');
    const $results = $('#results');
    const $list = $('#list');
    const $countText = $('#countText');
    const $selectAll = $('#selectAll');
    const $doneBtn = $('#doneBtn');
    const $loading = $('#loadingOverlay');

    // helper: get URL params
    function getUrlParams(){
      const params = new URLSearchParams(window.location.search);
      const out = {};
      for (const [k,v] of params.entries()) out[k]=v;
      return out;
    }

    const params = getUrlParams();
    // populate cluster name/description if passed via URL (optional)
    if (params.cluster_name) $('#clusterName').text(decodeURIComponent(params.cluster_name));
    if (params.cluster_descr) $('#clusterDescription').text(decodeURIComponent(params.cluster_descr));

    const clusterId = params.cluster_id || '';

    // Debounce function
    function debounce(fn, delay){
      let t;
      return function(...args){
        clearTimeout(t);
        t = setTimeout(()=>fn.apply(this,args), delay);
      };
    }

    // Render movie list to DOM
    function renderList(){
      $countText.text(movieList.length + ' movie' + (movieList.length !== 1 ? 's' : ''));
      $doneBtn.prop('disabled', movieList.length === 0);

      if (movieList.length === 0){
        $list.html(`\n          <div class="empty-state">\n            <i class="bi bi-film" style="font-size:36px;color:rgba(255,193,7,0.2)"></i>\n            <h5 style="margin-top:8px">No movies added yet</h5>\n            <p style="margin:0">Search and click on movies from the results to add them to your cluster</p>\n          </div>`);
        return;
      }

      const html = movieList.map(m => {
        const checked = m.selected ? 'checked' : '';
        const poster = m.poster ? `<img src="${escapeHtml(m.poster)}" alt="${escapeHtml(m.title)}">` : `<div style="width:56px;height:82px;border-radius:6px;background:rgba(255,255,255,0.02);display:flex;align-items:center;justify-content:center;color:rgba(255,255,255,0.25)"><i class="bi bi-film"></i></div>`;
        return `\n          <div class="movie-item" data-id="${escapeAttr(m.id)}">\n            <div class="movie-info">\n              <input type="checkbox" class="movie-checkbox" data-id="${escapeAttr(m.id)}" ${checked} style="transform:scale(1.15);margin-right:12px">\n              ${poster}\n              <div>\n                <h5>${escapeHtml(m.title)}</h5>\n                <p>Year: ${escapeHtml(m.year || 'N/A')}</p>\n              </div>\n            </div>\n            <div class="movie-actions">\n              <button class="btn btn-danger btn-sm remove-movie" data-id="${escapeAttr(m.id)}" title="Remove"><i class="bi bi-trash"></i></button>\n            </div>\n          </div>`;
      }).join('\n');

      $list.html(html);

      // update select all checkbox state
      const allSelected = movieList.length > 0 && movieList.every(m => m.selected);
      $selectAll.prop('checked', allSelected);
    }

    // Utilities to safely escape
    function escapeHtml(s){ if (s == null) return ''; return String(s).replace(/[&<>\"]/g, function(c){ return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]; }); }
    function escapeAttr(s){ if (s == null) return ''; return String(s).replace(/"/g, '&quot;'); }

    // Add movie if not exists
    function addMovie(m){
      if (!m || !m.id) return;
      const exists = movieList.some(x => String(x.id) === String(m.id));
      if (exists) {
        showToast('This movie is already in your cluster!');
        return false;
      }
      movieList.push(Object.assign({selected:false}, m));
      renderList();
      showToast(`"${m.title}" added to your cluster!`);
      return true;
    }

    // Remove movie by id
    function removeMovieById(id){
      id = String(id);
      const idx = movieList.findIndex(x => String(x.id) === id);
      if (idx !== -1) {
        const title = movieList[idx].title;
        movieList.splice(idx,1);
        renderList();
        showToast(`"${title}" removed from your cluster`);
      }
    }

    // Toggle selection
    function toggleSelection(id, value){
      id = String(id);
      const item = movieList.find(x => String(x.id) === id);
      if (item) item.selected = (typeof value === 'boolean' ? value : !item.selected);
      renderList();
    }

    // Toast helper
    function showToast(msg){
      const $d = $(`<div class="alert alert-success" style="position:fixed;top:18px;right:18px;z-index:3000;min-width:260px">${escapeHtml(msg)}</div>`);
      $('body').append($d);
      setTimeout(()=>{$d.fadeOut(300, ()=>$d.remove())}, 2500);
    }

    // Search handler (debounced)
    const doSearch = debounce(function(){
      const q = $search.val().trim();
      if (q.length < 2){ $results.hide().empty(); return; }

      // show loading
      $results.html('<div class="p-3 text-center text-muted">Searching...</div>').show();

      $.ajax({
        url: 'clus_search.php',
        method: 'POST',
        data: { query: q },
        dataType: 'html',
        success: function(html){
          // Expect server to return a list of result items in HTML format, or JSON - handle both
          // If server returns JSON array, adapt accordingly. We'll try HTML first.
          if (!html || html.trim() === ''){
            $results.html('<div class="p-3 text-center text-muted">No results</div>');
            return;
          }

          // If server returned JSON (detect leading [ or { ), try parse
          const trimmed = html.trim();
          if (trimmed.startsWith('[') || trimmed.startsWith('{')){
            try{
              const data = JSON.parse(html);
              if (Array.isArray(data)){
                renderResultsFromArray(data);
                return;
              }
            }catch(e){
              // fallback to using html as markup
            }
          }

          // otherwise assume the server returned ready-to-insert HTML with elements having class .search-result-item and data- attributes
          $results.html(html).show();
        },
        error: function(){
          $results.html('<div class="p-3 text-center text-muted">Error searching movies. Try again.</div>').show();
        }
      });
    }, 300);

    function renderResultsFromArray(arr){
      if (!Array.isArray(arr) || arr.length === 0){ $results.html('<div class="p-3 text-center text-muted">No results</div>').show(); return; }
      const html = arr.map(item => {
        const poster = item.poster ? `<img class="search-result-thumb" src="${escapeAttr(item.poster)}" alt="">` : '';
        return `\n          <div class="search-result-item" role="option" data-id="${escapeAttr(item.id)}" data-year="${escapeAttr(item.year||'')}" data-poster="${escapeAttr(item.poster||'')}">\n            ${poster}\n            <div class="search-result-meta">\n              <div class="search-result-title">${escapeHtml(item.title)}</div>\n              <div class="search-result-sub">${escapeHtml(item.genres||'')} • ${escapeHtml(item.year||'N/A')}</div>\n            </div>\n          </div>`;
      }).join('\n');
      $results.html(html).show();
    }

    // Click on search result -> add movie
    $(document).on('click', '.search-result-item', function(e){
      const $el = $(this);
      const id = $el.data('id');
      const title = $el.find('.search-result-title').text().trim() || $el.data('title') || 'Untitled';
      const year = $el.data('year') || $el.attr('data-year') || 'N/A';
      const poster = $el.data('poster') || $el.attr('data-poster') || '';

      addMovie({ id: String(id), title: title, year: String(year), poster: poster });

      $search.val('');
      $results.hide().empty();
    });

    // Delegated checkbox change
    $(document).on('change', '.movie-checkbox', function(){
      const id = $(this).data('id');
      const checked = $(this).is(':checked');
      toggleSelection(id, checked);
    });

    // Delegated remove button
    $(document).on('click', '.remove-movie', function(e){
      e.preventDefault();
      const id = $(this).data('id');
      const item = movieList.find(x => String(x.id) === String(id));
      const title = item ? item.title : 'this movie';
      if (confirm(`Remove "${title}" from the cluster?`)) removeMovieById(id);
    });

    // Select all
    $selectAll.on('change', function(){
      const checked = $(this).is(':checked');
      movieList.forEach(m => m.selected = checked);
      renderList();
    });

    // Delete selected
    $('#deleteSelected').on('click', function(){
      const selectedCount = movieList.filter(m=>m.selected).length;
      if (selectedCount === 0){ alert('Please select movies to delete'); return; }
      if (!confirm(`Are you sure you want to delete ${selectedCount} selected movie(s)?`)) return;
      movieList = movieList.filter(m => !m.selected);
      renderList();
      $selectAll.prop('checked', false);
    });

    // Save to database
    $doneBtn.on('click', function(){
      if (movieList.length === 0){ alert('Please add at least one movie before saving'); return; }
      if (!confirm(`Are you sure you want to save ${movieList.length} movie(s) to the database?`)) return;
      saveMoviesToDatabase();
    });

    function saveMoviesToDatabase(){
      $loading.show();

      const fd = new FormData();
      if (clusterId) fd.append('cluster_id', clusterId);
      movieList.forEach(m => fd.append('movies[]', m.id));

      $.ajax({
        url: 'save_cluster_movies.php',
        method: 'POST',
        data: fd,
        processData: false,
        contentType: false,
        success: function(resp){
          $loading.hide();
          //  server returns JSON
          if (typeof resp === 'object'){
            if (resp.success){
              showToast(`Successfully saved ${movieList.length} movie(s) to the cluster!`);
              movieList = [];
              renderList();
              setTimeout(()=>{ if (confirm('Movies saved successfully! Would you like to create another cluster?')){ window.location.href = 'create_cluster.php';} else { window.location.href = 'clusters.php'; } }, 600);
            } else {
              alert(resp.message || 'Error saving movies.');
            }
            return;
          }
        },
        error: function(xhr, status, err){
          $loading.hide();
          alert('Error saving movies to cluster: ' + (err || status));
        }
      });
    }

    // Hide results when clicking outside search container
    $(document).on('click', function(e){
      if (!$(e.target).closest('#search-container').length) { $results.hide(); }
    });

    // keyboard: esc to close results
    $(document).on('keydown', function(e){ if (e.key === 'Escape') { $results.hide(); } });

    // input events
    $search.on('input', doSearch);

    // initial render
    renderList();

  })(jQuery);
  </script>
</body>
</html>
