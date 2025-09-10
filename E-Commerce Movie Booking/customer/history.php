<?php
// history.php

// ---- Start session BEFORE using $_SESSION ----
if (session_status() === PHP_SESSION_NONE) session_start();

// Normalize legacy keys into $_SESSION['user'] (if needed)
if (!isset($_SESSION['user']) && (isset($_SESSION['user_id']) || isset($_SESSION['email']) || isset($_SESSION['username']) || isset($_SESSION['user_name']))) {
    $_SESSION['user'] = [
        'id'          => isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0,
        'username'    => $_SESSION['user_name'] ?? ($_SESSION['username'] ?? ''),
        'email'       => $_SESSION['email'] ?? '',
        'profile_img' => $_SESSION['profile_img'] ?? '',
        'role'        => $_SESSION['role'] ?? 'customer',
    ];
}

// Require login
if (empty($_SESSION['user']['id'])) {
    header('Location: ../login.php');
    exit;
}

require_once '../dbconnect.php';

$userId = (int)$_SESSION['user']['id'];
$user   = $_SESSION['user'];

// ---------- Filters (GET) ----------
$q        = isset($_GET['q']) ? trim($_GET['q']) : '';
$status   = isset($_GET['status']) ? trim($_GET['status']) : '';
$fromDate = isset($_GET['from']) ? trim($_GET['from']) : '';
$toDate   = isset($_GET['to']) ? trim($_GET['to']) : '';

// Validate status against allowed enum (confirmed, cancelled, refunded, pending)
$allowedStatuses = ['confirmed','cancelled','refunded','pending'];
if ($status && !in_array($status, $allowedStatuses, true)) $status = '';

// Build WHERE safely
$where = ["b.user_id = ?"];
$types = "i";
$args  = [$userId];

if ($q !== '') {
    // match bookings.movie_title OR movies.title (if available)
    $where[] = "(b.movie_title LIKE CONCAT('%', ?, '%') OR m.title LIKE CONCAT('%', ?, '%'))";
    $types  .= "ss";
    $args[]  = $q;
    $args[]  = $q;
}
if ($status !== '') {
    $where[] = "b.status = ?";
    $types  .= "s";
    $args[]  = $status;
}
// Date range filters on booking time (b.created_at)
if ($fromDate !== '') {
    $where[] = "DATE(b.created_at) >= ?";
    $types  .= "s";
    $args[]  = $fromDate;
}
if ($toDate !== '') {
    $where[] = "DATE(b.created_at) <= ?";
    $types  .= "s";
    $args[]  = $toDate;
}

$whereSql = implode(' AND ', $where);

// ---------- Query ----------
// Prefer normalized seats from booking_items (GROUP_CONCAT), fallback to bookings.seat_numbers.
// Join showtimes for screen/start_time and movies for poster/title.
$sql = "
SELECT
    b.id,
    b.movie_id,
    b.movie_title AS movie_title_from_booking,
    b.showtime_id,
    b.showtime_text,
    b.seat_numbers,
    b.seats,
    b.total_amount,
    b.pay_method,
    b.status,
    b.created_at,
    b.confirmation_code,
    agg.seat_list,                  -- normalized seats from booking_items
    s.start_time,
    s.screen,
    m.title AS movie_title_db,
    m.imagePath AS poster_path
FROM bookings b
LEFT JOIN (
    SELECT booking_id, GROUP_CONCAT(seat_label ORDER BY seat_label SEPARATOR ', ') AS seat_list
    FROM booking_items
    GROUP BY booking_id
) agg ON agg.booking_id = b.id
LEFT JOIN showtimes s ON s.id = b.showtime_id
LEFT JOIN movies m ON m.id = COALESCE(b.movie_id, s.movie_id, b.movie_id)
WHERE $whereSql
ORDER BY b.created_at DESC, b.id DESC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$args);
$stmt->execute();
$res = $stmt->get_result();

