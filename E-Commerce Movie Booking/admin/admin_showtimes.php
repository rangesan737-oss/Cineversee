<?php
session_start();
require_once __DIR__.'/../dbconnect.php';
require_once __DIR__.'/admin_log_check.php';

/* helpers */
function hasCol(mysqli $conn, string $table, string $col): bool {
  if (!preg_match('/^[A-Za-z0-9_]+$/', $table.$col)) return false;
  $res = $conn->query("SHOW COLUMNS FROM `$table` LIKE '".$conn->real_escape_string($col)."'");
  return (bool)($res && $res->fetch_assoc());
}

$hasScreen   = hasCol($conn,'showtimes','screen');
$hasEnd      = hasCol($conn,'showtimes','end_time');
$hasPrice    = hasCol($conn,'showtimes','price');
$hasTotal    = hasCol($conn,'showtimes','seats_total');
$hasAvail    = hasCol($conn,'showtimes','seats_available');

/* search */
$q = trim($_GET['q'] ?? '');
$where = $q!=='' ? "WHERE m.title LIKE ?" : "";

/* select list (with fallbacks) */
$select = [
  "s.id",
  "m.title",
  "s.start_time",
];
$select[] = $hasEnd   ? "s.end_time"      : "NULL AS end_time";
$select[] = $hasScreen? "s.screen"        : "NULL AS screen";
$select[] = $hasPrice ? "s.price"         : "0.00 AS price";

/* seats: prefer native columns; else compute via bookings */
if ($hasTotal && $hasAvail) {
  $select[] = "s.seats_total";
  $select[] = "s.seats_available";
  $joinBookings = ""; // not needed
} else {
  $select[] = "COALESCE(s.seats_total, NULL) AS seats_total";
  $select[] = "CASE WHEN s.seats_total IS NULL THEN NULL 
                    ELSE GREATEST(s.seats_total - COALESCE(bk.sold,0), 0) 
               END AS seats_available";
  $joinBookings = "
    LEFT JOIN (
      SELECT showtime_id, SUM(COALESCE(seats, 
               CASE WHEN seat_numbers IS NULL OR seat_numbers='' THEN 1 
                    ELSE 1 END)) AS sold
      FROM bookings
      GROUP BY showtime_id
    ) bk ON bk.showtime_id = s.id
  ";
}

$sql = "SELECT " . implode(", ", $select) . "
        FROM showtimes s
        JOIN movies m ON m.id = s.movie_id
        $joinBookings
        $where
        ORDER BY s.start_time DESC";

$stmt = $conn->prepare($sql);
if ($where) { $like = "%$q%"; $stmt->bind_param("s",$like); }
$stmt->execute(); 
$rows = $stmt->get_result();

