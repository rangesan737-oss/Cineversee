<?php
// theater.php — browse showtimes by theater (screen) with filters
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../dbconnect.php';

// ---- Navbar/session bits ----
$user        = $_SESSION['user'] ?? null;
$profile_img = $user && !empty($user['profile_img']) ? $user['profile_img'] : '../image/KBZ.png';
$username    = $user ? htmlspecialchars($user['username'] ?: ($user['email'] ?? 'Guest')) : 'Guest';
$cart_count  = isset($_SESSION['cart']) ? count($_SESSION['cart']) : 0;

// ---- Filters ----
$screenFilter = trim($_GET['screen'] ?? '');
$dateFilter   = trim($_GET['date'] ?? '');   // yyyy-mm-dd
// Optional quick range: today / next3 / weekend
$quick = trim($_GET['range'] ?? '');

// Normalize quick ranges to dateFilter if provided
$today = new DateTime('today');
if ($quick === 'today') {
  $dateFilter = $today->format('Y-m-d');
} elseif ($quick === 'next3') {
  // handled as a range in SQL below
} elseif ($quick === 'weekend') {
  // find next Saturday..Sunday
  $dow = (int)$today->format('N'); // 1..7
  $sat = clone $today; $sat->modify(($dow<=6 ? (6-$dow) : 0).' day');
  $sun = clone $sat;   $sun->modify('+1 day');
  // We'll pass both to SQL below
}

// ---- Distinct screens (for filter dropdown) ----
$screens = [];
$res = $conn->query("SELECT DISTINCT screen FROM showtimes ORDER BY screen ASC");
while ($r = $res->fetch_assoc()) {
  if (!empty($r['screen'])) $screens[] = $r['screen'];
}

// ---- Build query for showtimes joined to movies ----
// Only show active movies (movies.is_active = 1) and upcoming or same-day past showtimes (you may relax this)
$clauses = ["m.is_active = 1"];
$types   = "";
$args    = [];

// screen filter
if ($screenFilter !== '') {
  $clauses[] = "s.screen = ?";
  $types    .= "s";
  $args[]    = $screenFilter;
}

// date filter OR quick ranges
$rangeSql = "";
if ($dateFilter !== '') {
  // show showtimes on that day (00:00..23:59)
  $clauses[] = "DATE(s.start_time) = ?";
  $types    .= "s";
  $args[]    = $dateFilter;
} elseif ($quick === 'next3') {
  // next 3 days including today
  $start = $today->format('Y-m-d 00:00:00');
  $end   = (clone $today)->modify('+2 day')->format('Y-m-d 23:59:59');
  $clauses[] = "s.start_time BETWEEN ? AND ?";
  $types    .= "ss";
  $args[]    = $start; $args[] = $end;
} elseif ($quick === 'weekend') {
  // next Saturday..Sunday
  $dow = (int)$today->format('N');
  $sat = clone $today; $sat->modify(($dow<=6 ? (6-$dow) : 0).' day');
  $sun = clone $sat;   $sun->modify('+1 day');
  $clauses[] = "(DATE(s.start_time) BETWEEN ? AND ?)";
  $types    .= "ss";
  $args[]    = $sat->format('Y-m-d'); $args[] = $sun->format('Y-m-d');
} else {
  // default: upcoming from today 00:00
  $clauses[] = "s.start_time >= ?";
  $types    .= "s";
  $args[]    = $today->format('Y-m-d 00:00:00');
}

$whereSql = $clauses ? ("WHERE ".implode(" AND ", $clauses)) : "";

// Fetch rows
$sql = "
  SELECT
    s.id            AS showtime_id,
    s.screen,
    s.start_time,
    s.end_time,
    s.price,
    s.seats_total,
    s.seats_available,
    m.id            AS movie_id,
    m.title,
    m.description,
    m.imagePath     AS poster
  FROM showtimes s
  JOIN movies m ON m.id = s.movie_id
  $whereSql
  ORDER BY s.screen ASC, s.start_time ASC
";
$stmt = $conn->prepare($sql);
if ($types !== "") { $stmt->bind_param($types, ...$args); }
$stmt->execute();
$result = $stmt->get_result();

$byScreen = [];
while ($row = $result->fetch_assoc()) {
  $byScreen[$row['screen']][] = $row;
}
$stmt->close();

