<?php
if (!isset($_SESSION)) session_start();
require_once __DIR__ . "/../dbconnect.php";
require_once __DIR__ . "/admin_log_check.php";

// Helper to check for a column's existence
function hasCol(mysqli $conn, string $table, string $col): bool {
    if (!preg_match('/^[A-Za-z0-9_]+$/', $table.$col)) return false;
    $res = $conn->query("SHOW COLUMNS FROM `$table` LIKE '".$conn->real_escape_string($col)."'");
    return (bool)($res && $res->fetch_assoc());
}

// Check for schema updates
$hasImagePath = hasCol($conn, 'movies', 'imagePath');
$hasSynopsis = hasCol($conn, 'movies', 'synopsis');

// Fetch genres for radio/filter
try {
    $sql = "SELECT DISTINCT genre FROM movies ORDER BY genre";
    $stmt = $conn->prepare($sql);
    $stmt->execute();
    $result = $stmt->get_result();
    $genres = $result ? array_column($result->fetch_all(MYSQLI_ASSOC), 'genre') : [];
} catch(Exception $e) {
    $genres = [];
}

// helper to make poster path safe from /admin folder
function poster_src($raw, $hasImagePath) {
    $raw = trim((string)$raw);
    if ($raw === '') return '../image/no-poster.png';
    // If the path contains 'http' it's an external URL
    if (preg_match('~^https?://~i', $raw)) return $raw;
    // For new uploads, we assume the path is just the filename
    if ($hasImagePath) {
        return '../image/posters/' . ltrim($raw, '/');
    }
    // Fallback for old records
    if ($raw[0] === '/') return '..'.$raw;
    return '../'.ltrim($raw,'/');
}

// Search & filter logic
$movies = [];
try {
    $selectClause = "SELECT id, title, genre AS category, release_date, COALESCE(";
    // Prioritize the new imagePath column, then fall back to poster_url
    if ($hasImagePath) {
      $selectClause .= "imagePath, poster_url, ''";
    } else {
      $selectClause .= "poster_url, ''";
    }
    $selectClause .= ") AS poster, COALESCE(";
    // Prioritize synopsis, then fall back to description
    if ($hasSynopsis) {
      $selectClause .= "synopsis, description, ''";
    } else {
      $selectClause .= "description, ''";
    }
    $selectClause .= ") AS description FROM movies";

    $whereClause = "";
    $params = [];
    $types = "";

    if (isset($_GET['bsearch'])) {
        $test = trim($_GET['tsearch'] ?? '');
        $whereClause = " WHERE title LIKE ?";
        $params[] = "%".$test."%";
        $types = "s";
    } elseif (isset($_GET['genreSearch'])) {
        $genre = trim($_GET['genre'] ?? '');
        $whereClause = " WHERE genre = ?";
        $params[] = $genre;
        $types = "s";
    }
    
    $sql = $selectClause . $whereClause . " ORDER BY id DESC";

    $stmt = $conn->prepare($sql);

    if (!empty($types)) {
        $stmt->bind_param($types, ...$params);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    $movies = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];

} catch(Exception $e){
    $movies = [];
}

