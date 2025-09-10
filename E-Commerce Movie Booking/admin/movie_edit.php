<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../dbconnect.php';
require_once __DIR__ . '/admin_log_check.php';

$err = ""; 
$ok  = "";

// --- DELETE (POST, safer than GET) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete']) && isset($_POST['id'])) {
    $id = (int)$_POST['id'];
    $stmt = $conn->prepare("DELETE FROM movies WHERE id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        $_SESSION['deleteSuccess'] = "Movie deleted successfully!";
    } else {
        $_SESSION['deleteSuccess'] = "Failed to delete movie!";
    }
    header("Location: Movies.php");
    exit;
}

// --- UPDATE (POST) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save']) && isset($_POST['id'])) {
    $id           = (int)$_POST['id'];
    $title        = trim($_POST['title'] ?? '');
    $genre        = trim($_POST['genre'] ?? '');
    $release_date = trim($_POST['release_date'] ?? '');
    $poster_url   = trim($_POST['poster_url'] ?? '');
    $description  = trim($_POST['description'] ?? '');

    if ($title && $genre && $release_date && $poster_url && $description) {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $release_date)) {
            $err = "Invalid date format. Use YYYY-MM-DD.";
        } else {
            $sql  = "UPDATE movies SET title=?, genre=?, release_date=?, poster_url=?, description=? WHERE id=?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("sssssi", $title, $genre, $release_date, $poster_url, $description, $id);
            if ($stmt->execute()) {
                $_SESSION['message'] = "Movie updated successfully!";
                header("Location: Movies.php");
                exit;
            } else {
                $err = "Failed to update movie. Please try again.";
            }
        }
    } else {
        $err = "Please fill in all fields.";
    }
}