$rows = [];
while ($r = $res->fetch_assoc()) {
    // title selection
    $title = $r['movie_title_from_booking'] ?: ($r['movie_title_db'] ?: 'Untitled Movie');

    // seats: prefer normalized booking_items
    $seatStr = trim($r['seat_list'] ?: $r['seat_numbers'] ?: '');
    $seatArr = array_filter(array_map('trim', explode(',', $seatStr)));
    $seatStr = $seatArr ? implode(', ', $seatArr) : '—';

    // showtime label: prefer text saved on booking; else use showtimes.start_time
    $showtimeText = $r['showtime_text'];
    if (!$showtimeText && !empty($r['start_time'])) {
        $dt = new DateTime($r['start_time']);
        $showtimeText = $dt->format('M d, Y g:i A');
    }
    if (!$showtimeText) $showtimeText = '—';

    $rows[] = [
        'id'         => (int)$r['id'],
        'title'      => $title,
        'poster'     => $r['poster_path'],
        'showtime'   => $showtimeText,
        'screen'     => $r['screen'] ?: '—',
        'seats'      => $seatStr,
        'qty'        => (int)($r['seats'] ?: count($seatArr)),
        'amount'     => (int)$r['total_amount'],
        'pay_method' => $r['pay_method'] ?: '—',
        'status'     => $r['status'],
        'created_at' => (new DateTime($r['created_at']))->format('M d, Y H:i'),
        'code'       => $r['confirmation_code'] ?: '',
    ];
}
$stmt->close();

