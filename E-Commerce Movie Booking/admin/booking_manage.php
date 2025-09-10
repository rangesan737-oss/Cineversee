<?php
session_start();
require_once __DIR__ . '/../dbconnect.php';
require_once __DIR__ . '/admin_log_check.php';

function hasCol(mysqli $conn, string $table, string $col): bool {
  if (!preg_match('/^[A-Za-z0-9_]+$/', $table.$col)) return false;
  $res = $conn->query("SHOW COLUMNS FROM `$table` LIKE '".$conn->real_escape_string($col)."'");
  return (bool)($res && $res->fetch_assoc());
}

$hasSeatsTotal = hasCol($conn, 'showtimes', 'seats_total');
$hasSeatsAvail = hasCol($conn, 'showtimes', 'seats_available');
$canAdjustSeats = $hasSeatsTotal && $hasSeatsAvail;

$id = (int)($_GET['id'] ?? 0);
$err = ""; $ok = ""; $bk = null;

$sql = "SELECT b.*, u.name customer, u.email, s.start_time"
     . (hasCol($conn,'showtimes','end_time') ? ", s.end_time" : ", NULL AS end_time")
     . ", s.id AS st_id, m.title
        FROM bookings b
        JOIN users u ON u.id=b.user_id
        JOIN showtimes s ON s.id=b.showtime_id
        JOIN movies m ON m.id=s.movie_id
        WHERE b.id=?";
$st = $conn->prepare($sql); 
$st->bind_param("i",$id); 
$st->execute();
$bk = $st->get_result()->fetch_assoc();

if (!$bk) { echo "<!doctype html><meta charset='utf-8'><p style='padding:20px'>Booking not found.</p>"; exit; }

function seatCount(array $bk): int {
  if (isset($bk['seats']) && is_numeric($bk['seats'])) return (int)$bk['seats'];
  if (!empty($bk['seat_numbers'])) {
    $parts = array_filter(array_map('trim', explode(',', $bk['seat_numbers'])));
    return max(1, count($parts));
  }
  return 1;
}