$adminName = $_SESSION['user_name'] ?? $_SESSION['username'] ?? "Admin";
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Showtimes · CineVerse Admin</title>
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
  body {
    margin:0;
    background:var(--main-bg);
    color:#222;
    font-family:'Poppins',sans-serif;
    min-height:100vh;
    transition:background 0.3s;
  }
  #sidebar {
    position:fixed;left:0;top:0;bottom:0;
    width:220px;
    background:var(--sidebar-bg);
    border-right:1px solid var(--border);
    padding:22px 16px;
    z-index:100;
    box-shadow: var(--shadow);
    transition:width 0.3s, left 0.3s;
  }
  #sidebar.hide { left: -220px; }
  #sidebar .brand {
    display:flex;align-items:center;gap:10px;font-weight:800;
    color:var(--active);
    font-size:1.2em;
    margin-bottom:24px;
    text-decoration:none;
  }
  #sidebar .brand img {
    width:36px;height:36px;object-fit:cover;
    filter: drop-shadow(0 0 4px #3b76ef66);
  }
  #sidebar .side-menu {
    list-style:none;margin:0;padding:0;
    margin-bottom:24px;
  }
  #sidebar .side-menu li {margin-bottom:7px;}
  #sidebar .side-menu a {
    display:flex;align-items:center;gap:12px;
    color:var(--sidebar-text);
    padding:12px 14px;
    border-radius:10px;
    font-weight:500;
    text-decoration:none;
    transition:background 0.2s,color 0.2s;
  }
  #sidebar .side-menu li.active>a {
    background:var(--active);
    color:#fff;
    box-shadow: 0 2px 12px 0 rgba(60,60,80,.08);
  }
  #sidebar .side-menu a:hover {
    background:#e8f0fe;
    color:var(--active);
  }
  #sidebar .side-menu .logout {color:#ff6b6b;}
  #sidebar .side-menu .logout:hover {background:#ffeaea;color:#c70000;}
  #content {
    margin-left:220px;min-height:100vh;transition:margin-left 0.3s;
    background:transparent;
  }
  #content nav {
    height:64px;display:flex;align-items:center;gap:16px;
    padding:0 24px;
    border-bottom:1px solid var(--border);
    background: var(--card-bg);
    box-shadow: var(--shadow);
    position:sticky;top:0;z-index:99;
  }
  #content nav .bx {font-size:26px;color:var(--kpi-icon);}
  #content nav .nav-link {
    color:var(--active);
    font-weight:600;
    text-decoration:none;
  }
  #content nav form {
    margin-left:auto;
    transition:width 0.2s;
  }
  #content nav .form-input {
    display:flex;align-items:center;
    border:1px solid var(--border);border-radius:10px;overflow:hidden;
    background:#fff;
  }
  #content nav .form-input input {
    background:transparent;color:#222;border:0;
    padding:10px 12px;width:180px;outline:none;
    font-size:1em;
  }
  #content nav .form-input button {
    border:0;background:var(--active);color:#fff;
    padding:10px 12px;display:flex;align-items:center;
    cursor:pointer;
    transition:background 0.2s;
  }
  #content nav .form-input button:hover { background:#2057c6; }
  #content nav .profile img {
    width:38px;height:38px;border-radius:50%;object-fit:cover;
    box-shadow: 0 2px 12px 0 rgba(60,60,80,.10);
    margin-left:14px;
  }
  #content main {
    padding:32px 18px;
    background: var(--blur-bg);
    backdrop-filter: var(--glass);
    border-radius:32px 32px 0 0;
    margin:0 auto;
    box-shadow: var(--shadow);
    max-width:1100px;
    min-height:calc(100vh - 64px);
    display:flex;flex-direction:column;
  }
  .head-title {
    display:flex;align-items:center;justify-content:space-between;margin:0 0 28px 0;
    flex-wrap:wrap;
    gap:18px;
  }
  .head-title .left h1 {
    font-weight:800;font-size:2em;margin:0;color:var(--active);
    letter-spacing:-1px;
  }
  .breadcrumb {
    display:flex;gap:10px;list-style:none;margin:8px 0 0;padding:0;color:#777;font-size:1em;
    font-weight:400;
  }
  .breadcrumb a {color:var(--active);text-decoration:none;}
  .breadcrumb a.active {color:var(--kpi-icon);}
  .breadcrumb i {font-size:1.2em;color:#aab;}
  .table-data {
    margin-bottom:36px;
    background: var(--card-bg);
    border-radius:20px;
    box-shadow: var(--shadow);
    padding:22px;
  }
  table {width:100%;border-collapse:collapse;}
  thead th {
    font-weight:700;font-size:15px;color:#777;padding:10px 8px;border-bottom:1px solid var(--border);text-align:left;
    background:var(--main-bg);
  }
  tbody td {
    padding:10px 8px;border-bottom:1px solid var(--border);
    background:transparent;
    color:#222;
  }
  .btn {
    display:inline-block;
    border:1px solid var(--active);color:#fff;background:var(--active);
    border-radius:999px;padding:8px 16px;font-weight:500;transition:.2s;
    text-decoration:none;
    font-size:1em;
  }
  .btn:hover {background:#2057c6;border-color:#2057c6;}
  @media (max-width: 1100px){
    #content main { max-width:100%; border-radius:0;}
  }
  @media (max-width: 900px){
    #sidebar{width:64px;}
    #content{margin-left:64px;}
    #sidebar .brand span{display:none;}
    #sidebar .side-menu a span.text{display:none;}
    #sidebar .side-menu a {justify-content:center;}
  }
  @media (max-width: 720px){
    #content main {padding:16px;}
    .table-data {padding:10px;}
  }
  @media (max-width: 576px){
    #sidebar {left:-220px;}
    #sidebar.show {left:0;}
    #content {margin-left:0;}
    #content nav {padding:0 8px;}
    #content main {padding:5vw;}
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
    <li><a href="Movies.php"><i class='bx bxs-film'></i><span class="text">Movies</span></a></li>
    <li class="active"><a href="admin_showtimes.php"><i class='bx bxs-calendar-event'></i><span class="text">Showtimes</span></a></li>
    <li><a href="admin_bookings.php"><i class='bx bxs-receipt'></i><span class="text">Bookings</span></a></li>
    <li><a href="admin_users.php"><i class='bx bxs-group'></i><span class="text">Users</span></a></li>
  </ul>
  <ul class="side-menu">
    <li><a href="../logout.php" class="logout"><i class='bx bxs-log-out-circle'></i><span class="text">Logout</span></a></li>
  </ul>
</section>
<!-- CONTENT -->
<section id="content">
  <nav>
    <i class='bx bx-menu sidebar-toggle'></i>
    <a href="Movies.php" class="nav-link">Browse</a>
    <form method="get">
      <div class="form-input">
        <input name="q" placeholder="Search movie title…" value="<?=htmlspecialchars($q)?>">
        <button type="submit"><i class='bx bx-search'></i></button>
      </div>
    </form>
    <a href="#" class="profile" title="<?= htmlspecialchars($adminName) ?>">
      <img src="../image/admin1.png" alt="Admin">
    </a>
  </nav>
  <main>
    <div class="head-title">
      <div class="left">
        <h1>Showtimes</h1>
        <ul class="breadcrumb">
          <li><a href="#">Showtimes</a></li>
          <li><i class='bx bx-chevron-right'></i></li>
          <li><a class="active" href="admin_dashboard.php">Home</a></li>
        </ul>
      </div>
      <a class="btn" href="showtime_manage.php">
        <i class='bx bxs-calendar-plus'></i> Add Showtime
      </a>
    </div>
    <div class="table-data">
      <table>
        <thead>
          <tr>
            <th>Movie</th><th>Hall</th><th>Start</th><th>End</th><th>Price</th><th>Seats</th><th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php while($r=$rows->fetch_assoc()):
            $screen = $r['screen'] ?? null;
            $end    = $r['end_time'] ?? null;
            $price  = isset($r['price']) ? (float)$r['price'] : 0.00;
            $total  = isset($r['seats_total']) ? (int)$r['seats_total'] : null;
            $avail  = array_key_exists('seats_available',$r) ? $r['seats_available'] : null;
          ?>
            <tr>
              <td><strong><?=htmlspecialchars($r['title'])?></strong></td>
              <td><?= htmlspecialchars($screen ?: 'Hall 1') ?></td>
              <td><?= htmlspecialchars($r['start_time']) ?></td>
              <td><?= htmlspecialchars($end ?: '—') ?></td>
              <td>S$ <?= number_format($price,2) ?></td>
              <td>
                <?php
                  if ($total === null && $avail === null) {
                    echo '—';
                  } else {
                    $a = ($avail === null) ? '—' : (int)$avail;
                    $t = ($total === null) ? '—' : (int)$total;
                    echo $a.' / '.$t;
                  }
                ?>
              </td>
              <td><a class="btn" href="showtime_manage.php?id=<?= (int)$r['id'] ?>">Edit / Delete</a></td>
            </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </main>
</section>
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
document.querySelector('#content nav .sidebar-toggle').addEventListener('click', toggleSidebar);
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
</script>
</body>
</html>