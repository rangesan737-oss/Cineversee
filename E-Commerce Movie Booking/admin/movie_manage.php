<?php
// ==== BOOTSTRAP & AUTH ====
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../dbconnect.php';
require_once __DIR__ . '/admin_log_check.php';

// ==== Helpers ====
function hasCol(mysqli $conn, string $table, string $col): bool {
  if (!preg_match('/^[A-Za-z0-9_]+$/', $table . $col)) return false;
  $res = $conn->query("SHOW COLUMNS FROM `$table` LIKE '" . $conn->real_escape_string($col) . "'");
  return (bool)($res && $res->fetch_assoc());
}

function poster_src_admin($raw) {
    $raw = trim((string)$raw);
    if ($raw === '') return '../image/no-poster.png';
    if (preg_match('~^https?://~i', $raw)) return $raw;
    return '../image/posters/' . ltrim($raw, '/');
}

// Detect movies schema
$hasDuration = hasCol($conn, 'movies', 'duration_minutes');
$hasActive = hasCol($conn, 'movies', 'is_active');
$hasImagePath = hasCol($conn, 'movies', 'imagePath');
$hasSynopsis = hasCol($conn, 'movies', 'synopsis');

$isEdit = isset($_GET['id']) && is_numeric($_GET['id']);
$movie = [];
$titleText = "New Movie";
$err = "";
$ok = "";
$initialPosterPath = "../image/no-poster.png";

// === DELETE (POST) ===
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete']) && isset($_POST['id'])) {
    $id = (int)$_POST['id'];
    $stmt = $conn->prepare("DELETE FROM movies WHERE id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        $_SESSION['message'] = "Movie deleted successfully!";
    } else {
        $_SESSION['message'] = "Failed to delete movie!";
    }
    header("Location: Movies.php");
    exit;
}

// === UPDATE / INSERT (POST) ===
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save'])) {
    $title        = trim($_POST['title'] ?? '');
    $genre        = trim($_POST['genre'] ?? '');
    $release_date = trim($_POST['release_date'] ?? '');
    $duration     = $hasDuration ? (int)$_POST['duration'] : null;
    $description  = trim($_POST['description'] ?? '');
    $is_active    = $hasActive ? (int)(isset($_POST['is_active'])) : 1;
    $id           = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    
    $imagePath = '';
    $filePath = '';

    // Handle image upload
    if (isset($_FILES['imagePath']) && $_FILES['imagePath']['error'] === UPLOAD_ERR_OK) {
        $fileImage = $_FILES['imagePath'];
        $filePath = "posters/" . basename($fileImage['name']);
        if (move_uploaded_file($fileImage['tmp_name'], "../image/".$filePath)) {
            $imagePath = $filePath;
        } else {
            $err .= "Failed to upload image. ";
        }
    } else if (isset($_POST['oldImagePath'])) {
        $imagePath = $_POST['oldImagePath'];
    }

    if ($title && $genre && $release_date) {
        if ($id > 0) {
            // Update an existing movie
            $sql = "UPDATE movies SET title=?, genre=?, release_date=?, ";
            if ($hasImagePath) $sql .= "imagePath=?, ";
            if ($hasDuration) $sql .= "duration_minutes=?, ";
            if ($hasActive) $sql .= "is_active=?, ";
            $sql .= "description=? WHERE id=?";

            $stmt = $conn->prepare($sql);
            $types = "sss";
            $params = [$title, $genre, $release_date];
            if ($hasImagePath) { $types .= "s"; $params[] = $imagePath; }
            if ($hasDuration) { $types .= "i"; $params[] = $duration; }
            if ($hasActive) { $types .= "i"; $params[] = $is_active; }
            $types .= "si";
            $params[] = $description;
            $params[] = $id;

            $stmt->bind_param($types, ...$params);

            if ($stmt->execute()) {
                $_SESSION['message'] = "Movie updated successfully!";
                header("Location: Movies.php");
                exit;
            } else {
                $err = "Database update failed: " . $stmt->error;
            }
        } else {
            // Insert a new movie
            $columns = "title, genre, release_date, description";
            $placeholders = "?, ?, ?, ?";
            $types = "ssss";
            $params = [$title, $genre, $release_date, $description];
            
            if ($hasImagePath) {
                $columns .= ", imagePath";
                $placeholders .= ", ?";
                $types .= "s";
                $params[] = $imagePath;
            }
            if ($hasDuration) {
                $columns .= ", duration_minutes";
                $placeholders .= ", ?";
                $types .= "i";
                $params[] = $duration;
            }
            if ($hasActive) {
                $columns .= ", is_active";
                $placeholders .= ", ?";
                $types .= "i";
                $params[] = $is_active;
            }
            
            $sql = "INSERT INTO movies ($columns) VALUES ($placeholders)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param($types, ...$params);
            
            if ($stmt->execute()) {
                $_SESSION['message'] = "New movie created successfully!";
                header("Location: Movies.php");
                exit;
            } else {
                $err = "Database insert failed: " . $stmt->error;
            }
        }
    } else {
        $err = "Please fill out all required fields.";
    }
}

