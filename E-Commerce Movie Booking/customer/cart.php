<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: ..//login.php");
    exit;
}
$cart = $_SESSION['cart'] ?? [];
$user = $_SESSION['user'];
$profile_img = !empty($user['profile_img']) ? $user['profile_img'] : '..//image/KBZ.png';
$username = htmlspecialchars($user['username']);
$email = htmlspecialchars($user['email']);
$cart_count = count($cart);

// Dummy movies data (should match booking.php)
$movies = [
    10 => [
        'title' => 'Oppenheimer',
        'poster' => 'https://images4.alphacoders.com/132/thumb-1920-1326785.jpeg'
    ],
    11 => [
        'title' => 'Inside Out 2',
        'poster' => 'https://ik.imagekit.io/9ifn2ouyo26/movies/inside-out-2/inside-out-2-poster.jpg'
    ],
    12 => [
        'title' => 'Spider-Man: No Way Home',
        'poster' => 'https://images-wixmp-ed30a86b8c4ca887773594c2.wixmp.com/f/5a7382a8-7e17-48bb-9295-77dc9a4f446f/deulcki-8ebf0c6a-7621-4078-aef2-5530bbf04de4.jpg/v1/fill/w_1280,h_1974,q_75,strp/spider_man___no_way_home___poster_3_by_rosereystock_deulcki-fullview.jpg?token=eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9.eyJzdWIiOiJ1cm46YXBwOjdlMGQxODg5ODIyNjQzNzNhNWYwZDQxNWVhMGQyNmUwIiwiaXNzIjoidXJuOmFwcDo3ZTBkMTg4OTgyMjY0MzczYTVmMGQ0MTVlYTBkMjZlMCIsIm9iaiI6W1t7ImhlaWdodCI6Ijw9MTk3NCIsInBhdGgiOiJcL2ZcLzVhNzM4MmE4LTdlMTctNDhiYi05Mjk1LTc3ZGM5YTRmNDQ2ZlwvZGV1bGNraS04ZWJmMGM2YS03NjIxLTQwNzgtYWVmMi01NTMwYmJmMDRkZTQuanBnIiwid2lkdGgiOiI8PTEyODAifV1dLCJhdWQiOlsidXJuOnNlcnZpY2U6aW1hZ2Uub3BlcmF0aW9ucyJdfQ.fkGJfrAPitYTvUUlGnMue_aRu7Znswx-JJSiS4UvLxg',
    ],
    13 => [
        'title' => 'Dune: Part Two',
        'poster' => 'https://image.tmdb.org/t/p/original/czembW0Rk1Ke7lCJGahbOhdCuhV.jpg',
    ],
    14 => [
        'title' => 'Mission: Impossible – Dead Reckoning',
        'poster' => 'https://www.mauvais-genres.com/41687-thickbox_default/mission-impossible-dead-reckoning-part-1-affiche-de-film-120x160-cm-2023-tom-cruise-christopher-mcquarrie.jpg',
    ],
    15 => [
        'title' => 'Superman',
        'poster' => 'https://dcanimated.com/WF/sections/releases/movies/superman2025poster13.jpg',
    ],
    16 => [
        'title' => 'Final Destination Bloodlines',
        'poster' => 'https://tse2.mm.bing.net/th/id/OIP.dtzFWfCx8SJPRtnahXxfLwHaJQ?pid=Api&P=0&h=220',
    ],
    17 => [
        'title' => 'How to Train Your Dragon',
        'poster' => 'https://mlpnk72yciwc.i.optimole.com/cqhiHLc.IIZS~2ef73/w:auto/h:auto/q:75/https://bleedingcool.com/wp-content/uploads/2025/02/HTD_OnlineOOHTag17_RGB_4.jpg',
    ],
];

$seat_price = 6500;

// Remove item from cart
if (isset($_GET['remove']) && isset($cart[$_GET['remove']])) {
    unset($_SESSION['cart'][$_GET['remove']]);
    header("Location: cart.php");
    exit;
}

// Clear cart
if (isset($_GET['clear'])) {
    $_SESSION['cart'] = [];
    header("Location: cart.php");
    exit;
}

// For demo: If POST, add item (simulate AJAX from booking page)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $cartItem = [
        'movie_id' => intval($_POST['movie_id']),
        'showtime' => $_POST['showtime'],
        'seats'    => $_POST['seats']
    ];
    $_SESSION['cart'][] = $cartItem;
    echo json_encode(['success' => true, 'cart_count' => count($_SESSION['cart'])]);
    exit;
}

// Calculate summary
$total = 0;
foreach ($cart as $item) {
    $seatsArr = explode(',', $item['seats']);
    $total += $seat_price * count($seatsArr);
}