function adjustInventory(mysqli $conn, int $showtimeId, int $delta): bool {
  $sql = "UPDATE showtimes 
          SET seats_available = LEAST(seats_total, GREATEST(0, seats_available + ?))
          WHERE id = ?";
  $st = $conn->prepare($sql);
  $st->bind_param("ii", $delta, $showtimeId);
  return $st->execute();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $allowed = ['confirmed','cancelled','refunded'];
  $newStatus = in_array(($_POST['status'] ?? $bk['status']), $allowed, true) ? $_POST['status'] : $bk['status'];

  $oldStatus = $bk['status'];
  $sc = seatCount($bk);
  $showtimeId = (int)$bk['st_id'];

  if (isset($_POST['delete'])) {
    $conn->begin_transaction();
    try {
      if ($canAdjustSeats && $oldStatus === 'confirmed') {
        if (!adjustInventory($conn, $showtimeId, +$sc)) { throw new Exception('inv'); }
      }
      $st = $conn->prepare("DELETE FROM bookings WHERE id=?");
      $st->bind_param("i", $id);
      if (!$st->execute()) throw new Exception('del');
      $conn->commit();
      header("Location: admin_bookings.php?msg=deleted"); exit;
    } catch(Exception $e) {
      $conn->rollback();
      $err = "Delete failed. Please try again.";
    }
  } else {
    if ($newStatus !== $oldStatus && $canAdjustSeats) {
      $delta = 0;
      if ($oldStatus === 'confirmed' && ($newStatus === 'cancelled' || $newStatus === 'refunded')) $delta = +$sc;
      if (($oldStatus === 'cancelled' || $oldStatus === 'refunded') && $newStatus === 'confirmed') $delta = -$sc;

      $conn->begin_transaction();
      try {
        if ($delta !== 0 && !adjustInventory($conn, $showtimeId, $delta)) { throw new Exception('inv'); }
        $st = $conn->prepare("UPDATE bookings SET status=? WHERE id=?");
        $st->bind_param("si", $newStatus, $id);
        if (!$st->execute()) { throw new Exception('upd'); }
        $conn->commit();
        $ok = "Updated.";
      } catch(Exception $e) {
        $conn->rollback();
        $err = "Update failed.";
      }
    } else {
      $st = $conn->prepare("UPDATE bookings SET status=? WHERE id=?");
      $st->bind_param("si",$newStatus,$id);
      $ok = $st->execute() ? "Updated." : "Update failed.";
    }
    $bk['status'] = $newStatus;
  }
}
$adminName = $_SESSION['user_name'] ?? $_SESSION['username'] ?? "Admin";
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Booking #<?= (int)$bk['id'] ?> · CineVerse Admin</title>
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
    max-width:800px;
    min-height:calc(100vh - 64px);
    display:flex;flex-direction:column;
  }
  .head-title {
    display:flex;align-items:center;justify-content:space-between;margin:0 0 28px 0;
    flex-wrap:wrap;
    gap:18px;
  }
  .flash-error{color:#ff6b6b;margin:10px 0}
  .flash-ok{color:#66d9a3;margin:10px 0}
  .grid{display:grid;grid-template-columns:1fr 1fr;gap:14px}
  label{color:#9aa4af;font-size:13px;margin-bottom:6px;display:block}
  input,select{background:#fff;color:#222;border:1px solid #e5e7eb;border-radius:10px;padding:10px;width:100%}
  .row{display:flex;gap:10px;flex-wrap:wrap;margin-top:14px}
  .btn{border:1px solid var(--active);background:var(--active);color:#fff;border-radius:999px;padding:10px 16px;display:inline-block}
  .btn.danger{border-color:#ff6b6b;background:#ff6b6b;}
  .btn:hover{background:#2057c6;border-color:#2057c6;}
  @media (max-width: 900px){
    #sidebar{width:64px;}
    #content{margin-left:64px;}
    #sidebar .brand span{display:none;}
    #sidebar .side-menu a span.text{display:none;}
    #sidebar .side-menu a {justify-content:center;}
  }
</style>
</head>
<body>
<section id="sidebar">
  <a class="brand" href="../main.php" title="CineVerse">
    <img src="../image/logo.png" alt="logo"><span>CINEVERSE</span>
  </a>
  <ul class="side-menu top">
    <li><a href="admin_dashboard.php"><i class='bx bxs-dashboard'></i><span class="text">Dashboard</span></a></li>
    <li><a href="admin_bookings.php"><i class='bx bxs-receipt'></i><span class="text">Bookings</span></a></li>
  </ul>
  <ul class="side-menu"><li><a class="logout" href="../logout.php"><i class='bx bxs-log-out-circle'></i><span class="text">Logout</span></a></li></ul>
</section>

<section id="content">
  <nav><i class='bx bx-menu sidebar-toggle'></i><h3 style="margin:0">Booking #<?= (int)$bk['id'] ?></h3>
    <a href="#" class="profile" title="<?= htmlspecialchars($adminName) ?>">
      <img src="../image/admin1.png" alt="Admin">
    </a>
  </nav>
  <main>
    <?php if($err): ?><div class="flash-error"><?=$err?></div><?php endif; ?>
    <?php if($ok):  ?><div class="flash-ok"><?=$ok?></div><?php endif; ?>
    <div class="grid" style="margin-bottom:10px">
      <div><label>Customer</label><input value="<?= htmlspecialchars($bk['customer']) ?>" readonly></div>
      <div><label>Email</label><input value="<?= htmlspecialchars($bk['email']) ?>" readonly></div>
      <div><label>Movie</label><input value="<?= htmlspecialchars($bk['title']) ?>" readonly></div>
      <div><label>Showtime</label><input value="<?= htmlspecialchars($bk['start_time']) ?>" readonly></div>
      <div><label>Seats</label><input value="<?= htmlspecialchars($bk['seats'] ?? $bk['seat_numbers'] ?? '') ?>" readonly></div>
      <div><label>Total</label><input value="S$ <?= number_format((float)$bk['total_amount'],2) ?>" readonly></div>
    </div>
    <form method="post" class="row">
      <select name="status">
        <?php foreach(['confirmed','cancelled','refunded'] as $s): ?>
          <option value="<?= $s ?>" <?= $bk['status']===$s?'selected':''; ?>><?= ucfirst($s) ?></option>
        <?php endforeach; ?>
      </select>
      <button class="btn" type="submit">Save</button>
      <a class="btn" href="admin_bookings.php">Back</a>
      <button class="btn danger" name="delete" value="1" onclick="return confirm('Delete booking?')">Delete</button>
    </form>
  </main>
</section>
<script>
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