<?php

if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../dbconnect.php';

// ---- Normalize legacy session keys into $_SESSION['user'] ----
if (!isset($_SESSION['user']) && (isset($_SESSION['user_id']) || isset($_SESSION['user_name']) || isset($_SESSION['email']))) {
    $_SESSION['user'] = [
        'id'          => isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0,
        'username'    => isset($_SESSION['user_name']) ? (string)$_SESSION['user_name'] : '',
        'email'       => isset($_SESSION['email']) ? (string)$_SESSION['email'] : '',
        'profile_img' => isset($_SESSION['profile_img']) ? (string)$_SESSION['profile_img'] : '',
        'role'        => isset($_SESSION['role']) ? (string)$_SESSION['role'] : 'customer',
    ];
}

$user_logged_in = isset($_SESSION['user']);
$user           = $_SESSION['user'] ?? null;
$profile_img    = $user && !empty($user['profile_img']) ? $user['profile_img'] : '../image/KBZ.png';
$username       = $user ? htmlspecialchars($user['username'] ?: ($user['email'] ?? 'User')) : 'Guest';
$email          = $user ? htmlspecialchars($user['email'] ?? '') : '';

$cart_count     = isset($_SESSION['cart']) ? count($_SESSION['cart']) : 0;

// ---- Movies grid (active only) ----
// matches your schema: movies(imagePath, is_active, description, created_at)
$movies = [];
$res = $conn->query("SELECT id, title, description, imagePath FROM movies WHERE is_active=1 ORDER BY created_at DESC LIMIT 24");
while ($r = $res->fetch_assoc()) $movies[] = $r;

// ---- Locations (use showtimes.screen as location/hall) ----
$screens = [];
$res2 = $conn->query("SELECT DISTINCT screen FROM showtimes ORDER BY screen ASC");
while ($r = $res2->fetch_assoc()) if (!empty($r['screen'])) $screens[] = $r['screen'];

// ---- Dates with upcoming showtimes ----
$dates = [];
$res3 = $conn->query("SELECT DISTINCT DATE(start_time) d FROM showtimes WHERE start_time >= CURDATE() ORDER BY d ASC LIMIT 14");
while ($r = $res3->fetch_assoc()) $dates[] = $r['d'];