function dtLabel($dt) {
  try { return (new DateTime($dt))->format('M d, Y g:i A'); } catch(Exception $e) { return htmlspecialchars($dt); }
}
function shortTime($dt) {
  try { return (new DateTime($dt))->format('g:i A'); } catch(Exception $e) { return htmlspecialchars($dt); }
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Theaters & Showtimes | CineVerse</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@700&family=Quicksand:wght@500;700&display=swap" rel="stylesheet">
<style>
:root{--primary:#e50914;--accent:#ffe81f;--bg:#0a0a13;--surface:#19192a;--surface2:#22223b;--text:#f6f6f6;--muted:#b0b0b0}
html,body{margin:0;background:var(--bg);color:var(--text);font-family:'Quicksand','Montserrat',Arial}
.navbar{background:#161622;display:flex;align-items:center;justify-content:space-between;padding:0 40px;min-height:66px}
.nav-links a{color:#b0b0b0;text-decoration:none;font-weight:700;padding:7px 16px;border-radius:7px}
.nav-links a.active,.nav-links a:hover{background:#e50914;color:#fff}
.cart-btn{display:flex;align-items:center;gap:5px;background:#e50914;color:#fff;border-radius:10px;padding:7px 16px;text-decoration:none}
.cart-count-badge{margin-left:6px;background:#ffe81f;color:#19192a;border-radius:10px;padding:1px 8px;font-weight:900}
.wrap{max-width:1100px;margin:24px auto;padding:0 16px}
.filters{display:grid;grid-template-columns:1fr 1fr 1fr auto;gap:10px;background:#19192a;padding:12px;border-radius:12px}
.filters input,.filters select{border-radius:8px;border:1px solid #333;background:#222;color:#fff;padding:8px}
.screen-block{background:#22223b;border-radius:14px;margin-top:16px;padding:14px}
.screen-title{font-family:'Montserrat';font-weight:900;color:#ffe81f;margin:0 0 10px}
.row{display:grid;grid-template-columns:120px 1fr 140px 110px auto;gap:10px;align-items:center;background:#19192a;border-radius:10px;padding:10px;margin-top:10px}
.row img{width:110px;height:150px;object-fit:cover;border-radius:8px;background:#111}
.movie-title{font-weight:900}
.meta{color:#ddd;font-size:.95rem}
.badge{padding:4px 8px;border-radius:999px;font-weight:800;background:#2a2a3c}
.btn{display:inline-block;background:linear-gradient(90deg,#e50914 60%,#ffe81f 100%);color:#19192a;padding:9px 12px;border-radius:8px;text-decoration:none;font-weight:900;text-align:center}
@media (max-width:900px){.row{grid-template-columns:100px 1fr;grid-auto-rows:auto}.meta,.badge{margin-top:6px}}
</style>
</head>
<body>
<nav class="navbar">
  <a class="logo" href="index.php"><img src="../image/logo.png" style="height:50px" alt=""></a>
  <div class="nav-links">
    <a href="movies.php">Movies</a>
    <a href="history.php">History</a>
    <a href="theater.php" class="active">Theaters</a>
    <a href="about.php">About</a>
  </div>
  <a class="cart-btn" href="cart.php"><span>🛒</span> Cart <span class="cart-count-badge" id="cartCountNav"><?php echo (int)$cart_count; ?></span></a>
</nav>

<div class="wrap">
  <h1 style="color:#ffe81f;font-family:'Montserrat'">Browse by Theater</h1>

  <form class="filters" method="get" action="theater.php">
    <select name="screen">
      <option value="">All Screens</option>
      <?php foreach ($screens as $sc): ?>
        <option value="<?php echo htmlspecialchars($sc); ?>" <?php echo $screenFilter===$sc?'selected':''; ?>>
          <?php echo htmlspecialchars($sc); ?>
        </option>
      <?php endforeach; ?>
    </select>

    <input type="date" name="date" value="<?php echo htmlspecialchars($dateFilter); ?>">

    <select name="range">
      <option value="">Custom</option>
      <option value="today"  <?php echo $quick==='today'?'selected':''; ?>>Today</option>
      <option value="next3"  <?php echo $quick==='next3'?'selected':''; ?>>Next 3 days</option>
      <option value="weekend"<?php echo $quick==='weekend'?'selected':''; ?>>This Weekend</option>
    </select>

    <button class="btn" type="submit">Apply</button>
  </form>

  <?php if (!$byScreen): ?>
    <div style="background:#19192a;padding:16px;border-radius:12px;margin-top:14px;color:#b0b0b0">
      No showtimes match these filters.
    </div>
  <?php else: ?>
    <?php foreach ($byScreen as $screen => $rows): ?>
      <section class="screen-block">
        <h2 class="screen-title"><?php echo htmlspecialchars($screen ?: 'Hall'); ?></h2>

        <?php foreach ($rows as $r): ?>
          <div class="row">
            <img src="<?php echo htmlspecialchars($r['poster'] ?: '../image/default-poster.jpg'); ?>" alt="">
            <div>
              <div class="movie-title"><?php echo htmlspecialchars($r['title']); ?></div>
              <div class="meta">
                <?php echo dtLabel($r['start_time']); ?> — <?php echo shortTime($r['end_time']); ?>
              </div>
              <div class="meta" style="margin-top:4px">
                <?php echo htmlspecialchars($r['description'] ?? ''); ?>
              </div>
            </div>
            <div>
              <span class="badge">Price: <?php echo number_format((float)$r['price'], 2); ?></span>
            </div>
            <div>
              <span class="badge">Seats: <?php echo (int)$r['seats_available']; ?>/<?php echo (int)$r['seats_total']; ?></span>
            </div>
            <div>
              <a class="btn" href="booking.php?movie_id=<?php echo (int)$r['movie_id']; ?>&showtime_id=<?php echo (int)$r['showtime_id']; ?>">
                Book
              </a>
            </div>
          </div>
        <?php endforeach; ?>
      </section>
    <?php endforeach; ?>
  <?php endif; ?>
</div>

<footer style="background:#161622;color:#888;padding:18px;text-align:center;margin-top:24px">
  &copy; <?php echo date('Y'); ?> CineVerse.
</footer>

<script>
// keep the Cart badge live everywhere
async function refreshCartBadge(){
  try {
    const r = await fetch('cart_count.php', {cache:'no-store'});
    const j = await r.json();
    const el = document.getElementById('cartCountNav');
    if (el) el.textContent = (j.count || 0);
  } catch(e) {}
}
document.addEventListener('DOMContentLoaded', refreshCartBadge);
</script>
</body>
</html>
