<?php
session_start();
require_once __DIR__ . '/../dbconnect.php';
require_once __DIR__ . '/admin_log_check.php';

/* ---------- helpers ---------- */
function hasCol(mysqli $conn, string $table, string $col): bool {
  if (!preg_match('/^[A-Za-z0-9_]+$/', $table.$col)) return false;
  $res = $conn->query("SHOW COLUMNS FROM `$table` LIKE '".$conn->real_escape_string($col)."'");
  return (bool)($res && $res->fetch_assoc());
}

$moviesCount   = (int)($conn->query("SELECT COUNT(*) c FROM movies")->fetch_assoc()['c'] ?? 0);
$showsCount    = (int)($conn->query("SELECT COUNT(*) c FROM showtimes")->fetch_assoc()['c'] ?? 0);
$bookingsCount = (int)($conn->query("SELECT COUNT(*) c FROM bookings")->fetch_assoc()['c'] ?? 0);
$usersCount    = (int)($conn->query("SELECT COUNT(*) c FROM users")->fetch_assoc()['c'] ?? 0);

$bkDateCol = null;
foreach (['created_at','booked_at','booking_date','date_created'] as $cand) {
  if (hasCol($conn,'bookings',$cand)) { $bkDateCol = $cand; break; }
}

$todaySales = 0.00;
if ($bkDateCol) {
  $sql = "SELECT COALESCE(SUM(total_amount),0) s FROM bookings WHERE DATE(`$bkDateCol`) = CURDATE()";
} else {
  $sql = "SELECT COALESCE(SUM(b.total_amount),0) s
          FROM bookings b
          JOIN showtimes s ON s.id=b.showtime_id
          WHERE DATE(s.start_time) = CURDATE()";
}
if ($rs = $conn->query($sql)) $todaySales = (float)($rs->fetch_assoc()['s'] ?? 0);

$recent = [];
if ($bkDateCol) {
  $sqlRecent = "
    SELECT b.id, b.`$bkDateCol` AS created_at, b.status, b.total_amount,
           u.name AS customer, u.email,
           m.title AS movie, s.start_time
    FROM bookings b
    JOIN users u     ON u.id=b.user_id
    JOIN showtimes s ON s.id=b.showtime_id
    JOIN movies m    ON m.id=s.movie_id
    ORDER BY b.`$bkDateCol` DESC
    LIMIT 8";
} else {
  $sqlRecent = "
    SELECT b.id, s.start_time AS created_at, b.status, b.total_amount,
           u.name AS customer, u.email,
           m.title AS movie, s.start_time
    FROM bookings b
    JOIN users u     ON u.id=b.user_id
    JOIN showtimes s ON s.id=b.showtime_id
    JOIN movies m    ON m.id=s.movie_id
    ORDER BY s.start_time DESC
    LIMIT 8";
}
if ($rs = $conn->query($sqlRecent)) {
  while ($row = $rs->fetch_assoc()) $recent[] = $row;
}

