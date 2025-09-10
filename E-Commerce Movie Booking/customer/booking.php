<?php
// ---- MUST be first: start session before touching $_SESSION ----
if (session_status() === PHP_SESSION_NONE) session_start();

// Normalize legacy session keys into $_SESSION['user'] (after session start)
if (!isset($_SESSION['user']) && (isset($_SESSION['user_id']) || isset($_SESSION['user_name']) || isset($_SESSION['username']) || isset($_SESSION['email']))) {
    $_SESSION['user'] = [
        'id'          => isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0,
        'username'    => isset($_SESSION['user_name']) ? $_SESSION['user_name'] : (isset($_SESSION['username']) ? $_SESSION['username'] : ''),
        'email'       => isset($_SESSION['email']) ? $_SESSION['email'] : '',
        'profile_img' => isset($_SESSION['profile_img']) ? $_SESSION['profile_img'] : '',
        'role'        => isset($_SESSION['role']) ? $_SESSION['role'] : 'customer',
    ];
}

// Require login
if (!isset($_SESSION['user'])) {
    header("Location: ..//login.php");
    exit;
}

include("..//dbconnect.php");

// --- Read inputs EARLY (before we query for booked seats) ---
$movie_id = isset($_GET['movie_id']) ? intval($_GET['movie_id']) : 0;
$selected_showtime = $_GET['showtime'] ?? null;