// === GET (EDIT MODE) ===
if ($isEdit) {
    $id = (int)$_GET['id'];
    $stmt = $conn->prepare("SELECT * FROM movies WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $movie = $result->fetch_assoc();

    if ($movie) {
        $titleText = "Edit Movie";
        $initialPosterPath = poster_src_admin($movie['imagePath'] ?? $movie['poster_url'] ?? '');
    } else {
        $err = "Movie not found.";
        $isEdit = false; // Switch to add mode if not found
    }
}

$adminName = $_SESSION['user_name'] ?? $_SESSION['username'] ?? "Admin";
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title><?= $isEdit ? 'Edit Movie' : 'New Movie' ?> · CineVerse Admin</title>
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
  .alert {
    padding: 15px 20px;
    border-radius: 10px;
    margin-bottom: 20px;
    font-weight: 500;
  }
  .alert-danger {
    background-color: #f8d7da;
    color: #721c24;
    border: 1px solid #f5c6cb;
  }
  .alert-success {
    background-color: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
  }
  .card {
    background: var(--card-bg);
    padding: 24px;
    border-radius: 18px;
    box-shadow: var(--shadow);
    border: 1px solid var(--border);
    margin-top: 24px;
  }
  .form-group {
    margin-bottom: 18px;
    display: flex;
    flex-direction: column;
    gap: 6px;
  }
  .form-group label {
    font-weight: 600;
    color: #444;
  }
  .form-group input, .form-group textarea, .form-group select {
    width: 100%;
    padding: 12px 14px;
    border: 1px solid var(--border);
    border-radius: 12px;
    font-size: 1em;
    outline: none;
    transition: border-color 0.2s, box-shadow 0.2s;
  }
  .form-group input:focus, .form-group textarea:focus, .form-group select:focus {
    border-color: var(--active);
    box-shadow: 0 0 0 3px rgba(59, 118, 239, 0.2);
  }
  .flex-container {
    display: flex;
    gap: 20px;
  }
  .flex-col {
    display: flex;
    flex-direction: column;
  }
  .flex-1 { flex: 1; }
  .w-full { width: 100%; }
  .mt-4 { margin-top: 1rem; }
  .btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 12px 24px;
    border-radius: 14px;
    font-weight: 600;
    cursor: pointer;
    text-decoration: none;
    transition: background 0.2s, color 0.2s, border-color 0.2s;
    border: 1px solid transparent;
  }
  .btn-primary {
    background: var(--active);
    color: #fff;
  }
  .btn-primary:hover {
    background: #2057c6;
  }
  .btn-secondary {
    background: #fff;
    color: #444;
    border-color: var(--border);
  }
  .btn-secondary:hover {
    background: var(--main-bg);
  }
  .btn-danger {
    background: var(--danger);
    color: #fff;
  }
  .btn-danger:hover {
    background: #c70000;
  }
  .btn-group {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
  }
  .poster-preview-container {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 10px;
    margin-bottom: 18px;
  }
  .poster-preview {
    width: 120px;
    height: 180px;
    object-fit: cover;
    border-radius: 10px;
    border: 1px solid var(--border);
    background: #fafafa;
  }
  @media (max-width: 768px) {
    .flex-container { flex-direction: column; }
    .form-group .flex-container { flex-direction: row; }
    .poster-preview-container { margin-bottom: 24px; }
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
    <a href="#" class="profile" title="<?= htmlspecialchars($adminName) ?>">
      <img src="../image/admin1.png" alt="Admin">
    </a>
  </nav>

  <main>
    <div class="head-title">
      <div class="left">
        <h1><?= $titleText ?></h1>
        <ul class="breadcrumb">
          <li><a href="#">Movies</a></li>
          <li><i class='bx bx-chevron-right'></i></li>
          <li><a class="active" href="Movies.php"><?= $isEdit ? 'Edit Movie' : 'New Movie' ?></a></li>
        </ul>
      </div>
    </div>

    <?php if ($err): ?>
      <div class="alert alert-danger"><?= htmlspecialchars($err) ?></div>
    <?php endif; ?>

    <div class="card">
      <form method="POST" action="movie_manage.php" enctype="multipart/form-data">
        <?php if ($isEdit): ?>
          <input type="hidden" name="id" value="<?= (int)$movie['id'] ?>">
          <input type="hidden" name="oldImagePath" value="<?= htmlspecialchars($movie['imagePath'] ?? '') ?>">
        <?php endif; ?>
        
        <div class="flex-container">
          <div class="flex-1">
            <div class="form-group">
              <label for="title">Movie Title</label>
              <input type="text" id="title" name="title" value="<?= htmlspecialchars($movie['title'] ?? '') ?>" required>
            </div>
          </div>
          <div class="flex-1">
            <div class="form-group">
              <label for="genre">Genre</label>
              <input type="text" id="genre" name="genre" value="<?= htmlspecialchars($movie['genre'] ?? '') ?>" required>
            </div>
          </div>
        </div>

        <div class="flex-container">
          <div class="flex-1">
            <div class="form-group">
              <label for="release_date">Release Date</label>
              <input type="date" id="release_date" name="release_date" value="<?= htmlspecialchars($movie['release_date'] ?? '') ?>" required>
            </div>
          </div>
          <?php if ($hasDuration): ?>
          <div class="flex-1">
            <div class="form-group">
              <label for="duration">Duration (minutes)</label>
              <input type="number" id="duration" name="duration" value="<?= htmlspecialchars($movie['duration_minutes'] ?? '') ?>">
            </div>
          </div>
          <?php endif; ?>
        </div>

        <div class="form-group">
          <label for="description"><?= $hasSynopsis ? 'Synopsis' : 'Description' ?></label>
          <textarea id="description" name="description" rows="4" placeholder="Enter movie synopsis or description..."><?= htmlspecialchars($movie['synopsis'] ?? $movie['description'] ?? '') ?></textarea>
        </div>

        <div class="flex-container" style="align-items: flex-end;">
            <div class="flex-1">
                <div class="form-group">
                    <label for="imagePath">Poster Image</label>
                    <input type="file" id="imagePath" name="imagePath">
                    <small style="color:var(--muted)">.jpg, .png, .webp (leave empty to keep current)</small>
                </div>
            </div>
            <div class="poster-preview-container">
              <img id="posterPreview" class="poster-preview" src="<?= htmlspecialchars($initialPosterPath) ?>" alt="Poster preview">
            </div>
        </div>
        
        <?php if ($hasActive): ?>
        <div class="form-group">
          <div style="display:flex;align-items:center;gap:8px">
            <input type="checkbox" id="is_active" name="is_active" <?= !empty($movie['is_active']) ? 'checked' : '' ?> style="width:auto">
            <label for="is_active" style="margin:0;color:#555;font-weight:500">Visible (Active)</label>
          </div>
        </div>
        <?php endif; ?>

        <div class="btn-group mt-4">
          <button class="btn btn-primary" type="submit" name="save" value="1"><i class="bi bi-save2"></i> Save</button>
          <a class="btn btn-secondary" href="Movies.php"><i class="bi bi-x-circle"></i> Cancel</a>
          <?php if ($isEdit): ?>
            <button class="btn btn-danger" type="button" id="deleteBtn"><i class="bi bi-trash"></i> Delete</button>
          <?php endif; ?>
        </div>
      </form>
    </div>
    
    <!-- Hidden form for deletion -->
    <?php if ($isEdit): ?>
    <form method="POST" id="deleteForm" style="display:none">
        <input type="hidden" name="id" value="<?= (int)$movie['id'] ?>">
        <input type="hidden" name="delete" value="1">
    </form>
    <?php endif; ?>
  </main>
</section>
<script>
// Sidebar toggle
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
document.querySelector('#content nav .sidebar-toggle').addEventListener('click', toggleSidebar);

// Responsive sidebar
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

// Live poster preview on file select
const posterInput = document.getElementById('imagePath');
const posterPrev = document.getElementById('posterPreview');
if (posterInput && posterPrev) {
    posterInput.addEventListener('change', (e) => {
        const file = e.target.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(event) {
                posterPrev.src = event.target.result;
            };
            reader.readAsDataURL(file);
        }
    });
}
// Delete button handler
document.getElementById('deleteBtn')?.addEventListener('click', function() {
    if (window.confirm('Are you sure you want to delete this movie?')) {
        document.getElementById('deleteForm').submit();
    }
});
</script>
</body>
</html>