$adminName = $_SESSION['user_name'] ?? $_SESSION['username'] ?? "Admin";
$message = $_SESSION['message'] ?? '';
unset($_SESSION['message']);
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Movies · CineVerse Admin</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link href='https://unpkg.com/boxicons@2.0.9/css/boxicons.min.css' rel='stylesheet'>
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<style>
  :root {
    --brand: #3b76ef;
    --border: #e5e7eb;
    --muted: #666;
    --sidebar-bg: #fff;
    --sidebar-text: #222;
    --blur-bg: rgba(255,255,255,0.48);
    --glass: blur(14px);
    --main-bg: #f2f6fc;
    --card-bg: #fff;
    --shadow: 0 2px 24px 0 rgba(60,60,80,.08);
    --active: #3b76ef;
    --kpi-icon: #3b76ef;
    --danger: #db504a;
  }
  * { box-sizing: border-box; }
  body {
    margin: 0;
    background: var(--main-bg);
    color: #222;
    font-family: 'Poppins', sans-serif;
    min-height: 100vh;
    transition: background 0.3s;
  }
  #sidebar {
    position: fixed; left: 0; top: 0; bottom: 0;
    width: 220px;
    background: var(--sidebar-bg);
    border-right: 1px solid var(--border);
    padding: 22px 16px;
    z-index: 100;
    box-shadow: var(--shadow);
    transition: width 0.3s, left 0.3s;
  }
  #sidebar.hide { left: -220px; }
  #sidebar .brand {
    display: flex; align-items: center; gap: 10px; font-weight: 800;
    color: var(--active);
    font-size: 1.2em;
    margin-bottom: 24px;
    text-decoration: none;
  }
  #sidebar .brand img {
    width: 36px; height: 36px; object-fit: cover;
    filter: drop-shadow(0 0 4px #3b76ef66);
  }
  #sidebar .side-menu {
    list-style: none; margin: 0; padding: 0;
    margin-bottom: 24px;
  }
  #sidebar .side-menu li { margin-bottom: 7px; }
  #sidebar .side-menu a {
    display: flex; align-items: center; gap: 12px;
    color: var(--sidebar-text);
    padding: 12px 14px;
    border-radius: 10px;
    font-weight: 500;
    text-decoration: none;
    transition: background 0.2s, color 0.2s;
  }
  #sidebar .side-menu li.active > a {
    background: var(--active);
    color: #fff;
    box-shadow: 0 2px 12px 0 rgba(60,60,80,.08);
  }
  #sidebar .side-menu a:hover {
    background: #e8f0fe;
    color: var(--active);
  }
  #sidebar .side-menu .logout { color: #ff6b6b; }
  #sidebar .side-menu .logout:hover { background: #ffeaea; color: #c70000; }
  #content {
    margin-left: 220px; min-height: 100vh; transition: margin-left 0.3s;
    background: transparent;
  }
  #content nav {
    height: 64px; display: flex; align-items: center; gap: 16px;
    padding: 0 24px;
    border-bottom: 1px solid var(--border);
    background: var(--card-bg);
    box-shadow: var(--shadow);
    position: sticky; top: 0; z-index: 99;
  }
  #content nav .bx { font-size: 26px; color: var(--kpi-icon); }
  #content nav .nav-link {
    color: var(--active);
    font-weight: 600;
    text-decoration: none;
  }
  #content nav form {
    margin-left: auto;
    transition: width 0.2s;
  }
  #content nav .form-input {
    display: flex; align-items: center;
    border: 1px solid var(--border); border-radius: 10px; overflow: hidden;
    background: #fff;
  }
  #content nav .form-input input {
    background: transparent; color: #222; border: 0;
    padding: 10px 12px; width: 180px; outline: none;
    font-size: 1em;
  }
  #content nav .form-input button {
    border: 0; background: var(--active); color: #fff;
    padding: 10px 12px; display: flex; align-items: center;
    cursor: pointer;
    transition: background 0.2s;
  }
  #content nav .form-input button:hover { background: #2057c6; }
  #content nav .profile img {
    width: 38px; height: 38px; border-radius: 50%; object-fit: cover;
    box-shadow: 0 2px 12px 0 rgba(60,60,80,.10);
    margin-left: 14px;
  }
  #content main {
    padding: 32px 18px;
    background: var(--blur-bg);
    backdrop-filter: var(--glass);
    border-radius: 32px 32px 0 0;
    margin: 0 auto;
    box-shadow: var(--shadow);
    max-width: 1100px;
    min-height: calc(100vh - 64px);
    display: flex; flex-direction: column;
  }
  .head-title {
    display: flex; align-items: center; justify-content: space-between; margin: 0 0 28px 0;
    flex-wrap: wrap;
    gap: 18px;
  }
  .head-title .left h1 {
    font-weight: 800; font-size: 2.1em; margin: 0; color: var(--active);
    letter-spacing: -1px;
  }
  .breadcrumb {
    display: flex; gap: 10px; list-style: none; margin: 8px 0 0; padding: 0; color: #777; font-size: 1em;
    font-weight: 400;
  }
  .breadcrumb a { color: var(--active); text-decoration: none; }
  .breadcrumb a.active { color: var(--kpi-icon); }
  .breadcrumb i { font-size: 1.2em; color: #aab; }
  .new-movie-btn {
    display: inline-flex; align-items: center; gap: 8px;
    border: 1px solid var(--active); padding: 9px 16px;
    border-radius: 14px; background: var(--active); color: #fff;
    font-weight: 500; box-shadow: 0 1px 12px 0 rgba(60,60,80,.05);
    cursor: pointer; text-decoration: none;
    transition: background 0.2s;
  }
  .new-movie-btn:hover { background: #2057c6; }
  .filter-ui {
    background: var(--card-bg); border-radius: 14px; padding: 18px 22px; margin-bottom: 22px; border: 1px solid var(--border); box-shadow: var(--shadow);
  }
  .filter-ui .genre-radio-group { display: flex; flex-wrap: wrap; gap: 12px; margin-top: 8px; }
  .filter-ui .genre-radio-label { background: #fff; border: 1px solid #e3e3e3; border-radius: 22px; padding: 7px 20px; font-weight: 500; color: #555; cursor: pointer; transition: border-color .2s; display: flex; align-items: center; gap: 6px; }
  .filter-ui .genre-radio:checked + .genre-radio-label { border-color: var(--active); color: var(--active); background: #e8f0fe; }
  .filter-ui .genre-radio { display: none; }
  .movie-list-table-wrap {
    background: var(--card-bg); border-radius: 18px; box-shadow: var(--shadow); border: 1px solid var(--border);
    padding: 24px 14px; margin-bottom: 34px;
    overflow-x: auto;
  }
  table.movies-table { width: 100%; border-collapse: collapse; }
  .movies-table thead th {
    font-weight: 700; font-size: 15px; color: #777; padding: 11px 8px; border-bottom: 1px solid var(--border); text-align: left;
    background: var(--main-bg);
  }
  .movies-table tbody td {
    padding: 12px 8px; border-bottom: 1px solid var(--border);
    background: transparent;
    color: #222;
    vertical-align: middle;
  }
  .movies-table img.movie-poster { width: 56px; height: 84px; object-fit: cover; border-radius: 8px; border: 1px solid #eee; background: #fafafa; margin-right: 12px; }
  .movie-title-cell { font-weight: 700; font-size: 1.12em; }
  .movie-actions a, .movie-actions button {
    font-size: 1.01em; text-decoration: none; margin-right: 10px; color: var(--active); border: none; background: none; padding: 0; cursor: pointer;
    transition: color 0.18s;
  }
  .movie-actions button.delete { color: var(--danger); }
  .movie-actions a:hover, .movie-actions button:hover { text-decoration: underline; color: #2057c6; }
  .alert {
    padding: 15px 20px;
    border-radius: 10px;
    margin-bottom: 20px;
    font-weight: 500;
  }
  .alert-success {
    background-color: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
  }
  .custom-modal-backdrop {
    position: fixed; top: 0; left: 0; right: 0; bottom: 0;
    background: rgba(0,0,0,0.5);
    display: none;
    align-items: center;
    justify-content: center;
    z-index: 1000;
  }
  .custom-modal {
    background: #fff;
    padding: 30px;
    border-radius: 15px;
    box-shadow: 0 8px 25px rgba(0,0,0,0.15);
    max-width: 400px;
    width: 90%;
    text-align: center;
  }
  .custom-modal h3 {
    margin-top: 0;
    font-weight: 600;
    color: var(--danger);
  }
  .custom-modal p {
    color: #555;
    margin-bottom: 25px;
  }
  .custom-modal button {
    padding: 10px 20px;
    border: none;
    border-radius: 8px;
    cursor: pointer;
    font-weight: 600;
    transition: background 0.2s, color 0.2s;
  }
  .custom-modal #confirmDeleteBtn {
    background: var(--danger);
    color: #fff;
  }
  .custom-modal #confirmDeleteBtn:hover {
    background: #c2403b;
  }
  .custom-modal #cancelDeleteBtn {
    background: #f1f1f1;
    color: #444;
  }
  .custom-modal #cancelDeleteBtn:hover {
    background: #e0e0e0;
  }
  @media (max-width: 1100px) {
    #content main { max-width: 100%; border-radius: 0; }
  }
  @media (max-width: 900px) {
    #sidebar { width: 64px; }
    #content { margin-left: 64px; }
    #sidebar .brand span { display: none; }
    #sidebar .side-menu a span.text { display: none; }
    #sidebar .side-menu a { justify-content: center; }
    .movie-list-table-wrap { padding: 12px 2vw; }
  }
  @media (max-width: 720px) {
    #content main { padding: 16px; }
    .filter-ui { padding: 14px 7vw; }
    .movie-list-table-wrap { padding: 8px 2vw; }
  }
  @media (max-width: 576px) {
    #sidebar { left: -220px; }
    #sidebar.show { left: 0; }
    #content { margin-left: 0; }
    #content nav { padding: 0 8px; }
    #content main { padding: 5vw; }
    .movie-list-table-wrap { padding: 3vw; }
    .movie-title-cell { font-size: 1em; }
  }
</style>
</head>
<body>
<!-- SIDEBAR -->
<section id="sidebar">
  <a class="brand" href="../main.php" title="CineVerse">
    <img src="../image/logo.png" alt="logo"><span>CINEVERSE</span>
  </a>
  <ul class="side-menu top">
    <li><a href="admin_dashboard.php"><i class='bx bxs-dashboard'></i><span class="text">Dashboard</span></a></li>
    <li class="active"><a href="Movies.php"><i class='bx bxs-film'></i><span class="text">Movies</span></a></li>
    <li><a href="admin_showtimes.php"><i class='bx bxs-calendar-event'></i><span class="text">Showtimes</span></a></li>
    <li><a href="admin_bookings.php"><i class='bx bxs-receipt'></i><span class="text">Bookings</span></a></li>
    <li><a href="admin_users.php"><i class='bx bxs-group'></i><span class="text">Users</span></a></li>
  </ul>
  <ul class="side-menu"><li><a class="logout" href="../logout.php"><i class='bx bxs-log-out-circle'></i><span class="text">Logout</span></a></li></ul>
</section>

<!-- CONTENT -->
<section id="content">
  <nav>
    <i class='bx bx-menu sidebar-toggle'></i>
    <a href="Movies.php" class="nav-link">Browse</a>
    <form action="Movies.php" method="get">
      <div class="form-input">
        <input type="search" name="tsearch" placeholder="Search movies...">
        <button type="submit" name="bsearch"><i class='bx bx-search'></i></button>
      </div>
    </form>
    <a href="#" class="profile" title="<?= htmlspecialchars($adminName) ?>">
      <img src="../image/admin1.png" alt="Admin">
    </a>
  </nav>

  <main>
    <div class="head-title">
      <div class="left">
        <h1>Movies</h1>
        <ul class="breadcrumb">
          <li><a href="#">Movies</a></li>
          <li><i class='bx bx-chevron-right'></i></li>
          <li><a class="active" href="admin_dashboard.php">Home</a></li>
        </ul>
      </div>
      <a href="movie_manage.php" class="new-movie-btn"><i class="bi bi-plus-circle"></i><span class="text">New Movie</span></a>
    </div>

    <?php if ($message): ?>
      <div class="alert alert-success"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <div class="filter-ui">
      <form method="get" action="Movies.php" style="margin-bottom: 0;">
        <span style="font-size:1.07rem;font-weight:500;margin-right:12px;color:#555;">Filter by Genre:</span>
        <div class="genre-radio-group">
          <?php foreach($genres as $g): $gSafe = htmlspecialchars($g); ?>
            <input type="radio" id="genre<?= $gSafe ?>" name="genre" value="<?= $gSafe ?>" class="genre-radio"
              <?= (isset($_GET['genre']) && $_GET['genre'] === $g) ? 'checked' : '' ?>>
            <label for="genre<?= $gSafe ?>" class="genre-radio-label" onclick="this.closest('form').submit();">
              <i class="bi bi-film"></i> <?= $gSafe ?>
            </label>
          <?php endforeach; ?>
          <button type="submit" name="genreSearch" style="display:none">Filter</button>
        </div>
      </form>
    </div>
    <div class="movie-list-table-wrap">
      <table class="movies-table">
        <thead>
          <tr>
            <th>Poster</th>
            <th>Title</th>
            <th>Genre</th>
            <th>Release</th>
            <th>Description</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
        <?php
        if ($movies && count($movies) > 0) {
          foreach ($movies as $m) {
            $descTxt = (string)($m['description'] ?? '');
            $desc    = htmlspecialchars(mb_substr($descTxt, 0, 50)) . (mb_strlen($descTxt) > 50 ? "..." : "");
            $name    = htmlspecialchars($m['title']);
            $cat     = htmlspecialchars($m['category']);
            $release = htmlspecialchars($m['release_date']);
            $mid     = (int)$m['id'];
            $poster  = poster_src($m['poster'] ?? '', $hasImagePath);
            echo '<tr>
              <td><img class="movie-poster" src="'.htmlspecialchars($poster).'" alt="'.$name.' poster" onerror="this.src=\'../image/no-poster.png\'"></td>
              <td class="movie-title-cell">'.$name.'</td>
              <td>'.$cat.'</td>
              <td>'.$release.'</td>
              <td>'.$desc.'</td>
              <td class="movie-actions">
                <a href="movie_manage.php?id='.$mid.'">Edit</a>
                <button type="button" class="delete-btn" data-movie-id="'.$mid.'" data-movie-title="'.htmlspecialchars($name).'">Delete</button>
              </td>
            </tr>';
          }
        } else {
          echo '<tr><td colspan="6" style="color:#999;">No movies found.</td></tr>';
        }
        ?>
        </tbody>
      </table>
    </div>
  </main>
</section>

<!-- Custom Confirmation Modal -->
<div id="deleteModal" class="custom-modal-backdrop">
  <div class="custom-modal">
    <h3>Delete Movie?</h3>
    <p>Are you sure you want to delete <span id="movieTitlePlaceholder" style="font-weight:600"></span>?</p>
    <div style="display:flex;justify-content:center;gap:12px">
      <button id="cancelDeleteBtn">Cancel</button>
      <button id="confirmDeleteBtn">Delete</button>
    </div>
  </div>
</div>

<script>
// Responsive sidebar toggle for all sizes
function toggleSidebar() {
  const sidebar = document.getElementById('sidebar');
  const content = document.getElementById('content');
  sidebar.classList.toggle('hide');
  if (window.innerWidth < 576) {
    sidebar.classList.toggle('show');
    content.style.marginLeft = sidebar.classList.contains('show') ? "220px" : "0";
  } else {
    content.style.marginLeft = sidebar.classList.contains('hide') ? "0" : "220px";
  }
}
// Sidebar toggle button
document.querySelector('#content nav .sidebar-toggle').addEventListener('click', toggleSidebar);
// Sidebar active state
document.querySelectorAll('#sidebar .side-menu.top li a').forEach(a=>{
  a.addEventListener('click', e=>{
    document.querySelectorAll('#sidebar .side-menu.top li').forEach(li=>li.classList.remove('active'));
    a.parentElement.classList.add('active');
  });
});
// Responsive: auto-hide sidebar on small screens
function responsiveSidebar() {
  const sidebar = document.getElementById('sidebar');
  const content = document.getElementById('content');
  if (window.innerWidth < 576) {
    sidebar.classList.add('hide');
    sidebar.classList.remove('show');
    content.style.marginLeft = "0";
  } else if (window.innerWidth < 900) {
    sidebar.classList.remove('hide');
    sidebar.classList.remove('show');
    content.style.marginLeft = "64px";
  } else {
    sidebar.classList.remove('hide');
    sidebar.classList.remove('show');
    content.style.marginLeft = "220px";
  }
}
window.addEventListener('resize', responsiveSidebar);
window.addEventListener('DOMContentLoaded', responsiveSidebar);

// Search input toggle for mobile
const searchBtn = document.querySelector('#content nav form .form-input button');
const searchIcon = searchBtn?.querySelector('.bx');
const searchForm = document.querySelector('#content nav form');
searchBtn?.addEventListener('click', (e)=>{
  if (window.innerWidth < 576) {
    e.preventDefault();
    searchForm.classList.toggle('show');
    if (searchForm.classList.contains('show')) searchIcon?.classList.replace('bx-search','bx-x');
    else searchIcon?.classList.replace('bx-x','bx-search');
  }
});
window.addEventListener('resize', ()=>{
  if (window.innerWidth > 576) {
    searchIcon?.classList.replace('bx-x','bx-search');
    searchForm.classList.remove('show');
  }
});

// Custom delete confirmation modal
document.addEventListener('DOMContentLoaded', () => {
    const deleteModal = document.getElementById('deleteModal');
    const movieTitlePlaceholder = document.getElementById('movieTitlePlaceholder');
    const confirmDeleteBtn = document.getElementById('confirmDeleteBtn');
    const cancelDeleteBtn = document.getElementById('cancelDeleteBtn');
    let formToDelete = null;

    document.querySelectorAll('.delete-btn').forEach(button => {
        button.addEventListener('click', (event) => {
            const movieId = event.currentTarget.getAttribute('data-movie-id');
            const movieTitle = event.currentTarget.getAttribute('data-movie-title');
            
            // Create a temporary form to submit the delete request
            formToDelete = document.createElement('form');
            formToDelete.method = 'post';
            formToDelete.action = 'movie_manage.php';
            formToDelete.style.display = 'none';

            const idInput = document.createElement('input');
            idInput.type = 'hidden';
            idInput.name = 'id';
            idInput.value = movieId;

            const deleteInput = document.createElement('input');
            deleteInput.type = 'hidden';
            deleteInput.name = 'delete';
            deleteInput.value = '1';

            formToDelete.appendChild(idInput);
            formToDelete.appendChild(deleteInput);
            document.body.appendChild(formToDelete);

            movieTitlePlaceholder.textContent = `'${movieTitle}'`;
            deleteModal.style.display = 'flex';
        });
    });

    confirmDeleteBtn.addEventListener('click', () => {
        if (formToDelete) {
            formToDelete.submit();
        }
    });

    cancelDeleteBtn.addEventListener('click', () => {
        deleteModal.style.display = 'none';
        if (formToDelete) {
            document.body.removeChild(formToDelete);
            formToDelete = null;
        }
    });

    deleteModal.addEventListener('click', (event) => {
      if (event.target === deleteModal) {
          deleteModal.style.display = 'none';
          if (formToDelete) {
              document.body.removeChild(formToDelete);
              formToDelete = null;
          }
      }
    });
});
</script>
</body>
</html>