// Cart count for nav
$cart_count = count($cart);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Cart | CineVerse</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@700&family=Quicksand:wght@500;700&display=swap" rel="stylesheet">
    <style>
        body {
            background: #10101a;
            font-family: 'Quicksand', 'Montserrat', Arial, sans-serif;
            color: #f6f6f6;
            margin: 0;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        .navbar {
            background: rgba(22, 22, 34, 0.98);
            box-shadow: 0 6px 32px 0 rgba(34, 34, 61, 0.14);
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 40px;
            min-height: 66px;
        }

        .logo img {
            height: 140px;
            max-width: 220px;
            margin-top: -25px;
            margin-bottom: -25px;
        }

        .nav-links {
            display: flex;
            gap: 24px;
        }

        .nav-links a {
            text-decoration: none;
            color: #b0b0b0;
            font-weight: 700;
            font-size: 1rem;
            padding: 7px 16px;
            border-radius: 7px;
        }

        .nav-links a.active,
        .nav-links a:hover {
            background: #e50914;
            color: #fff;
        }

        .cart-btn {
            background: #e50914;
            color: #fff;
            border: none;
            border-radius: 10px;
            padding: 7px 16px;
            font-size: 1rem;
            font-weight: 700;
            box-shadow: 0 2px 8px #e5091422;
            position: relative;
        }

        .cart-btn:hover {
            background: #b0060f;
        }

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

        main {
            flex: 1;
            width: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .cart-container {
            background: #19192a;
            border-radius: 22px;
            margin: 46px auto 32px auto;
            padding: 36px 32px 24px 32px;
            max-width: 600px;
            width: 98vw;
            box-shadow: 0 8px 48px #19192a44;
            animation: cartpop 0.6s cubic-bezier(.13, .84, .52, 1.02);
        }

        @keyframes cartpop {
            from {
                opacity: 0;
                transform: scale(0.97) translateY(40px);
            }

            to {
                opacity: 1;
                transform: scale(1) translateY(0);
            }
        }

        .cart-title {
            font-family: 'Montserrat', sans-serif;
            font-size: 1.5rem;
            font-weight: 900;
            color: #ffe81f;
            text-align: center;
            margin-bottom: 18px;
            letter-spacing: 0.7px;
        }

        .cart-list {
            width: 100%;
            margin-bottom: 20px;
            border-radius: 14px;
            background: #232336;
            box-shadow: 0 2px 12px #e5091422;
            padding: 10px 0 5px 0;
            max-height: 330px;
            overflow-y: auto;
        }

        .cart-item {
            display: flex;
            align-items: center;
            padding: 9px 18px;
            border-bottom: 1.2px solid #222;
            gap: 15px;
            position: relative;
            animation: fadein 0.7s cubic-bezier(.13, .84, .52, 1.02);
        }

        .cart-item:last-child {
            border-bottom: none;
        }

        .cart-item img {
            width: 56px;
            height: 76px;
            object-fit: cover;
            border-radius: 8px;
            box-shadow: 0 1px 8px #19192a33;
        }

        .cart-item-info {
            flex: 1;
            display: flex;
            flex-direction: column;
            gap: 2px;
        }

        .cart-movie-title {
            font-family: 'Montserrat', sans-serif;
            font-size: 1.11rem;
            color: #ffe81f;
            font-weight: 700;
            margin-bottom: 2px;
        }

        .cart-showtime,
        .cart-seats,
        .cart-price {
            font-size: 0.98rem;
            color: #f6f6f6;
        }

        .cart-seats {
            color: #ffe81f;
        }

        .cart-remove-btn {
            background: none;
            border: none;
            color: #e50914;
            font-size: 1.4rem;
            font-weight: bold;
            cursor: pointer;
            margin-left: 7px;
            transition: color 0.15s;
        }

        .cart-remove-btn:hover {
            color: #ffe81f;
        }

        .cart-actions {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 12px;
        }

        .clear-cart-btn {
            background: #232336;
            color: #e50914;
            border: 1.3px solid #e50914;
            border-radius: 8px;
            padding: 8px 22px;
            font-size: 1rem;
            font-weight: 700;
            cursor: pointer;
            transition: background 0.18s, color 0.18s;
        }

        .clear-cart-btn:hover {
            background: #e50914;
            color: #fff;
        }

        .cart-total {
            font-size: 1.13rem;
            font-family: 'Montserrat', sans-serif;
            color: #ffe81f;
            font-weight: 800;
        }

        .proceed-btn {
            background: linear-gradient(90deg, #e50914 60%, #ffe81f 100%);
            color: #19192a;
            border: none;
            border-radius: 11px;
            padding: 14px 0;
            font-size: 1.13rem;
            font-weight: 900;
            width: 100%;
            cursor: pointer;
            margin-top: 20px;
            letter-spacing: 0.8px;
            box-shadow: 0 2px 12px #e5091440;
            transition: background 0.18s, color 0.18s, transform 0.14s;
        }

        .proceed-btn:active {
            transform: scale(0.97);
        }

        .cart-empty-msg {
            color: #ffe81f;
            text-align: center;
            font-size: 1.17rem;
            margin: 30px 0 30px 0;
            font-family: 'Montserrat', sans-serif;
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

        @media (max-width: 700px) {
            .cart-container {
                padding: 18px 2vw 14px 2vw;
            }

            .cart-item img {
                width: 32px;
                height: 44px;
            }

            .cart-title {
                font-size: 1.1rem;
            }
        }
    </style>
</head>

<body>
    <nav class="navbar">
        <a class="logo" href="index.php" title="CineVerse Home">
            <img src="..//image/logo.png">
        </a>
        <div class="nav-links">
            <a href="movies.php">Movies</a>
            <a href="history.php">History</a>
            <a href="about.php">About</a>
        </div>
        <div class="nav-actions">
            <div class="profile-dropdown" id="profileDropdown">
                <button class="profile-btn" id="profileBtn" type="button">
                    <img class="profile-img" src="<?php echo $profile_img; ?>" alt="Profile">
                    <span><?php echo $username; ?></span>
                    <span class="profile-arrow">▼</span>
                </button>
                <div class="dropdown-content" id="profileDropdownContent">
                    <div class="profile-info">
                        <img class="profile-img-lg" src="<?php echo $profile_img; ?>" alt="Profile">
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
                <?php if ($cart_count > 0): ?>
                    <span class="cart-count-badge" id="cartCountNav"><?php echo $cart_count; ?></span>
                <?php endif; ?>
            </a>
        </div>
    </nav>
    <main>
        <div class="cart-container">
            <div class="cart-title">🛒 Your Cart</div>
            <?php if (count($cart) === 0): ?>
                <div class="cart-empty-msg">Your cart is empty.<br>Go add some tickets!</div>
            <?php else: ?>
                <div class="cart-list">
                    <?php foreach ($cart as $idx => $item):
                        $mid = $item['movie_id'];
                        $seatsArr = explode(',', $item['seats']);
                        $price = count($seatsArr) * $seat_price;
                    ?>
                        <div class="cart-item">
                            <img src="<?php echo $movies[$mid]['poster']; ?>" alt="">
                            <div class="cart-item-info">
                                <div class="cart-movie-title"><?php echo htmlspecialchars($movies[$mid]['title']); ?></div>
                                <div class="cart-showtime"><strong>Showtime:</strong> <?php echo htmlspecialchars($item['showtime']); ?></div>
                                <div class="cart-seats"><strong>Seats:</strong> <?php echo htmlspecialchars($item['seats']); ?></div>
                                <div class="cart-price"><strong>Price:</strong> <?php echo $price; ?> MMK</div>
                            </div>
                            <form method="get" style="margin:0;">
                                <input type="hidden" name="remove" value="<?php echo $idx; ?>">
                                <button type="submit" class="cart-remove-btn" title="Remove">&times;</button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="cart-actions">
                    <form method="get" style="display:inline;">
                        <button class="clear-cart-btn" name="clear" value="1" onclick="return confirm('Clear your cart?');">Clear Cart</button>
                    </form>
                    <div class="cart-total">
                        Total: <?php echo $total; ?> MMK
                    </div>
                </div>
                <form action="payment.php" method="get">
                    <?php foreach ($cart as $item): ?>
                        <input type="hidden" name="movie_id[]" value="<?php echo $item['movie_id']; ?>">
                        <input type="hidden" name="showtime[]" value="<?php echo htmlspecialchars($item['showtime']); ?>">
                        <input type="hidden" name="seats[]" value="<?php echo htmlspecialchars($item['seats']); ?>">
                    <?php endforeach; ?>
                    <input type="hidden" name="total" value="<?php echo $total; ?>">
                    <button class="proceed-btn" type="submit">Proceed to Payment</button>
                </form>
            <?php endif; ?>
        </div>
    </main>
    <footer class="footer" style="background:#161622;color:#888;padding:18px;text-align:center;margin-top:auto;">
        &copy; <?php echo date("Y"); ?> CineVerse. All Rights Reserved.
    </footer>
    <script>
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
        // Profile Dropdown JS
        document.addEventListener('DOMContentLoaded', function() {
            const profileDropdown = document.getElementById('profileDropdown');
            const profileBtn = document.getElementById('profileBtn');
            document.addEventListener('click', function(e) {
                if (profileBtn.contains(e.target)) {
                    profileDropdown.classList.toggle('open');
                } else if (!profileDropdown.contains(e.target)) {
                    profileDropdown.classList.remove('open');
                }
            });
        });
    </script>
</body>

</html>