<?php
if (session_status() === PHP_SESSION_NONE) session_start();
// ROLE-BASED REDIRECT
$__role = $_SESSION['role'] ?? ($_SESSION['user']['role'] ?? null);
if ($__role === 'customer') { header('Location: /customer/index.php'); exit; }
if ($__role === 'admin')    { header('Location: /admin/admin_dashboard.php'); exit; }
if (session_status() === PHP_SESSION_NONE) if (session_status() === PHP_SESSION_NONE) session_start();

$LOGGED_IN = isset($_SESSION['user_id']);
$USER_NAME = $_SESSION['user_name'] ?? '';
$ROLE      = $_SESSION['role'] ?? 'customer'; // 'admin' or 'customer'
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
        html, body {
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
            background: rgba(22,22,34,0.98);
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
        .nav-links a.active, .nav-links a:hover {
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
        }
        .cart-btn:hover, .cart-btn:focus {
            background: var(--primary-dark);
            transform: scale(1.05);
        }
        /* HERO MOVIE BACKGROUND */
        .movie-bg {
            min-height: 100vh;
            width: 100vw;
            background-image: linear-gradient(90deg,rgba(10,10,19,0.8) 8%,rgba(10,10,19,0.10)), url('https://media.formula1.com/image/upload/t_16by9Centre/f_auto/q_auto/v1741890645/fom-website/2025/F1%20movie/f1_movie_poster16x9%20(1).jpg');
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
            text-shadow: 0 2px 14px #b0060f66,0 1px 2px #111c;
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
            min-height: 440px; /* ensures all cards are same height */
        }
        .movie-card:hover {
            box-shadow: 0 10px 32px 0 rgba(229,9,20,0.19);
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
            min-height: 145px; /* ensures info area is equal height */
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
            background: linear-gradient(90deg,var(--primary) 60%,var(--accent) 100%);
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
            background: linear-gradient(90deg,var(--accent) 40%, var(--primary) 100%);
            color: #fff;
            transform: scale(1.04);
        }
        /* MODAL STYLES - Transparent Glassmorphism */
        .modal-backdrop {
            position: fixed;
            top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(34, 34, 61, 0.35);
            z-index: 1000;
            display: none;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            backdrop-filter: blur(3px);
        }
        .modal-backdrop.active {
            display: flex;
        }
        .modal-box {
            background: rgba(34,34,61,0.23);
            border-radius: 24px;
            box-shadow: 0 16px 48px 0 rgba(229, 9, 20, 0.18), 0 2px 8px 0 rgba(0,0,0,0.10);
            width: 350px;
            max-width: 95vw;
            padding: 40px 35px 28px 35px;
            position: relative;
            animation: modalpop 0.25s cubic-bezier(.12,.84,.52,1.02);
            backdrop-filter: blur(28px) saturate(140%);
            border: 1.5px solid rgba(255,255,255,0.11);
            box-sizing: border-box;
        }
        @keyframes modalpop {
            0% {transform: scale(0.8) translateY(40px); opacity:0;}
            100% {transform: scale(1) translateY(0); opacity:1;}
        }
        .modal-close {
            position: absolute;
            right: 18px;
            top: 16px;
            background: none;
            border: none;
            font-size: 1.3rem;
            color: #fff;
            cursor: pointer;
            transition: color 0.2s;
            z-index: 2;
        }
        .modal-close:hover {
            color: var(--accent);
        }
        .modal-tabs {
            display: flex;
            gap: 0;
            margin-bottom: 24px;
            background: rgba(255,255,255,0.10);
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 1px 4px 0 rgba(80,80,100,0.04);
        }
        .modal-tab {
            flex: 1;
            padding: 13px 0;
            text-align: center;
            font-weight: 700;
            font-family: 'Montserrat', sans-serif;
            font-size: 1.07rem;
            color: #fff;
            background: none;
            border: none;
            border-bottom: 2.5px solid transparent;
            cursor: pointer;
            transition: color 0.2s, border 0.2s, background 0.18s;
            letter-spacing: 0.5px;
            outline: none;
        }
        .modal-tab.active {
            color: var(--accent);
            border-bottom: 2.5px solid var(--accent);
            background: rgba(255,255,255,0.18);
        }
        .modal-form {
            display: flex;
            flex-direction: column;
            gap: 18px;
        }
        .modal-form input[type="text"], .modal-form input[type="email"], .modal-form input[type="password"] {
            padding: 11px 16px;
            border-radius: 11px;
            border: 1.4px solid rgba(255,255,255,0.22);
            font-size: 1rem;
            background: rgba(255,255,255,0.59);
            color: #22223b;
            box-shadow: 0 2px 8px #22223b13;
            transition: border 0.2s, background 0.18s;
            outline: none;
        }
        .modal-form input:focus {
            border: 1.7px solid var(--primary);
            background: rgba(255,255,255,0.80);
        }
        .modal-form label {
            font-size: 1rem;
            color: #fff;
            margin-bottom: 2px;
            font-family: 'Montserrat', sans-serif;
            letter-spacing: 0.3px;
        }
        .modal-form .modal-submit {
            background: linear-gradient(90deg, var(--primary) 60%, var(--accent) 100%);
            color: #fff;
            border: none;
            border-radius: 8px;
            padding: 11px 0;
            font-size: 1.1rem;
            font-weight: 700;
            cursor: pointer;
            box-shadow: 0 2px 8px #e5091440;
            letter-spacing: 0.7px;
            margin-top: 6px;
            transition: background 0.18s, transform 0.14s;
        }
        .modal-form .modal-submit:hover, .modal-form .modal-submit:focus {
            background: linear-gradient(90deg, var(--accent) 40%, var(--primary) 100%);
            transform: scale(1.035);
        }
        .modal-form .modal-link {
            text-align: center;
            font-size: 0.98rem;
            color: var(--primary-dark);
            cursor: pointer;
            margin-top: -5px;
        }
        .modal-form input, .modal-form label, .modal-form .modal-submit {
            animation: fadein 0.5s cubic-bezier(.12,.84,.52,1.02);
        }
        @keyframes fadein {
            from { opacity: 0; transform: translateY(20px);}
            to { opacity: 1; transform: none;}
        }
        /* Responsive Adjustments */
        @media (max-width: 900px) {
            .navbar { padding: 0 10px; }
            .movie-bg .bg-title { font-size: 1.7rem; }
            .movies-section { width: 99%; }
            .section-title { font-size: 1.15rem; }
        }
        @media (max-width: 650px) {
            .movie-bg .bg-title { font-size: 1.09rem; }
            .movie-bg { padding: 13px 2vw 13px 2vw; }
            .movies-list { grid-template-columns: 1fr; }
            .movie-poster { height: 165px;}
            .section-title { font-size: 0.99rem; }
            .modal-box { padding: 18px 6vw 16px 6vw; }
        }
        ::-webkit-scrollbar { width: 10px; background: #19192a; }
        ::-webkit-scrollbar-thumb { background: #232336; border-radius: 8px; }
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
    </style>
</head>
<body>
    <!-- NAVBAR -->
    <nav class="navbar">
        <a class="logo" href="main.php" title="CineVerse Home">
            <img src="image/logo.png">
        </a>
        <div class="nav-links">
            <a href="movies.php" class="active">Movies</a>
            <a href="history.php">History</a>
            <a href="about.php">Theaters</a>
            <?php if ($LOGGED_IN): ?>
            <?php if ($ROLE === 'admin'): ?>
                <a href="/admin/admin_dashboard.php">Admin</a>
            <?php else: ?>
                <a href="/customer/index.php">Customer</a>
            <?php endif; ?>
                <a href="#" title="Account">Hello, <?= htmlspecialchars($USER_NAME ?: 'User') ?></a>
                <a href="/logout.php">Logout</a>
            <?php else: ?>
                <a href="#" id="openLoginModalBtn">Login</a>
            <?php endif; ?>
        </div>

        <div class="nav-actions">
            <form class="search-container" action="search.php" method="get" autocomplete="off">
                <input type="text" name="query" placeholder="Search movies..." required>
                <button type="submit" title="Search"><span>🔍</span></button>
            </form>
            <a class="cart-btn" href="chatbot.php" title="View Cart">
                <span>🤖</span> Chat Bot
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
    <!-- LOGIN / SIGN UP MODAL -->
    <div id="loginModalBackdrop" class="modal-backdrop" tabindex="-1" aria-modal="true" role="dialog">
        <div class="modal-box" role="document" aria-labelledby="loginModalTitle">
            <button class="modal-close" id="closeLoginModalBtn" title="Close">&times;</button>
            <div class="modal-tabs">
                <button class="modal-tab active" id="loginTabBtn" type="button">Login</button>
                <button class="modal-tab" id="signupTabBtn" type="button">Sign Up</button>
            </div>
            <div id="loginFormWrap">
                <form class="modal-form" action="login.php" method="POST" autocomplete="off">
                    <label for="login-email">Email</label>
                    <input type="email" id="login-email" name="email" placeholder="Enter your email" required>
                    <label for="login-password">Password</label>
                    <input type="password" id="login-password" name="password" placeholder="Enter your password" required>
                    <button class="modal-submit" type="submit">Login</button>
                </form>
            </div>
            <div id="signupFormWrap" style="display:none;">
                <form class="modal-form" action="signup.php" method="POST" autocomplete="off">
                    <label for="signup-name">Full Name</label>
                    <input type="text" id="signup-name" name="name" placeholder="Enter your full name" required>
                    <label for="signup-email">Email</label>
                    <input type="email" id="signup-email" name="email" placeholder="Enter your email" required>
                    <label for="signup-password">Password</label>
                    <input type="password" id="signup-password" name="password" placeholder="Create a password" required>
                    <button class="modal-submit" type="submit">Sign Up</button>
                </form>
            </div>
        </div>
    </div>
    <!-- FOOTER -->
    <footer class="footer">
        <div class="footer-links">
            <a href="about.php">About</a>
            <a href="contact.php">Contact</a>
            <a href="privacy.php">Privacy Policy</a>
            <a href="terms.php">Terms</a>
        </div>
        <div class="copyright">
            &copy; <?php echo date("Y"); ?> CineVerse. All Rights Reserved.
        </div>
    </footer>
    <script>
        // Welcome Alert on first visit
        document.addEventListener('DOMContentLoaded', function() {
            if (!localStorage.getItem('visited')) {
                setTimeout(() => {
                    alert("Welcome to CineVerse! Enjoy a seamless movie booking experience.");
                }, 600);
                localStorage.setItem('visited', 'yes');
            }
        });
         const LOGGED_IN = <?= $LOGGED_IN ? 'true' : 'false' ?>;
  // If not logged in, clicking Book Now opens the login modal instead of navigating
         if (!LOGGED_IN) {
            document.querySelectorAll('.book-btn').forEach(btn => {
             btn.addEventListener('click', (e) => {
            e.preventDefault();
        // open login modal
        document.getElementById('loginModalBackdrop').classList.add('active');
        document.getElementById('loginTabBtn').classList.add('active');
        document.getElementById('signupTabBtn').classList.remove('active');
        document.getElementById('loginFormWrap').style.display = 'block';
        document.getElementById('signupFormWrap').style.display = 'none';
        setTimeout(()=>document.getElementById('login-email').focus(), 180);
      });
    });
  }

        // Modal logic
        const openBtn = document.getElementById('openLoginModalBtn');
        const backdrop = document.getElementById('loginModalBackdrop');
        const closeBtn = document.getElementById('closeLoginModalBtn');
        const loginTab = document.getElementById('loginTabBtn');
        const signupTab = document.getElementById('signupTabBtn');
        const loginFormWrap = document.getElementById('loginFormWrap');
        const signupFormWrap = document.getElementById('signupFormWrap');

        openBtn.addEventListener('click', function(e) {
            e.preventDefault();
            backdrop.classList.add('active');
            loginTab.classList.add('active');
            signupTab.classList.remove('active');
            loginFormWrap.style.display = 'block';
            signupFormWrap.style.display = 'none';
            setTimeout(() => {
                document.getElementById('login-email').focus();
            }, 220);
        });
        closeBtn.addEventListener('click', function() {
            backdrop.classList.remove('active');
        });
        backdrop.addEventListener('click', function(e) {
            if (e.target === backdrop) {
                backdrop.classList.remove('active');
            }
        });
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') backdrop.classList.remove('active');
        });
        loginTab.addEventListener('click', function() {
            loginTab.classList.add('active');
            signupTab.classList.remove('active');
            loginFormWrap.style.display = 'block';
            signupFormWrap.style.display = 'none';
            setTimeout(() => {
                document.getElementById('login-email').focus();
            }, 120);
        });
        signupTab.addEventListener('click', function() {
            signupTab.classList.add('active');
            loginTab.classList.remove('active');
            signupFormWrap.style.display = 'block';
            loginFormWrap.style.display = 'none';
            setTimeout(() => {
                document.getElementById('signup-name').focus();
            }, 120);
        });
    </script>
</body>
</html>