$adminName = $_SESSION['user_name'] ?? $_SESSION['username'] ?? "Admin";
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Admin Dashboard · CineVerse</title>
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
    position:fixed;
    left:0;top:0;bottom:0;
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
    /* Center main on desktop */
    display:flex;flex-direction:column;
  }

  .head-title {
    display:flex;align-items:center;justify-content:space-between;margin:0 0 28px 0;
    flex-wrap:wrap;
    gap:18px;
  }
  .head-title .left h1 {
    font-weight:800;font-size:2.1em;margin:0;color:var(--active);
    letter-spacing:-1px;
  }
  .breadcrumb {
    display:flex;gap:10px;list-style:none;margin:8px 0 0;padding:0;color:#777;font-size:1em;
    font-weight:400;
  }
  .breadcrumb a {color:var(--active);text-decoration:none;}
  .breadcrumb a.active {color:var(--kpi-icon);}
  .breadcrumb i {font-size:1.2em;color:#aab;}
  .download-btn {
    display:inline-flex;align-items:center;gap:8px;
    border:1px solid var(--active);padding:9px 16px;
    border-radius:14px;background:var(--active);color:#fff;
    font-weight:500;box-shadow:0 1px 12px 0 rgba(60,60,80,.05);
    cursor:pointer;text-decoration:none;
    transition:background 0.2s;
  }
  .download-btn:hover { background:#2057c6; }

  .box-info {
    display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:20px;
    margin:12px 0 28px 0;padding:0;
  }
  .box-info li {
    list-style:none;
    background:var(--card-bg);
    border:1px solid var(--border);
    border-radius:18px;
    padding:18px;
    display:flex;gap:12px;align-items:center;
    box-shadow:var(--shadow);
    transition:box-shadow 0.2s;
  }
  .box-info li:hover { box-shadow:0 4px 32px 0 rgba(60,60,80,.12);}
  .box-info li i {font-size:32px;color:var(--kpi-icon);}
  .box-info .text h3 {margin:0;font-size:2em;font-weight:800;color:var(--active);}
  .box-info .text p {margin:0;color:#777;font-weight:500;}

  .table-data {
    display:grid;
    grid-template-columns:2.4fr 1.2fr;
    gap:20px;
    margin-bottom:36px;
  }
  .table-data .order, .table-data .todo {
    background:var(--card-bg);
    border:1px solid var(--border);
    border-radius:18px;
    padding:18px;
    box-shadow:var(--shadow);
    min-width:0;
    transition:box-shadow 0.2s;
  }
  .table-data .order:hover, .table-data .todo:hover { box-shadow:0 4px 24px 0 rgba(60,60,80,.10); }
  .table-data .head {
    display:flex;align-items:center;justify-content:space-between;
    margin-bottom:10px;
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
  .status {
    padding:4px 11px;border-radius:999px;font-size:13px;border:1px solid #ddd;
    font-weight:600;
    display:inline-block;
    box-shadow:0 1px 4px 0 rgba(60,60,80,.06);
  }
  .status.completed{background:#e0f7ea;color:#29be7f;border-color:#b6edce;}
  .status.cancelled{background:#ffeaea;color:#c70000;border-color:#ffd4d4;}
  .status.pending{background:#fffbe4;color:#e6b300;border-color:#ffe6a6;}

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
    .table-data{grid-template-columns:1fr;}
    #content main {padding:16px;}
    .box-info {gap:12px;}
    .table-data {gap:12px;}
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
    <li class="active"><a href="admin_dashboard.php"><i class='bx bxs-dashboard'></i><span class="text">Dashboard</span></a></li>
    <li><a href="Movies.php"><i class='bx bxs-film'></i><span class="text">Movies</span></a></li>
    <li><a href="admin_showtimes.php"><i class='bx bxs-calendar-event'></i><span class="text">Showtimes</span></a></li>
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
        <h1>Dashboard</h1>
        <ul class="breadcrumb">
          <li><a href="#">Dashboard</a></li>
          <li><i class='bx bx-chevron-right'></i></li>
          <li><a class="active" href="admin_dashboard.php">Home</a></li>
        </ul>
      </div>
      <a href="#" class="download-btn" onclick="window.print();return false;">
        <i class='bx bxs-cloud-download'></i><span class="text">Download</span>
      </a>
    </div>

    <!-- KPI cards -->
    <ul class="box-info">
      <li><i class='bx bxs-film'></i><span class="text"><h3><?=number_format($moviesCount)?></h3><p>Movies</p></span></li>
      <li><i class='bx bxs-calendar-event'></i><span class="text"><h3><?=number_format($showsCount)?></h3><p>Showtimes</p></span></li>
      <li><i class='bx bxs-receipt'></i><span class="text"><h3><?=number_format($bookingsCount)?></h3><p>Bookings</p></span></li>
      <li><i class='bx bxs-group'></i><span class="text"><h3><?=number_format($usersCount)?></h3><p>Users</p></span></li>
      <li><i class='bx bxs-dollar-circle'></i><span class="text"><h3>S$ <?=number_format($todaySales,2)?></h3><p>Today’s Sales</p></span></li>
    </ul>

    <div class="table-data">
      <!-- Recent bookings -->
      <div class="order">
        <div class="head">
          <h3>Recent Bookings</h3>
          <div><i class='bx bx-search'></i><i class='bx bx-filter'></i></div>
        </div>
        <table>
          <thead><tr><th>User</th><th>Date</th><th>Movie</th><th>Status</th><th>Total</th></tr></thead>
          <tbody>
          <?php if (!$recent): ?>
            <tr><td colspan="5" style="color:#999;">No recent bookings.</td></tr>
          <?php else: foreach($recent as $r):
              $cls = ($r['status']==='confirmed')?'completed':(($r['status']==='cancelled')?'cancelled':'pending'); ?>
            <tr>
              <td>
                <div style="display:flex;align-items:center;gap:8px">
                  <img src="../image/admin1.png" alt="" style="width:28px;height:28px;border-radius:50%">
                  <div>
                    <div><?= htmlspecialchars($r['customer']) ?></div>
                    <div style="font-size:12px;color:#777"><?= htmlspecialchars($r['email']) ?></div>
                  </div>
                </div>
              </td>
              <td><?= htmlspecialchars(date('d-m-Y H:i', strtotime($r['created_at']))) ?></td>
              <td><?= htmlspecialchars($r['movie']) ?></td>
              <td><span class="status <?= $cls ?>"><?= ucfirst($r['status']) ?></span></td>
              <td>S$ <?= number_format((float)$r['total_amount'],2) ?></td>
            </tr>
          <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>

      <!-- Quick notes (static) -->
      <div class="todo">
        <div class="head"><h3>Quick Notes</h3><i class='bx bx-dots-vertical-rounded'></i></div>
        <ul class="list-unstyled" style="margin:0;padding-left:0">
          <li class="mb-2"><span class="status completed">✓</span> Verify poster uploads</li>
          <li class="mb-2"><span class="status pending">•</span> Confirm weekend showtimes</li>
          <li class="mb-2"><span class="status cancelled">!</span> Review refunds</li>
        </ul>
      </div>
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
</script>
</body>
</html>