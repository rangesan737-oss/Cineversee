<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['user'])) {
    header("Location: ../login.php");
    exit;
}
$user = $_SESSION['user'];
$profile_img = !empty($user['profile_img']) ? $user['profile_img'] : 'image/default-profile.png';
$username = htmlspecialchars($user['username'] ?: ($user['email'] ?? 'User'));
$email = htmlspecialchars($user['email'] ?? '');
$cart_count = isset($_SESSION['cart']) ? count($_SESSION['cart']) : 0;

// Dummy movie data for demo (copy this from your booking.php to keep in sync)
$movies = [
    10 => [
        'title' => 'Oppenheimer',
        'poster' => 'https://images4.alphacoders.com/132/thumb-1920-1326785.jpeg'
    ],
    11 => [
        'title' => 'Inside Out 2',
        'poster' => 'https://ik.imagekit.io/9ifn2ouyo26/movies/inside-out-2/inside-out-2-poster.jpg'
    ],
];
$seat_price = 6500;

// Get booking info from GET (support both string and array)
$movie_id = isset($_GET['movie_id']) ? intval($_GET['movie_id']) : 0;
$showtime = $_GET['showtime'] ?? '';
if (is_array($showtime)) { $showtime = reset($showtime) ?: ''; }

$seats = $_GET['seats'] ?? '';
$seatsArr = [];
if (is_array($seats)) {
    // seats[]=A1&seats[]=A2 style
    foreach ($seats as $s) {
        $s = trim((string)$s);
        if ($s !== '') $seatsArr[] = $s;
    }
} elseif (is_string($seats) && $seats !== '') {
    // seats=A1,A2 style
    $tmp = explode(',', $seats);
    foreach ($tmp as $s) {
        $s = trim($s);
        if ($s !== '') $seatsArr[] = $s;
    }
}
$seatsArr = array_values(array_unique($seatsArr));

$movie = isset($movies[$movie_id]) ? $movies[$movie_id] : null;
$total = $seat_price * count($seatsArr);