// Header info for navbar
$profile_img = !empty($user['profile_img']) ? $user['profile_img'] : '../image/KBZ.png';
$username    = htmlspecialchars($user['username'] ?: ($user['email'] ?? 'Guest'));
$emailSafe   = htmlspecialchars($user['email'] ?? '');
$cart_count  = isset($_SESSION['cart']) ? count($_SESSION['cart']) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Your Booking History | CineVerse</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@700&family=Quicksand:wght@500;700&display=swap" rel="stylesheet">
<style>
    :root{
        --primary:#e50914; --primary-dark:#b0060f; --accent:#ffe81f; --bg:#0a0a13;
        --surface:#19192a; --surface2:#22223b; --text:#f6f6f6; --muted:#b0b0b0;
        --shadow:0 6px 32px rgba(34,34,61,.14); --radius:18px; --radius2:12px;
    }
    html,body{margin:0;background:var(--bg);color:var(--text);font-family:'Quicksand','Montserrat',Arial,sans-serif;min-height:100%;}
    body{display:flex;flex-direction:column;min-height:100vh;}
    /* Navbar (same style as index/booking) */
    .navbar{background:rgba(22,22,34,.98);box-shadow:var(--shadow);display:flex;align-items:center;justify-content:space-between;padding:0 40px;position:sticky;top:0;z-index:10;min-height:66px;}
    .navbar .logo{display:flex;align-items:center;gap:16px;text-decoration:none;}
    .navbar .logo img{height:140px;max-width:220px;object-fit:contain;margin-right:3px;margin-top:-25px;margin-bottom:-25px;transition:height .2s;}
    @media (max-width:900px){ .navbar .logo img{height:70px;max-width:110px;margin-top:-14px;margin-bottom:-14px;} }
    @media (max-width:600px){ .navbar .logo img{height:38px;max-width:80px;margin-top:-6px;margin-bottom:-6px;} }
    .nav-links{display:flex;align-items:center;gap:24px;}
    .nav-links a{text-decoration:none;color:var(--muted);font-weight:700;font-size:1rem;padding:7px 16px;border-radius:7px;transition:background .15s,color .15s;}
    .nav-links a.active,.nav-links a:hover{background:var(--primary);color:#fff;}
    .nav-actions{display:flex;align-items:center;gap:14px;}
    .cart-btn{display:flex;align-items:center;gap:5px;background:var(--primary);color:#fff;border:none;border-radius:10px;padding:7px 16px;font-size:1rem;font-weight:700;cursor:pointer;box-shadow:0 2px 8px #e5091422;transition:background .15s,transform .15s;text-decoration:none;}
    .cart-btn:hover,.cart-btn:focus{background:var(--primary-dark);transform:scale(1.05);}
    .cart-count-badge{margin-left:6px;background:#ffe81f;color:#19192a;border-radius:10px;font-weight:900;padding:1px 8px;}
    .profile-dropdown{position:relative;display:inline-block;}
    .profile-btn{display:flex;align-items:center;gap:10px;background:none;border:none;cursor:pointer;color:var(--text);padding:0;font-size:1rem;}
    .profile-img{width:36px;height:36px;border-radius:50%;object-fit:cover;border:2px solid var(--accent);background:#19192a;}
    .profile-arrow{font-size:1.08rem;margin-left:2px;transition:transform .2s;}
    .profile-dropdown.open .profile-arrow{transform:rotate(180deg);}
    .dropdown-content{display:none;position:absolute;right:0;top:48px;background:#19192a;min-width:220px;box-shadow:0 8px 32px #0007;border-radius:10px;z-index:99;padding:18px 22px 16px;border:1px solid #232336;}
    .profile-dropdown.open .dropdown-content{display:block;}
    .dropdown-content .profile-info{display:flex;align-items:center;gap:14px;margin-bottom:10px;}
    .dropdown-content .profile-img-lg{width:54px;height:54px;border-radius:50%;object-fit:cover;border:2.5px solid var(--accent);background:#19192a;}
    .profile-username{font-weight:700;color:var(--accent);font-size:1.1rem;}
    .profile-email{color:var(--muted);font-size:.98rem;}
    .dropdown-links{margin-top:10px;display:flex;flex-direction:column;gap:7px;}
    .dropdown-links a{text-decoration:none;color:var(--primary);font-size:.98rem;font-weight:700;border-radius:5px;padding:4px 8px;transition:background .13s,color .13s;}
    .dropdown-links a:hover{background:var(--primary);color:#fff;}
    .logout-btn{color:#fff;background:var(--primary);font-weight:900;text-align:center;border:none;border-radius:6px;padding:6px 0;margin-top:6px;cursor:pointer;transition:background .13s;}
    .logout-btn:hover{background:var(--primary-dark);}

    /* Page layout */
    .container{max-width:1050px;margin:28px auto;padding:0 14px;flex:1;}
    h1{font-family:'Montserrat',sans-serif;font-size:1.6rem;color:var(--accent);margin:6px 0 14px;}
    .filters{background:var(--surface);border-radius:12px;padding:12px 12px;display:grid;grid-template-columns:1.2fr 1fr 1fr auto;gap:10px;margin-bottom:16px;box-shadow:0 2px 8px #e5091420;}
    .filters input, .filters select{width:100%;padding:10px;border-radius:8px;border:1px solid #232336;background:#19192a;color:#fff;outline:none;}
    .filters input:focus, .filters select:focus{border-color:var(--primary);}
    .filters .btn{padding:10px 16px;border:none;border-radius:8px;font-weight:800;cursor:pointer;}
    .btn-primary{background:var(--primary);color:#fff;}
    .btn-secondary{background:#333;color:#fff;}
    .clear-link{background:none;border:none;color:var(--accent);cursor:pointer;font-weight:800;text-decoration:underline;}

    .card{display:flex;gap:16px;background:var(--surface2);border-radius:12px;padding:14px;box-shadow:var(--shadow);margin-bottom:12px;align-items:center;}
    .poster{width:80px;height:110px;border-radius:10px;object-fit:cover;background:#222;box-shadow:0 2px 10px #0005;}
    .meta{flex:1;display:grid;grid-template-columns:1fr 1fr;gap:6px 14px;}
    .title{grid-column:1 / -1;font-weight:900;font-family:'Montserrat',sans-serif;color:#fff;}
    .row label{color:var(--muted);font-size:.92rem;display:block;}
    .row div{font-weight:700;}
    .badge{display:inline-block;padding:4px 8px;border-radius:999px;font-size:.82rem;font-weight:800;text-transform:capitalize;}
    .badge.confirmed{background:#11a36b;}
    .badge.pending{background:#e6a700;}
    .badge.cancelled{background:#9a1f1f;}
    .badge.refunded{background:#3b6dbb;}
    .amount{font-size:1.2rem;color:var(--accent);font-weight:900;}
    .empty{color:var(--muted);text-align:center;padding:36px;background:var(--surface);border-radius:12px;}

    @media (max-width:900px){ .filters{grid-template-columns:1fr 1fr;} }
    @media (max-width:700px){
        .meta{grid-template-columns:1fr;}
        .card{align-items:flex-start;}
        .poster{width:64px;height:90px;}
    }
    footer{background:#161622;color:#888;padding:18px;text-align:center;margin-top:auto;}
</style>
</head>
<body>

<!-- Navbar (same as your other pages) -->
<nav class="navbar">
    <a class="logo" href="index.php" title="CineVerse Home">
        <img src="../image/logo.png" alt="CineVerse">
    </a>
    <div class="nav-links">
        <a href="movies.php">Movies</a>
        <a href="history.php" class="active">History</a>
        <a href="about.php">About</a>
    </div>
    <div class="nav-actions">
        <div class="profile-dropdown" id="profileDropdown">
            <button class="profile-btn" id="profileBtn" type="button">
                <img class="profile-img" src="<?php echo htmlspecialchars($profile_img); ?>" alt="Profile">
                <span><?php echo $username; ?></span>
                <span class="profile-arrow">▼</span>
            </button>
            <div class="dropdown-content" id="profileDropdownContent">
                <div class="profile-info">
                    <img class="profile-img-lg" src="<?php echo htmlspecialchars($profile_img); ?>" alt="Profile">
                    <div>
                        <div class="profile-username"><?php echo $username; ?></div>
                        <?php if ($emailSafe): ?><div class="profile-email"><?php echo $emailSafe; ?></div><?php endif; ?>
                    </div>
                </div>
                <div class="dropdown-links">
                    <a href="user_profile.php">View Profile</a>
                    <a href="history.php">Booking History</a>
                    <form action="../logout.php" method="post">
                        <button type="submit" class="logout-btn">Logout</button>
                    </form>
                </div>
            </div>
        </div>
        <a class="cart-btn" href="cart.php" title="View Cart" id="cartNavBtn">
            <span>🛒</span> Cart
            <span class="cart-count-badge" id="cartCountNav"><?php echo (int)$cart_count; ?></span>
        </a>
    </div>
</nav>

<div class="container">
    <h1>Your Ticket History</h1>

    <!-- Filters -->
    <form class="filters" method="get" action="history.php">
        <input type="text" name="q" placeholder="Search movie title…" value="<?php echo htmlspecialchars($q); ?>">
        <select name="status">
            <option value="">All statuses</option>
            <?php foreach ($allowedStatuses as $st): ?>
                <option value="<?php echo $st; ?>" <?php echo $status===$st?'selected':''; ?>><?php echo ucfirst($st); ?></option>
            <?php endforeach; ?>
        </select>
       

        <button class="btn btn-primary" type="submit">Apply</button>
        <a class="btn btn-secondary" href="history.php">Reset</a>
    </form>

    <?php if (!$rows): ?>
        <div class="empty">No bookings found with these filters.</div>
    <?php else: ?>
        <?php foreach ($rows as $b): ?>
            <div class="card">
                <img class="poster" src="<?php echo $b['poster'] ? htmlspecialchars($b['poster']) : '../image/default-poster.jpg'; ?>" alt="">
                <div class="meta">
                    <div class="title"><?php echo htmlspecialchars($b['title']); ?></div>
                    <div class="row">
                        <label>Booked At</label>
                        <div><?php echo htmlspecialchars($b['created_at']); ?></div>
                    </div>
                    <div class="row">
                        <label>Status</label>
                        <div><span class="badge <?php echo htmlspecialchars($b['status']); ?>"><?php echo ucfirst(htmlspecialchars($b['status'])); ?></span></div>
                    </div>
                    <div class="row">
                        <label>Showtime</label>
                        <div><?php echo htmlspecialchars($b['showtime']); ?></div>
                    </div>
                    <div class="row">
                        <label>Screen</label>
                        <div><?php echo htmlspecialchars($b['screen']); ?></div>
                    </div>
                    <div class="row" style="grid-column:1/-1">
                        <label>Seats</label>
                        <div><?php echo htmlspecialchars($b['seats']); ?></div>
                    </div>
                    <div class="row">
                        <label>Tickets</label>
                        <div><?php echo (int)$b['qty']; ?></div>
                    </div>
                    <div class="row">
                        <label>Total</label>
                        <div class="amount"><?php echo number_format((int)$b['amount']); ?> MMK</div>
                    </div>
                    <div class="row">
                        <label>Payment</label>
                        <div><?php echo htmlspecialchars($b['pay_method']); ?></div>
                    </div>
                    <div class="row">
                        <label>Booking #</label>
                        <div><?php echo (int)$b['id']; ?></div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<footer>&copy; <?php echo date("Y"); ?> CineVerse. All Rights Reserved.</footer>

<script>
    // Profile dropdown
    (function(){
        const profileDropdown = document.getElementById('profileDropdown');
        const profileBtn = document.getElementById('profileBtn');
        document.addEventListener('click', function(e){
            if (profileBtn && profileBtn.contains(e.target)) {
                profileDropdown.classList.toggle('open');
            } else if (!profileDropdown.contains(e.target)) {
                profileDropdown.classList.remove('open');
            }
        });
    })();

    // Cart badge refresh
    async function refreshCartBadge() {
        try {
            const r = await fetch('cart_count.php', { cache:'no-store' });
            const j = await r.json();
            const el = document.getElementById('cartCountNav');
            if (el) el.textContent = (j.count || 0);
        } catch(e) {}
    }
    document.addEventListener('DOMContentLoaded', refreshCartBadge);
</script>
</body>
</html>