// Dummy movies (as in your file)
$movies = [
    10 => [
        'title' => 'Oppenheimer',
        'desc' => 'The story of J. Robert Oppenheimer and the creation of the atomic bomb.',
        'runtime' => 'Runtime Minutes: 180',
        'released_date' => 'Released Date: 2023-07-21',
        'end_date' => 'End Date: 2023-08-21',
        'poster' => 'https://images4.alphacoders.com/132/thumb-1920-1326785.jpeg'
    ],
    11 => [
        'title' => 'Inside Out 2',
        'desc' => 'Return to Riley’s mind as she faces new emotions during her teenage years.',
        'runtime' => 'Runtime Minutes: 180',
        'released_date' => 'Released Date: 2023-07-21',
        'end_date' => 'End Date: 2023-08-21',
        'poster' => 'https://ik.imagekit.io/9ifn2ouyo26/movies/inside-out-2/inside-out-2-poster.jpg'
    ],
    12 => [
        'title' => 'Spider-Man: No Way Home',
        'desc' => 'Spider-Man seeks help from Doctor Strange for a world that knows his identity.',
        'runtime' => 'Runtime Minutes: 180',
        'released_date' => 'Released Date: 2023-07-21',
        'end_date' => 'End Date: 2023-08-21',
        'poster' => 'https://images-wixmp-ed30a86b8c4ca887773594c2.wixmp.com/f/5a7382a8-7e17-48bb-9295-77dc9a4f446f/deulcki-8ebf0c6a-7621-4078-aef2-5530bbf04de4.jpg/v1/fill/w_1280,h_1974,q_75,strp/spider_man___no_way_home___poster_3_by_rosereystock_deulcki-fullview.jpg?token=eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9.eyJzdWIiOiJ1cm46YXBwOjdlMGQxODg5ODIyNjQzNzNhNWYwZDQxNWVhMGQyNmUwIiwiaXNzIjoidXJuOmFwcDo3ZTBkMTg4OTgyMjY0MzczYTVmMGQ0MTVlYTBkMjZlMCIsIm9iaiI6W1t7ImhlaWdodCI6Ijw9MTk3NCIsInBhdGgiOiJcL2ZcLzVhNzM4MmE4LTdlMTctNDhiYi05Mjk1LTc3ZGM5YTRmNDQ2ZlwvZGV1bGNraS04ZWJmMGM2YS03NjIxLTQwNzgtYWVmMi01NTMwYmJmMDRkZTQuanBnIiwid2lkdGgiOiI8PTEyODAifV1dLCJhdWQiOlsidXJuOnNlcnZpY2U6aW1hZ2Uub3BlcmF0aW9ucyJdfQ.fkGJfrAPitYTvUUlGnMue_aRu7Znswx-JJSiS4UvLxg',
    ],
    13 => [
        'title' => 'Dune: Part Two',
        'desc' => 'Paul Atreides unites with Chani and the Fremen while seeking revenge.',
        'runtime' => 'Runtime Minutes: 180',
        'released_date' => 'Released Date: 2023-07-21',
        'end_date' => 'End Date: 2023-08-21',
        'poster' => 'https://image.tmdb.org/t/p/original/czembW0Rk1Ke7lCJGahbOhdCuhV.jpg',
    ],
    14 => [
        'title' => 'Mission: Impossible – Dead Reckoning',
        'desc' => 'Ethan Hunt and his team embark on a new globe-trotting mission.',
        'runtime' => 'Runtime Minutes: 180',
        'released_date' => 'Released Date: 2023-07-21',
        'end_date' => 'End Date: 2023-08-21',
        'poster' => 'https://www.mauvais-genres.com/41687-thickbox_default/mission-impossible-dead-reckoning-part-1-affiche-de-film-120x160-cm-2023-tom-cruise-christopher-mcquarrie.jpg',

    ],
    15 => [
        'title' => 'Superman',
        'desc' => 'Superman is a 2025 American superhero film based on the eponymous character from DC Comics. Written and directed by James Gunn, it is the first film in the DC Universe (DCU) and a reboot of the Superman film series.',
        'runtime' => 'Runtime Minutes: 180',
        'released_date' => 'Released Date: 2023-07-21',
        'end_date' => 'End Date: 2023-08-21',
        'poster' => 'https://dcanimated.com/WF/sections/releases/movies/superman2025poster13.jpg',

    ],
    16 => [
        'title' => 'Final Destination Bloodlines',
        'desc' => 'Plagued by a violent and recurring nightmare, a college student heads home to track down the one person who might be able to break the cycle of death and save her family from the grisly demise that inevitably awaits them all.',
        'runtime' => 'Runtime Minutes: 180',
        'released_date' => 'Released Date: 2023-07-21',
        'end_date' => 'End Date: 2023-08-21',
        'poster' => 'https://tse2.mm.bing.net/th/id/OIP.dtzFWfCx8SJPRtnahXxfLwHaJQ?pid=Api&P=0&h=220',

    ],
    17 => [
        'title' => 'How to Train Your Dragon',
        'desc' => 'On the rugged isle of Berk, a Viking boy named Hiccup defies centuries of tradition by befriending a dragon named Toothless.',
        'runtime' => 'Runtime Minutes: 120',
        'released_date' => 'Released Date: 2025-02-15',
        'end_date' => 'End Date: 2025-03-15',
        'poster' => 'https://mlpnk72yciwc.i.optimole.com/cqhiHLc.IIZS~2ef73/w:auto/h:auto/q:75/https://bleedingcool.com/wp-content/uploads/2025/02/HTD_OnlineOOHTag17_RGB_4.jpg',
    ],
];

$movie = isset($movies[$movie_id]) ? $movies[$movie_id] : null;

$showtimes = ["10:00 AM", "1:00 PM", "4:00 PM", "7:00 PM", "9:45 PM"];
$seat_price = 6500;
$rows = ['A', 'B', 'C', 'D', 'E'];
$cols = range(1, 10);

// --- Build booked seats list (using bookings table; pending/confirmed block seats) ---
$booked_seats = [];
if ($movie_id && $selected_showtime) {
    $stmt = $conn->prepare("
        SELECT seat_numbers 
        FROM bookings 
        WHERE movie_id = ? 
          AND showtime_text = ? 
          AND status IN ('confirmed','pending')
    ");
    $stmt->bind_param("is", $movie_id, $selected_showtime);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        foreach (explode(',', $row['seat_numbers']) as $label) {
            $label = trim($label);
            if ($label !== '') $booked_seats[] = $label;
        }
    }
    $booked_seats = array_values(array_unique($booked_seats));
}