if (!empty($m['imagePath'])) {
    // If it's already an absolute URL, use as-is
    if (preg_match('/^https?:\/\//i', $m['imagePath'])) {
        $poster = $m['imagePath'];
    } else {
        // Otherwise prepend your local folder
        $poster = '../image/' . ltrim($m['imagePath'], '/');
    }
} else {
    // Fallback image
    $poster = '../image/default-poster.jpg';
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>CineVerse | Book Movies Online</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <!-- Google Fonts for modern typography -->
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@700&family=Quicksand:wght@500;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #e50914;
            --primary-dark: #b0060f;
            --accent: #ffe81f;
            --bg: #0a0a13;
            --surface: #161622;
            --text: #f6f6f6;
            --muted: #b0b0b0;
            --shadow: 0 6px 32px 0 rgba(34, 34, 61, 0.14);
            --radius: 16px;
        }

        html,
        body {
            margin: 0;
            padding: 0;
            background: var(--bg);
            font-family: 'Quicksand', 'Montserrat', Arial, sans-serif;
            color: var(--text);
            min-height: 100%;
        }

        body {
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }

        /* NAVIGATION */
        .navbar {
            background: rgba(22, 22, 34, 0.98);
            box-shadow: var(--shadow);
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 40px;
            position: sticky;
            top: 0;
            z-index: 10;
            min-height: 66px;
        }

        .navbar .logo {
            display: flex;
            align-items: center;
            gap: 16px;
            text-decoration: none;
        }

        .navbar .logo img {
            height: 140px;
            max-width: 220px;
            width: auto;
            object-fit: contain;
            display: block;
            margin-right: 3px;
            margin-top: -25px;
            margin-bottom: -25px;
            transition: height 0.2s;
        }

        @media (max-width: 900px) {
            .navbar .logo img {
                height: 70px;
                max-width: 110px;
                margin-top: -14px;
                margin-bottom: -14px;
            }
        }

        @media (max-width: 600px) {
            .navbar .logo img {
                height: 38px;
                max-width: 80px;
                margin-top: -6px;
                margin-bottom: -6px;
            }
        }

        .nav-links {
            display: flex;
            align-items: center;
            gap: 24px;
        }

        .nav-links a {
            text-decoration: none;
            color: var(--muted);
            font-weight: 700;
            font-size: 1rem;
            padding: 7px 16px;
            border-radius: 7px;
            transition: background 0.15s, color 0.15s;
            font-family: 'Quicksand', sans-serif;
        }

        .nav-links a.active,
        .nav-links a:hover {
            background: var(--primary);
            color: #fff;
        }

        .navbar .nav-actions {
            display: flex;
            align-items: center;
            gap: 14px;
        }

        .search-container {
            position: relative;
            display: flex;
            align-items: center;
        }

        .search-container input[type="text"] {
            padding: 7px 35px 7px 14px;
            border-radius: 16px;
            border: 1.2px solid #232336;
            font-size: 1rem;
            background: #19192a;
            color: #fff;
            transition: border 0.15s;
            outline: none;
        }

        .search-container input[type="text"]:focus {
            border: 1.5px solid var(--primary);
            background: #161622;
        }

        .search-container button {
            background: none;
            border: none;
            position: absolute;
            right: 10px;
            cursor: pointer;
            color: var(--accent);
            font-size: 1.1rem;
        }

        .cart-btn {
            display: flex;
            align-items: center;
            gap: 5px;
            background: var(--primary);
            color: #fff;
            border: none;
            border-radius: 10px;
            padding: 7px 16px;
            font-size: 1rem;
            font-weight: 700;
            cursor: pointer;
            box-shadow: 0 2px 8px #e5091422;
            transition: background 0.15s, transform 0.15s;
            text-decoration: none;
            position: relative;
        }

        .cart-btn:hover,
        .cart-btn:focus {
            background: var(--primary-dark);
            transform: scale(1.05);
        }

        /* Cart count badge */
        .cart-count-badge {
            background: #ffe81f;
            color: #231;
            font-size: 0.95rem;
            font-weight: 900;
            border-radius: 50%;
            padding: 0 7px;
            position: absolute;
            top: -7px;
            right: -7px;
            min-width: 24px;
            min-height: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2.5px solid #e50914;
            box-sizing: border-box;
        }

        /* HERO MOVIE BACKGROUND */
        .movie-bg {
            min-height: 100vh;
            width: 100vw;
            background-image: linear-gradient(90deg, rgba(10, 10, 19, 0.8) 8%, rgba(10, 10, 19, 0.10)), url('https://media.formula1.com/image/upload/t_16by9Centre/f_auto/q_auto/v1741890645/fom-website/2025/F1%20movie/f1_movie_poster16x9%20(1).jpg');
            background-size: cover;
            background-position: center;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: flex-start;
            padding: 46px 7vw 34px 7vw;
            box-sizing: border-box;
            margin-bottom: 0;
            position: relative;
        }

        .movie-bg .bg-title {
            color: var(--accent);
            font-size: 2.7rem;
            font-family: 'Montserrat', sans-serif;
            font-weight: 900;
            margin-bottom: 10px;
            text-shadow: 0 2px 14px #b0060f66, 0 1px 2px #111c;
            letter-spacing: 1.2px;
        }

        .movie-bg .bg-desc {
            color: #f8f8f8;
            font-size: 1.18rem;
            font-family: 'Quicksand', sans-serif;
            max-width: 550px;
            margin-bottom: 0;
            text-shadow: 0 1px 8px #000c;
            line-height: 1.4;
        }

        /* MOVIE CARDS */
        .movies-section {
            padding: 3rem 2rem;
            max-width: 1100px;
            width: 92%;
            margin: 0 auto 44px auto;
            margin-top: 0;
        }

        .section-title {
            font-family: 'Montserrat', sans-serif;
            font-size: 1.45rem;
            font-weight: 800;
            color: var(--accent);
            margin: 28px 0 28px 0;
            text-shadow: 0 2px 14px #b0060f21;
            letter-spacing: 0.7px;
            text-align: center;
        }

        .movies-list {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
            gap: 28px 18px;
            justify-items: center;
        }

        .movie-card {
            background: #171725;
            border-radius: var(--radius);
            box-shadow: 0 4px 18px 0 rgba(34, 34, 61, 0.13);
            display: flex;
            flex-direction: column;
            align-items: center;
            transition: box-shadow 0.15s, transform 0.15s;
            overflow: hidden;
            position: relative;
            width: 100%;
            max-width: 270px;
            min-width: 230px;
            min-height: 440px;
        }

        .movie-card:hover {
            box-shadow: 0 10px 32px 0 rgba(229, 9, 20, 0.19);
            transform: translateY(-3px) scale(1.03);
        }

        .movie-poster {
            width: 100%;
            height: 280px;
            object-fit: cover;
            border-top-left-radius: var(--radius);
            border-top-right-radius: var(--radius);
            background: #111;
        }

        .movie-info {
            padding: 18px 14px 16px 14px;
            width: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
            flex: 1 1 auto;
            min-height: 145px;
            justify-content: flex-start;
        }

        .movie-title {
            font-family: 'Montserrat', sans-serif;
            font-weight: 900;
            font-size: 1.08rem;
            margin-bottom: 7px;
            color: var(--accent);
            text-align: center;
            letter-spacing: 0.2px;
        }

        .movie-desc {
            color: #e2e2e2;
            font-size: 0.98rem;
            margin-bottom: 15px;
            min-height: 44px;
            max-height: 48px;
            width: 100%;
            text-align: center;
            font-family: 'Quicksand', sans-serif;
            overflow-y: auto;
        }

        .movie-desc::-webkit-scrollbar {
            height: 4px;
            width: 4px;
            background: #171725;
        }

        .movie-desc::-webkit-scrollbar-thumb {
            background: #232336;
        }

        .book-btn {
            display: flex;
            justify-content: center;
            align-items: center;
            align-self: center;
            width: 68%;
            min-width: 110px;
            max-width: 180px;
            text-align: center;
            padding: 10px 0;
            background: linear-gradient(90deg, var(--primary) 60%, var(--accent) 100%);
            color: #19192a;
            border: none;
            border-radius: 8px;
            font-size: 0.98rem;
            font-weight: 900;
            cursor: pointer;
            margin-top: auto;
            letter-spacing: 1px;
            transition: background 0.15s, transform 0.11s;
            text-decoration: none;
            box-shadow: 0 2px 9px #e5091440;
        }

        .book-btn:hover {
            background: linear-gradient(90deg, var(--accent) 40%, var(--primary) 100%);
            color: #fff;
            transform: scale(1.04);
        }

        .wrap {
            max-width: 1100px;
            margin: 20px auto;
            padding: 0 16px
        }

        .ftn {
            background: #19192a;
            border-radius: 14px;
            padding: 16px;
            margin: 10px 0
        }

        .ftn h2 {
            margin: 0 0 10px;
            color: #ffe81f;
            font-family: 'Montserrat'
        }

        .ftn form {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr auto;
            gap: 10px
        }

        .ftn select,
        .ftn button {
            border-radius: 8px;
            border: 1px solid #333;
            background: #222;
            color: #fff;
            padding: 10px;
            font-weight: 800
        }

        .ftn button {
            background: linear-gradient(90deg, #e50914 60%, #ffe81f 100%);
            color: #19192a;
            border: none
        }

        /* MOVIES GRID */
        .movies-section {
            padding: 3rem 2rem;
            max-width: 1100px;
            width: 92%;
            margin: 0 auto 44px
        }

        .section-title {
            font-family: 'Montserrat', sans-serif;
            font-size: 1.45rem;
            font-weight: 800;
            color: var(--accent);
            margin: 28px 0;
            text-align: center;
            text-shadow: 0 2px 14px #b0060f21
        }

        .movies-list {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
            gap: 28px 18px;
            justify-items: center
        }

        .movie-card {
            background: #171725;
            border-radius: var(--radius);
            box-shadow: 0 4px 18px rgba(34, 34, 61, .13);
            display: flex;
            flex-direction: column;
            align-items: center;
            transition: .15s;
            overflow: hidden;
            position: relative;
            width: 100%;
            max-width: 270px;
            min-width: 230px;
            min-height: 440px
        }

        .movie-card:hover {
            box-shadow: 0 10px 32px rgba(229, 9, 20, .19);
            transform: translateY(-3px) scale(1.03)
        }

        .movie-poster {
            width: 100%;
            height: 280px;
            object-fit: cover;
            background: #111
        }

        .movie-info {
            padding: 18px 14px 16px;
            width: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
            flex: 1 1 auto;
            min-height: 145px
        }

        .movie-title {
            font-family: 'Montserrat', sans-serif;
            font-weight: 900;
            font-size: 1.08rem;
            margin-bottom: 7px;
            color: var(--accent);
            text-align: center
        }

        .movie-desc {
            color: #e2e2e2;
            font-size: .98rem;
            margin-bottom: 15px;
            min-height: 44px;
            max-height: 48px;
            width: 100%;
            text-align: center;
            overflow-y: auto
        }

        .book-btn {
            display: flex;
            justify-content: center;
            align-items: center;
            align-self: center;
            width: 68%;
            min-width: 110px;
            max-width: 180px;
            padding: 10px 0;
            background: linear-gradient(90deg, var(--primary) 60%, var(--accent) 100%);
            color: #19192a;
            border: none;
            border-radius: 8px;
            font-size: .98rem;
            font-weight: 900;
            cursor: pointer;
            letter-spacing: 1px;
            transition: .15s;
            text-decoration: none;
            box-shadow: 0 2px 9px #e5091440
        }

        .book-btn:hover {
            background: linear-gradient(90deg, var(--accent) 40%, var(--primary) 100%);
            color: #fff;
            transform: scale(1.04)
        }


        /* Responsive Adjustments */
        @media (max-width: 900px) {
            .navbar {
                padding: 0 10px;
            }

            .movie-bg .bg-title {
                font-size: 1.7rem;
            }

            .movies-section {
                width: 99%;
            }

            .section-title {
                font-size: 1.15rem;
            }
        }

        @media (max-width: 650px) {
            .movie-bg .bg-title {
                font-size: 1.09rem;
            }

            .movie-bg {
                padding: 13px 2vw 13px 2vw;
            }

            .movies-list {
                grid-template-columns: 1fr;
            }

            .movie-poster {
                height: 165px;
            }

            .section-title {
                font-size: 0.99rem;
            }

            .modal-box {
                padding: 18px 6vw 16px 6vw;
            }
        }

        ::-webkit-scrollbar {
            width: 10px;
            background: #19192a;
        }

        ::-webkit-scrollbar-thumb {
            background: #232336;
            border-radius: 8px;
        }

        /* Footer styles */
        .footer {
            background: #161622;
            color: #888;
            padding: 30px 0 18px 0;
            text-align: center;
            font-size: 1rem;
            margin-top: auto;
        }

        .footer .footer-links {
            margin-bottom: 10px;
        }

        .footer .footer-links a {
            color: #ffe81f;
            text-decoration: none;
            margin: 0 14px;
            font-size: 1rem;
            font-family: 'Quicksand', sans-serif;
            transition: color 0.15s;
        }

        .footer .footer-links a:hover {
            color: #fff;
        }

        .footer .copyright {
            color: #666;
            font-size: 0.93rem;
            margin-top: 8px;
        }

        .profile-dropdown {
            position: relative;
            display: inline-block;
        }

        .profile-btn {
            display: flex;
            align-items: center;
            gap: 10px;
            background: none;
            border: none;
            cursor: pointer;
            color: var(--text);
            padding: 0;
            font-family: 'Quicksand', sans-serif;
            font-size: 1rem;
        }

        .profile-img {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid var(--accent);
            background: #19192a;
            transition: box-shadow 0.18s;
        }

        .profile-btn .profile-arrow {
            font-size: 1.08rem;
            margin-left: 2px;
            transition: transform 0.2s;
        }

        .profile-dropdown.open .profile-btn .profile-arrow {
            transform: rotate(180deg);
        }

        .dropdown-content {
            display: none;
            position: absolute;
            right: 0;
            top: 48px;
            background: #19192a;
            min-width: 220px;
            box-shadow: 0 8px 32px #0007;
            border-radius: 10px;
            z-index: 99;
            padding: 18px 22px 16px 22px;
            color: var(--text);
            font-family: 'Quicksand', sans-serif;
            border: 1px solid #232336;
        }

        .profile-dropdown.open .dropdown-content {
            display: block;
        }

        .dropdown-content .profile-info {
            display: flex;
            align-items: center;
            gap: 14px;
            margin-bottom: 10px;
        }

        .dropdown-content .profile-info .profile-img-lg {
            width: 54px;
            height: 54px;
            border-radius: 50%;
            object-fit: cover;
            border: 2.5px solid var(--accent);
            background: #19192a;
        }

        .dropdown-content .profile-details {
            display: flex;
            flex-direction: column;
            gap: 2px;
        }

        .dropdown-content .profile-details .profile-username {
            font-weight: 700;
            color: var(--accent);
            font-size: 1.1rem;
        }

        .dropdown-content .profile-details .profile-email {
            color: var(--muted);
            font-size: 0.98rem;
        }

        .dropdown-content .dropdown-links {
            margin-top: 10px;
            display: flex;
            flex-direction: column;
            gap: 7px;
        }

        .dropdown-content .dropdown-links a {
            text-decoration: none;
            color: var(--primary);
            font-size: 0.98rem;
            font-weight: 700;
            border-radius: 5px;
            padding: 4px 8px;
            transition: background 0.13s, color 0.13s;
        }

        .dropdown-content .dropdown-links a:hover {
            background: var(--primary);
            color: #fff;
        }

        .dropdown-content .dropdown-links .logout-btn {
            color: #fff;
            background: var(--primary);
            font-weight: 900;
            text-align: center;
            border: none;
            outline: none;
            border-radius: 6px;
            padding: 6px 0;
            margin-top: 6px;
            cursor: pointer;
            transition: background .13s;
        }

        .dropdown-content .dropdown-links .logout-btn:hover {
            background: var(--primary-dark);
        }

        @media (max-width:650px) {
            .dropdown-content {
                min-width: 140px;
                padding: 10px 6vw 10px 6vw;
            }

            .dropdown-content .profile-info .profile-img-lg {
                width: 36px;
                height: 36px;
            }
        }

        /* ... (existing styles) ... */
    </style>
</head>

<body>
    <!-- NAVBAR -->
    <nav class="navbar">
        <a class="logo" href="index.php" title="CineVerse Home">
            <img src="../image/logo.png" alt="CineVerse">
        </a>

        <div class="nav-links">
            <a href="movies.php" class="active">Movies</a>
            <a href="history.php">History</a>
            <a href="theater.php">Theaters</a>
            <a href="promotions.php">Promotions</a>
            <a href="order_check.php">Order</a>
        </div>

        <div class="nav-actions">
            <form class="search-container" action="search.php" method="get" autocomplete="off">
                <input type="text" name="query" placeholder="Search movies..." required>
                <button type="submit" title="Search"><span>🔍</span></button>
            </form>

            <!-- Profile Dropdown -->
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
                            <?php if ($email): ?><span class="profile-email"><?php echo $email; ?></span><?php endif; ?>
                        </div>
                    </div>
                    <div class="dropdown-links">
                        <a href="user_profile.php">View Profile</a>
                        <a href="history.php">Booking History</a>
                        <?php if ($user_logged_in): ?>
                            <form action="../logout.php" method="post"><button type="submit" class="logout-btn">Logout</button></form>
                        <?php else: ?>
                            <a href="../main.php">Login</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <!-- Cart Button -->
            <a class="cart-btn" href="cart.php" title="View Cart" id="cartNavBtn">
                <span>🛒</span> Cart
                <?php if ($cart_count > 0): ?>
                    <span class="cart-count-badge" id="cartCountNav"><?php echo $cart_count; ?></span>
                <?php endif; ?>
            </a>
        </div>
    </nav>

    <!-- HERO MOVIE BACKGROUND POSTER -->
    <section class="movie-bg">
        <div class="bg-title">Experience Movies Like Never Before</div>
        <div class="bg-desc">Dive into a cinematic world! Book trending movies, discover upcoming releases, and enjoy a personalized experience on CineVerse.</div>
    </section>
    <!-- MOVIE LIST -->
    <section class="movies-section">
        <div class="section-title">Now Showing</div>
        <div class="movies-list">
            <?php
            $movies = [
                [
                    'title' => 'Oppenheimer',
                    'desc' => 'The story of J. Robert Oppenheimer and the creation of the atomic bomb.',
                    'poster' => 'https://images4.alphacoders.com/132/thumb-1920-1326785.jpeg',
                    'id' => 10
                ],
                [
                    'title' => 'Inside Out 2',
                    'desc' => 'Return to Riley’s mind as she faces new emotions during her teenage years.',
                    'poster' => 'https://ik.imagekit.io/9ifn2ouyo26/movies/inside-out-2/inside-out-2-poster.jpg',
                    'id' => 11
                ],
                [
                    'title' => 'Spider-Man: No Way Home',
                    'desc' => 'Spider-Man seeks help from Doctor Strange for a world that knows his identity.',
                    'poster' => 'https://images-wixmp-ed30a86b8c4ca887773594c2.wixmp.com/f/5a7382a8-7e17-48bb-9295-77dc9a4f446f/deulcki-8ebf0c6a-7621-4078-aef2-5530bbf04de4.jpg/v1/fill/w_1280,h_1974,q_75,strp/spider_man___no_way_home___poster_3_by_rosereystock_deulcki-fullview.jpg?token=eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9.eyJzdWIiOiJ1cm46YXBwOjdlMGQxODg5ODIyNjQzNzNhNWYwZDQxNWVhMGQyNmUwIiwiaXNzIjoidXJuOmFwcDo3ZTBkMTg4OTgyMjY0MzczYTVmMGQ0MTVlYTBkMjZlMCIsIm9iaiI6W1t7ImhlaWdodCI6Ijw9MTk3NCIsInBhdGgiOiJcL2ZcLzVhNzM4MmE4LTdlMTctNDhiYi05Mjk1LTc3ZGM5YTRmNDQ2ZlwvZGV1bGNraS04ZWJmMGM2YS03NjIxLTQwNzgtYWVmMi01NTMwYmJmMDRkZTQuanBnIiwid2lkdGgiOiI8PTEyODAifV1dLCJhdWQiOlsidXJuOnNlcnZpY2U6aW1hZ2Uub3BlcmF0aW9ucyJdfQ.fkGJfrAPitYTvUUlGnMue_aRu7Znswx-JJSiS4UvLxg',
                    'id' => 12
                ],
                [
                    'title' => 'Dune: Part Two',
                    'desc' => 'Paul Atreides unites with Chani and the Fremen while seeking revenge.',
                    'poster' => 'https://image.tmdb.org/t/p/original/czembW0Rk1Ke7lCJGahbOhdCuhV.jpg',
                    'id' => 13
                ],
                [
                    'title' => 'Mission: Impossible – Dead Reckoning',
                    'desc' => 'Ethan Hunt and his team embark on a new globe-trotting mission.',
                    'poster' => 'https://www.mauvais-genres.com/41687-thickbox_default/mission-impossible-dead-reckoning-part-1-affiche-de-film-120x160-cm-2023-tom-cruise-christopher-mcquarrie.jpg',
                    'id' => 14
                ],
                [
                    'title' => 'Superman',
                    'desc' => 'Superman is a 2025 American superhero film based on the eponymous character from DC Comics. Written and directed by James Gunn, it is the first film in the DC Universe (DCU) and a reboot of the Superman film series.',
                    'poster' => 'https://dcanimated.com/WF/sections/releases/movies/superman2025poster13.jpg',
                    'id' => 15
                ],
                [
                    'title' => 'Final Destination Bloodlines',
                    'desc' => 'Plagued by a violent and recurring nightmare, a college student heads home to track down the one person who might be able to break the cycle of death and save her family from the grisly demise that inevitably awaits them all.',
                    'poster' => 'https://tse2.mm.bing.net/th/id/OIP.dtzFWfCx8SJPRtnahXxfLwHaJQ?pid=Api&P=0&h=220',
                    'id' => 16
                ],
                [
                    'title' => 'How to Train Your Dragon',
                    'desc' => 'On the rugged isle of Berk, a Viking boy named Hiccup defies centuries of tradition by befriending a dragon named Toothless.',
                    'poster' => 'https://mlpnk72yciwc.i.optimole.com/cqhiHLc.IIZS~2ef73/w:auto/h:auto/q:75/https://bleedingcool.com/wp-content/uploads/2025/02/HTD_OnlineOOHTag17_RGB_4.jpg',
                    'id' => 17
                ]
            ];
            foreach ($movies as $movie) { ?>
                <div class="movie-card">
                    <img class="movie-poster" src="<?php echo $movie['poster']; ?>" alt="<?php echo htmlspecialchars($movie['title']); ?>">
                    <div class="movie-info">
                        <div class="movie-title"><?php echo htmlspecialchars($movie['title']); ?></div>
                        <div class="movie-desc"><?php echo htmlspecialchars($movie['desc']); ?></div>
                        <a class="book-btn" href="booking.php?movie_id=<?php echo $movie['id']; ?>">Book Now</a>
                    </div>
                </div>
            <?php } ?>
        </div>
    </section>
    <div class="wrap">
        <section class="ftn">
            <h2>FIND TICKET NOW</h2>
            <form id="findForm" action="booking.php" method="get">
                <select id="screen" required>
                    <option value="">Location (Screen)</option>
                    <?php foreach ($screens as $sc): ?>
                        <option value="<?php echo htmlspecialchars($sc); ?>"><?php echo htmlspecialchars($sc); ?></option>
                    <?php endforeach; ?>
                </select>

                <select id="date" required>
                    <option value="">Date</option>
                    <?php foreach ($dates as $d): ?>
                        <option value="<?php echo htmlspecialchars($d); ?>"><?php echo htmlspecialchars($d); ?></option>
                    <?php endforeach; ?>
                </select>

                <select id="movie" required>
                    <option value="">Movie</option>
                </select>

                <button type="submit">Find</button>
                <input type="hidden" name="movie_id" id="movie_id">
                <input type="hidden" name="showtime_id" id="showtime_id">
            </form>
        </section>
    </div>
    <section class="movies-section">
        <div class="section-title">Upcoming Movies</div>
        <div class="movies-list">
            <?php if (!$movies): ?>
                <div style="color:#ccc;text-align:center;width:100%">No active movies found.</div>
            <?php else: ?>
                <?php foreach ($movies as $m): ?>
                    <div class="movie-card">
                        <img class="movie-poster"
                            src="<?php echo htmlspecialchars($poster); ?>"
                            alt="<?php echo htmlspecialchars($m['title']); ?>">
                        <div class="movie-info">
                            <div class="movie-title"><?php echo htmlspecialchars($m['title']); ?></div>
                            <div class="movie-desc"><?php echo htmlspecialchars($m['description'] ?? ''); ?></div>
                            <a class="book-btn" href="booking.php?movie_id=<?php echo (int)$m['id']; ?>">Book Now</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </section>
    <!-- FOOTER -->
    <footer class="footer">
        <div class="footer-links">
            <a href="about.php">About</a>
            <a href="contact.php">Contact</a>
            <a href="privacy.php">Privacy Policy</a>
            <a href="terms.php">Terms</a>
        </div>
        <div class="copyright">
            &copy; <?php echo date('Y'); ?> CineVerse. All Rights Reserved.
        </div>
    </footer>
    <script>
        // Welcome Alert on first visit
        const screenSel = document.getElementById('screen');
        const dateSel = document.getElementById('date');
        const movieSel = document.getElementById('movie');
        const movieId = document.getElementById('movie_id');
        const showId = document.getElementById('showtime_id');

        async function refreshMovies() {
            movieSel.innerHTML = '<option value="">Movie</option>';
            movieId.value = '';
            showId.value = '';
            const sc = screenSel.value,
                dt = dateSel.value;
            if (!sc || !dt) return;
            try {
                const r = await fetch(`ticket_finder.php?screen=${encodeURIComponent(sc)}&date=${encodeURIComponent(dt)}`, {
                    cache: 'no-store'
                });
                const j = await r.json();
                (j.movies || []).forEach(m => {
                    const opt = document.createElement('option');
                    opt.value = m.movie_id + '|' + m.showtime_id; // encode both
                    opt.textContent = m.title;
                    movieSel.appendChild(opt);
                });
            } catch (e) {}
        }
        screenSel.addEventListener('change', refreshMovies);
        dateSel.addEventListener('change', refreshMovies);

        movieSel.addEventListener('change', () => {
            const v = movieSel.value;
            if (!v) {
                movieId.value = '';
                showId.value = '';
                return;
            }
            const [mid, sid] = v.split('|');
            movieId.value = mid;
            showId.value = sid;
        });

        document.getElementById('findForm').addEventListener('submit', (e) => {
            if (!movieId.value || !showId.value) {
                e.preventDefault();
                alert('Please choose a movie.');
            }
        });

        // Live cart badge refresh
        async function refreshCartBadge() {
            try {
                const r = await fetch('cart_count.php', {
                    cache: 'no-store'
                });
                const j = await r.json();
                const el = document.getElementById('cartCountNav');
                if (el) el.textContent = (j.count || 0);
            } catch (e) {}
        }
        document.addEventListener('DOMContentLoaded', refreshCartBadge);

        // Profile Dropdown
        document.addEventListener('click', function(e) {
            const dropdown = document.getElementById('profileDropdown');
            const btn = document.getElementById('profileBtn');
            if (!dropdown || !btn) return;
            if (btn.contains(e.target)) dropdown.classList.toggle('open');
            else if (!dropdown.contains(e.target)) dropdown.classList.remove('open');
        });

        // Welcome (first visit)
        document.addEventListener('DOMContentLoaded', function() {
            if (!localStorage.getItem('visited')) {
                setTimeout(() => {
                    alert("Welcome to CineVerse! Enjoy a seamless movie booking experience.");
                }, 600);
                localStorage.setItem('visited', 'yes');
            }
        });

        // Optional polling (if other pages update cart via AJAX frequently)
        setInterval(refreshCartBadge, 5000);
    </script>
</body>

</html>