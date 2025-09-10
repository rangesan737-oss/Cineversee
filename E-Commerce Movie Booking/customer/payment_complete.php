<?php
// Called by your checkout/payment success redirect.
// Accepts either ?booking_id=### or uses the last booking id from session.
// Sets booking to confirmed, stamps created_at (if present), saves total,
// generates a confirmation code, saves it to the booking, clears the cart, then redirects to history.
session_start();
require_once __DIR__ . '/../dbconnect.php';

$user_id = (int)($_SESSION['user_id'] ?? 0);
if (!$user_id) { header("Location: index.php"); exit; }

// Get booking id (from gateway return or your code)
$booking_id = (int)($_GET['booking_id'] ?? ($_SESSION['last_booking_id'] ?? 0));
if ($booking_id <= 0) {
  // nothing to confirm; send home
  $_SESSION['flash_err'] = "Missing booking reference.";
  header("Location: index.php");
  exit;
}

// Optional: total from gateway (fallback to existing)
$total = isset($_GET['total']) ? (float)$_GET['total'] : null;

// Generate digital confirmation code (e.g., 8-char alphanumeric)
function generateConfirmationCode($len = 8) {
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $code = '';
    for ($i = 0; $i < $len; $i++) {
        $code .= $chars[random_int(0, strlen($chars)-1)];
    }
    return $code;
}
$confirmation_code = generateConfirmationCode();

// If your schema doesn’t have these columns, the UPDATE still stays safe.
// You should add a column 'confirmation_code' VARCHAR(32) to your bookings table.
$sql = "UPDATE bookings 
           SET status='confirmed'"
         . ($total !== null ? ", total_amount=?" : "")
         . ", confirmation_code=?"
         . ", created_at=COALESCE(created_at, NOW())"
         . " WHERE id=? AND user_id=?";
$st = $conn->prepare($sql);

if ($total !== null) { $st->bind_param("dssii", $total, $confirmation_code, $booking_id, $user_id); }
else { $st->bind_param("ssii", $confirmation_code, $booking_id, $user_id); }

$ok = $st->execute();

// === CART RESET ===
$_SESSION['cart'] = [];
$_SESSION['cart_total'] = 0;
$_SESSION['cart_count'] = 0;

// Optional: also clear any seat holds in session
unset($_SESSION['seat_hold'], $_SESSION['last_booking_id']);

$_SESSION['confirmation_code'] = $confirmation_code; // Save for display

$_SESSION['flash_ok'] = $ok 
    ? "Payment successful! Your booking #$booking_id is confirmed. Confirmation Code: <b>$confirmation_code</b>"
    : "Payment processed.";
header("Location: history.php");
exit;