// User info for header
$user = $_SESSION['user'];
$profile_img = !empty($user['profile_img']) ? $user['profile_img'] : '..//image/KBZ.png';
$username = htmlspecialchars($user['username'] ?: ($user['email'] ?? 'Guest'));
$email = htmlspecialchars($user['email'] ?? '');
$cart_count = isset($_SESSION['cart']) ? count($_SESSION['cart']) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Book: <?php echo $movie ? htmlspecialchars($movie['title']) : 'Movie'; ?> | CineVerse</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@700&family=Quicksand:wght@500;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #e50914;
            --primary-dark: #b0060f;
            --accent: #ffe81f;
            --bg: #0a0a13;
            --surface: #19192a;
            --surface2: #22223b;
            --text: #f6f6f6;
            --muted: #b0b0b0;
            --shadow: 0 6px 32px 0 rgba(34, 34, 61, 0.14);
            --radius: 18px;
            --radius2: 12px;
            --seat-size: 36px;
            --seat-gap: 10px;
        }
        html, body { margin:0; padding:0; background:var(--bg); font-family:'Quicksand','Montserrat',Arial,sans-serif; color:var(--text); min-height:100%; }
        body { display:flex; flex-direction:column; min-height:100vh; }
        .navbar { background:rgba(22,22,34,0.98); box-shadow:var(--shadow); display:flex; align-items:center; justify-content:space-between; padding:0 40px; position:sticky; top:0; z-index:10; min-height:66px; }
        .navbar .logo { display:flex; align-items:center; gap:16px; text-decoration:none; }
        .navbar .logo img { height:140px; max-width:220px; width:auto; object-fit:contain; display:block; margin-right:3px; margin-top:-25px; margin-bottom:-25px; transition: height 0.2s; }
        @media (max-width:900px){ .navbar .logo img{ height:70px; max-width:110px; margin-top:-14px; margin-bottom:-14px; } }
        @media (max-width:600px){ .navbar .logo img{ height:38px; max-width:80px; margin-top:-6px; margin-bottom:-6px; } }
        .nav-links { display:flex; align-items:center; gap:24px; }
        .nav-links a { text-decoration:none; color:var(--muted); font-weight:700; font-size:1rem; padding:7px 16px; border-radius:7px; transition:background .15s, color .15s; font-family:'Quicksand',sans-serif; }
        .nav-links a.active, .nav-links a:hover { background:var(--primary); color:#fff; }
        .navbar .nav-actions { display:flex; align-items:center; gap:14px; }
        .cart-btn { display:flex; align-items:center; gap:5px; background:var(--primary); color:#fff; border:none; border-radius:10px; padding:7px 16px; font-size:1rem; font-weight:700; cursor:pointer; box-shadow:0 2px 8px #e5091422; transition:background .15s, transform .15s; text-decoration:none; }
        .cart-btn:hover,.cart-btn:focus{ background:var(--primary-dark); transform:scale(1.05); }
        .cart-count-badge{ margin-left:6px; background:#ffe81f; color:#19192a; border-radius:10px; font-weight:900; padding:1px 8px; }
        .booking-container { max-width:1050px; margin:36px auto; background:var(--surface2); border-radius:var(--radius); box-shadow:var(--shadow); padding:36px 22px; display:flex; gap:45px; flex-wrap:wrap; animation:fadein 1.1s cubic-bezier(0.25,.85,.32,1.1); }
        @keyframes fadein{ from{opacity:0; transform:translateY(40px);} to{opacity:1; transform:translateY(0);} }
        .booking-movie-info{ flex:1 1 330px; max-width:340px; background:var(--surface); padding:22px; border-radius:var(--radius2); display:flex; flex-direction:column; align-items:center; animation:popin 1s cubic-bezier(.12,.84,.52,1.02); }
        @keyframes popin{ 0%{ transform:scale(.94) translateY(40px); opacity:0; } 100%{ transform:scale(1) translateY(0); opacity:1; } }
        .booking-movie-info img{ width:100%; max-width:220px; height:320px; object-fit:cover; border-radius:var(--radius2); box-shadow:0 2px 16px #0006; margin-bottom:19px; transition: box-shadow .3s; }
        .booking-movie-info img:hover{ box-shadow:0 6px 32px #0008; }
        .booking-movie-title{ font-family:'Montserrat',sans-serif; font-size:1.25rem; font-weight:900; color:var(--accent); text-align:center; margin-bottom:10px; letter-spacing:.7px; text-shadow:0 2px 12px #1119; }
        .booking-movie-desc{ color:#f0f0f0; font-size:1.02rem; text-align:center; margin-bottom:0; line-height:1.36; }
        .booking-form-area{ flex:2 1 390px; max-width:610px; display:flex; flex-direction:column; align-items:flex-start; gap:18px; }
        .booking-section-title{ font-family:'Montserrat',sans-serif; font-size:1.13rem; color:var(--accent); font-weight:800; margin-bottom:8px; letter-spacing:.5px; }
        .showtimes-list{ display:flex; gap:13px; flex-wrap:wrap; margin-bottom:12px; }
        .showtime-btn{ background:var(--surface); color:var(--text); border:1.6px solid var(--primary); border-radius:7px; padding:8px 16px; font-size:1.05rem; font-weight:700; cursor:pointer; margin-bottom:6px; box-shadow:0 2px 8px #e5091420; transition:background .22s, color .22s, border .18s, transform .13s; transform:scale(1); }
        .showtime-btn.selected, .showtime-btn:hover{ background:var(--primary); color:#fff; border:1.6px solid var(--accent); transform:scale(1.1) rotate(-2deg); z-index:2; }
        .seats-area{ margin-top:18px; background:var(--surface); border-radius:var(--radius2); padding:18px 14px 12px; box-shadow:0 2px 8px #e5091420; width:100%; max-width:100vw; animation:fadein .8s cubic-bezier(.15,.82,.5,1.01); }
        .screen-indicator{ text-align:center; font-size:1rem; color:var(--accent); margin-bottom:8px; font-family:'Montserrat',sans-serif; letter-spacing:1px; font-weight:bold; }
        .seat-grid{ display:grid; grid-template-columns:repeat(10, var(--seat-size)); gap:var(--seat-gap); justify-content:center; margin-bottom:8px; }
        .seat{ width:var(--seat-size); height:var(--seat-size); border-radius:8px; border:2px solid #444; background:linear-gradient(160deg,#232336 70%,#1e1e2e 100%); color:#fff; font-weight:700; font-size:1rem; cursor:pointer; display:flex; align-items:center; justify-content:center; box-shadow:0 2px 8px #23233618; transition:background .18s, border .15s, color .15s, transform .15s; margin-bottom:7px; user-select:none; outline:none; position:relative; animation:seatpop .38s cubic-bezier(.12,.84,.52,1.02); }
        @keyframes seatpop{ from{opacity:0; transform:scale(.85);} to{opacity:1; transform:scale(1);} }
        .seat.selected, .seat:focus{ background:var(--primary); color:#fff; border:2.2px solid var(--accent); transform:scale(1.18) rotate(-7deg); z-index:2; }
        .seat.booked{ background:#2d2d2d; color:#777; border:1.8px solid #222; cursor:not-allowed; opacity:.65; }
        .booking-summary{ margin-top:22px; background:#19192a; border-radius:10px; padding:16px 22px 13px; color:var(--text); box-shadow:0 2px 8px #e5091430; width:100%; max-width:350px; animation:fadein .7s .2s backwards; }
        .booking-summary h3{ color:var(--accent); font-size:1.14rem; margin:0 0 8px; font-family:'Montserrat',sans-serif; }
        .booking-summary p{ font-size:1.01rem; margin:5px 0 7px; }
        .proceed-cart-btn, .proceed-payment-btn{ display:inline-block; width:100%; border:none; border-radius:9px; padding:13px 0; font-size:1.09rem; font-weight:900; cursor:pointer; letter-spacing:.7px; transition:background .18s, color .18s, transform .15s; box-shadow:0 2px 9px #e5091440; }
        .proceed-cart-btn{ background:#333; color:#fff; margin-top:8px; }
        .proceed-cart-btn:disabled{ background:#222; color:#888; cursor:not-allowed; }
        .proceed-payment-btn{ background:linear-gradient(90deg, var(--primary) 60%, var(--accent) 100%); color:#19192a; margin-top:12px; }
        .proceed-payment-btn:disabled{ background:#222; color:#888; cursor:not-allowed; }
        .profile-dropdown{ position:relative; display:inline-block; }
        .profile-btn{ display:flex; align-items:center; gap:10px; background:none; border:none; cursor:pointer; color:var(--text); padding:0; font-family:'Quicksand',sans-serif; font-size:1rem; }
        .profile-img{ width:36px; height:36px; border-radius:50%; object-fit:cover; border:2px solid var(--accent); background:#19192a; transition: box-shadow .18s; }
        .profile-btn .profile-arrow{ font-size:1.08rem; margin-left:2px; transition: transform .2s; }
        .profile-dropdown.open .profile-btn .profile-arrow{ transform:rotate(180deg); }
        .dropdown-content{ display:none; position:absolute; right:0; top:48px; background:#19192a; min-width:220px; box-shadow:0 8px 32px #0007; border-radius:10px; z-index:99; padding:18px 22px 16px; color:var(--text); font-family:'Quicksand',sans-serif; border:1px solid #232336; }
        .profile-dropdown.open .dropdown-content{ display:block; }
        .dropdown-content .profile-info{ display:flex; align-items:center; gap:14px; margin-bottom:10px; }
        .dropdown-content .profile-info .profile-img-lg{ width:54px; height:54px; border-radius:50%; object-fit:cover; border:2.5px solid var(--accent); background:#19192a; }
        .dropdown-content .profile-details{ display:flex; flex-direction:column; gap:2px; }
        .dropdown-content .profile-details .profile-username{ font-weight:700; color:var(--accent); font-size:1.1rem; }
        .dropdown-content .profile-details .profile-email{ color:var(--muted); font-size:.98rem; }
        .dropdown-content .dropdown-links{ margin-top:10px; display:flex; flex-direction:column; gap:7px; }
        .dropdown-content .dropdown-links a{ text-decoration:none; color:var(--primary); font-size:.98rem; font-weight:700; border-radius:5px; padding:4px 8px; transition:background .13s, color .13s; }
        .dropdown-content .dropdown-links a:hover{ background:var(--primary); color:#fff; }
        .dropdown-content .dropdown-links .logout-btn{ color:#fff; background:var(--primary); font-weight:900; text-align:center; border:none; outline:none; border-radius:6px; padding:6px 0; margin-top:6px; cursor:pointer; transition: background .13s; }
        .dropdown-content .dropdown-links .logout-btn:hover{ background:var(--primary-dark); }
        @media (max-width:900px){ .booking-container{ flex-direction:column; gap:20px; padding:20px 2vw 16px; } .booking-movie-info{ max-width:100%; } .booking-form-area{ max-width:100%; } }
        @media (max-width:600px){ .booking-container{ padding:10px 0; } .booking-summary{ padding:10px 8px; } .booking-movie-info img{ height:180px; } .seat-grid{ grid-template-columns:repeat(10, 22px); } .seat{ width:22px; height:22px; font-size:.8rem; } }
    </style>
</head>
<body>
<nav class="navbar">
    <a class="logo" href="index.php" title="CineVerse Home">
        <img src="..//image/logo.png" alt="CineVerse">
    </a>
    <div class="nav-links">
        <a href="movies.php" class="active">Movies</a>
        <a href="history.php">History</a>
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
                    <div class="profile-details">
                        <span class="profile-username"><?php echo $username; ?></span>
                        <?php if ($email): ?>
                            <span class="profile-email"><?php echo $email; ?></span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="dropdown-links">
                    <a href="user_profile.php">View Profile</a>
                    <a href="history.php">Booking History</a>
                    <form action="..//logout.php" method="post">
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

<main>
    <div class="booking-container">
        <?php if ($movie): ?>
            <div class="booking-movie-info">
                <img src="<?php echo $movie['poster']; ?>" alt="<?php echo htmlspecialchars($movie['title']); ?>">
                <div class="booking-movie-title"><?php echo htmlspecialchars($movie['title']); ?></div>
                <div class="booking-movie-desc"><?php echo htmlspecialchars($movie['desc']); ?></div>
                <div class="booking-movie-runtime"><?php echo htmlspecialchars($movie['runtime']); ?> minutes</div>
                <div class="booking-movie-release"><?php echo htmlspecialchars($movie['released_date']); ?></div>
                <div class="booking-movie-end"><?php echo htmlspecialchars($movie['end_date']); ?></div>
            </div>

            <!-- Note: GET to payment.php as in your original -->
            <form class="booking-form-area" id="bookingForm" method="GET" action="payment.php">
                <input type="hidden" name="movie_id" value="<?php echo $movie_id; ?>">

                <div>
                    <div class="booking-section-title">Choose Showtime</div>
                    <div class="showtimes-list" id="showtimes">
                        <?php foreach ($showtimes as $time): ?>
                            <button type="button" class="showtime-btn<?php echo ($time===$selected_showtime?' selected':''); ?>" data-time="<?php echo $time; ?>"><?php echo $time; ?></button>
                        <?php endforeach; ?>
                    </div>
                    <input type="hidden" name="showtime" id="showtimeInput" required value="<?php echo htmlspecialchars($selected_showtime ?? ''); ?>">
                </div>

                <div class="seats-area">
                    <div class="screen-indicator">SCREEN</div>
                    <?php foreach ($rows as $row): ?>
                        <div class="seat-grid" data-row="<?php echo $row; ?>">
                            <?php foreach ($cols as $col):
                                $seatId = $row . $col;
                                $isBooked = in_array($seatId, $booked_seats, true);
                            ?>
                                <div class="seat <?php echo $isBooked ? 'booked' : ''; ?>"
                                     tabindex="0"
                                     data-seat="<?php echo $seatId; ?>"
                                     title="Seat <?php echo $seatId; ?>"
                                     <?php echo $isBooked ? 'aria-disabled="true"' : ''; ?>>
                                    <?php echo $col; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endforeach; ?>
                    <input type="hidden" name="seats" id="seatsInput" required>
                </div>

                <div class="booking-summary">
                    <h3>Booking Summary</h3>
                    <p><strong>Movie: </strong><span id="summaryMovie"><?php echo htmlspecialchars($movie['title']); ?></span></p>
                    <p><strong>Showtime: </strong><span id="summaryShowtime" style="color:#ffe81f;"><?php echo $selected_showtime ? htmlspecialchars($selected_showtime) : '-'; ?></span></p>
                    <p><strong>Seats: </strong><span id="summarySeats" style="color:#ffe81f;">None</span></p>
                    <p><strong>Total: </strong><span style="color:#ffe81f;" id="summaryTotal">0</span> MMK</p>
                    <button type="submit" class="proceed-cart-btn" id="addToCartBtn" disabled>Add to Cart</button>
                    <button type="submit" class="proceed-payment-btn" id="payNowBtn" disabled>Proceed to Payment</button>
                </div>
            </form>
        <?php else: ?>
            <div style="color:#ffe81f; font-size:1.3rem; font-family:Montserrat,sans-serif;">Movie Not Found.</div>
        <?php endif; ?>
    </div>
</main>

<footer class="footer" style="background:#161622;color:#888;padding:18px;text-align:center;margin-top:auto;">
    &copy; <?php echo date("Y"); ?> CineVerse. All Rights Reserved.
</footer>

<script>
    // --- Navbar cart badge refresher (fix id to cartCountNav) ---
    async function refreshCartBadge() {
        try {
            const r = await fetch('cart_count.php', { cache: 'no-store' });
            const j = await r.json();
            const el = document.getElementById('cartCountNav');
            if (el) el.textContent = (j.count || 0);
        } catch (e) { /* ignore */ }
    }
    document.addEventListener('DOMContentLoaded', refreshCartBadge);

    // --- Profile dropdown ---
    document.addEventListener('DOMContentLoaded', function() {
        const profileDropdown = document.getElementById('profileDropdown');
        const profileBtn = document.getElementById('profileBtn');
        document.addEventListener('click', function(e) {
            if (profileBtn && profileBtn.contains(e.target)) {
                profileDropdown.classList.toggle('open');
            } else if (!profileDropdown.contains(e.target)) {
                profileDropdown.classList.remove('open');
            }
        });
    });

    // --- Showtime selection ---
    document.querySelectorAll('.showtime-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            document.querySelectorAll('.showtime-btn').forEach(b => b.classList.remove('selected'));
            this.classList.add('selected');
            const t = this.getAttribute('data-time');
            document.getElementById('showtimeInput').value = t;
            document.getElementById('summaryShowtime').textContent = t;

            // NOTE: Booked seats are computed server-side using GET params.
            // To refresh booked seats live, you would fetch an endpoint here and update classes.
            updateConfirmBtn();
        });
    });

    // --- Seat selection (client-side) ---
    const seatElems = document.querySelectorAll('.seat');
    let selectedSeats = [];
    seatElems.forEach(seat => {
        seat.addEventListener('click', function() {
            if (this.classList.contains('booked')) return;
            const seatId = this.getAttribute('data-seat');
            if (this.classList.contains('selected')) {
                this.classList.remove('selected');
                selectedSeats = selectedSeats.filter(s => s !== seatId);
            } else {
                this.classList.add('selected');
                selectedSeats.push(seatId);
            }
            document.getElementById('seatsInput').value = selectedSeats.join(',');
            document.getElementById('summarySeats').textContent = selectedSeats.length ? selectedSeats.join(', ') : "None";
            document.getElementById('summaryTotal').textContent = selectedSeats.length * <?php echo (int)$seat_price; ?>;
            updateConfirmBtn();
        });
        // Keyboard accessibility
        seat.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                this.click();
            }
        });
    });

    function updateConfirmBtn() {
        const hasShowtime = document.getElementById('showtimeInput').value !== "";
        const hasSeats = document.getElementById('seatsInput').value !== "";
        const addToCartBtn = document.getElementById('addToCartBtn');
        const payNowBtn = document.getElementById('payNowBtn');
        if (addToCartBtn) addToCartBtn.disabled = !(hasShowtime && hasSeats);
        if (payNowBtn) payNowBtn.disabled = !(hasShowtime && hasSeats);
    }

    // --- Add to cart via AJAX (kept from your file, wired to new button id) ---
    document.addEventListener('DOMContentLoaded', function() {
        const addToCartBtn = document.getElementById('addToCartBtn');
        if (!addToCartBtn) return;
        addToCartBtn.addEventListener('click', function(e) {
            e.preventDefault();
            const form = this.closest('form');
            const formData = new FormData(form);
            fetch('cart.php', { method: 'POST', body: formData })
                .then(r => r.json())
                .then(res => {
                    if (res.success) {
                        showCartPopup();
                        refreshCartBadge();
                    }
                }).catch(()=>{});
        });
    });

    // --- Popup for cart ---
    function showCartPopup() {
        let backdrop = document.createElement('div');
        backdrop.className = 'popup-backdrop';
        backdrop.style = 'position:fixed;inset:0;z-index:9999;background:rgba(40,40,60,0.6);display:flex;align-items:center;justify-content:center;';
        backdrop.innerHTML = `
      <div class="cart-popup" style="background:#22223b;border-radius:20px;padding:38px 34px;max-width:350px;width:95vw;box-shadow:0 8px 48px #19192a44;position:relative;animation:popupShow .35s cubic-bezier(.13,.84,.52,1.02);">
          <button style="position:absolute;top:15px;right:18px;background:none;border:none;font-size:2rem;color:#ffe81f;cursor:pointer;" onclick="this.closest('.popup-backdrop').remove()">&times;</button>
          <div style="text-align:center;">
              <div style="font-size:2.2rem;margin-bottom:8px;">🛒</div>
              <div style="color:#ffe81f;font-size:1.18rem;font-weight:800;margin-bottom:8px;font-family:Montserrat,sans-serif;">Added to Cart!</div>
              <a href="cart.php" style="display:inline-block;margin:12px auto 0 auto;background:linear-gradient(90deg,#e50914 60%,#ffe81f 100%);color:#19192a;padding:12px 0;border-radius:10px;width:100%;font-weight:900;font-size:1.1rem;font-family:Montserrat,sans-serif;text-decoration:none;box-shadow:0 2px 8px #e5091440;">View Cart</a>
          </div>
      </div>
      <style>@keyframes popupShow{0%{transform:scale(.9) translateY(40px);opacity:0;}100%{transform:scale(1) translateY(0);opacity:1;}}</style>
    `;
        document.body.appendChild(backdrop);
    }
</script>
</body>
</html>