// --- LOAD MOVIE FOR EDIT ---
$movie = null;
if (isset($_GET['eid'])) {
    $id   = (int)$_GET['eid'];
    $stmt = $conn->prepare("SELECT id, title, genre, release_date, poster_url, description FROM movies WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $movie = $stmt->get_result()->fetch_assoc();
}
if (!$movie) {
    echo "<!doctype html><meta charset='utf-8'><p style='padding:20px;font-family:Arial'>Movie not found. <a href='Movies.php'>Back</a></p>";
    exit;
}
$adminName = $_SESSION['user_name'] ?? $_SESSION['username'] ?? "Admin";
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Edit/Delete Movie · CineVerse Admin</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link href="https://unpkg.com/boxicons@2.0.9/css/boxicons.min.css" rel="stylesheet">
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
  }
  *{box-sizing:border-box;}
  body {margin:0;background:var(--main-bg);color:#222;font-family:'Poppins',sans-serif;min-height:100vh;}
  #sidebar {position:fixed;left:0;top:0;bottom:0;width:220px;background:var(--sidebar-bg);border-right:1px solid var(--border);padding:22px 16px;z-index:100;box-shadow: var(--shadow);}
  #sidebar.hide { left: -220px; }
  #sidebar .brand {display:flex;align-items:center;gap:10px;font-weight:800;color:var(--active);font-size:1.2em;margin-bottom:24px;text-decoration:none;}
  #sidebar .brand img {width:36px;height:36px;object-fit:cover;filter: drop-shadow(0 0 4px #3b76ef66);}
  #sidebar .side-menu {list-style:none;margin:0;padding:0;margin-bottom:24px;}
  #sidebar .side-menu li {margin-bottom:7px;}
  #sidebar .side-menu a {display:flex;align-items:center;gap:12px;color:var(--sidebar-text);padding:12px 14px;border-radius:10px;font-weight:500;text-decoration:none;transition:background 0.2s,color 0.2s;}
  #sidebar .side-menu li.active>a {background:var(--active);color:#fff;box-shadow: 0 2px 12px 0 rgba(60,60,80,.08);}
  #sidebar .side-menu a:hover {background:#e8f0fe;color:var(--active);}
  #sidebar .side-menu .logout {color:#ff6b6b;}
  #sidebar .side-menu .logout:hover {background:#ffeaea;color:#c70000;}
  #content {margin-left:220px;min-height:100vh;transition:margin-left 0.3s;background:transparent;}
  #content nav {height:64px;display:flex;align-items:center;gap:16px;padding:0 24px;border-bottom:1px solid var(--border);background: var(--card-bg);box-shadow: var(--shadow);position:sticky;top:0;z-index:99;}
  #content nav .bx {font-size:26px;color:var(--kpi-icon);}
  #content nav .nav-link {color:var(--active);font-weight:600;text-decoration:none;}
  #content nav .profile img {width:38px;height:38px;border-radius:50%;object-fit:cover;box-shadow: 0 2px 12px 0 rgba(60,60,80,.10);margin-left:14px;}
  #content main {padding:32px 18px;background: var(--blur-bg);backdrop-filter: var(--glass);border-radius:32px 32px 0 0;margin:0 auto;box-shadow: var(--shadow);max-width:800px;min-height:calc(100vh - 64px);display:flex;flex-direction:column;}
  .head-title {display:flex;align-items:center;justify-content:space-between;margin:0 0 28px 0;flex-wrap:wrap;gap:18px;}
  .flash-error{color:#ff6b6b;margin:10px 0}
  .flash-ok{color:#66d9a3;margin:10px 0}
  .grid{display:grid;grid-template-columns:1fr 1fr;gap:14px}
  label{color:#9aa4af;font-size:13px;margin-bottom:6px;display:block}
  input,textarea{background:#fff;color:#222;border:1px solid #e5e7eb;border-radius:10px;padding:10px;width:100%}
  textarea{resize:vertical}
  .row{display:flex;gap:10px;flex-wrap:wrap;margin-top:14px}
  .btn{border:1px solid var(--active);background:var(--active);color:#fff;border-radius:999px;padding:10px 16px;display:inline-block}
  .btn.danger{border-color:#ff6b6b;background:#ff6b6b;}
  .btn:hover{background:#2057c6;border-color:#2057c6;}
  .poster-preview{width:100%;max-height:220px;object-fit:cover;border-radius:12px;border:1px solid #eee;background:#fafafa;}
  @media (max-width: 900px){ #sidebar{width:64px;} #content{margin-left:64px;} #sidebar .brand span{display:none;} #sidebar .side-menu a span.text{display:none;} #sidebar .side-menu a {justify-content:center;}}
</style>
</head>
<body>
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
<section id="content">
  <nav>
    <i class='bx bx-menu sidebar-toggle'></i>
    <a href="Movies.php" class="nav-link">Movies</a>
    <a href="#" class="profile" title="<?= htmlspecialchars($adminName) ?>">
      <img src="../image/admin1.png" alt="Admin">
    </a>
  </nav>
  <main>
    <div class="head-title"><h2>Edit Movie</h2></div>
    <?php if ($err): ?><div class="flash-error"><?= htmlspecialchars($err) ?></div><?php endif; ?>
    <?php if ($ok): ?><div class="flash-ok"><?= htmlspecialchars($ok) ?></div><?php endif; ?>
    <form method="POST" autocomplete="off" id="editForm">
      <input type="hidden" name="id" value="<?= (int)$movie['id'] ?>">
      <div class="grid">
        <div>
          <label>Title</label>
          <input type="text" name="title" value="<?= htmlspecialchars($movie['title']) ?>" required>
        </div>
        <div>
          <label>Genre</label>
          <input type="text" name="genre" value="<?= htmlspecialchars($movie['genre']) ?>" required>
        </div>
        <div>
          <label>Release Date</label>
          <input type="date" name="release_date" value="<?= htmlspecialchars($movie['release_date']) ?>" required>
        </div>
        <div>
          <label>Poster URL</label>
          <input type="url" name="poster_url" id="poster_url" value="<?= htmlspecialchars($movie['poster_url']) ?>" required>
        </div>
        <div style="grid-column:1/-1">
          <label>Description</label>
          <textarea name="description" rows="5" required><?= htmlspecialchars($movie['description']) ?></textarea>
        </div>
      </div>
      <div class="row">
        <button type="submit" name="save" value="1" class="btn"><i class="bx bx-save"></i> Update</button>
        <button type="button" class="btn danger" id="deleteBtn"><i class='bx bx-trash'></i> Delete</button>
        <a href="Movies.php" class="btn">Back</a>
      </div>
    </form>
    <div style="margin-top:14px">
      <img id="posterPreview" class="poster-preview" src="<?= htmlspecialchars($movie['poster_url']) ?>" alt="Poster preview">
    </div>
    <form method="POST" id="deleteForm" style="display:none">
      <input type="hidden" name="id" value="<?= (int)$movie['id'] ?>">
      <input type="hidden" name="delete" value="1">
    </form>
  </main>
</section>
<script>
document.querySelector('#content nav .sidebar-toggle').addEventListener('click', function() {
  const sidebar = document.getElementById('sidebar');
  const content = document.getElementById('content');
  sidebar.classList.toggle('hide');
  content.style.marginLeft = sidebar.classList.contains('hide') ? "0" : "220px";
});
const posterInput = document.getElementById('poster_url');
const posterPrev  = document.getElementById('posterPreview');
posterInput?.addEventListener('input', () => { posterPrev.src = posterInput.value.trim(); });
document.getElementById('deleteBtn')?.addEventListener('click', () => {
  if (confirm('Delete this movie? This cannot be undone.')) {
    document.getElementById('deleteForm').submit();
  }
});
</script>
</body>
</html>