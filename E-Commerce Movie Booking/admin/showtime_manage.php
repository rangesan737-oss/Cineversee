<?php
session_start();
require_once __DIR__.'/../dbconnect.php';
require_once __DIR__.'/admin_log_check.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$err=""; $ok="";
$movies = [];
$mres = $conn->query("SELECT id,title FROM movies ORDER BY title");
while($mres && $row=$mres->fetch_assoc()){ $movies[]=$row; }

$show = ["movie_id"=>"","screen"=>"Hall 1","start_time"=>"","end_time"=>"","price"=>"12.00","seats_total"=>100,"seats_available"=>100];
if ($id) {
  $st=$conn->prepare("SELECT * FROM showtimes WHERE id=?");
  $st->bind_param("i",$id); $st->execute();
  if ($tmp=$st->get_result()->fetch_assoc()) $show=$tmp; else $id=0;
}

if ($_SERVER['REQUEST_METHOD']==='POST') {
  if (isset($_POST['delete']) && $id) {
    $st=$conn->prepare("DELETE FROM showtimes WHERE id=?");
    $st->bind_param("i",$id);
    if ($st->execute()) { header("Location: admin_showtimes.php?msg=deleted"); exit; } else $err="Delete failed.";
  } else {
    $movie_id=(int)($_POST['movie_id']??0);
    $screen=trim($_POST['screen']??'Hall 1');
    $start=$_POST['start_time']??'';
    $end  =$_POST['end_time']??'';
    $price=(float)($_POST['price']??0);
    $total=(int)($_POST['seats_total']??0);
    $avail=(int)($_POST['seats_available']??0);
    if(!$movie_id || !$start || !$end) $err="Movie and Start/End required.";
    if(!$err){
      if($id){
        $st=$conn->prepare("UPDATE showtimes SET movie_id=?,screen=?,start_time=?,end_time=?,price=?,seats_total=?,seats_available=? WHERE id=?");
        $st->bind_param("isssdiii",$movie_id,$screen,$start,$end,$price,$total,$avail,$id);
        $ok=$st->execute()?"Updated.":"Update failed.";
      } else {
        $st=$conn->prepare("INSERT INTO showtimes (movie_id,screen,start_time,end_time,price,seats_total,seats_available,created_at) VALUES (?,?,?,?,?,?,?,NOW())");
        $st->bind_param("isssdii",$movie_id,$screen,$start,$end,$price,$total,$avail);
        if($st->execute()){ header("Location: admin_showtimes.php?msg=added"); exit; } else $err="Insert failed.";
      }
    }
    if($id){ $st=$conn->prepare("SELECT * FROM showtimes WHERE id=?"); $st->bind_param("i",$id); $st->execute(); $show=$st->get_result()->fetch_assoc() ?: $show; }
    else { $show = ["movie_id"=>$movie_id,"screen"=>$screen,"start_time"=>$start,"end_time"=>$end,"price"=>$price,"seats_total"=>$total,"seats_available"=>$avail]; }
  }
}
$adminName = $_SESSION['user_name'] ?? $_SESSION['username'] ?? "Admin";
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title><?= $id?'Edit':'Add' ?> Showtime · CineVerse Admin</title>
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
    <li class="active"><a href="admin_showtimes.php"><i class='bx bxs-calendar-event'></i><span class="text">Showtimes</span></a></li>
  </ul>
  <ul class="side-menu"><li><a class="logout" href="../logout.php"><i class='bx bxs-log-out-circle'></i><span class="text">Logout</span></a></li></ul>
</section>

<section id="content">
  <nav><i class='bx bx-menu sidebar-toggle'></i><h3 style="margin:0"><?= $id?'Edit':'Add' ?> Showtime</h3>
    <a href="#" class="profile" title="<?= htmlspecialchars($adminName) ?>">
      <img src="../image/admin1.png" alt="Admin">
    </a>
  </nav>
  <main>
    <?php if($err): ?><div class="flash-error"><?=$err?></div><?php endif; ?>
    <?php if($ok):  ?><div class="flash-ok"><?=$ok?></div><?php endif; ?>
    <form method="post">
      <div class="grid">
        <div>
          <label>Movie</label>
          <select name="movie_id" required>
            <option value="">-- choose --</option>
            <?php foreach($movies as $m): ?>
              <option value="<?= (int)$m['id'] ?>" <?= ((int)$m['id']===(int)($show['movie_id']??0))?'selected':''; ?>>
                <?= htmlspecialchars($m['title']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div><label>Hall</label><input name="screen" value="<?= htmlspecialchars($show['screen']) ?>"></div>
        <div><label>Start</label><input type="datetime-local" name="start_time" value="<?= htmlspecialchars(str_replace(' ','T',$show['start_time'])) ?>"></div>
        <div><label>End</label><input type="datetime-local" name="end_time" value="<?= htmlspecialchars(str_replace(' ','T',$show['end_time'])) ?>"></div>
        <div><label>Ticket Price (S$)</label><input type="number" step="0.01" min="0" name="price" value="<?= htmlspecialchars($show['price']) ?>"></div>
        <div><label>Total Seats</label><input type="number" min="1" name="seats_total" value="<?= (int)$show['seats_total'] ?>"></div>
        <div><label>Seats Available</label><input type="number" min="0" name="seats_available" value="<?= (int)$show['seats_available'] ?>"></div>
      </div>
      <div class="row">
        <button class="btn" type="submit">Save</button>
        <a class="btn" href="admin_showtimes.php">Back</a>
        <?php if($id): ?><button class="btn danger" name="delete" value="1" onclick="return confirm('Delete this showtime?')">Delete</button><?php endif; ?>
      </div>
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