// Payment methods (each with name, icon, and QR img)
$payment_methods = [
    [
        'id' => 'kbzpay',
        'name' => 'KBZ Pay',
        'icon' => 'image/KBZ.png',
        'qr'   => 'image/KBZ_QR.png'
    ],
    [
        'id' => 'wavepay',
        'name' => 'WavePay',
        'icon' => 'image/Wave.png',
        'qr'   => 'image/Wave_QR.png'
    ],
    [
        'id' => 'cbpay',
        'name' => 'CB Pay',
        'icon' => 'image/CB.png',
        'qr'   => 'image/CB_QR.png'
    ]
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Payment | CineVerse</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@700&family=Quicksand:wght@500;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Quicksand', 'Montserrat', Arial, sans-serif;
            margin: 0;
            background: transparent;
        }
        .popup-backdrop {
            position: fixed;
            inset: 0;
            background: rgba(40,40,60,0.55);
            backdrop-filter: blur(4px);
            z-index: 9999;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: opacity 0.3s;
        }
        .payment-popup {
            background: linear-gradient(135deg, #2d2d44 60%, #19192a 100%);
            border-radius: 32px;
            box-shadow: 0 8px 48px #19192a44;
            padding: 44px 32px 32px 32px;
            width: 98vw;
            max-width: 420px;
            min-width: 300px;
            position: relative;
            animation: popupShow 0.45s cubic-bezier(.13,.84,.52,1.02);
        }
        @keyframes popupShow {
            0% {transform: scale(0.9) translateY(40px); opacity:0;}
            100% {transform: scale(1) translateY(0); opacity:1;}
        }
        .popup-close {
            position: absolute;
            top: 16px; right: 18px;
            background: none;
            border: none;
            font-size: 2rem;
            color: #ffe81f;
            cursor: pointer;
            z-index: 10;
            transition: color 0.13s;
        }
        .popup-close:hover { color: #fff; }
        .popup-header {
            display: flex;
            flex-direction: column;
            align-items: center;
            margin-bottom: 18px;
        }
        .popup-header img {
            width: 85px;
            height: 110px;
            object-fit: cover;
            border-radius: 14px;
            margin-bottom: 9px;
            box-shadow: 0 2px 18px #19192a33;
        }
        .popup-header .movie-title {
            color: #ffe81f;
            font-family: 'Montserrat',sans-serif;
            font-size: 1.23rem;
            font-weight: 900;
            text-align: center;
        }
        .popup-summary {
            text-align: center;
            margin-bottom: 16px;
            font-size: 1.05rem;
            color: #f8f8f8;
        }
        .popup-summary p {
            margin: 8px 0;
        }
        .payment-methods-list {
            display: flex;
            gap: 12px;
            justify-content: center;
            margin-bottom: 18px;
        }
        .pay-method-card {
            background: #272744;
            border: 2.4px solid #232336;
            border-radius: 14px;
            padding: 11px 10px 10px 10px;
            min-width: 90px;
            display: flex;
            flex-direction: column;
            align-items: center;
            cursor: pointer;
            transition: border 0.16s, background 0.14s, box-shadow 0.15s;
            box-shadow: 0 2px 8px #19192a22;
            outline: none;
        }
        .pay-method-card.selected, .pay-method-card:focus {
            border: 2.6px solid #ffe81f;
            background: #19192a;
            box-shadow: 0 2px 24px #ffe81f33;
        }
        .pay-method-card img {
            width: 40px;
            height: 40px;
            object-fit: contain;
            border-radius: 8px;
            margin-bottom: 4px;
            background: #fff;
        }
        .pay-method-card .pm-name {
            color: #ffe81f;
            font-family: 'Montserrat',sans-serif;
            font-size: 1rem;
            font-weight: 700;
            text-align: center;
        }
        .payment-qr-area {
            display: flex;
            flex-direction: column;
            align-items: center;
            margin-bottom: 10px;
            margin-top: 10px;
            animation: fadeqr 0.4s cubic-bezier(.12,.84,.52,1.02);
        }
        @keyframes fadeqr {
            from { opacity: 0; transform: scale(0.8);}
            to { opacity: 1; transform: scale(1);}
        }
        .payment-qr-area img {
            width: 140px;
            height: 140px;
            object-fit: contain;
            border-radius: 14px;
            background: #fff;
            box-shadow: 0 2px 16px #ffe81f22;
            margin-bottom: 6px;
        }
        .pay-form label {
            display: block;
            font-size: 1rem;
            color: #ffe81f;
            font-family: 'Montserrat',sans-serif;
            margin-bottom: 2px;
            margin-top: 10px;
            text-align: left;
        }
        .pay-form input[type="text"], .pay-form input[type="password"] {
            width: 100%;
            padding: 11px;
            border-radius: 9px;
            border: 1.5px solid #444;
            background: #181824;
            color: #fff;
            margin-bottom: 9px;
            font-size: 1.04rem;
            transition: border 0.18s;
        }
        .pay-form input:focus {
            border: 1.7px solid #ffe81f;
            background: #232336;
        }
        .pay-btn {
            background: linear-gradient(90deg,#e50914 60%,#ffe81f 100%);
            color: #19192a;
            border: none;
            border-radius: 10px;
            padding: 15px 0;
            font-size: 1.15rem;
            font-weight: 900;
            width: 100%;
            cursor: pointer;
            letter-spacing: 0.7px;
            margin-top: 12px;
            transition: background 0.18s, color 0.18s, transform 0.14s;
            box-shadow: 0 2px 8px #e5091440;
        }
        .pay-btn:active {
            transform: scale(0.97);
        }
        .pay-success {
            text-align: center;
            color: #ffe81f;
            font-family: 'Montserrat',sans-serif;
            font-size: 1.17rem;
            margin-top: 17px;
            animation: fadeqr 0.7s cubic-bezier(.12,.84,.52,1.02);
        }
        .cancel-btn {
            background: linear-gradient(90deg,#e50914 60%,#ffe81f 100%);
            color: #19192a;
            border: none;
            border-radius: 10px;
            padding: 15px 0;
            font-size: 1.15rem;
            font-weight: 900;
            width: 100%;
            cursor: pointer;
            letter-spacing: 0.7px;
            margin-top: 12px;
            transition: background 0.18s, color 0.18s, transform 0.14s;
            box-shadow: 0 2px 8px #e5091440;
        }
        .cancel-btn:active {
            transform: scale(0.97);
        }
        /* Accessibility improvement for focus ring on cards */
        .pay-method-card:focus-visible {
            outline: 2px solid #ffe81f;
            outline-offset: 2px;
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
        /* Responsive for mobile */
        @media (max-width: 480px) {
            .payment-popup {
                max-width: 98vw;
                min-width: 0;
                padding: 22px 8vw 20px 8vw;
            }
            .payment-qr-area img {
                width: 100px; height: 100px;
            }
        }
    </style>
</head>
<body>
<div class="popup-backdrop" id="popupBackdrop" role="dialog" aria-modal="true">
    <div class="payment-popup" id="paymentPopup">
        <button class="popup-close" id="closePopupBtn" title="Close" aria-label="Close">&times;</button>
        <div class="popup-header">
            <?php if($movie): ?>
            <img src="<?php echo $movie['poster']; ?>" alt="<?php echo htmlspecialchars($movie['title']); ?>">
            <div class="movie-title"><?php echo htmlspecialchars($movie['title']); ?></div>
            <?php endif; ?>
        </div>
        <div class="popup-summary">
            <p><b>Showtime:</b> <?php echo htmlspecialchars($showtime); ?></p>
            <p><b>Seats:</b> <?php echo !empty($seatsArr) ? htmlspecialchars(implode(', ', $seatsArr)) : '-'; ?></p>
            <p><b>Total:</b> <span style="color:#ffe81f;"><?php echo $total; ?> MMK</span></p>
        </div>
        <div class="pay-section-title" style="text-align:center;margin-bottom:9px;">Choose Payment Method</div>
        <div class="payment-methods-list" id="pmList">
            <?php foreach ($payment_methods as $method): ?>
                <div class="pay-method-card" tabindex="0" data-method="<?php echo $method['id']; ?>" data-qr="<?php echo $method['qr']; ?>" aria-label="<?php echo htmlspecialchars($method['name']); ?>">
                    <img src="<?php echo $method['icon']; ?>" alt="<?php echo htmlspecialchars($method['name']); ?>">
                    <span class="pm-name"><?php echo htmlspecialchars($method['name']); ?></span>
                </div>
            <?php endforeach; ?>
        </div>
        <form class="pay-form" id="payForm" autocomplete="off">
            <input type="hidden" name="movie_id" value="<?php echo $movie_id; ?>">
            <input type="hidden" name="showtime" value="<?php echo htmlspecialchars($showtime); ?>">
            <input type="hidden" name="seats" value="<?php echo htmlspecialchars(implode(',', $seatsArr)); ?>">
            <input type="hidden" name="total" value="<?php echo $total; ?>">
            <input type="hidden" name="pay_method" id="payMethodInput" required>
            <div id="paymentQR"></div>
            <div id="paymentDetails"></div>
            <label for="userPassword">Confirm your password</label>
            <input type="password" id="userPassword" name="userPassword" placeholder="Enter your password" required autocomplete="current-password">
            <button class="cancel-btn" type="button" id="cancelBtn" onclick="location.href='cart.php';">Cancel</button>
            <button class="pay-btn" type="submit" id="payBtn" disabled>Pay Now</button>
        </form>
        <div class="pay-success" id="paySuccess" style="display:none;">
            <span>🎉 Payment successful!<br>Your booking is confirmed.</span>
            <div id="confirmationCodeMsg" style="margin-top:10px;"></div>
        </div>
    </div>
</div>
<script>
    async function refreshCartBadge(){
      try {
        const r = await fetch('../cart_count.php', {cache:'no-store'});
        const j = await r.json();
        const el = document.getElementById('cartCount');
        if (el) el.textContent = (j.count||0);
      } catch(e){}
    }
    document.addEventListener('DOMContentLoaded', refreshCartBadge);

    // Trap focus within modal (accessibility)
    function trapFocus(element) {
        const focusableEls = element.querySelectorAll('a[href], button:not([disabled]), textarea, input, select, [tabindex="0"]');
        const firstFocusableEl = focusableEls[0];
        const lastFocusableEl = focusableEls[focusableEls.length - 1];
        element.addEventListener('keydown', function(e) {
            if (e.key === 'Tab') {
                if (e.shiftKey) { // shift + tab
                    if (document.activeElement === firstFocusableEl) {
                        e.preventDefault();
                        lastFocusableEl.focus();
                    }
                } else { // tab
                    if (document.activeElement === lastFocusableEl) {
                        e.preventDefault();
                        firstFocusableEl.focus();
                    }
                }
            }
        });
    }
    trapFocus(document.getElementById('paymentPopup'));

    // UI for payment method selection
    const methodCards = document.querySelectorAll('.pay-method-card');
    const payDetails = document.getElementById('paymentDetails');
    const payQR = document.getElementById('paymentQR');
    const payBtn = document.getElementById('payBtn');
    const payMethodInput = document.getElementById('payMethodInput');
    let selectedMethod = null;

    methodCards.forEach(card => {
        card.addEventListener('click', function(){
            methodCards.forEach(b => b.classList.remove('selected'));
            this.classList.add('selected');
            selectedMethod = this.getAttribute('data-method');
            payMethodInput.value = selectedMethod;
            renderPaymentFields(selectedMethod, this.getAttribute('data-qr'));
            payBtn.disabled = false;
        });
        card.addEventListener('keydown', function(e){
            if (e.key === 'Enter' || e.key === ' ') this.click();
        });
    });

    function renderPaymentFields(method, qrSrc) {
        payQR.innerHTML = qrSrc ? `<div class="payment-qr-area"><img src="${qrSrc}" alt="QR Code"></div>` : '';
        if (method === "kbzpay") {
            payDetails.innerHTML = `
                <label for="kbznum">KBZ Pay Phone Number</label>
                <input type="text" id="kbznum" name="kbznum" maxlength="11" placeholder="09xxxxxxxxx" pattern="09[0-9]{9}" required autocomplete="tel">
            `;
        } else if (method === "wavepay") {
            payDetails.innerHTML = `
                <label for="wavenum">WavePay Phone Number</label>
                <input type="text" id="wavenum" name="wavenum" maxlength="11" placeholder="09xxxxxxxxx" pattern="09[0-9]{9}" required autocomplete="tel">
            `;
        } else if (method === "cbpay") {
            payDetails.innerHTML = `
                <label for="cbnum">CB Pay Phone Number</label>
                <input type="text" id="cbnum" name="cbnum" maxlength="11" placeholder="09xxxxxxxxx" pattern="09[0-9]{9}" required autocomplete="tel">
            `;
        } else {
            payDetails.innerHTML = '';
        }
    }

    // Payment form mock
    document.getElementById('payForm').addEventListener('submit', function(e){
        e.preventDefault();

        // Check if password is entered
        const passwordInput = document.getElementById('userPassword');
        if (!passwordInput.value) {
            passwordInput.focus();
            passwordInput.style.borderColor = "#e50914";
            alert("Please enter your password to confirm payment.");
            payBtn.disabled = false;
            payBtn.textContent = "Pay Now";
            return;
        } else {
            passwordInput.style.borderColor = ""; // reset
        }

        payBtn.disabled = true;
        payBtn.textContent = "Processing...";
        setTimeout(function(){
            document.getElementById('payForm').style.display = "none";
            document.getElementById('paySuccess').style.display = "block";
            // Fetch confirmation code via AJAX
            fetch('get_confirmation_code.php')
              .then(res => res.json())
              .then(data => {
                if (data.code) {
                  document.getElementById('confirmationCodeMsg').innerHTML =
                    'Your digital confirmation code:<br><b style="font-size:1.4em;color:#ffe81f;">' + data.code + '</b>';
                }
              });
            setTimeout(function(){
                window.location.href = "index.php";
            }, 2000);
        }, 1400);
    });

    // Popup close logic
    document.getElementById('closePopupBtn').onclick = function() {
        document.getElementById('popupBackdrop').style.opacity = "0";
        setTimeout(function(){
            document.getElementById('popupBackdrop').style.display = "none";
        }, 300);
    };

    // ESC to close popup
    document.addEventListener('keydown', function(e){
        if (e.key === 'Escape') document.getElementById('closePopupBtn').click();
    });

    // Focus first payment method for accessibility
    window.onload = function(){ 
        if (methodCards.length) methodCards[0].focus(); 
    };

    // Click outside modal closes popup
    document.getElementById('popupBackdrop').addEventListener('click', function(e){
        if(e.target === this) document.getElementById('closePopupBtn').click();
    });
</script>
</body>
</html>